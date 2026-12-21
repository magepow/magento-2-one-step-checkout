<?php
/**
 * GuestCheckoutManagement
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);

namespace Magepow\OnestepCheckout\Model;

use Magento\Checkout\Api\Data\ShippingInformationInterface;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\QuoteIdMaskFactory;
use Psr\Log\LoggerInterface;

class GuestCheckoutManagement implements \Magepow\OnestepCheckout\Api\GuestCheckoutManagementInterface
{
    /**
     * @var QuoteIdMaskFactory
     */
    protected $quoteIdMaskFactory;

    /**
     * @var \Magepow\OnestepCheckout\Api\CheckoutManagementInterface
     */
    protected $checkoutManagement;

    /**
     * @var CartRepositoryInterface
     */
    protected $cartRepository;

    /**
     * @var AccountManagementInterface
     */
    protected $accountManagement;

    /**
     * @var LoggerInterface
     */
    protected $logger;

    /**
     * @param QuoteIdMaskFactory $quoteIdMaskFactory
     * @param \Magepow\OnestepCheckout\Api\CheckoutManagementInterface $checkoutManagement
     * @param CartRepositoryInterface $cartRepository
     * @param AccountManagementInterface $accountManagement
     * @param LoggerInterface $logger
     */
    public function __construct(
        QuoteIdMaskFactory $quoteIdMaskFactory,
        \Magepow\OnestepCheckout\Api\CheckoutManagementInterface $checkoutManagement,
        CartRepositoryInterface $cartRepository,
        AccountManagementInterface $accountManagement,
        LoggerInterface $logger
    ) {
        $this->quoteIdMaskFactory = $quoteIdMaskFactory;
        $this->checkoutManagement = $checkoutManagement;
        $this->cartRepository = $cartRepository;
        $this->accountManagement = $accountManagement;
        $this->logger = $logger;
    }

    /**
     * {@inheritDoc}
     */
    public function updateItemQty($cartId, $itemId, $itemQty)
    {
        return $this->checkoutManagement->updateItemQty(
            $this->getQuoteIdByMask($cartId),
            $itemId,
            $itemQty
        );
    }

    /**
     * {@inheritDoc}
     */
    public function removeItemById($cartId, $itemId)
    {
        return $this->checkoutManagement->removeItemById($this->getQuoteIdByMask($cartId), $itemId);
    }

    /**
     * {@inheritDoc}
     */
    public function getPaymentTotalInformation($cartId)
    {
        return $this->checkoutManagement->getPaymentTotalInformation($this->getQuoteIdByMask($cartId));
    }

    /**
     * {@inheritDoc}
     */
    public function updateGiftWrap($cartId, $isUseGiftWrap)
    {
        return $this->checkoutManagement->updateGiftWrap(
            $this->getQuoteIdByMask($cartId),
            $isUseGiftWrap
        );
    }

    /**
     * {@inheritDoc}
     */
    public function saveCheckoutInformation(
        $cartId,
        ShippingInformationInterface $addressInformation,
        $customerAttributes = [],
        $additionInformation = []
    ) {
        return $this->checkoutManagement->saveCheckoutInformation(
            $this->getQuoteIdByMask($cartId),
            $addressInformation,
            $customerAttributes,
            $additionInformation
        );
    }

    /**
     * {@inheritDoc}
     */
    public function saveEmailToQuote($cartId, $email)
    {
        /** @var \Magento\Quote\Model\Quote $quote */
        $quote = $this->cartRepository->getActive($this->getQuoteIdByMask($cartId));
        $quote->setCustomerEmail($email);

        try {
            $this->cartRepository->save($quote);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage(), ['exception' => $e]);

            return false;
        }

        return true;
    }

    /**
     * {@inheritDoc}
     */
    public function isEmailAvailable($cartId, $customerEmail, $websiteId = null)
    {
        $this->saveEmailToQuote($cartId, $customerEmail);

        return $this->accountManagement->isEmailAvailable($customerEmail, $websiteId);
    }

    /**
     * Resolve a masked guest cart ID to a quote ID.
     *
     * @param string $cartId
     * @return int
     * @throws NoSuchEntityException
     */
    private function getQuoteIdByMask($cartId)
    {
        /** @var \Magento\Quote\Model\QuoteIdMask $quoteIdMask */
        $quoteIdMask = $this->quoteIdMaskFactory->create();
        $quoteIdMask->getResource()->load($quoteIdMask, $cartId, 'masked_id');
        $quoteId = (int)$quoteIdMask->getQuoteId();
        if ($quoteId <= 0) {
            throw new NoSuchEntityException(__('The cart does not exist.'));
        }

        return $quoteId;
    }
}
