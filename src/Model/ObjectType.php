<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Model;

/**
 * The types of the records and the tables with their numbers.
 */
class ObjectType
{
    public const CUSTOMER = 'customer';

    public const ORDER = 'order';

    public const INVOICE = 'invoice';

    public const SHIPMENT = 'shipment';

    public const CREDIT_MEMO = 'creditmemo';

    public const TRANSACTION = 'transaction';

    public const ADMIN = 'admin';

    /** The table, the column with the ID and the column with the number of the types. */
    public const TABLES = [
        self::CUSTOMER    => ['customer_entity', 'entity_id', null],
        self::ORDER       => ['sales_order', 'entity_id', 'increment_id'],
        self::INVOICE     => ['sales_invoice', 'entity_id', 'increment_id'],
        self::SHIPMENT    => ['sales_shipment', 'entity_id', 'increment_id'],
        self::CREDIT_MEMO => ['sales_creditmemo', 'entity_id', 'increment_id'],
        self::TRANSACTION => ['sales_payment_transaction', 'transaction_id', 'txn_id']
    ];

    /** The type and the field with the ID of the records in the lists of the admin. */
    public const LISTS = [
        'customer_listing'                 => [self::CUSTOMER, 'entity_id'],
        'customer_online_grid'             => [self::CUSTOMER, 'customer_id'],
        'sales_order_grid'                 => [self::ORDER, 'entity_id'],
        'sales_order_invoice_grid'         => [self::INVOICE, 'entity_id'],
        'sales_order_shipment_grid'        => [self::SHIPMENT, 'entity_id'],
        'sales_order_creditmemo_grid'      => [self::CREDIT_MEMO, 'entity_id'],
        'sales_order_view_invoice_grid'    => [self::INVOICE, 'entity_id'],
        'sales_order_view_shipment_grid'   => [self::SHIPMENT, 'entity_id'],
        'sales_order_view_creditmemo_grid' => [self::CREDIT_MEMO, 'entity_id']
    ];
}
