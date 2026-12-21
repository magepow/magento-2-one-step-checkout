<?php
/**
 * Messages
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);

namespace Magepow\OnestepCheckout\Model\Gift;

use Magento\Checkout\Model\Session;
use Magento\Framework\DataObjectFactory;
use Magento\GiftMessage\Api\CartRepositoryInterface;
use Magento\GiftMessage\Api\ItemRepositoryInterface;
use Magento\GiftMessage\Helper\Message as MessageHelper;
use Magento\GiftMessage\Model\MessageFactory;
use Magento\GiftMessage\Model\ResourceModel\Message\CollectionFactory;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Gift message provider for one step checkout.
 *
 * @SuppressWarnings("PHPMD.CookieAndSessionMisuse")
 */
class Messages
{
    const QUOTE_MESSAGE_INDEX = 0;

    /**
     * @var Session
     */
    protected $checkoutSession;

    /**
     * @var MessageHelper
     */
    protected $messageHelper;

    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * @var CollectionFactory
     */
    protected $collectionFactory;

    /**
     * @var CartRepositoryInterface
     */
    protected $cartRepository;

    /**
     * @var ItemRepositoryInterface
     */
    protected $itemRepository;

    /**
     * @var MessageFactory
     */
    protected $messageFactory;

    /**
     * @var DataObjectFactory
     */
    protected $dataObjectFactory;

    /**
     * @param Session $checkoutSession
     * @param MessageHelper $messageHelper
     * @param StoreManagerInterface $storeManager
     * @param CollectionFactory $collectionFactory
     * @param CartRepositoryInterface $cartRepository
     * @param ItemRepositoryInterface $itemRepository
     * @param MessageFactory $messageFactory
     * @param DataObjectFactory $dataObjectFactory
     * @SuppressWarnings("PHPMD.ExcessiveParameterList")
     */
    public function __construct(
        Session $checkoutSession,
        MessageHelper $messageHelper,
        StoreManagerInterface $storeManager,
        CollectionFactory $collectionFactory,
        CartRepositoryInterface $cartRepository,
        ItemRepositoryInterface $itemRepository,
        MessageFactory $messageFactory,
        DataObjectFactory $dataObjectFactory
    ) {
        $this->checkoutSession = $checkoutSession;
        $this->messageHelper = $messageHelper;
        $this->storeManager = $storeManager;
        $this->collectionFactory = $collectionFactory;
        $this->cartRepository = $cartRepository;
        $this->itemRepository = $itemRepository;
        $this->messageFactory = $messageFactory;
        $this->dataObjectFactory = $dataObjectFactory;
    }

    /**
     * Retrieve gift messages for quote items and the whole order.
     *
     * @return array|false
     */
    public function getGiftMessages()
    {
        $quote = $this->checkoutSession->getQuote();
        if ($quote->isVirtual() || 0 == $quote->getItemsCount()) {
            return false;
        }

        $messages = [];
        $storeId = (int)$this->storeManager->getStore()->getId();
        if ($this->messageHelper->isMessagesAllowed('quote', $quote, $storeId)) {
            $messages[self::QUOTE_MESSAGE_INDEX] = $quote->getGiftMessageId();
        }

        foreach ($quote->getAllVisibleItems() as $item) {
            if ($item->getIsVirtual()) {
                continue;
            }
            if (!$this->messageHelper->isMessagesAllowed('order_item', $quote, $storeId)) {
                continue;
            }
            $messages[$item->getId()] = $item->getGiftMessageId();
        }

        $messageIds = array_values(array_filter($messages));
        /** @var \Magento\GiftMessage\Model\ResourceModel\Message\Collection $messageCollection */
        $messageCollection = $this->collectionFactory->create();
        if (!empty($messageIds)) {
            $messageCollection->addFieldToFilter('gift_message_id', ['in' => $messageIds]);
        }

        foreach ($messages as $index => $id) {
            $message = null;
            if ($id) {
                $message = $messageCollection->getItemById($id);
            }
            if (!$message) {
                $message = $this->dataObjectFactory->create(['data' => ['gift_message_id' => $id]]);
            }

            if ($index != self::QUOTE_MESSAGE_INDEX) {
                $quoteItem = $quote->getItemById($index);
                $for = $quoteItem ? $quoteItem->getName() : __('Item');
            } else {
                $for = __('Whole Order');
            }

            $message->setData('title', __('Gift Message for %1 (optional)', $for));
            $messages[$index] = $message;
        }

        return $messages;
    }

    /**
     * Remove all gift messages from the current quote and its items.
     *
     * @return void
     */
    public function clearGiftMessages()
    {
        $quote = $this->checkoutSession->getQuote();

        if ($quote->getGiftMessageId()) {
            $this->cartRepository->save($quote->getId(), $this->messageFactory->create());
        }

        foreach ($quote->getAllVisibleItems() as $item) {
            if ($item->getGiftMessageId()) {
                $this->itemRepository->save(
                    $quote->getId(),
                    $this->messageFactory->create(),
                    $item->getId()
                );
            }
        }
    }
}
