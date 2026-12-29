<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Plugin;

use FeWeDev\Base\Variables;
use Infrangible\AccessLog\Model\Log;
use Infrangible\AccessLog\Model\ObjectType;
use Magento\Backend\Model\Search\Customer;
use Magento\Backend\Model\Search\Order;
use Magento\Framework\DataObject;

/**
 * Records the customers and orders that the search of the admin shows.
 */
class SearchResults
{
    /**
     * @param Log $log
     * @param Variables $variables
     */
    public function __construct(protected Log $log, protected Variables $variables)
    {
    }

    /**
     * Records the results. Their IDs look like "order/1/42".
     *
     * @param DataObject $subject
     * @param DataObject $result
     *
     * @return DataObject
     */
    public function afterLoad(DataObject $subject, DataObject $result): DataObject
    {
        $rows = $subject->getData('results');
        $objectIds = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            $id = is_array($row) ? $row[ 'id' ] ?? null : null;

            if (is_string($id) && preg_match('~/(\d+)$~', $id, $matches) === 1) {
                $objectIds[] = $this->variables->intValue($matches[ 1 ]);
            }
        }

        if ($subject instanceof Customer) {
            $this->log->addAccess(ObjectType::CUSTOMER, $objectIds, Log::ACTION_LISTED);
        } elseif ($subject instanceof Order) {
            $this->log->addAccess(ObjectType::ORDER, $objectIds, Log::ACTION_LISTED);
        }

        return $result;
    }
}
