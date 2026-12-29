<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Observer;

use FeWeDev\Base\Variables;
use Infrangible\AccessLog\Model\Log;
use Infrangible\AccessLog\Model\ObjectType;
use Magento\Backend\Block\Dashboard\Orders\Grid as DashboardOrders;
use Magento\Backend\Block\Dashboard\Tab\Customers\Most;
use Magento\Backend\Block\Dashboard\Tab\Customers\Newest;
/** @noinspection PhpDeprecationInspection the dashboard and the transactions still use these lists */
use Magento\Backend\Block\Widget\Grid;
use Magento\Customer\Block\Adminhtml\Edit\Tab\Orders;
use Magento\Framework\Data\Collection;
use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Records the records of the lists that are no UI component: dashboard, orders of a customer and transactions.
 */
class GridBlock implements ObserverInterface
{
    /** The ID of the list of transactions. */
    private const TRANSACTIONS_ID = 'sales_transactions_grid';

    /**
     * @param Log $log
     * @param Variables $variables
     */
    public function __construct(protected Log $log, protected Variables $variables)
    {
    }

    /**
     * Records the records of the block.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $block = $observer->getData('block');

        if (! $block instanceof Grid) {
            return;
        }

        if ($block instanceof DashboardOrders || $block instanceof Orders) {
            $this->add($block, ObjectType::ORDER, 'entity_id');
        } elseif ($block instanceof Most) {
            $this->add($block, ObjectType::CUSTOMER, 'customer_id');
        } elseif ($block instanceof Newest) {
            $this->add($block, ObjectType::CUSTOMER, 'entity_id');
        } elseif ($block->getId() === self::TRANSACTIONS_ID) {
            $this->add($block, ObjectType::TRANSACTION, 'transaction_id');
        }
    }

    /**
     * Records the records of the list.
     *
     * @param Grid $block
     * @param string $objectType
     * @param string $idField
     *
     * @return void
     * @noinspection PhpDeprecationInspection the dashboard and the transactions still use these lists
     */
    private function add(Grid $block, string $objectType, string $idField): void
    {
        $collection = $block->getCollection();
        $objectIds = [];

        if ($collection instanceof Collection && $collection->isLoaded()) {
            foreach ($collection->getItems() as $item) {
                if ($item instanceof DataObject && is_numeric($item->getData($idField))) {
                    $objectIds[] = $this->variables->intValue($item->getData($idField));
                }
            }
        }

        $this->log->addAccess($objectType, $objectIds, Log::ACTION_LISTED);
    }
}
