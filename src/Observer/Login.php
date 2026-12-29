<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Observer;

use FeWeDev\Base\Variables;
use Infrangible\AccessLog\Model\Log;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\User\Model\User;
use Throwable;

/**
 * Records the logins to the admin, successful and failed ones.
 */
class Login implements ObserverInterface
{
    /**
     * @param Log $log
     * @param Variables $variables
     */
    public function __construct(protected Log $log, protected Variables $variables)
    {
    }

    /**
     * Records the login.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $user = $observer->getData('user');

        if ($user instanceof User) {
            $this->log->addLogin(
                $this->variables->stringValueOrDefault($user->getData('username')),
                $this->variables->intValue($user->getId())
            );

            return;
        }

        $userName = $observer->getData('user_name');
        $exception = $observer->getData('exception');

        $this->log->addLogin(
            is_string($userName) ? $userName : '',
            null,
            $exception instanceof Throwable ? $exception->getMessage() : ''
        );
    }
}
