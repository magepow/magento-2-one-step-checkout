<?php
/**
 * CheckoutManagement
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
use Magento\Checkout\Api\ShippingInformationManagementInterface;
use Magento\Checkout\Model\Session;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Framework\UrlInterface;
use Magento\GiftMessage\Model\GiftMessageManager;
use Magento\GiftMessage\Model\MessageFactory;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\CartTotalRepositoryInterface;
use Magento\Quote\Api\Data\AddressInterface;
use Magento\Quote\Api\PaymentMethodManagementInterface;
use Magento\Quote\Api\ShippingMethodManagementInterface;
use Magento\Quote\Model\Cart\ShippingMethodConverter;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\TotalsCollector;
use Magepow\OnestepCheckout\Helper\Data;

/**
 * One step checkout service implementation.
 *
 * @SuppressWarnings("PHPMD.TooManyFields")
 * @SuppressWarnings("PHPMD.CouplingBetweenObjects")
 * @SuppressWarnings("PHPMD.CookieAndSessionMisuse")
 */
class CheckoutManagement implements \Magepow\OnestepCheckout\Api\CheckoutManagementInterface
{
    /**
     * @var CartRepositoryInterface
     */
    protected $cartRepository;

    /**
     * @var ShippingMethodManagementInterface
     */
    protected $shippingMethodManagement;

    /**
     * @var PaymentMethodManagementInterface
     */
    protected $paymentMethodManagement;

    /**
     * @var CartTotalRepositoryInterface
     */
    protected $cartTotalsRepository;

    /**
     * @var UrlInterface
     */
    protected $urlBuilder;

    /**
     * @var Session
     */
    protected $checkoutSession;

    /**
     * @var ShippingInformationManagementInterface
     */
    protected $shippingInformationManagement;

    /**
     * @var Data
     */
    protected $dataHelper;

    /**
     * @var DetailsFactory
     */
    protected $detailsFactory;

    /**
     * @var MessageFactory
     */
    protected $giftMessageFactory;

    /**
     * @var GiftMessageManager
     */
    protected $giftMessageManagement;

    /**
     * @var CustomerSession
     */
    protected $customerSession;

    /**
     * @var TotalsCollector
     */
    protected $totalsCollector;

    /**
     * @var AddressInterface
     */
    protected $addressInterface;

    /**
     * @var ShippingMethodConverter
     */
    protected $shippingMethodConverter;

    /**
     * @var SerializerInterface
     */
    protected $serializer;

    /**
     * @var SessionPassword
     */
    protected $sessionPassword;

    /**
     * @var CustomerAttributeFilter
     */
    protected $customerAttributeFilter;

