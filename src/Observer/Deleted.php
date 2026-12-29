<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Observer;

use Infrangible\AccessLog\Model\ChangedRecord;
use Infrangible\AccessLog\Model\Log;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Model\AbstractModel;

/**
 * Records the customers and sales documents that were deleted.
 */
class Deleted implements ObserverInterface
{
    /**
     * @param ChangedRecord $changedRecord
     */
    public function __construct(protected ChangedRecord $changedRecord)
    {
    }

    /**
     * Records the object after the changes are in the database.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $object = $observer->getData('object');

        if ($object instanceof AbstractModel) {
            $this->changedRecord->add($object, Log::ACTION_DELETED);
        }
    }
}
