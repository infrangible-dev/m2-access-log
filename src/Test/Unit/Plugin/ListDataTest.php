<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Test\Unit\Plugin;

use FeWeDev\Base\Variables;
use Infrangible\AccessLog\Model\Log;
use Infrangible\AccessLog\Model\ObjectType;
use Infrangible\AccessLog\Plugin\ListData;
use Magento\Framework\View\Element\UiComponent\Context;
use PHPUnit\Framework\TestCase;

/**
 * Tests which records of a list are recorded.
 */
class ListDataTest extends TestCase
{
    /**
     * Returns the data of a list.
     *
     * @param mixed $items
     *
     * @return array<string, mixed>
     */
    private function getData(mixed $items): array
    {
        return ['source' => ['config' => ['data' => ['items' => $items]]]];
    }

    /**
     * The customers of the list of online customers are recorded with their ID, visitors are not.
     *
     * @return void
     */
    public function testList(): void
    {
        $context = $this->createStub(Context::class);
        $context->method('getNamespace')->willReturn('customer_online_grid');

        $log = $this->createMock(Log::class);
        $log->expects($this->once())->method('addAccess')->with(ObjectType::CUSTOMER, [3], Log::ACTION_LISTED);

        $data = $this->getData([['customer_id' => '3'], ['customer_id' => null], 'x']);

        $this->assertSame($data, (new ListData($log, new Variables()))->afterGetDataSourceData($context, $data));
    }

    /**
     * Other lists are ignored.
     *
     * @return void
     */
    public function testOtherList(): void
    {
        $context = $this->createStub(Context::class);
        $context->method('getNamespace')->willReturn('product_listing');

        $log = $this->createMock(Log::class);
        $log->expects($this->never())->method('addAccess');

        (new ListData($log, new Variables()))->afterGetDataSourceData($context, $this->getData([['entity_id' => '1']]));
    }
}
