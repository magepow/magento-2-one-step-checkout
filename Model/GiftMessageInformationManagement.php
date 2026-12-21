<?php
/**
 * GiftMessageInformationManagement
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);

namespace Magepow\OnestepCheckout\Model;

use Magento\Framework\Exception\InputException;
use Magento\GiftMessage\Api\CartRepositoryInterface;
use Magento\GiftMessage\Api\ItemRepositoryInterface;
use Magento\GiftMessage\Model\MessageFactory;
use Magepow\OnestepCheckout\Api\GiftMessageInformationManagementInterface;
use Magepow\OnestepCheckout\Model\Gift\Messages;

class GiftMessageInformationManagement implements GiftMessageInformationManagementInterface
{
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
     * @param CartRepositoryInterface $cartRepository
     * @param ItemRepositoryInterface $itemRepository
     * @param MessageFactory $messageFactory
     */
    public function __construct(
        CartRepositoryInterface $cartRepository,
        ItemRepositoryInterface $itemRepository,
        MessageFactory $messageFactory
    ) {
        $this->cartRepository = $cartRepository;
        $this->itemRepository = $itemRepository;
        $this->messageFactory = $messageFactory;
    }

    /**
     * {@inheritDoc}
     */
    public function update($cartId, $giftMessage)
    {
        $giftMessage = $this->validateGiftMessageData($giftMessage);

        foreach ($giftMessage as $messageData) {
            if (!is_array($messageData) || !array_key_exists('item_id', $messageData)) {
                throw new InputException(__('Gift message item ID is required.'));
            }

            /** @var \Magento\GiftMessage\Model\Message $message */
            $message = $this->messageFactory->create();
            $message->setSender(isset($messageData['sender']) ? (string)$messageData['sender'] : '');
            $message->setRecipient(isset($messageData['recipient']) ? (string)$messageData['recipient'] : '');
            $message->setMessage(isset($messageData['message']) ? (string)$messageData['message'] : '');

            $itemId = (int)$messageData['item_id'];
            if ($itemId === Messages::QUOTE_MESSAGE_INDEX) {
                $this->cartRepository->save($cartId, $message);
            } else {
                $this->itemRepository->save($cartId, $message, $itemId);
            }
        }

        return true;
    }

    /**
     * Ensure gift message payload is an array before persisting it.
     *
     * @param mixed $giftMessage
     * @return array
     * @throws InputException
     */
    private function validateGiftMessageData($giftMessage)
    {
        if (!is_array($giftMessage)) {
            throw new InputException(__('Gift message data must be an array.'));
        }

        return $giftMessage;
    }
}
