<?php
/**
 * UserContext
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Plugin\Authorization;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Checkout\Model\Session;
use Magepow\OnestepCheckout\Helper\Data;

/**
 * Customer user context plugin for one step checkout registration.
 *
 * @SuppressWarnings("PHPMD.CookieAndSessionMisuse")
 */
class UserContext
{
    /**
     * @var Data
     */
    protected $dataHelper;

    /**
     * @var Session
     */
    protected $checkoutSession;

    /**
     * UserContext constructor.
     *
     * @param Data $dataHelper
     * @param Session $checkoutSession
     */
    public function __construct(
        Data $dataHelper,
        Session $checkoutSession
    ) {
        $this->dataHelper = $dataHelper;
        $this->checkoutSession = $checkoutSession;
    }

    /**
     * @param UserContextInterface $userContext
     * @param mixed $result
     * @return int
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function afterGetUserType(UserContextInterface $userContext, $result)
    {
        if ($this->getRegisteredCustomerId() > 0) {
            return UserContextInterface::USER_TYPE_CUSTOMER;
        }

        return $result;
    }

    /**
     * @param UserContextInterface $userContext
     * @param mixed $result
     * @return int
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function afterGetUserId(UserContextInterface $userContext, $result)
    {
        $customerId = $this->getRegisteredCustomerId();
        if ($customerId > 0) {
            return $customerId;
        }

        return $result;
    }

    /**
     * Return the newly registered customer ID for the current checkout quote.
     *
     * @return int
     */
    private function getRegisteredCustomerId()
    {
        if (!$this->dataHelper->isFlagMethodRegister()) {
            return 0;
        }

        return (int)$this->checkoutSession->getQuote()->getCustomerId();
    }
}
