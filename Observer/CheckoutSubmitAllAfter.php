<?php
/**
 * CheckoutSubmitAllAfter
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
use Magento\Sales\Api\Data\OrderStatusHistoryInterfaceFactory;
use Magento\Sales\Api\OrderStatusHistoryRepositoryInterface;

/**
 * Add the checkout order comment after order placement.
 *
 * @SuppressWarnings("PHPMD.CookieAndSessionMisuse")
 */
class CheckoutSubmitAllAfter implements ObserverInterface
{
    /**
     * @var Session
     */
    protected $checkoutSession;

    /**
     * @var OrderStatusHistoryInterfaceFactory
     */
    protected $historyFactory;

    /**
     * @var OrderStatusHistoryRepositoryInterface
     */
    protected $historyRepository;

    /**
     * @param Session $checkoutSession
     * @param OrderStatusHistoryInterfaceFactory $historyFactory
     * @param OrderStatusHistoryRepositoryInterface $historyRepository
     */
    public function __construct(
        Session $checkoutSession,
        OrderStatusHistoryInterfaceFactory $historyFactory,
        OrderStatusHistoryRepositoryInterface $historyRepository
    ) {
        $this->checkoutSession = $checkoutSession;
        $this->historyFactory = $historyFactory;
        $this->historyRepository = $historyRepository;
    }

    /**
     * @param Observer $observer
     * @return void
     * @throws \Exception
     */
    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getOrder();
        if (!$order || !$order->getEntityId()) {
            return;
        }

        $data = $this->checkoutSession->getOnestepCheckoutData();
        $comment = '';
        if (is_array($data) && !empty($data['order_comment'])) {
            $comment = trim((string)$data['order_comment']);
        }

        if ($comment !== '') {
            $history = $this->historyFactory->create();
            $history->setComment($comment);
            $history->setParentId($order->getEntityId());
            $history->setIsVisibleOnFront(1);
            $history->setIsCustomerNotified(0);
            $history->setEntityName('order');
            $history->setStatus($order->getStatus());
            $this->historyRepository->save($history);
        }

        $this->checkoutSession->unsOnestepCheckoutData();
    }
}
