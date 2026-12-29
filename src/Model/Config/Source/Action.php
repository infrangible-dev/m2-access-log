<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Model\Config\Source;

use Infrangible\AccessLog\Model\Log;

/**
 * The actions of the admin users.
 */
class Action
{
    /**
     * Returns the labels by value.
     *
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            Log::ACTION_VIEWED            => __('Viewed')->render(),
            Log::ACTION_LISTED            => __('Seen in a List')->render(),
            Log::ACTION_CREATED           => __('Created')->render(),
            Log::ACTION_CHANGED           => __('Changed')->render(),
            Log::ACTION_DELETED           => __('Deleted')->render(),
            Log::ACTION_PRINTED           => __('Printed')->render(),
            Log::ACTION_EXPORTED          => __('Exported')->render(),
            Log::ACTION_LOGIN_AS_CUSTOMER => __('Logged in as Customer')->render(),
            Log::ACTION_LOGIN             => __('Logged in')->render(),
            Log::ACTION_LOGIN_FAILED      => __('Login Failed')->render()
        ];
    }
}
