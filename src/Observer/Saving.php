<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Observer;

use Infrangible\AccessLog\Model\ChangedRecord;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Model\AbstractModel;

/**
 * Notices which objects are new before they are saved.
 */
class Saving implements ObserverInterface
{
    /**
     * @param ChangedRecord $changedRecord
     */
    public function __construct(protected ChangedRecord $changedRecord)
    {
    }

    /**
     * Remembers whether the object is new.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $object = $observer->getData('object');

        if ($object instanceof AbstractModel) {
            $this->changedRecord->beforeSave($object);
        }
    }
}
