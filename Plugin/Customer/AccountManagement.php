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
     * AccountManagement constructor.
     * @param Session $checkoutSession
     */
    public function __construct(Session $checkoutSession)
    {
        $this->checkoutSession = $checkoutSession;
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
        if (!empty($data['register']) && !empty($data['password'])) {
            return [$customer, $data['password'], $redirectUrl];
        }

        return null;
    }
}
