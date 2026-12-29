<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Test\Unit\Model;

use Magento\Backend\Model\Auth\Session;
use Magento\User\Model\User;

/**
 * The session of the admin, whose method getUser() is a magic one.
 */
class SessionWithUser extends Session
{
    /**
     * Starts no session.
     *
     * @param User|null $user
     *
     * @noinspection PhpMissingParentConstructorInspection
     */
    public function __construct(private readonly ?User $user)
    {
    }

    /**
     * Returns the admin user.
     *
     * @return User|null
     */
    public function getUser(): ?User
    {
        return $this->user;
    }
}
