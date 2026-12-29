<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Model\ResourceModel;

use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * The table of the access log.
 */
class Entry extends AbstractDb
{
    /** The name of the table. */
    public const TABLE = 'infrangible_accesslog_entry';

    /** The number of entries that are deleted with one statement. */
    private const DELETE_LIMIT = 10000;

    /**
     * Initializes the table and its primary key.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(self::TABLE, 'entry_id');
    }

    /**
     * Writes entries.
     *
     * @param array $rows
     *
     * @return void
     * @throws LocalizedException
     *
     * @phpstan-param non-empty-list<array<string, int|string|null>> $rows
     */
    public function insertRows(array $rows): void
    {
        $this->getWritingConnection()->insertMultiple($this->getMainTable(), $rows);
    }

    /**
     * Returns which of the records the user already did the same with since the given time.
     *
     * @param int $userId
     * @param string $objectType
     * @param string $action
     * @param int[] $objectIds
     * @param string $since
     *
     * @return string[]
     * @throws LocalizedException
     */
    public function getLoggedObjectIds(
        int $userId,
        string $objectType,
        string $action,
        array $objectIds,
        string $since
    ): array {
        $connection = $this->getWritingConnection();

        $select = $connection->select()->distinct()->from($this->getMainTable(), ['object_id']);
        $select->where('object_type = ?', $objectType);
        $select->where('object_id IN (?)', $objectIds);
        $select->where('user_id = ?', $userId);
        $select->where('action = ?', $action);
        $select->where('created_at >= ?', $since);

        return $connection->fetchCol($select);
    }

    /**
     * Deletes the entries before the given time.
     *
     * @param string $before
     *
     * @return int
     * @throws LocalizedException
     */
    public function deleteBefore(string $before): int
    {
        $connection = $this->getWritingConnection();
        $deleted = 0;

        do {
            $select = $connection->select()->from($this->getMainTable(), ['entry_id']);
            $select->where('created_at < ?', $before);
            $select->limit(self::DELETE_LIMIT);

            $entryIds = $connection->fetchCol($select);

            if (count($entryIds) > 0) {
                $deleted += $connection->delete($this->getMainTable(), ['entry_id IN (?)' => $entryIds]);
            }
        } while (count($entryIds) === self::DELETE_LIMIT);

        return $deleted;
    }

    /**
     * Returns the connection of the table.
     *
     * @return AdapterInterface
     */
    private function getWritingConnection(): AdapterInterface
    {
        return $this->_resources->getConnection($this->connectionName);
    }
}