    /**
     * @param CartRepositoryInterface $cartRepository
     * @param DetailsFactory $detailsFactory
     * @param ShippingMethodManagementInterface $shippingMethodManagement
     * @param PaymentMethodManagementInterface $paymentMethodManagement
     * @param CartTotalRepositoryInterface $cartTotalsRepository
     * @param UrlInterface $urlBuilder
     * @param Session $checkoutSession
     * @param ShippingInformationManagementInterface $shippingInformationManagement
     * @param Data $dataHelper
     * @param MessageFactory $giftMessageFactory
     * @param GiftMessageManager $giftMessageManager
     * @param CustomerSession $customerSession
     * @param TotalsCollector $totalsCollector
     * @param AddressInterface $addressInterface
     * @param ShippingMethodConverter $shippingMethodConverter
     * @param SerializerInterface $serializer
     * @param SessionPassword $sessionPassword
     * @param CustomerAttributeFilter $customerAttributeFilter
     * @SuppressWarnings("PHPMD.ExcessiveParameterList")
     */
    public function __construct(
        CartRepositoryInterface $cartRepository,
        DetailsFactory $detailsFactory,
        ShippingMethodManagementInterface $shippingMethodManagement,
        PaymentMethodManagementInterface $paymentMethodManagement,
        CartTotalRepositoryInterface $cartTotalsRepository,
        UrlInterface $urlBuilder,
        Session $checkoutSession,
        ShippingInformationManagementInterface $shippingInformationManagement,
        Data $dataHelper,
        MessageFactory $giftMessageFactory,
        GiftMessageManager $giftMessageManager,
        CustomerSession $customerSession,
        TotalsCollector $totalsCollector,
        AddressInterface $addressInterface,
        ShippingMethodConverter $shippingMethodConverter,
        SerializerInterface $serializer,
        SessionPassword $sessionPassword,
        CustomerAttributeFilter $customerAttributeFilter
    ) {
        $this->cartRepository = $cartRepository;
        $this->detailsFactory = $detailsFactory;
        $this->shippingMethodManagement = $shippingMethodManagement;
        $this->paymentMethodManagement = $paymentMethodManagement;
        $this->cartTotalsRepository = $cartTotalsRepository;
        $this->urlBuilder = $urlBuilder;
        $this->checkoutSession = $checkoutSession;
        $this->shippingInformationManagement = $shippingInformationManagement;
        $this->dataHelper = $dataHelper;
        $this->giftMessageFactory = $giftMessageFactory;
        $this->giftMessageManagement = $giftMessageManager;
        $this->customerSession = $customerSession;
        $this->totalsCollector = $totalsCollector;
        $this->addressInterface = $addressInterface;
        $this->shippingMethodConverter = $shippingMethodConverter;
        $this->serializer = $serializer;
        $this->sessionPassword = $sessionPassword;
        $this->customerAttributeFilter = $customerAttributeFilter;
    }

    /**
     * {@inheritDoc}
     */
    public function updateItemQty($cartId, $itemId, $itemQty)
    {
        $itemQty = $this->validateItemQty($itemQty);
        if ($itemQty == 0) {
            return $this->removeItemById($cartId, $itemId);
        }

        /** @var Quote $quote */
        $quote = $this->cartRepository->getActive($cartId);
        $quoteItem = $quote->getItemById($itemId);
        if (!$quoteItem) {
            throw new NoSuchEntityException(
                __('Cart %1 doesn\'t contain item  %2', $cartId, $itemId)
            );
        }

        try {
            $quoteItem->setQty($itemQty);
            $this->cartRepository->save($quote);
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('Could not update item from quote'), $e);
        }

