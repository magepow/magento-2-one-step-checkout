<?php
/**
 * RegisterSubmitSuccess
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
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Model\AccountManagement;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Customer\Model\Url;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Newsletter\Model\SubscriberFactory;
use Magento\Sales\Model\Order\CustomerManagement;
use Magepow\OnestepCheckout\Model\SessionPassword;

/**
 * Create the customer account, login and newsletter subscription after order placement.
 *
 * @SuppressWarnings("PHPMD.CookieAndSessionMisuse")
 */
class RegisterSubmitSuccess implements ObserverInterface
{
    /**
     * @var \Magento\Checkout\Model\Session
     */
    protected $checkoutSession;

    /**
     * @type \Magento\Customer\Api\AccountManagementInterface
     */
    protected $accountManagement;

    /**
     * @type \Magento\Customer\Model\Url
     */
    protected $_customerUrl;

    /**
     * @type \Magento\Framework\Message\ManagerInterface
     */
    protected $messageManager;

    /**
     * @type \Magento\Customer\Model\Session
     */
    protected $_customerSession;

    /**
     * @type \Magento\Newsletter\Model\SubscriberFactory
     */
    protected $subscriberFactory;

    /**
     * @type CustomerManagement
     */
    protected $customerManagement;

    /**
     * @var SessionPassword
     */
    protected $sessionPassword;

    /**
     * @param \Magento\Checkout\Model\Session $checkoutSession
     * @param \Magento\Customer\Api\AccountManagementInterface $accountManagement
     * @param \Magento\Customer\Model\Url $customerUrl
     * @param \Magento\Framework\Message\ManagerInterface $messageManager
     * @param \Magento\Customer\Model\Session $customerSession
     * @param \Magento\Newsletter\Model\SubscriberFactory $subscriberFactory
     * @param CustomerManagement $customerManagement
     * @param SessionPassword $sessionPassword
     */
    public function __construct(
        Session $checkoutSession,
        AccountManagementInterface $accountManagement,
        Url $customerUrl,
        ManagerInterface $messageManager,
        CustomerSession $customerSession,
        SubscriberFactory $subscriberFactory,
        CustomerManagement $customerManagement,
        SessionPassword $sessionPassword
    )
    {
        $this->checkoutSession    = $checkoutSession;
        $this->accountManagement  = $accountManagement;
        $this->_customerUrl       = $customerUrl;
        $this->messageManager     = $messageManager;
        $this->_customerSession   = $customerSession;
        $this->subscriberFactory  = $subscriberFactory;
        $this->customerManagement = $customerManagement;
        $this->sessionPassword    = $sessionPassword;
    }

    /**
     * @param Observer $observer
     * @return void
     * @throws \Magento\Framework\Exception\LocalizedException
     * @SuppressWarnings("PHPMD.CyclomaticComplexity")
     * @SuppressWarnings("PHPMD.NPathComplexity")
     */
    public function execute(Observer $observer)
    {
        /** @var \Magento\Quote\Model\Quote $quote */
        $quote = $observer->getEvent()->getQuote();
        $order = $observer->getEvent()->getOrder();

        $data = $this->checkoutSession->getData();
        if (!is_array($data)) {
            $data = [];
        }
        $oscData = $this->checkoutSession->getOnestepCheckoutData();
        if (is_array($oscData)) {
            $data = array_merge($data, $oscData);
        }
        $password = $this->sessionPassword->getPassword();
        try {
            if (!empty($data['register']) && $password !== '' && $order && $order->getId()) {
                $customer = $this->customerManagement->create($order->getId());

                /* Set customer Id for address */
                if ($customer->getId()) {
                    $quote->getBillingAddress()->setCustomerId($customer->getId());
                    $quote->getShippingAddress()->setCustomerId($customer->getId());
                }

                if ($customer->getId() &&
                    $this->accountManagement->getConfirmationStatus($customer->getId())
                    === AccountManagement::ACCOUNT_CONFIRMATION_REQUIRED) {
                    $url = $this->_customerUrl->getEmailConfirmationUrl($customer->getEmail());
                    $this->messageManager->addSuccessMessage(
                    // @codingStandardsIgnoreStart
                        __(
                            'You must confirm your account. Please check your email for the confirmation link or <a href="%1">click here</a> for a new link.',
                            $url
                        )
                    // @codingStandardsIgnoreEnd
                    );
                } elseif ($customer->getId()) {
                    $this->_customerSession->loginById($customer->getId());
                }
            }

            if (!empty($data['is_subscribed'])) {
                if (!$this->_customerSession->isLoggedIn()) {
                    $subscribedEmail = $quote->getBillingAddress()->getEmail();
                } else {
                    $customer        = $this->_customerSession->getCustomer();
                    $subscribedEmail = $customer->getEmail();
                }

                if ($subscribedEmail) {
                    try {
                        $this->subscriberFactory->create()
                            ->subscribe($subscribedEmail);
                    } catch (\Exception $e) {
                        $this->messageManager->addErrorMessage(__('There is an error while subscribing for newsletter.'));
                    }
                }
            }
        } finally {
            $this->checkoutSession->unsRegister();
            $this->sessionPassword->clear();
            $this->checkoutSession->unsIsSubscribed();
        }
    }
}
