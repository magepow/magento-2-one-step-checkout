<?php
/**
 * Index
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Controller\Index;

use Magento\Checkout\Controller\Onepage;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\Registry;
use Magento\Framework\Translate\InlineInterface;
use Magento\Framework\View\LayoutFactory;
use Magento\Framework\View\Result\LayoutFactory as ResultLayoutFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\ShippingMethodManagementInterface;
use Magepow\OnestepCheckout\Helper\Data;

/**
 * One step checkout page controller.
 *
 * @SuppressWarnings("PHPMD.CouplingBetweenObjects")
 */
class Index extends Onepage implements HttpGetActionInterface
{
    /**
     * @var Data
     */
    protected $checkoutHelper;

    /**
     * @var CheckoutSession
     */
    protected $checkoutSession;

    /**
     * @var ShippingMethodManagementInterface
     */
    protected $shippingMethodManagement;

    /**
     * @var ResolverInterface
     */
    protected $localeResolver;

    /**
     * @param Context $context
     * @param CustomerSession $customerSession
     * @param CustomerRepositoryInterface $customerRepository
     * @param AccountManagementInterface $accountManagement
     * @param Registry $coreRegistry
     * @param InlineInterface $translateInline
     * @param Validator $formKeyValidator
     * @param ScopeConfigInterface $scopeConfig
     * @param LayoutFactory $layoutFactory
     * @param CartRepositoryInterface $quoteRepository
     * @param PageFactory $resultPageFactory
     * @param ResultLayoutFactory $resultLayoutFactory
     * @param RawFactory $resultRawFactory
     * @param JsonFactory $resultJsonFactory
     * @param Data $checkoutHelper
     * @param CheckoutSession $checkoutSession
     * @param ShippingMethodManagementInterface $shippingMethodManagement
     * @param ResolverInterface $localeResolver
     * @SuppressWarnings("PHPMD.ExcessiveParameterList")
     */
    public function __construct(
        Context $context,
        CustomerSession $customerSession,
        CustomerRepositoryInterface $customerRepository,
        AccountManagementInterface $accountManagement,
        Registry $coreRegistry,
        InlineInterface $translateInline,
        Validator $formKeyValidator,
        ScopeConfigInterface $scopeConfig,
        LayoutFactory $layoutFactory,
        CartRepositoryInterface $quoteRepository,
        PageFactory $resultPageFactory,
        ResultLayoutFactory $resultLayoutFactory,
        RawFactory $resultRawFactory,
        JsonFactory $resultJsonFactory,
        Data $checkoutHelper,
        CheckoutSession $checkoutSession,
        ShippingMethodManagementInterface $shippingMethodManagement,
        ResolverInterface $localeResolver
    ) {
        parent::__construct(
            $context,
            $customerSession,
            $customerRepository,
            $accountManagement,
            $coreRegistry,
            $translateInline,
            $formKeyValidator,
            $scopeConfig,
            $layoutFactory,
            $quoteRepository,
            $resultPageFactory,
            $resultLayoutFactory,
            $resultRawFactory,
            $resultJsonFactory
        );
        $this->checkoutHelper = $checkoutHelper;
        $this->checkoutSession = $checkoutSession;
        $this->shippingMethodManagement = $shippingMethodManagement;
        $this->localeResolver = $localeResolver;
    }

    /**
     * @return $this|\Magento\Framework\App\ResponseInterface|\Magento\Framework\Controller\ResultInterface|\Magento\Framework\View\Result\Page
     */
    public function execute()
    {
        if (!$this->checkoutHelper->isEnabled()) {
            $this->messageManager->addError(__('One step checkout is turned off.'));

            return $this->resultRedirectFactory->create()->setPath('checkout');
        }

        $onepage = $this->getOnepage();
        $quote = $onepage->getQuote();
        if (!$this->_customerSession->isLoggedIn() && !$this->checkoutHelper->getAllowGuestCheckout($quote)) {
            $this->messageManager->addWarningMessage(
                __(
                    'Guest checkout is disabled. You need to log in to an existing account or create a new account '
                    . 'to continue making purchases.'
                )
            );

            return $this->resultRedirectFactory->create()->setPath('checkout/cart');
        }

        if (!$quote->hasItems() || $quote->getErrors() || !$quote->validateMinimumAmount()) {
            return $this->resultRedirectFactory->create()->setPath('checkout/cart');
        }

        $this->_customerSession->regenerateId();
        $this->checkoutSession->setCartWasUpdated(false);
        $onepage->initCheckout();

        $this->initDefaultMethods($quote);

        $resultPage = $this->resultPageFactory->create();
        $checkoutTitle = $this->checkoutHelper->getCheckoutTitle();
        $resultPage->getConfig()->getTitle()->set($checkoutTitle);
        $resultPage->getConfig()->setPageLayout(
            $this->checkoutHelper->isShowHeaderFooter() ? '1column' : 'checkout'
        );

        return $resultPage;
    }

    /**
     * @param \Magento\Quote\Model\Quote $quote
     * @return bool
     * @SuppressWarnings("PHPMD.CyclomaticComplexity")
     */
    public function initDefaultMethods($quote)
    {
        $shippingAddress = $quote->getShippingAddress();

        $defaultCountryId = $this->getDefaultCountryFromLocale();
        if (!$shippingAddress->getCountryId()) {
            if (!empty($this->checkoutHelper->getDefaultCountryId())) {
                $defaultCountryId = $this->checkoutHelper->getDefaultCountryId();
            }
            $shippingAddress->setCountryId($defaultCountryId)->setCollectShippingRates(true);
        }
        $method = null;
        try {
            $availableMethods = $this->shippingMethodManagement->getList($quote->getId());
            if (count($availableMethods) == 1) {
                $method = array_shift($availableMethods);
            } elseif (!$shippingAddress->getShippingMethod() && count($availableMethods)) {
                $defaultMethod = array_filter($availableMethods, [$this, 'filterMethod']);
                if (count($defaultMethod)) {
                    $method = array_shift($defaultMethod);
                }
            }

            if ($method) {
                $methodCode = $method->getCarrierCode() . '_' . $method->getMethodCode();
                $this->getOnepage()->saveShippingMethod($methodCode);
            }

            $this->quoteRepository->save($quote);
        } catch (\Exception $e) {
            return false;
        }

        return true;
    }

    /**
     * @param \Magento\Quote\Api\Data\ShippingMethodInterface $method
     * @return bool
     */
    public function filterMethod($method)
    {
        $defaultShippingMethod = $this->checkoutHelper->getDefaultShippingMethod();
        $methodCode = $method->getCarrierCode() . '_' . $method->getMethodCode();
        return $methodCode == $defaultShippingMethod;
    }

    /**
     * @return string
     */
    public function getDefaultCountryFromLocale()
    {
        $locale = $this->localeResolver->getLocale();
        $position = strrpos($locale, '_');

        return $position === false ? '' : substr($locale, $position + 1);
    }
}
