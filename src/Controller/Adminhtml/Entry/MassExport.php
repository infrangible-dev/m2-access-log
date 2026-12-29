<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Controller\Adminhtml\Entry;

use Infrangible\AccessLog\Traits\Entry;
use Magento\Framework\Model\AbstractModel;

/**
 * Exports the selected entries as CSV file.
 */
class MassExport extends \Infrangible\BackendWidget\Controller\Backend\Object\MassExport
{
    use Entry;

    /**
     * Prevents that a spreadsheet runs a formula, because failed logins contain texts of strangers.
     *
     * @param AbstractModel $object
     *
     * @return void
     */
    protected function beforeExport(AbstractModel $object): void
    {
        foreach (['user_name', 'object_number', 'details'] as $field) {
            $value = $object->getData($field);

            if (is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) === 1) {
                $object->setData($field, "'" . $value);
            }
        }
    }
}
