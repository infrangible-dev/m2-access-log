<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Model;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\AccessLog\Model\ResourceModel\Entry;
use Magento\Backend\Model\Auth\Session;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Psr\Log\LoggerInterface;

/**
 * Writes the entries of the access log.
 *
 * A problem while writing never stops the action of the admin user. It is written to the log of Magento.
 */
class Log
{
    public const ACTION_VIEWED = 'viewed';

    public const ACTION_LISTED = 'listed';

    public const ACTION_CREATED = 'created';

    public const ACTION_CHANGED = 'changed';

    public const ACTION_DELETED = 'deleted';

    public const ACTION_PRINTED = 'printed';

    public const ACTION_EXPORTED = 'exported';

    public const ACTION_LOGIN_AS_CUSTOMER = 'login_as_customer';

    public const ACTION_LOGIN = 'login';

    public const ACTION_LOGIN_FAILED = 'login_failed';

    /** A list that shows the same record again within this number of seconds adds no entry. */
    private const LIST_INTERVAL = 3600;

    /** @var array<string, bool> the entries of this request */
    private array $written = [];

    /**
     * @param Config $config
     * @param Entry $entryResource
     * @param ResourceConnection $resourceConnection
     * @param Session $authSession
     * @param Http $request
     * @param RemoteAddress $remoteAddress
     * @param Variables $variables
     * @param LoggerInterface $logging
     */
    public function __construct(
        protected Config $config,
        protected Entry $entryResource,
        protected ResourceConnection $resourceConnection,
        protected Session $authSession,
        protected Http $request,
        protected RemoteAddress $remoteAddress,
        protected Variables $variables,
        protected LoggerInterface $logging
    ) {
    }

    /**
     * Records that the admin user opened, printed or listed records. IDs without a record are skipped.
     *
     * @param string $objectType
     * @param int[] $objectIds
     * @param string $action
     *
     * @return void
     */
    public function addAccess(string $objectType, array $objectIds, string $action): void
    {
        $isList = $action === self::ACTION_LISTED;

        if (! ($isList ? $this->config->isListEnabled() : $this->config->isAccessEnabled())) {
            return;
        }

        try {
            $userId = $this->getUserId();
            $objectIds = array_values(array_unique(array_filter($objectIds)));

            if ($userId === null || count($objectIds) === 0) {
                return;
            }

            if ($isList) {
                $loggedIds = $this->entryResource->getLoggedObjectIds(
                    $userId,
                    $objectType,
                    $action,
                    $objectIds,
                    gmdate('Y-m-d H:i:s', time() - self::LIST_INTERVAL)
                );

                $objectIds = array_diff($objectIds, array_map($this->variables->intValue(...), $loggedIds));
            }

            $rows = [];

            foreach ($this->getNumbers($objectType, $objectIds) as $objectId => $number) {
                $this->addRow($rows, $objectType, $objectId, $number, $action);
            }

            $this->write($rows);
        } catch (Exception $exception) {
            $this->logging->critical($exception);
        }
    }

    /**
     * Records that a record was created, changed or deleted, once per request.
     *
     * @param string $objectType
     * @param int $objectId
     * @param string $action
     * @param string|null $number
     *
     * @return void
     */
    public function addChange(string $objectType, int $objectId, string $action, ?string $number = null): void
    {
        if ($objectId === 0 || ! $this->config->isAccessEnabled()) {
            return;
        }

        try {
            if ($this->getUserId() === null) {
                return;
            }

            // A new record is saved several times
            if ($action === self::ACTION_CHANGED &&
                isset($this->written[ $this->getKey($objectType, $objectId, self::ACTION_CREATED) ])) {
                return;
            }

            $number ??= $this->getNumbers($objectType, [$objectId])[ $objectId ] ?? null;

            $rows = [];

            $this->addRow($rows, $objectType, $objectId, $number, $action);
            $this->write($rows);
        } catch (Exception $exception) {
            $this->logging->critical($exception);
        }
    }

    /**
     * Records an action with many records as one entry, for example an export.
     *
     * @param string $objectType
     * @param string $action
     * @param string $details
     *
     * @return void
     */
    public function addSummary(string $objectType, string $action, string $details): void
    {
        if (! $this->config->isAccessEnabled()) {
            return;
        }

        try {
            if ($this->getUserId() !== null) {
                $this->write([$this->getRow($objectType, null, null, $action, $details)]);
            }
        } catch (Exception $exception) {
            $this->logging->critical($exception);
        }
    }

