<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Model\ResourceModel\Entry;

use Infrangible\AccessLog\Model\Entry;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * The entries of the access log.
 */
class Collection extends AbstractCollection
{
    /**
     * Initializes the model and resource model.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(Entry::class, \Infrangible\AccessLog\Model\ResourceModel\Entry::class);
    }
}
