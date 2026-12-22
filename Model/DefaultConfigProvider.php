<?php
/**
 * DefaultConfigProvider
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Model;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\Checkout\Model\ConfigProviderInterface;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\AccountManagement;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\GiftMessage\Model\CompositeConfigProvider;
use Magento\Quote\Api\PaymentMethodManagementInterface;
use Magento\Quote\Api\ShippingMethodManagementInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magepow\OnestepCheckout\Helper\Data;

/**
 * Checkout configuration provider for one step checkout.
 *
 * @SuppressWarnings("PHPMD.CookieAndSessionMisuse")
 */
class DefaultConfigProvider implements ConfigProviderInterface
{
    /**
     * @var CheckoutSession
     */
    private $checkoutSession;

    /**
     * @var PaymentMethodManagementInterface
     */
    protected $paymentMethodManagement;

    /**
     * @var ShippingMethodManagementInterface
     */
    protected $shippingMethodManagement;

    /**
     * @var CompositeConfigProvider
     */
    protected $giftMessageConfigProvider;

    /**
     * @var ModuleManager
     */
    protected $moduleManager;

    /**
     * @var Data
     */
    protected $dataHelper;

    /**
     * @var StockRegistryInterface
     */
    protected $stockRegistry;

    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * @param CheckoutSession $checkoutSession
     * @param PaymentMethodManagementInterface $paymentMethodManagement
     * @param ShippingMethodManagementInterface $shippingMethodManagement
     * @param CompositeConfigProvider $configProvider
     * @param StockRegistryInterface $stockRegistry
     * @param ModuleManager $moduleManager
     * @param Data $dataHelper
     * @param StoreManagerInterface $storeManager
     * @SuppressWarnings("PHPMD.ExcessiveParameterList")
     */
    public function __construct(
        CheckoutSession $checkoutSession,
        PaymentMethodManagementInterface $paymentMethodManagement,
        ShippingMethodManagementInterface $shippingMethodManagement,
        CompositeConfigProvider $configProvider,
        StockRegistryInterface $stockRegistry,
        ModuleManager $moduleManager,
        Data $dataHelper,
        StoreManagerInterface $storeManager
    ) {
        $this->checkoutSession = $checkoutSession;
        $this->paymentMethodManagement = $paymentMethodManagement;
        $this->shippingMethodManagement = $shippingMethodManagement;
        $this->giftMessageConfigProvider = $configProvider;
        $this->stockRegistry = $stockRegistry;
        $this->moduleManager = $moduleManager;
        $this->dataHelper = $dataHelper;
        $this->storeManager = $storeManager;
    }

    /**
     * {@inheritdoc}
     */
    public function getConfig()
    {
        if (!$this->dataHelper->isOnePage()) {
            return [];
        }

        $quote = $this->checkoutSession->getQuote();
        $shippingMethod = (string)$quote->getShippingAddress()->getShippingMethod();

        return [
            'shippingMethods' => $this->getShippingMethods(),
            'selectedShippingRate' => $shippingMethod !== ''
                ? $shippingMethod
                : $this->dataHelper->getDefaultShippingMethod(),
            'paymentMethods' => $this->getPaymentMethods(),
            'selectedPaymentMethod' => $this->dataHelper->getDefaultPaymentMethod(),
            'mageConfig' => $this->getMageConfig()
        ];
    }

