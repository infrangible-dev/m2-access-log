<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\AccessLog\Model\Config;
use Infrangible\AccessLog\Model\Log;
use Infrangible\AccessLog\Model\ObjectType;
use Infrangible\AccessLog\Model\ResourceModel\Entry;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\User\Model\User;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * Tests which entries are written.
 */
class LogTest extends TestCase
{
    /** @var list<array<string, int|string|null>> the written rows */
    private array $rows = [];

    /**
     * Returns the log with the given numbers of the existing records.
     *
     * @param array<int, string> $numbers
     * @param bool $enabled
     * @param bool $loggedIn
     * @param list<string> $loggedIds
     *
     * @return Log
     */
    private function getLog(
        array $numbers = [],
        bool $enabled = true,
        bool $loggedIn = true,
        array $loggedIds = []
    ): Log {
        $config = $this->createStub(Config::class);
        $config->method('isAccessEnabled')->willReturn($enabled);
        $config->method('isListEnabled')->willReturn($enabled);
        $config->method('isLoginEnabled')->willReturn($enabled);

        $entryResource = $this->createStub(Entry::class);
        $entryResource->method('getLoggedObjectIds')->willReturn($loggedIds);
        $entryResource->method('insertRows')->willReturnCallback(function (array $rows): void {
            array_push($this->rows, ...$rows);
        });

        return $this->createLog(
            $config,
            $entryResource,
            $numbers,
            $loggedIn,
            $this->createStub(LoggerInterface::class)
        );
    }

    /**
     * Creates the log.
     *
     * @param Config $config
     * @param Entry $entryResource
     * @param array<int, string> $numbers
     * @param bool $loggedIn
     * @param LoggerInterface $logging
     *
     * @return Log
     */
    private function createLog(
        Config $config,
        Entry $entryResource,
        array $numbers,
        bool $loggedIn,
        LoggerInterface $logging
    ): Log {
        $select = $this->createStub(Select::class);
        $select->method('from')->willReturnSelf();

        $connection = $this->createStub(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchPairs')->willReturn($numbers);

        $resourceConnection = $this->createStub(ResourceConnection::class);
        $resourceConnection->method('getConnection')->willReturn($connection);
        $resourceConnection->method('getTableName')->willReturnArgument(0);

        $user = $this->createStub(User::class);
        $user->method('getId')->willReturn('7');
        $user->method('getData')->willReturn('admin');

        $request = $this->createStub(Http::class);
        $request->method('getFullActionName')->willReturn('sales_order_view');

        $remoteAddress = $this->createStub(RemoteAddress::class);
        $remoteAddress->method('getRemoteAddress')->willReturn('192.0.2.1');

        return new Log(
            $config,
            $entryResource,
            $resourceConnection,
            new SessionWithUser($loggedIn ? $user : null),
            $request,
            $remoteAddress,
            new Variables(),
            $logging
        );
    }

    /**
     * Returns the written values of a column.
     *
     * @param string $column
     *
     * @return list<int|string|null>
     */
    private function getValues(string $column): array
    {
        return array_column($this->rows, $column);
    }

    /**
     * An opened order is written with its number, the user, the address and the page.
     *
     * @return void
     */
    public function testAccess(): void
    {
        $this->getLog([5 => '000000005'])->addAccess(ObjectType::ORDER, [5], Log::ACTION_VIEWED);

        $this->assertCount(1, $this->rows);
        $this->assertSame([7], $this->getValues('user_id'));
        $this->assertSame(['admin'], $this->getValues('user_name'));
        $this->assertSame(['192.0.2.1'], $this->getValues('ip_address'));
        $this->assertSame([5], $this->getValues('object_id'));
        $this->assertSame(['000000005'], $this->getValues('object_number'));
        $this->assertSame(['sales_order_view'], $this->getValues('page'));
    }

    /**
     * Nothing is written for missing records, without a user and if the log is off.
     *
     * @return void
     */
    public function testNothingToWrite(): void
    {
        $this->getLog()->addAccess(ObjectType::ORDER, [99], Log::ACTION_VIEWED);
        $this->getLog([5 => 'x'], false)->addAccess(ObjectType::ORDER, [5], Log::ACTION_VIEWED);
        $this->getLog([5 => 'x'], true, false)->addAccess(ObjectType::ORDER, [5], Log::ACTION_VIEWED);
        $this->getLog([5 => 'x'], true, false)->addChange(ObjectType::ORDER, 5, Log::ACTION_CHANGED);
        $this->getLog([], false)->addSummary(ObjectType::ORDER, Log::ACTION_EXPORTED, 'x');
        $this->getLog([], false)->addLogin('admin', 7);

        $this->assertSame([], $this->rows);
    }

    /**
     * A list that shows the same records again within an hour adds no entries.
     *
     * @return void
     */
    public function testRepeatedList(): void
    {
        $this->getLog([1 => 'a', 2 => 'b'], true, true, ['1', '2'])->addAccess(
            ObjectType::ORDER,
            [1, 2],
            Log::ACTION_LISTED
        );

        $this->assertSame([], $this->rows);
    }

    /**
     * Several saves of a record in one request are one entry, and a new record is not changed as well.
     *
     * @return void
     */
    public function testOneEntryPerRequest(): void
    {
        $log = $this->getLog([5 => '5', 6 => '6']);

        $log->addChange(ObjectType::ORDER, 5, Log::ACTION_CREATED);
        $log->addChange(ObjectType::ORDER, 5, Log::ACTION_CHANGED);
        $log->addChange(ObjectType::ORDER, 6, Log::ACTION_CHANGED);
        $log->addChange(ObjectType::ORDER, 6, Log::ACTION_CHANGED);

        $this->assertSame([5, 6], $this->getValues('object_id'));
        $this->assertSame([Log::ACTION_CREATED, Log::ACTION_CHANGED], $this->getValues('action'));
    }

    /**
     * Failed logins contain the entered name, shortened and without invalid characters.
     *
     * @return void
     */
    public function testLogins(): void
    {
        $log = $this->getLog([], true, false);

        $log->addLogin('admin', 7);
        $log->addLogin("\xFF" . str_repeat('x', 100), null, 'wrong');

        $this->assertSame([Log::ACTION_LOGIN, Log::ACTION_LOGIN_FAILED], $this->getValues('action'));
        $this->assertSame([7, null], $this->getValues('user_id'));
        $this->assertSame(['admin', '?' . str_repeat('x', 39)], $this->getValues('user_name'));
    }

    /**
     * A problem with the database does not stop the action of the user.
     *
     * @return void
     */
    public function testProblemIsLogged(): void
    {
        $config = $this->createStub(Config::class);
        $config->method('isAccessEnabled')->willReturn(true);

        $entryResource = $this->createStub(Entry::class);
        $entryResource->method('insertRows')->willThrowException(new RuntimeException('no table'));

        $logging = $this->createMock(LoggerInterface::class);
        $logging->expects($this->once())->method('critical');

        $this->createLog($config, $entryResource, [], true, $logging)->addChange(
            ObjectType::ORDER,
            5,
            Log::ACTION_CHANGED,
            '5'
        );
    }
}
