<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Cron;

use Infrangible\AccessLog\Model\Config;
use Infrangible\AccessLog\Model\ResourceModel\Entry;
use Magento\Framework\Exception\LocalizedException;

/**
 * Deletes the old entries of the access log.
 */
class CleanUp
{
    /**
     * @param Config $config
     * @param Entry $entryResource
     */
    public function __construct(protected Config $config, protected Entry $entryResource)
    {
    }

    /**
     * Runs the job.
     *
     * @return void
     * @throws LocalizedException
     */
    public function execute(): void
    {
        $days = $this->config->getRetentionDays();

        if ($days > 0) {
            $this->entryResource->deleteBefore(gmdate('Y-m-d H:i:s', time() - $days * 86400));
        }
    }
}
