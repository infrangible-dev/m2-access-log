<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Test\Unit\Observer;

use FeWeDev\Base\Variables;
use Infrangible\AccessLog\Model\ExportedRows;
use Infrangible\AccessLog\Model\Log;
use Infrangible\AccessLog\Model\ObjectType;
use Infrangible\AccessLog\Observer\Page;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\TestCase;

/**
 * Tests which pages are recorded.
 */
class PageTest extends TestCase
{
    /** @var list<array<int, mixed>> the recorded accesses and summaries */
    private array $entries = [];

    /**
     * Opens a page of the admin.
     *
     * @param string $page
     * @param array<string, mixed> $parameters
     * @param int $status
     *
     * @return void
     */
    private function open(string $page, array $parameters, int $status = 200): void
    {
        $log = $this->createStub(Log::class);
        $log->method('addAccess')->willReturnCallback(
            function (string $objectType, array $objectIds, string $action): void {
                $this->entries[] = [$objectType, $action, $objectIds];
            }
        );
        $log->method('addSummary')->willReturnCallback(
            function (string $objectType, string $action, string $details): void {
                $this->entries[] = [$objectType, $action, $details];
            }
        );

        $request = $this->createStub(Http::class);
        $request->method('getFullActionName')->willReturn($page);
        $request->method('getParam')->willReturnCallback(
            static fn(string $key): mixed => $parameters[ $key ] ?? null
        );

        $exportedRows = new ExportedRows();
        $exportedRows->add();
        $exportedRows->add();

        $response = $this->createStub(HttpResponse::class);
        $response->method('getHttpResponseCode')->willReturn($status);

        $observer = new Observer(['request' => $request]);

        (new Page($log, $exportedRows, $response, new Variables()))->execute($observer);
    }

    /**
     * Opened and printed records are recorded with their ID, other and denied pages are not.
     *
     * @return void
     */
    public function testPages(): void
    {
        $this->open('sales_order_view', ['order_id' => '5']);
        $this->open('adminhtml_order_shipment_printLabel', ['shipment_id' => '6']);
        $this->open('customer_index_edit', ['id' => ['x']]);
        $this->open('catalog_product_edit', ['id' => '7']);
        $this->open('sales_order_view', ['order_id' => '8'], 403);

        $this->assertSame(
            [
                [ObjectType::ORDER, Log::ACTION_VIEWED, [5]],
                [ObjectType::SHIPMENT, Log::ACTION_PRINTED, [6]],
                [ObjectType::CUSTOMER, Log::ACTION_VIEWED, []]
            ],
            $this->entries
        );
    }

    /**
     * An export is one entry with the number of records and the filters.
     *
     * @return void
     */
    public function testExports(): void
    {
        $this->open(
            'mui_export_gridToCsv',
            [
                'namespace' => 'sales_order_grid',
                'search'    => '',
                'filters'   => ['placeholder' => 'true', 'status' => 'closed'],
                'excluded'  => 'false'
            ]
        );
        $this->open('mui_export_gridToCsv', ['namespace' => 'product_listing']);
        $this->open('adminhtml_export_export', ['entity' => 'customer_address']);
        $this->open('adminhtml_export_export', ['entity' => 'catalog_product']);

        $this->assertSame(
            [
                [ObjectType::ORDER, Log::ACTION_EXPORTED, '{"records":2,"filters":{"status":"closed"}}'],
                [ObjectType::CUSTOMER, Log::ACTION_EXPORTED, 'customer_address']
            ],
            $this->entries
        );
    }

    /**
     * Mass actions print the selected records or all records of a list.
     *
     * @return void
     */
    public function testMassPrints(): void
    {
        $this->open(
            'adminhtml_order_shipment_massPrintShippingLabel',
            ['namespace' => 'sales_order_grid', 'selected' => ['5', '6']]
        );
        $this->open(
            'adminhtml_order_shipment_massPrintShippingLabel',
            ['namespace' => 'sales_order_grid', 'excluded' => 'false']
        );

        $this->assertSame(
            [
                [ObjectType::ORDER, Log::ACTION_PRINTED, [5, 6]],
                [ObjectType::ORDER, Log::ACTION_PRINTED, 'all records of the list']
            ],
            $this->entries
        );
    }
}
