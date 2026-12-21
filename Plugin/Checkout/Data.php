<?php
/**
 * Data
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);

namespace Magepow\OnestepCheckout\Plugin\Checkout;

use Magento\Checkout\Model\Session;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magepow\OnestepCheckout\Helper\Data as OscData;

/**
 * Class Data
 * @package Magepow\OnestepCheckout\Plugin\Checkout
 * @SuppressWarnings("PHPMD.CookieAndSessionMisuse")
 */
class Data
{
    /**
     * @var OscData
     */
    private $helper;

    /**
     * @var Session
     */
    private $checkoutSession;

    /**
     * Data constructor.
     *
     * @param OscData $helper
     * @param Session $checkoutSession
     */
    public function __construct(OscData $helper, Session $checkoutSession)
    {
        $this->helper = $helper;
        $this->checkoutSession = $checkoutSession;
    }

    /**
     * @param \Magento\Checkout\Helper\Data $subject
     * @param mixed $result
     * @return bool
     * @throws LocalizedException
     * @throws NoSuchEntityException
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function afterIsAllowedGuestCheckout(\Magento\Checkout\Helper\Data $subject, $result)
    {
        $quote = $this->checkoutSession->getQuote();
        if (!$this->helper->isEnabled()) {
            return $result;
        }

        return (bool)$this->helper->getAllowGuestCheckout($quote);
    }
}
