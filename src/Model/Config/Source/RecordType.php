<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Model\Config\Source;

use Infrangible\AccessLog\Model\ObjectType;

/**
 * The types of the records.
 */
class RecordType
{
    /**
     * Returns the labels by value.
     *
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            ObjectType::CUSTOMER    => __('Customer')->render(),
            ObjectType::ORDER       => __('Order')->render(),
            ObjectType::INVOICE     => __('Invoice')->render(),
            ObjectType::SHIPMENT    => __('Shipment')->render(),
            ObjectType::CREDIT_MEMO => __('Credit Memo')->render(),
            ObjectType::TRANSACTION => __('Transaction')->render(),
            ObjectType::ADMIN       => __('Admin')->render()
        ];
    }
}
