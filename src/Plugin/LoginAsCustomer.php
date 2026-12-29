<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AccessLog\Plugin;

use Infrangible\AccessLog\Model\Log;
use Infrangible\AccessLog\Model\ObjectType;
use Magento\LoginAsCustomerApi\Api\Data\AuthenticationDataInterface;
use Magento\LoginAsCustomerApi\Api\SaveAuthenticationDataInterface;

/**
 * Records the logins as a customer that Magento allowed.
 */
class LoginAsCustomer
{
    /**
     * @param Log $log
     */
    public function __construct(protected Log $log)
    {
    }

    /**
     * Records the login after Magento created its secret.
     *
     * @param SaveAuthenticationDataInterface $subject
     * @param string $result
     * @param AuthenticationDataInterface $authenticationData
     *
     * @return string
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterExecute(
        SaveAuthenticationDataInterface $subject,
        string $result,
        AuthenticationDataInterface $authenticationData
    ): string {
        $this->log->addAccess(
            ObjectType::CUSTOMER,
            [$authenticationData->getCustomerId()],
            Log::ACTION_LOGIN_AS_CUSTOMER
        );

        return $result;
    }
}
