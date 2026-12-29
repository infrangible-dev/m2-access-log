<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Model;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Stores;

/**
 * The settings of the module.
 */
class Config
{
    /** The section of the settings. */
    public const SECTION = 'infrangible_accesslog';

    /**
     * @param Stores $storeHelper
     * @param Variables $variables
     */
    public function __construct(protected Stores $storeHelper, protected Variables $variables)
    {
    }

    /**
     * Returns whether the access to customers and sales documents is recorded.
     *
     * @return bool
     */
    public function isAccessEnabled(): bool
    {
        return $this->storeHelper->getDefaultConfigFlag(self::SECTION . '/general/access');
    }

    /**
     * Returns whether the records of lists are recorded.
     *
     * @return bool
     */
    public function isListEnabled(): bool
    {
        return $this->isAccessEnabled() && $this->storeHelper->getDefaultConfigFlag(self::SECTION . '/general/lists');
    }

    /**
     * Returns whether logins are recorded.
     *
     * @return bool
     */
    public function isLoginEnabled(): bool
    {
        return $this->storeHelper->getDefaultConfigFlag(self::SECTION . '/general/logins');
    }

    /**
     * Returns the number of days entries are kept, or 0 if they are kept forever.
     *
     * @return int
     */
    public function getRetentionDays(): int
    {
        return max(
            0,
            $this->variables->intValue(
                $this->storeHelper->getDefaultConfigValue(self::SECTION . '/general/retention', 0)
            )
        );
    }
}
