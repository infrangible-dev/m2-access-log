<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Block\Adminhtml\Entry;

use Exception;
use Infrangible\AccessLog\Block\Adminhtml\Entry\Grid\Record;
use Infrangible\AccessLog\Model\Config\Source\Action;
use Infrangible\AccessLog\Model\Config\Source\RecordType;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\FileSystemException;

/**
 * The entries of the access log.
 */
class Grid extends \Infrangible\BackendWidget\Block\Grid
{
    /**
     * Sorts the newest entries first.
     *
     * @return void
     * @throws FileSystemException
     */
    public function _construct(): void
    {
        parent::_construct();

        $this->setDefaultSort('entry_id');
        $this->setDefaultDir('DESC');
    }

    /**
     * Shows all entries.
     *
     * @param AbstractDb $collection
     *
     * @return void
     */
    // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock -- all entries
    protected function prepareCollection(AbstractDb $collection): void
    {
    }

    /**
     * Adds the columns.
     *
     * @return void
     * @throws Exception
     */
    protected function prepareFields(): void
    {
        $this->addNumberColumn('entry_id', __('ID')->render());
        $this->addDatetimeColumn('created_at', __('Time')->render());
        $this->addTextColumn('user_name', __('User')->render());
        $this->addTextColumn('ip_address', __('IP Address')->render());
        $this->addOptionsClassCallbackColumn('action', __('Action')->render(), Action::class, 'toArray');
        $this->addOptionsClassCallbackColumn('object_type', __('Type')->render(), RecordType::class, 'toArray');
        $this->addNumberColumn('object_id', __('Record ID')->render());
        $this->addTextColumnWithRenderer('object_number', __('Number')->render(), Record::class);
        $this->addTextColumn('page', __('Page')->render());
        $this->addTextColumn('details', __('Details')->render());
    }

    /**
     * Returns the columns that are hidden by default: none.
     *
     * @return string[]
     */
    protected function getHiddenFieldNames(): array
    {
        return [];
    }
}
