<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Observer;

use FeWeDev\Base\Variables;
use Infrangible\AccessLog\Model\ExportedRows;
use Infrangible\AccessLog\Model\Log;
use Infrangible\AccessLog\Model\ObjectType;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Records the opened, printed and exported customers and sales documents.
 *
 * Magento also calls the observer if the admin user was not allowed to open the page. Such a page is not recorded.
 */
class Page implements ObserverInterface
{
    /** The type, the action and the parameter with the ID by page. */
    private const PAGES = [
        'customer_index_edit'                   => [ObjectType::CUSTOMER, Log::ACTION_VIEWED, 'id'],
        'sales_order_view'                      => [ObjectType::ORDER, Log::ACTION_VIEWED, 'order_id'],
        'sales_order_invoice_view'              => [ObjectType::INVOICE, Log::ACTION_VIEWED, 'invoice_id'],
        'sales_invoice_view'                    => [ObjectType::INVOICE, Log::ACTION_VIEWED, 'invoice_id'],
        'sales_order_creditmemo_view'           => [ObjectType::CREDIT_MEMO, Log::ACTION_VIEWED, 'creditmemo_id'],
        'sales_creditmemo_view'                 => [ObjectType::CREDIT_MEMO, Log::ACTION_VIEWED, 'creditmemo_id'],
        'adminhtml_order_shipment_view'         => [ObjectType::SHIPMENT, Log::ACTION_VIEWED, 'shipment_id'],
        'sales_shipment_view'                   => [ObjectType::SHIPMENT, Log::ACTION_VIEWED, 'shipment_id'],
        'sales_transactions_view'               => [ObjectType::TRANSACTION, Log::ACTION_VIEWED, 'txn_id'],
        'sales_order_invoice_print'             => [ObjectType::INVOICE, Log::ACTION_PRINTED, 'invoice_id'],
        'sales_invoice_print'                   => [ObjectType::INVOICE, Log::ACTION_PRINTED, 'invoice_id'],
        'sales_order_creditmemo_print'          => [ObjectType::CREDIT_MEMO, Log::ACTION_PRINTED, 'creditmemo_id'],
        'sales_creditmemo_print'                => [ObjectType::CREDIT_MEMO, Log::ACTION_PRINTED, 'creditmemo_id'],
        'adminhtml_order_shipment_print'        => [ObjectType::SHIPMENT, Log::ACTION_PRINTED, 'shipment_id'],
        'sales_shipment_print'                  => [ObjectType::SHIPMENT, Log::ACTION_PRINTED, 'shipment_id'],
        'adminhtml_order_shipment_printLabel'   => [ObjectType::SHIPMENT, Log::ACTION_PRINTED, 'shipment_id'],
        'adminhtml_order_shipment_printPackage' => [ObjectType::SHIPMENT, Log::ACTION_PRINTED, 'shipment_id']
    ];

    /** The HTTP status of a page the admin user is not allowed to open. */
    private const STATUS_FORBIDDEN = 403;

    /** The exports of the lists. */
    private const EXPORT_PATTERN = '/^mui_export_gridTo(Csv|Xml)$/i';

    /** The mass actions that print the selected records of a list. */
    private const PRINT_PATTERN = '/_(pdf[a-z]+|massPrintShippingLabel)$/i';

    /**
     * @param Log $log
     * @param ExportedRows $exportedRows
     * @param HttpResponse $response
     * @param Variables $variables
     */
    public function __construct(
        protected Log $log,
        protected ExportedRows $exportedRows,
        protected HttpResponse $response,
        protected Variables $variables
    ) {
    }

    /**
     * Records the action of the request.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $request = $observer->getData('request');

        if (! $request instanceof Http || $this->response->getHttpResponseCode() === self::STATUS_FORBIDDEN) {
            return;
        }

        // Magento finds an action no matter how it is capitalized
        $page = strtolower($request->getFullActionName());
        $pages = array_change_key_case(self::PAGES);

        if (isset($pages[ $page ])) {
            [$objectType, $action, $parameter] = $pages[ $page ];

            $this->log->addAccess($objectType, $this->getIds([$request->getParam($parameter)]), $action);
        } elseif (preg_match(self::EXPORT_PATTERN, $page) === 1) {
            $this->addListExport($request);
        } elseif ($page === 'adminhtml_export_export') {
            $entity = $request->getParam('entity');

            if (is_string($entity) && str_starts_with($entity, 'customer')) {
                $this->log->addSummary(ObjectType::CUSTOMER, Log::ACTION_EXPORTED, $entity);
            }
        } elseif (preg_match(self::PRINT_PATTERN, $page) === 1) {
            $this->addPrint($request);
        }
    }

    /**
     * Records the export of a list with the number of records and the filters.
     *
     * @param Http $request
     *
     * @return void
     */
    private function addListExport(Http $request): void
    {
        $objectType = $this->getListType($request);

        if ($objectType !== null) {
            $details = ['records' => $this->exportedRows->getCount()];

            foreach (['search', 'filters', 'selected', 'excluded'] as $parameter) {
                $value = $request->getParam($parameter);

                if (is_array($value)) {
                    unset($value[ 'placeholder' ]);
                }

                if ($value !== null && $value !== '' && $value !== [] && $value !== 'false') {
                    $details[ $parameter ] = $value;
                }
            }

            $this->log->addSummary(
                $objectType,
                Log::ACTION_EXPORTED,
                (string)json_encode($details, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)
            );
        }
    }

    /**
     * Records the records whose documents were printed with a mass action.
     *
     * @param Http $request
     *
     * @return void
     */
    private function addPrint(Http $request): void
    {
        $objectType = $this->getListType($request);

        if ($objectType !== null) {
            $selected = $request->getParam('selected');

            if (is_array($selected)) {
                $this->log->addAccess($objectType, $this->getIds($selected), Log::ACTION_PRINTED);
            } else {
                $this->log->addSummary($objectType, Log::ACTION_PRINTED, 'all records of the list');
            }
        }
    }

    /**
     * Returns the type of the records of the list of the request.
     *
     * @param Http $request
     *
     * @return string|null
     */
    private function getListType(Http $request): ?string
    {
        $namespace = $request->getParam('namespace');

        return is_string($namespace) ? ObjectType::LISTS[ $namespace ][ 0 ] ?? null : null;
    }

    /**
     * Returns the values that are IDs.
     *
     * @param array $values
     *
     * @return int[]
     *
     * @phpstan-param array<int|string, mixed> $values
     */
    private function getIds(array $values): array
    {
        $ids = [];

        foreach ($values as $value) {
            if (is_numeric($value)) {
                $ids[] = $this->variables->intValue($value);
            }
        }

        return $ids;
    }
}