    /**
     * Records a login to the admin.
     *
     * @param string $userName
     * @param int|null $userId
     * @param string $details
     *
     * @return void
     */
    public function addLogin(string $userName, ?int $userId, string $details = ''): void
    {
        if (! $this->config->isLoginEnabled()) {
            return;
        }

        try {
            $row = $this->getRow(
                ObjectType::ADMIN,
                $userId,
                null,
                $userId === null ? self::ACTION_LOGIN_FAILED : self::ACTION_LOGIN,
                $details
            );

            $row[ 'user_id' ] = $userId;
            $row[ 'user_name' ] = $this->shorten($userName, 40);

            $this->write([$row]);
        } catch (Exception $exception) {
            $this->logging->critical($exception);
        }
    }

    /**
     * Adds the row of a record if this request did not write it already.
     *
     * @param array $rows
     * @param string $objectType
     * @param int $objectId
     * @param string|null $number
     * @param string $action
     *
     * @return void
     *
     * @phpstan-param list<array<string, int|string|null>> $rows
     * @param-out list<array<string, int|string|null>> $rows
     */
    private function addRow(array &$rows, string $objectType, int $objectId, ?string $number, string $action): void
    {
        $key = $this->getKey($objectType, $objectId, $action);

        if (! isset($this->written[ $key ])) {
            $this->written[ $key ] = true;

            $rows[] = $this->getRow($objectType, $objectId, $number, $action);
        }
    }

    /**
     * Returns the values of an entry.
     *
     * @param string $objectType
     * @param int|null $objectId
     * @param string|null $number
     * @param string $action
     * @param string $details
     *
     * @return array<string, int|string|null>
     */
    private function getRow(
        string $objectType,
        ?int $objectId,
        ?string $number,
        string $action,
        string $details = ''
    ): array {
        $user = $this->authSession->getUser();
        $address = $this->remoteAddress->getRemoteAddress();

        return [
            'created_at'    => gmdate('Y-m-d H:i:s'),
            'user_id'       => $this->getUserId(),
            'user_name'     => $user === null ? '' :
                $this->shorten($this->variables->stringValueOrDefault($user->getData('username')), 40),
            'ip_address'    => empty($address) ? null : $this->shorten($address, 45),
            'object_type'   => $objectType,
            'object_id'     => $objectId,
            'object_number' => $number === null ? null : $this->shorten($number, 100),
            'action'        => $action,
            'page'          => $this->shorten($this->request->getFullActionName(), 100),
            'details'       => $details === '' ? null : $this->shorten($details, 1000)
        ];
    }

    /**
     * Writes the rows.
     *
     * @param array $rows
     *
     * @return void
     * @throws Exception
     *
     * @phpstan-param list<array<string, int|string|null>> $rows
     */
    private function write(array $rows): void
    {
        if (count($rows) > 0) {
            $this->entryResource->insertRows($rows);
        }
    }

    /**
     * Returns the numbers of the existing records by ID.
     *
     * @param string $objectType
     * @param int[] $objectIds
     *
     * @return array<int, string|null>
     */
    private function getNumbers(string $objectType, array $objectIds): array
    {
        if (count($objectIds) === 0 || ! isset(ObjectType::TABLES[ $objectType ])) {
            return [];
        }

        [$table, $idColumn, $numberColumn] = ObjectType::TABLES[ $objectType ];

        $connection = $this->resourceConnection->getConnection(
            $objectType === ObjectType::CUSTOMER ? 'customer' : 'sales'
        );

        $select = $connection->select()->from(
            $this->resourceConnection->getTableName($table),
            ['id' => $idColumn, 'number' => $numberColumn ?? $idColumn]
        );
        $select->where($idColumn . ' IN (?)', $objectIds);

        $numbers = [];

        foreach ($connection->fetchPairs($select) as $objectId => $number) {
            $numbers[ $this->variables->intValue($objectId) ] =
                $numberColumn === null || $number === null ? null : $this->variables->stringValue($number);
        }

        return $numbers;
    }

    /**
     * Returns the ID of the admin user, or null if nobody is logged in.
     *
     * @return int|null
     */
    private function getUserId(): ?int
    {
        $user = $this->authSession->getUser();

        return $user === null || $user->getId() === null ? null : $this->variables->intValue($user->getId());
    }

    /**
     * Returns the key of an entry of this request.
     *
     * @param string $objectType
     * @param int $objectId
     * @param string $action
     *
     * @return string
     */
    private function getKey(string $objectType, int $objectId, string $action): string
    {
        return $objectType . '-' . $objectId . '-' . $action;
    }

    /**
     * Shortens a text to the length of its column. Invalid characters are replaced, because the database refuses them.
     *
     * @param string $text
     * @param int $length
     *
     * @return string
     */
    private function shorten(string $text, int $length): string
    {
        return mb_substr(mb_scrub($text, 'UTF-8'), 0, $length, 'UTF-8');
    }
}
