<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Model;

/**
 * Counts the rows of the export of a list.
 */
class ExportedRows
{
    /** @var int the number of rows */
    private int $count = 0;

    /**
     * Counts a row.
     *
     * @return void
     */
    public function add(): void
    {
        $this->count++;
    }

    /**
     * Returns the number of rows.
     *
     * @return int
     */
    public function getCount(): int
    {
        return $this->count;
    }
}
