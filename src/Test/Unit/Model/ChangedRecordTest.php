<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\AccessLog\Model\ChangedRecord;
use Infrangible\AccessLog\Model\Log;
use Infrangible\AccessLog\Model\ObjectType;
use Magento\Customer\Model\Address;
use Magento\Customer\Model\Customer;
use Magento\Framework\Flag;
use Magento\Framework\Model\AbstractModel;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Status\History;
use PHPUnit\Framework\TestCase;

/**
 * Tests which record a saved object belongs to.
 */
class ChangedRecordTest extends TestCase
{
    /** @var list<array{string, int, string, string|null}> the recorded changes */
    private array $changes = [];

    /**
     * Returns the tested object.
     *
     * @return ChangedRecord
     */
    private function getChangedRecord(): ChangedRecord
    {
        $log = $this->createStub(Log::class);
        $log->method('addChange')->willReturnCallback(
            function (string $objectType, int $objectId, string $action, ?string $number = null): void {
                $this->changes[] = [$objectType, $objectId, $action, $number];
            }
        );

        return new ChangedRecord($log, new Variables());
    }

    /**
     * Returns an object with data.
     *
     * @param class-string<AbstractModel> $className
     * @param array<string, string> $data
     * @param bool $isNew
     *
     * @return AbstractModel
     */
    private function getObject(string $className, array $data, bool $isNew = false): AbstractModel
    {
        $object = $this->createStub($className);
        $object->method('getId')->willReturn($data[ 'id' ] ?? null);
        $object->method('isObjectNew')->willReturn($isNew);
        $object->method('getData')->willReturnCallback(static fn(string $key = ''): ?string => $data[ $key ] ?? null);

        return $object;
    }

    /**
     * Records are created if they were new before they were saved.
     *
     * @return void
     */
    public function testCreatedAndChanged(): void
    {
        $changedRecord = $this->getChangedRecord();

        $order = $this->getObject(Order::class, ['id' => '5', 'increment_id' => '000000005'], true);
        $customer = $this->getObject(Customer::class, ['id' => '3', 'increment_id' => 'x']);

        foreach ([$order, $customer] as $object) {
            $changedRecord->beforeSave($object);
            $changedRecord->afterSave($object);
        }

        $changedRecord->afterSave($order);

        $this->assertSame(
            [
                [ObjectType::ORDER, 5, Log::ACTION_CREATED, '000000005'],
                [ObjectType::CUSTOMER, 3, Log::ACTION_CHANGED, null],
                [ObjectType::ORDER, 5, Log::ACTION_CHANGED, '000000005']
            ],
            $this->changes
        );
    }

    /**
     * Parts of a record change the record, also when they are new or deleted. Other objects are ignored.
     *
     * @return void
     */
    public function testParts(): void
    {
        $changedRecord = $this->getChangedRecord();

        $changedRecord->add($this->getObject(Address::class, ['id' => '1', 'parent_id' => '3']), Log::ACTION_DELETED);
        $changedRecord->add($this->getObject(History::class, ['id' => '2', 'parent_id' => '5']), Log::ACTION_CREATED);
        $changedRecord->add($this->getObject(Flag::class, ['id' => '4']), Log::ACTION_CHANGED);

        $this->assertSame(
            [
                [ObjectType::CUSTOMER, 3, Log::ACTION_CHANGED, null],
                [ObjectType::ORDER, 5, Log::ACTION_CHANGED, null]
            ],
            $this->changes
        );
    }
}
