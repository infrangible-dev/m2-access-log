<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Plugin;

use Infrangible\AccessLog\Model\ExportedRows;
use Magento\Ui\Model\Export\MetadataProvider;

/**
 * Counts the exported rows of the lists.
 */
class ExportRow
{
    /**
     * @param ExportedRows $exportedRows
     */
    public function __construct(protected ExportedRows $exportedRows)
    {
    }

    /**
     * Counts the row.
     *
     * @param MetadataProvider $subject
     * @param array $result
     *
     * @return array
     *
     * @phpstan-param array<int|string, mixed> $result
     * @phpstan-return array<int|string, mixed>
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterGetRowData(MetadataProvider $subject, array $result): array
    {
        $this->exportedRows->add();

        return $result;
    }
}
