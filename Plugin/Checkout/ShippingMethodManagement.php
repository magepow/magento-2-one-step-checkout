<?php
/**
 * ShippingMethodManagement
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Plugin\Checkout;

use Closure;
use Exception;
use Magento\Customer\Api\Data\AddressInterface as CustomerAddressInterface;
use Magento\Customer\Api\Data\RegionInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\AddressInterface;
use Magento\Quote\Api\Data\EstimateAddressInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\ShippingMethodManagement as QuoteShippingMethodManagement;

/**
 * Preserve checkout estimate address data while saving shipping estimates.
 */
class ShippingMethodManagement
{
    /**
     * Quote repository.
     *
     * @var CartRepositoryInterface
     */
    protected $quoteRepository;

    /**
     * @param CartRepositoryInterface $quoteRepository
     */
    public function __construct(
        CartRepositoryInterface $quoteRepository
    ) {
        $this->quoteRepository = $quoteRepository;
    }

    /**
     * @param QuoteShippingMethodManagement $subject
     * @param Closure $proceed
     * @param int $cartId
     * @param EstimateAddressInterface $address
     * @return mixed
     * @throws NoSuchEntityException
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function aroundEstimateByAddress(
        QuoteShippingMethodManagement $subject,
        Closure $proceed,
        $cartId,
        EstimateAddressInterface $address
    ) {
        $this->saveAddress($cartId, $address);

        return $proceed($cartId, $address);
    }

    /**
     * @param QuoteShippingMethodManagement $subject
     * @param Closure $proceed
     * @param int $cartId
     * @param AddressInterface $address
     * @return mixed
     * @throws NoSuchEntityException
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function aroundEstimateByExtendedAddress(
        QuoteShippingMethodManagement $subject,
        Closure $proceed,
        $cartId,
        AddressInterface $address
    ) {
        $customAttributes = $address->getCustomAttributes();
        if (is_array($customAttributes)) {
            foreach ($customAttributes as $attribute) {
                $value = $attribute->getValue();
                if (is_array($value) && isset($value['value'])) {
                    $attribute->setValue($value['value']);
                }
            }
        }

        $this->saveAddress($cartId, $address);

        return $proceed($cartId, $address);
    }

    /**
     * @param QuoteShippingMethodManagement $subject
     * @param Closure $proceed
     * @param int $cartId
     * @param int $addressId
     * @return mixed
     * @throws LocalizedException
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function aroundEstimateByAddressId(
        QuoteShippingMethodManagement $subject,
        Closure $proceed,
        $cartId,
        $addressId
    ) {
        $quote = $this->quoteRepository->getActive($cartId);
        if (!$quote->getIsVirtual()) {
            foreach ($quote->getCustomer()->getAddresses() as $address) {
                if ((int)$address->getId() === (int)$addressId) {
                    $this->saveAddress($cartId, $address);
                    break;
                }
            }
        }

        return $proceed($cartId, $addressId);
    }

    /**
     * Persist the estimated address on the active quote shipping address.
     *
     * @param int $cartId
     * @param EstimateAddressInterface|AddressInterface|CustomerAddressInterface $address
     * @return $this
     * @throws NoSuchEntityException
     */
    private function saveAddress($cartId, $address)
    {
        /** @var Quote $quote */
        $quote = $this->quoteRepository->getActive($cartId);

        if (!$quote->isVirtual()) {
            $addressData = [
                AddressInterface::KEY_COUNTRY_ID => $address->getCountryId(),
                AddressInterface::KEY_FIRSTNAME => $address->getFirstname(),
                AddressInterface::KEY_LASTNAME => $address->getLastname(),
                AddressInterface::KEY_TELEPHONE => $address->getTelephone(),
                AddressInterface::KEY_COMPANY => $address->getCompany(),
                AddressInterface::KEY_POSTCODE => $address->getPostcode(),
                AddressInterface::KEY_STREET => $address->getStreet(),
                AddressInterface::KEY_CITY => $address->getCity(),
                AddressInterface::CUSTOMER_ADDRESS_ID => $address->getId(),
                AddressInterface::KEY_REGION_ID => $address->getRegionId(),
                AddressInterface::KEY_REGION => $this->checkRegion($address->getRegion()),
            ];

            $shippingAddress = $quote->getShippingAddress();
            try {
                $shippingAddress->addData($addressData)->save();
                $this->quoteRepository->save($quote);
            } catch (Exception $e) {
                // Estimation should still proceed if persisting the draft address fails.
                return $this;
            }
        }

        return $this;
    }

    /**
     * Normalize region data received from quote, estimate or customer address models.
     *
     * @param string|array|RegionInterface|null $region
     * @return string|array
     */
    public function checkRegion($region)
    {
        if ($region instanceof RegionInterface) {
            return (string)$region->getRegion();
        }
        if (is_array($region)) {
            if (count($region) === 1) {
                return (string)reset($region);
            }

            return $region;
        }
        if (is_scalar($region)) {
            return (string)$region;
        }

        return '';
    }
}
