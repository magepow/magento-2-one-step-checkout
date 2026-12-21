<?php
/**
 * QuoteSubmitBefore
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Observer;

use Magento\Checkout\Model\Session;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Copy one step checkout fields to the order before submission.
 *
 * @SuppressWarnings("PHPMD.CookieAndSessionMisuse")
 */
class QuoteSubmitBefore implements ObserverInterface
{
    /**
     * @var Session
     */
    protected $checkoutSession;

    /**
     * @param Session $checkoutSession
     * @codeCoverageIgnore
     */
    public function __construct(Session $checkoutSession)
    {
        $this->checkoutSession = $checkoutSession;
    }

    /**
     * Copy one step checkout fields from the session to the order.
     *
     * @param Observer $observer
     * @return void
     * @SuppressWarnings("PHPMD.CyclomaticComplexity")
     */
    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getOrder();
        $quote = $observer->getEvent()->getQuote();
        if (!$order || !$quote) {
            return;
        }

        $oscData = $this->checkoutSession->getOnestepCheckoutData();
        if (!is_array($oscData)) {
            $oscData = [];
        }
        if (isset($oscData['deliveryComment'])) {
            $order->setData('onestepcheckout_order_comment', (string)$oscData['deliveryComment']);
        }

        if (isset($oscData['deliveryTime'])) {
            $order->setData('onestepcheckout_delivery_time', (string)$oscData['deliveryTime']);
        }
    }
}