        return $this->getResponseData($quote);
    }

    /**
     * Validate and normalize the requested quote item quantity.
     *
     * @param mixed $itemQty
     * @return float
     * @throws InputException
     */
    private function validateItemQty($itemQty)
    {
        if (!is_numeric($itemQty) || $itemQty < 0) {
            throw new InputException(__('The quantity must be a non-negative number.'));
        }

        return (float)$itemQty;
    }

    /**
     * {@inheritDoc}
     */
    public function removeItemById($cartId, $itemId)
    {
        /** @var Quote $quote */
        $quote = $this->cartRepository->getActive($cartId);
        $quoteItem = $quote->getItemById($itemId);
        if (!$quoteItem) {
            throw new NoSuchEntityException(
                __('Cart %1 doesn\'t contain item  %2', $cartId, $itemId)
            );
        }
        try {
            $quote->removeItem($itemId);
            $this->cartRepository->save($quote);
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('Could not remove item from quote'), $e);
        }

        return $this->getResponseData($quote);
    }

    /**
     * {@inheritDoc}
     */
    public function getPaymentTotalInformation($cartId)
    {
        /** @var Quote $quote */
        $quote = $this->cartRepository->getActive($cartId);

        return $this->getResponseData($quote);
    }

    /**
     * {@inheritDoc}
     */
    public function updateGiftWrap($cartId, $isUseGiftWrap)
    {
        /** @var Quote $quote */
        $quote = $this->cartRepository->getActive($cartId);
        $shippingAddress = $quote->getShippingAddress();
        $shippingAddress->setUsedGiftWrap((bool)$isUseGiftWrap);

        try {
            $this->cartRepository->save($quote);
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('Could not add gift wrap for this quote'), $e);
        }

        return $this->getResponseData($quote);
    }

    /**
     * Response data to update onestepcheckout block
     *
     * @param Quote $quote
     * @return \Magepow\OnestepCheckout\Api\Data\DetailsInterface
     * @throws NoSuchEntityException
     */
    public function getResponseData(Quote $quote)
    {
        /** @var \Magepow\OnestepCheckout\Api\Data\DetailsInterface $details */
        $details = $this->detailsFactory->create();

        if (!$quote->hasItems() || $quote->getHasError() || !$quote->validateMinimumAmount()) {
            $details->setRedirectUrl($this->urlBuilder->getUrl('checkout/cart'));
        } else {
            if (!$quote->isVirtual() && $quote->getShippingAddress()->getCountryId()) {
                $details->setShippingMethods($this->getShippingMethods($quote));
            }
            $details->setPaymentMethods($this->paymentMethodManagement->getList($quote->getId()));
            $details->setTotals($this->cartTotalsRepository->get($quote->getId()));
        }

        return $details;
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
        try {
            $rawInformation = (array)$additionInformation;
            $additionInformation = $this->sanitizeInformation($rawInformation);
            $additionInformation['customerAttributes'] = $this->customerAttributeFilter->filter(
                $this->sanitizeNestedArray((array)$customerAttributes)
            );
            $this->updateSessionPassword($rawInformation, $additionInformation);

            $this->persistCheckoutInformation($additionInformation);
            $this->addGiftMessage($cartId, $additionInformation);

            $shippingAddress = $this->getShippingAddress($addressInformation);
            if ($shippingAddress instanceof AddressInterface) {
                if ($this->customerSession->isLoggedIn()
                    && isset($additionInformation['billing-same-shipping'])
                    && !$additionInformation['billing-same-shipping']
                ) {
                    $shippingAddress->setSaveInAddressBook(0);
                }
                $this->shippingInformationManagement->saveAddressInformation($cartId, $addressInformation);
            }
        } catch (InputException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new InputException(
                __('Unable to save order information. Please check input data.'),
                $e
            );
        }

        return true;
    }

    /**
     * Resolve the shipping address from shipping information implementations.
     *
     * @param ShippingInformationInterface $addressInformation
     * @return mixed
     */
    private function getShippingAddress(ShippingInformationInterface $addressInformation)
    {
        if ($addressInformation instanceof \Magento\Checkout\Model\ShippingInformation) {
            return $addressInformation->getData(ShippingInformationInterface::SHIPPING_ADDRESS);
        }

        return $addressInformation->getShippingAddress();
    }

    /**
     * Persist sanitized checkout information without replacing the whole session payload.
     *
     * @param array $additionInformation
     * @return void
     */
    private function persistCheckoutInformation(array $additionInformation)
    {
        foreach ($additionInformation as $key => $value) {
            $this->checkoutSession->setData($key, $value);
        }
        $existing = $this->checkoutSession->getOnestepCheckoutData();
        if (!is_array($existing)) {
            $existing = [];
        }
        $this->checkoutSession->setOnestepCheckoutData(array_merge($existing, $additionInformation));
    }

    /**
     * @param array $information
     * @return array
     */
    private function sanitizeInformation(array $information)
    {
        $allowed = [
            'order_comment',
            'deliveryComment',
            'deliveryTime',
            'houseSecurityCode',
            'is_subscribed',
            'register',
            'same_as_shipping',
            'billing-same-shipping',
            'giftMessage',
        ];
        $result = [];
        foreach ($allowed as $key) {
            if (!array_key_exists($key, $information)) {
                continue;
            }
            $value = $information[$key];
            if (is_array($value)) {
                $result[$key] = $this->sanitizeNestedArray($value);
            } elseif (is_scalar($value)) {
                $result[$key] = trim(strip_tags((string)$value));
            }
        }

        return $result;
    }

    /**
     * Store or clear the registration password outside of the persisted checkout data.
     *
     * @param array $rawInformation
     * @param array $sanitizedInformation
     * @return void
     */
    private function updateSessionPassword(array $rawInformation, array $sanitizedInformation)
    {
        $register = !empty($sanitizedInformation['register']);
        $passwordProvided = array_key_exists('password', $rawInformation);
        $password = $passwordProvided && is_scalar($rawInformation['password'])
            ? (string)$rawInformation['password']
            : '';

        if ($register && $password !== '') {
            $this->sessionPassword->setPassword($password);
        } elseif ($passwordProvided || (array_key_exists('register', $rawInformation) && !$register)) {
            $this->sessionPassword->clear();
        }
    }

    /**
     * @param array $values
     * @return array
     */
    private function sanitizeNestedArray(array $values)
    {
        $result = [];
        foreach ($values as $key => $value) {
            $key = is_string($key) ? preg_replace('/[^a-zA-Z0-9_\-]/', '', $key) : $key;
            if ($key === '' || $key === null) {
                continue;
            }
            if (is_array($value)) {
                $result[$key] = $this->sanitizeNestedArray($value);
            } elseif (is_scalar($value)) {
                $result[$key] = trim(strip_tags((string)$value));
            }
        }

        return $result;
    }

    /**
     * @param Quote $quote
     * @return array
     */
    public function getShippingMethods(Quote $quote)
    {
        $result = [];
        $shippingAddress = $quote->getShippingAddress();
        if ($this->addressInterface instanceof \Magento\Framework\DataObject) {
            $shippingAddress->addData($this->addressInterface->getData());
        }
        $shippingAddress->setCollectShippingRates(true);
        $this->totalsCollector->collectAddressTotals($quote, $shippingAddress);
        $shippingRates = $shippingAddress->getGroupedAllShippingRates();
        foreach ($shippingRates as $carrierRates) {
            foreach ($carrierRates as $rate) {
                $result[] = $this->shippingMethodConverter->modelToDataObject($rate, $quote->getQuoteCurrencyCode());
            }
        }

        return $result;
    }

    /**
     * @param int $cartId
     * @param array $additionInformation
     * @return void
     * @throws CouldNotSaveException
     * @throws InputException
     * @throws NoSuchEntityException
     */
    public function addGiftMessage($cartId, $additionInformation)
    {
        if ($this->dataHelper->isDisabledGiftMessage() || empty($additionInformation['giftMessage'])) {
            return;
        }

        /** @var Quote $quote */
        $quote = $this->cartRepository->getActive($cartId);
        $rawMessage = $additionInformation['giftMessage'];
        if (is_string($rawMessage)) {
            try {
                $giftMessageData = $this->serializer->unserialize($rawMessage);
            } catch (\InvalidArgumentException $e) {
                throw new InputException(__('Invalid gift message data.'), $e);
            }
        } else {
            $giftMessageData = $rawMessage;
        }
        if (!is_array($giftMessageData)) {
            return;
        }

        $giftMessage = $this->giftMessageFactory->create();
        $giftMessage->setSender($this->sanitizeGiftMessageValue($giftMessageData, 'sender'));
        $giftMessage->setRecipient($this->sanitizeGiftMessageValue($giftMessageData, 'recipient'));
        $giftMessage->setMessage($this->sanitizeGiftMessageValue($giftMessageData, 'message'));
        $this->giftMessageManagement->setMessage($quote, 'quote', $giftMessage);
    }

    /**
     * Extract and sanitize a scalar gift message field.
     *
     * @param array $giftMessageData
     * @param string $key
     * @return string
     */
    private function sanitizeGiftMessageValue(array $giftMessageData, $key)
    {
        if (!isset($giftMessageData[$key]) || !is_scalar($giftMessageData[$key])) {
            return '';
        }

        return trim(strip_tags((string)$giftMessageData[$key]));
    }
}
