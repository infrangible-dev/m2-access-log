<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Test\Unit\Block\Adminhtml\Entry\Grid;

use FeWeDev\Base\Variables;
use Infrangible\AccessLog\Block\Adminhtml\Entry\Grid\Record;
use Infrangible\AccessLog\Model\Log;
use Infrangible\AccessLog\Model\ObjectType;
use Magento\Backend\Block\Context;
use Magento\Framework\DataObject;
use Magento\Framework\Escaper;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests the column with the number of the record.
 */
class RecordTest extends TestCase
{
    /**
     * Renders a row.
     *
     * @param string $objectType
     * @param string|null $objectId
     * @param string|null $number
     * @param string $action
     *
     * @return string
     */
    private function render(string $objectType, ?string $objectId, ?string $number, string $action): string
    {
        $escaper = $this->createStub(Escaper::class);
        $escaper->method('escapeHtml')->willReturnCallback(
            static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES)
        );
        $escaper->method('escapeUrl')->willReturnArgument(0);

        $url = $this->createStub(UrlInterface::class);
        $url->method('getUrl')->willReturnCallback(
            static fn(string $route, array $parameters): string => $route . '?' . http_build_query($parameters)
        );

        $context = $this->createStub(Context::class);
        $context->method('getEscaper')->willReturn($escaper);
        $context->method('getUrlBuilder')->willReturn($url);

        return (new Record($context, new Variables()))->render(
            new DataObject(
                [
                    'object_type'   => $objectType,
                    'object_id'     => $objectId,
                    'object_number' => $number,
                    'action'        => $action
                ]
            )
        );
    }

    /**
     * Records are linked, except deleted ones. Entries without a record are empty.
     *
     * @return void
     */
    public function testRender(): void
    {
        $this->assertSame(
            '<a href="sales/order/view?order_id=5" target="_blank">000000005</a>',
            $this->render(ObjectType::ORDER, '5', '000000005', Log::ACTION_VIEWED)
        );
        $this->assertSame('#3', $this->render(ObjectType::CUSTOMER, '3', null, Log::ACTION_DELETED));
        $this->assertSame('', $this->render(ObjectType::ORDER, null, null, Log::ACTION_EXPORTED));
        $this->assertSame('', $this->render(ObjectType::ADMIN, '2', null, Log::ACTION_LOGIN));
        $this->assertSame('', $this->render(ObjectType::ADMIN, null, null, Log::ACTION_LOGIN_FAILED));
    }
}
