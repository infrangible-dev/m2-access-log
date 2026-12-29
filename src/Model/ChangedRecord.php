<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Model;

use FeWeDev\Base\Variables;
use Magento\Customer\Model\Address;
use Magento\Customer\Model\Customer;
use Magento\Framework\Model\AbstractModel;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\Order\Invoice;
use Magento\Sales\Model\Order\Shipment;
use Magento\Sales\Model\Order\Shipment\Track;
use Magento\Sales\Model\Order\Status\History;
use WeakMap;

/**
 * Finds the customer or sales document a saved or deleted object belongs to.
 */
class ChangedRecord
{
    /** The objects that are records themselves. */
    private const RECORDS = [
        Customer::class   => ObjectType::CUSTOMER,
        Order::class      => ObjectType::ORDER,
        Invoice::class    => ObjectType::INVOICE,
        Shipment::class   => ObjectType::SHIPMENT,
        Creditmemo::class => ObjectType::CREDIT_MEMO
    ];

    /** The objects that are a part of a record, which is in the field "parent_id". */
    private const PARTS = [
        Address::class       => ObjectType::CUSTOMER,
        Order\Address::class => ObjectType::ORDER,
        History::class       => ObjectType::ORDER,
        Track::class         => ObjectType::SHIPMENT
    ];

    /** @var WeakMap<AbstractModel, bool> the objects that are being created */
    private WeakMap $newObjects;

    /**
     * @param Log $log
     * @param Variables $variables
     */
    public function __construct(protected Log $log, protected Variables $variables)
    {
        $this->newObjects = new WeakMap();
    }

    /**
     * Remembers whether the object is new, because Magento forgets it while saving the object.
     *
     * @param AbstractModel $object
     *
     * @return void
     */
    public function beforeSave(AbstractModel $object): void
    {
        if ($object->isObjectNew()) {
            $this->newObjects[ $object ] = true;
        }
    }

    /**
     * Records that an object was created or changed.
     *
     * @param AbstractModel $object
     *
     * @return void
     */
    public function afterSave(AbstractModel $object): void
    {
        $this->add($object, isset($this->newObjects[ $object ]) ? Log::ACTION_CREATED : Log::ACTION_CHANGED);

        unset($this->newObjects[ $object ]);
    }

    /**
     * Records the change of an object. Changing a part of a record is a change of the record.
     *
     * @param AbstractModel $object
     * @param string $action
     *
     * @return void
     */
    public function add(AbstractModel $object, string $action): void
    {
        foreach (self::RECORDS as $class => $objectType) {
            if ($object instanceof $class) {
                $number = $object->getData('increment_id');

                $this->log->addChange(
                    $objectType,
                    $this->variables->intValue($object->getId()),
                    $action,
                    $objectType !== ObjectType::CUSTOMER && is_string($number) ? $number : null
                );

                return;
            }
        }

        foreach (self::PARTS as $class => $objectType) {
            if ($object instanceof $class) {
                $this->log->addChange(
                    $objectType,
                    $this->variables->intValue($object->getData('parent_id')),
                    Log::ACTION_CHANGED
                );

                return;
            }
        }
    }
}
