<?php
/**
 * AccountManagement
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Plugin\Customer;

use Magento\Checkout\Model\Session;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\AccountManagement as AM;
use Magepow\OnestepCheckout\Model\SessionPassword;

/**
 * Pass the checkout registration password to account creation.
 *
 * @SuppressWarnings("PHPMD.CookieAndSessionMisuse")
 */
class AccountManagement
{
    /**
     * @var Session
     */
    protected $checkoutSession;

    /**
     * @var SessionPassword
     */
    protected $sessionPassword;

    /**
     * AccountManagement constructor.
     * @param Session $checkoutSession
     * @param SessionPassword $sessionPassword
     */
    public function __construct(
        Session $checkoutSession,
        SessionPassword $sessionPassword
    ) {
        $this->checkoutSession = $checkoutSession;
        $this->sessionPassword = $sessionPassword;
    }

    /**
     * @param AM $subject
     * @param mixed $password
     * @param mixed $redirectUrl
     * @return mixed
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function beforeCreateAccount(AM $subject, CustomerInterface $customer, $password = null, $redirectUrl = '')
    {
        $data = $this->checkoutSession->getData();
        if (!is_array($data)) {
            $data = [];
        }
        $oscData = $this->checkoutSession->getOnestepCheckoutData();
        if (is_array($oscData)) {
            $data = array_merge($data, $oscData);
        }
        $password = $this->sessionPassword->getPassword();
        if (!empty($data['register']) && $password !== '') {
            return [$customer, $password, $redirectUrl];
        }

        return null;
    }
}