    /**
     * @return array
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    private function getMageConfig()
    {
        return [
            'addressFields' => $this->dataHelper->getAddressHelper()->getAddressFields(),
            'autocomplete' => [
                'type' => $this->dataHelper->getAutoDetectedAddress(),
                'google_default_country' => $this->dataHelper->getGoogleSpecificCountry(),
            ],
            'register' => [
                'dataPasswordMinLength' => $this->dataHelper
                    ->getConfigValue(AccountManagement::XML_PATH_MINIMUM_PASSWORD_LENGTH),
                'dataPasswordMinCharacterSets' => $this->dataHelper
                    ->getConfigValue(AccountManagement::XML_PATH_REQUIRED_CHARACTER_CLASSES_NUMBER)
            ],
            'allowGuestCheckout' => $this->dataHelper->getAllowGuestCheckout($this->checkoutSession->getQuote()),
            'showBillingAddress' => $this->dataHelper->getShowBillingAddress(),
            'giftMessageOptions' => array_merge_recursive($this->giftMessageConfigProvider->getConfig(), [
                'isEnableGiftMessageItems' => $this->dataHelper->isEnableGiftMessageItems()
            ]),
            'deliveryTimeOptions' => [
                'deliveryTimeFormat' => $this->dataHelper->getDeliveryTimeFormat(),
                'deliveryTimeOff' => $this->dataHelper->getDeliveryTimeOff(),
                'houseSecurityCode' => false,
            ],
            'isUsedMaterialDesign' => $this->dataHelper->isUsedMaterialDesign(),
            'show_toc' => $this->dataHelper->getShowTOC(),
            'qtyIncrements' => $this->getItemQtyIncrement(),
            'isShowItemListToggle' => $this->dataHelper->isShowItemListToggle(),
            'newsletterDefault' => (bool)$this->dataHelper->getNewletter(),
        ];
    }

    /**
     * @return array
     */
    private function getPaymentMethods()
    {
        $paymentMethods = [];
        $quote = $this->checkoutSession->getQuote();
        if (!$quote->getId()) {
            return $paymentMethods;
        }
        foreach ($this->paymentMethodManagement->getList($quote->getId()) as $paymentMethod) {
            $paymentMethods[] = [
                'code' => $paymentMethod->getCode(),
                'title' => $paymentMethod->getTitle()
            ];
        }

        return $paymentMethods;
    }

    /**
     * @return array
     */
    private function getShippingMethods()
    {
        $result = [];
        $quote = $this->checkoutSession->getQuote();
        if (!$quote->getId() || $quote->isVirtual()) {
            return $result;
        }
        $methodLists = $this->shippingMethodManagement->getList($quote->getId());
        foreach ($methodLists as $method) {
            $result[] = [
                'carrier_code' => $method->getCarrierCode(),
                'method_code' => $method->getMethodCode(),
                'carrier_title' => $method->getCarrierTitle(),
                'method_title' => $method->getMethodTitle(),
                'amount' => $method->getAmount(),
                'base_amount' => $method->getBaseAmount(),
                'available' => $method->getAvailable(),
                'error_message' => $method->getErrorMessage(),
                'price_excl_tax' => $method->getPriceExclTax(),
                'price_incl_tax' => $method->getPriceInclTax(),
            ];
        }

        return $result;
    }

    /**
     * Retrieve quote item qty increments.
     *
     * @return array
     */
    private function getItemQtyIncrement()
    {
        $itemQty = [];
        try {
            $quote = $this->checkoutSession->getQuote();
            if ($quote->getId()) {
                foreach ($quote->getAllVisibleItems() as $item) {
                    try {
                        $product = $this->getItemProduct($item);
                        if (!$product instanceof ProductInterface) {
                            continue;
                        }
                        $websiteId = (int)$this->storeManager->getStore($item->getStoreId())->getWebsiteId();
                        $stockItem = $this->stockRegistry->getStockItem($product->getId(), $websiteId);
                        if ($stockItem->getEnableQtyIncrements() && $stockItem->getQtyIncrements()) {
                            $itemQty[$item->getId()] = $stockItem->getQtyIncrements() ?: 1;
                        }
                    } catch (\Exception $e) {
                        continue;
                    }
                }
            }
        } catch (\Exception $e) {
            $itemQty = [];
        }

        return $itemQty;
    }

    /**
     * Resolve the product of a quote item when it can still be loaded.
     *
     * @param \Magento\Quote\Model\Quote\Item $item
     * @return mixed
     */
    private function getItemProduct($item)
    {
        return $item->getProduct();
    }
}
