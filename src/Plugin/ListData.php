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
use Magento\Framework\View\Element\UiComponent\Context;

/**
 * Records the customers and sales documents that a list of the admin shows.
 */
class ListData
{
    /**
     * @param Log $log
     * @param Variables $variables
     */
    public function __construct(protected Log $log, protected Variables $variables)
    {
    }

    /**
     * Records the items of the list.
     *
     * @param Context $subject
     * @param array $result
     *
     * @return array
     *
     * @phpstan-param array<int|string, mixed> $result
     * @phpstan-return array<int|string, mixed>
     */
    public function afterGetDataSourceData(Context $subject, array $result): array
    {
        $list = ObjectType::LISTS[ $subject->getNamespace() ] ?? null;

        if ($list !== null) {
            [$objectType, $idField] = $list;

            $objectIds = [];

            foreach ($result as $dataSource) {
                foreach ($this->getItems($dataSource) as $item) {
                    if (is_array($item) && is_numeric($item[ $idField ] ?? null)) {
                        $objectIds[] = $this->variables->intValue($item[ $idField ]);
                    }
                }
            }

            $this->log->addAccess($objectType, $objectIds, Log::ACTION_LISTED);
        }

        return $result;
    }

    /**
     * Returns the items of a data source.
     *
     * @param mixed $dataSource
     *
     * @return array
     *
     * @phpstan-return array<int|string, mixed>
     */
    private function getItems(mixed $dataSource): array
    {
        foreach (['config', 'data', 'items'] as $key) {
            $dataSource = is_array($dataSource) ? $dataSource[ $key ] ?? null : null;
        }

        return is_array($dataSource) ? $dataSource : [];
    }
}
