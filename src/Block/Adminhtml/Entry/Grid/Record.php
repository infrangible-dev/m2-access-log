<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Block\Adminhtml\Entry\Grid;

use FeWeDev\Base\Variables;
use Infrangible\AccessLog\Model\Log;
use Infrangible\AccessLog\Model\ObjectType;
use Magento\Backend\Block\Context;
use Magento\Backend\Block\Widget\Grid\Column\Renderer\AbstractRenderer;
use Magento\Framework\DataObject;

/**
 * Shows the number of the record, linked to its page.
 */
class Record extends AbstractRenderer
{
    /** The page of the types and the name of their ID parameter. */
    private const ROUTES = [
        ObjectType::CUSTOMER    => ['customer/index/edit', 'id'],
        ObjectType::ORDER       => ['sales/order/view', 'order_id'],
        ObjectType::INVOICE     => ['sales/invoice/view', 'invoice_id'],
        ObjectType::SHIPMENT    => ['sales/shipment/view', 'shipment_id'],
        ObjectType::CREDIT_MEMO => ['sales/creditmemo/view', 'creditmemo_id'],
        ObjectType::TRANSACTION => ['sales/transactions/view', 'txn_id']
    ];

    /**
     * @param Context $context
     * @param Variables $variables
     * @param array $data
     *
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(Context $context, protected Variables $variables, array $data = [])
    {
        parent::__construct($context, $data);
    }

    /**
     * Renders the number of the record, or its ID if it has no number.
     *
     * @param DataObject $row
     *
     * @return string
     */
    public function render(DataObject $row): string
    {
        if (! is_numeric($row->getData('object_id')) || $row->getData('object_type') === ObjectType::ADMIN) {
            return '';
        }

        $objectId = $this->variables->intValue($row->getData('object_id'));

        $number = $this->variables->stringValueOrDefault($row->getData('object_number'));
        $text = $this->_escaper->escapeHtml($number !== '' ? $number : '#' . $objectId);
        $route = self::ROUTES[ $this->variables->stringValueOrDefault($row->getData('object_type')) ] ?? null;

        if ($route === null || $row->getData('action') === Log::ACTION_DELETED) {
            return $text;
        }

        return sprintf(
            '<a href="%s" target="_blank">%s</a>',
            $this->_escaper->escapeUrl($this->getUrl($route[ 0 ], [$route[ 1 ] => $objectId])),
            $text
        );
    }
}
