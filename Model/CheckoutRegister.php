<?php
/**
 * CheckoutRegister
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Model;

use Magento\Checkout\Model\Session;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Api\AbstractSimpleObject;
use Magento\Framework\Api\DataObjectHelper;
use Magento\Framework\DataObject\Copy;
use Magento\Quote\Model\CustomerManagement;
use Magento\Quote\Model\Quote;
use Magepow\OnestepCheckout\Helper\Data;


/**
 * Prepare customer registration data during one step checkout.
 *
 * @SuppressWarnings("PHPMD.CookieAndSessionMisuse")
 */
class CheckoutRegister
{
    /**
     * @var Session
     */
    protected $checkoutSession;

    /**
     * @type Copy
     */
    protected $_objectCopyService;

    /**
     * @type DataObjectHelper
     */
    protected $dataObjectHelper;

    /**
     * @type AccountManagementInterface
     */
    protected $accountManagement;

    /**
     * @var CustomerManagement
     */
    protected $customerManagement;

    /**
     * @var bool
     */
    protected $_isCheckedRegister = false;

    /**
     * @var Data
     */
    protected $dataHelper;

    /**
     * @var SessionPassword
     */
    protected $sessionPassword;

    /**
     * @var CustomerAttributeFilter
     */
    protected $customerAttributeFilter;

    /**
     * CheckoutRegister constructor.
     *
     * @param Session $checkoutSession
     * @param Copy $objectCopyService
     * @param DataObjectHelper $dataObjectHelper
     * @param AccountManagementInterface $accountManagement
     * @param CustomerManagement $customerManagement
     * @param Data $dataHelper
     * @param SessionPassword $sessionPassword
     * @param CustomerAttributeFilter $customerAttributeFilter
     */
    public function __construct(
        Session $checkoutSession,
        Copy $objectCopyService,
        DataObjectHelper $dataObjectHelper,
        AccountManagementInterface $accountManagement,
        CustomerManagement $customerManagement,
        Data $dataHelper,
        SessionPassword $sessionPassword,
        CustomerAttributeFilter $customerAttributeFilter
    ) {
        $this->checkoutSession    = $checkoutSession;
        $this->_objectCopyService = $objectCopyService;
        $this->dataObjectHelper   = $dataObjectHelper;
        $this->accountManagement  = $accountManagement;
        $this->customerManagement = $customerManagement;
        $this->dataHelper         = $dataHelper;
        $this->sessionPassword    = $sessionPassword;
        $this->customerAttributeFilter = $customerAttributeFilter;
    }

    /**
     * @return $this
     */
    public function checkRegisterNewCustomer()
    {
        if ($this->isCheckedRegister()) {
            return $this;
        }

        $this->setIsCheckedRegister(true);

        /** @type \Magento\Quote\Model\Quote $quote */
        $quote = $this->checkoutSession->getQuote();

        /** Validate address */
        $this->validateAddressBeforeSubmit($quote);

        /** One step check out additional data */
        $data = $this->checkoutSession->getData();
        if (!is_array($data)) {
            $data = [];
        }
        $oscData = $this->checkoutSession->getOnestepCheckoutData();
        if (is_array($oscData)) {
            $data = array_merge($data, $oscData);
        }

        /** Create account when checkout */
        $password = $this->sessionPassword->getPassword();
        if (!empty($data['register']) && $password !== '') {
            $quote->setCheckoutMethod(\Magento\Checkout\Model\Type\Onepage::METHOD_REGISTER)
                ->setCustomerIsGuest(false)
                ->setCustomerGroupId(null)
                ->setPasswordHash($this->accountManagement->getPasswordHash($password));

            $this->_prepareNewCustomerQuote($quote, $data);
        }

        return $this;
    }

    /**
     * Prepare quote for customer registration and customer order submit
     *
     * @param Quote $quote
     * @param array $data
     * @return void
     * @SuppressWarnings("PHPMD.CyclomaticComplexity")
     * @SuppressWarnings("PHPMD.NPathComplexity")
     */
    protected function _prepareNewCustomerQuote(Quote $quote, $data)
    {
        $billing  = $quote->getBillingAddress();
        $shipping = $quote->isVirtual() ? null : $quote->getShippingAddress();

        $customer  = $quote->getCustomer();
        if (!$customer instanceof CustomerInterface) {
            return;
        }
        $customerAttributes = [];
        if (!empty($data['customerAttributes']) && is_array($data['customerAttributes'])) {
            $customerAttributes = $this->customerAttributeFilter->filter($data['customerAttributes']);
            // Keep the billing email supplied by the checkout quote.
            unset($customerAttributes['email']);
        }
        $dataArray = $this->customerAttributeFilter->filter($billing->getData());
        $dataArray = array_merge($dataArray, $customerAttributes);
        $this->dataObjectHelper->populateWithArray(
            $customer,
            $dataArray,
            CustomerInterface::class
        );

        $quote->setCustomer($customer);

        /** Create customer */
        $this->customerManagement->populateCustomerInfo($quote);

        $this->dataHelper->setFlagMethodRegister(true);

        /** Init customer address */
        $customerBillingData = $billing->exportCustomerAddress();
        $customerBillingData->setIsDefaultBilling(true);
        if ($customerBillingData instanceof AbstractSimpleObject) {
            $customerBillingData->setData('should_ignore_validation', true);
        }

        if ($shipping) {
            if (!empty($data['same_as_shipping'])) {
                $shipping->setCustomerAddressData($customerBillingData);
                $customerBillingData->setIsDefaultShipping(true);
            } else {
                $customerShippingData = $shipping->exportCustomerAddress();
                $customerShippingData->setIsDefaultShipping(true);
                if ($customerShippingData instanceof AbstractSimpleObject) {
                    $customerShippingData->setData('should_ignore_validation', true);
                }
                $shipping->setCustomerAddressData($customerShippingData);
                // Add shipping address to quote since customer Data Object does not hold address information
                $quote->addCustomerAddress($customerShippingData);
            }
        } else {
            $customerBillingData->setIsDefaultShipping(true);
        }
        $billing->setCustomerAddressData($customerBillingData);
        // Add billing address to quote since customer Data Object does not hold address information
        $quote->addCustomerAddress($customerBillingData);

        // If customer is created, set customerId for address to avoid create more address when checkout
        if ($customerId = $quote->getCustomerId()) {
            $quote->getBillingAddress()->setCustomerId($customerId);
            if (!$quote->isVirtual()) {
                $quote->getShippingAddress()->setCustomerId($customerId);
            }
        }
    }

    /**
     * @param \Magento\Quote\Model\Quote $quote
     * @return $this
     */
    public function validateAddressBeforeSubmit(\Magento\Quote\Model\Quote $quote)
    {
        /** Remove address validation */
        if (!$quote->isVirtual()) {
            $quote->getShippingAddress()->setShouldIgnoreValidation(true);
        }
        $quote->getBillingAddress()->setShouldIgnoreValidation(true);
        return $this;
    }

    /**
     * @return bool
     */
    public function isCheckedRegister()
    {
        return $this->_isCheckedRegister;
    }

    /**
     * @param bool $isCheckedRegister
     */
    public function setIsCheckedRegister($isCheckedRegister)
    {
        $this->_isCheckedRegister = $isCheckedRegister;
    }
}
