<?php
/**
 * Data
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);

namespace Magepow\OnestepCheckout\Helper;

use Magepow\OnestepCheckout\Model\System\Config\Source\ComponentPosition;
use Exception;
use Magento\Backend\App\ConfigInterface;
use Magento\Framework\App\Area;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\App\ProductMetadataInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\State;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Directory\Helper\Data as DirectoryHelper;
use Magento\Store\Model\ScopeInterface;

/**
 * One step checkout configuration and formatting helper.
 *
 * @SuppressWarnings("PHPMD.ExcessivePublicCount")
 * @SuppressWarnings("PHPMD.CouplingBetweenObjects")
 */
class Data extends AbstractHelper
{
    const CONFIG_MODULE_PATH = 'magepow_onestepcheckout';
    const CONFIG_PATH_DISPLAY = 'display_configuration';
    const CONFIG_PATH_DESIGN = 'design_configuration';
    const CONFIG_PATH_BLOCK = 'block_configuration';
    const SORTED_FIELD_POSITION = 'magepow_onestepcheckout/field/position';
    const XML_PATH_DISABLE_GUEST_CHECKOUT = 'catalog/downloadable/disable_guest_checkout';

    /**
     * @var bool onestepcheckout Method Register
     */
    protected $_flagMethodRegister = false;

    /**
     * @var Address|null
     */
    protected $_addressHelper;

    /**
     * @var AddressFactory
     */
    protected $addressFactory;

    /**
     * @type array
     */
    protected $_data = [];

    /**
     * @var ConfigInterface
     */
    protected $backendConfig;

    /**
     * @var SerializerInterface
     */
    protected $serializer;

    /**
     * @var ProductMetadataInterface
     */
    protected $productMetadata;

    /**
     * @var State
     */
    protected $state;

    /**
     * @var DirectoryHelper
     */
    protected $directoryData;

    /**
     * @var array
     */
    protected $isArea = [];

    /**
     * @param Context $context
     * @param SerializerInterface $serializer
     * @param ProductMetadataInterface $productMetadata
     * @param State $state
     * @param DirectoryHelper $directoryData
     * @param ConfigInterface $backendConfig
     * @param AddressFactory $addressFactory
     */
    public function __construct(
        Context $context,
        SerializerInterface $serializer,
        ProductMetadataInterface $productMetadata,
        State $state,
        DirectoryHelper $directoryData,
        ConfigInterface $backendConfig,
        AddressFactory $addressFactory
    ) {
        $this->serializer      = $serializer;
        $this->productMetadata = $productMetadata;
        $this->state           = $state;
        $this->directoryData   = $directoryData;
        $this->backendConfig   = $backendConfig;
        $this->addressFactory  = $addressFactory;

        parent::__construct($context);
    }

    /**
     * @param null $storeId
     * @return bool
     */
    public function isEnabled($storeId = null)
    {
        return $this->getConfigGeneral('enabled', $storeId);
    }

    /**
     * @return Address
     */
    public function getAddressHelper()
    {
        if (!$this->_addressHelper) {
            $this->_addressHelper = $this->addressFactory->create();
        }

        return $this->_addressHelper;
    }

    /**
     * @param string $field
     * @param null $storeId
     * @return mixed
     */
    public function getModuleConfig($field = '', $storeId = null)
    {
        $field = ($field !== '') ? '/' . $field : '';

        return $this->getConfigValue(static::CONFIG_MODULE_PATH . $field, $storeId);
    }

    /**
     * @param string $code
     * @param null $storeId
     * @return mixed
     */
    public function getConfigGeneral($code = '', $storeId = null)
    {
        $code = ($code !== '') ? '/' . $code : '';

        return $this->getConfigValue(static::CONFIG_MODULE_PATH . '/general' . $code, $storeId);
    }

    /**
     * @param string $field
     * @param int|string|null $scopeValue
     * @param string $scopeType
     * @return array|mixed
     */
    public function getConfigValue($field, $scopeValue = null, $scopeType = ScopeInterface::SCOPE_STORE)
    {
        if ($scopeValue === null && !$this->isArea()) {
            return $this->backendConfig->getValue($field);
        }

        return $this->scopeConfig->getValue($field, $scopeType, $scopeValue);
    }

    /**
     * @param string $name
     * @return mixed|null
     */
    public function getData($name)
    {
        if (array_key_exists($name, $this->_data)) {
            return $this->_data[$name];
        }

        return null;
    }

    /**
     * @param string $name
     * @param mixed $value
     * @return $this
     */
    public function setData($name, $value)
    {
        $this->_data[$name] = $value;

        return $this;
    }

    /**
     * @return string
     */
    public function getCurrentUrl()
    {
        return $this->_urlBuilder->getCurrentUrl();
    }

    /**
     * @param string $ver
     * @param string $operator
     * @return bool
     */
    public function versionCompare($ver, $operator = '>=')
    {
        return version_compare($this->productMetadata->getVersion(), $ver, $operator);
    }

    /**
     * @param mixed $data
     * @return string
     */
    public function serialize($data)
    {
        try {
            return $this->serializer->serialize($data);
        } catch (Exception $e) {
            return self::jsonEncode($data);
        }
    }

    /**
     * @param string $string
     * @return mixed
     */
    public function unserialize($string)
    {
        try {
            return $this->serializer->unserialize($string);
        } catch (Exception $e) {
            return self::jsonDecode($string);
        }
    }

    /**
     * @param mixed $valueToEncode
     * @return string
     */
    public static function jsonEncode($valueToEncode)
    {
        $encodeValue = json_encode($valueToEncode);

        return $encodeValue === false ? '{}' : $encodeValue;
    }

    /**
     * @param mixed $encodedValue
     * @return mixed
     */
    public static function jsonDecode($encodedValue)
    {
        if (!is_string($encodedValue) || $encodedValue === '') {
            return [];
        }

        $decodeValue = json_decode($encodedValue, true);

        if (json_last_error() !== JSON_ERROR_NONE || $decodeValue === null) {
            return [];
        }

        return $decodeValue;
    }

    /**
     * @return bool
     */
    public function isAdmin()
    {
        return $this->isArea(Area::AREA_ADMINHTML);
    }

    /**
     * @param string $area
     * @return bool
     */
    public function isArea($area = Area::AREA_FRONTEND)
    {
        if (!isset($this->isArea[$area])) {
            try {
                $this->isArea[$area] = ($this->state->getAreaCode() == $area);
            } catch (Exception $e) {
                $this->isArea[$area] = false;
            }
        }

        return $this->isArea[$area];
    }

    /**
     * @param null $store
     * @return bool
     */
    public function isOnePage($store = null)
    {
        $moduleEnable = $this->isEnabled($store);
        $isModule     = $this->_request instanceof HttpRequest
            && $this->_request->getRouteName() === 'onestepcheckout';

        return $moduleEnable && $isModule;
    }

    /**
     * @return bool
     */
    public function isFlagMethodRegister()
    {
        return $this->_flagMethodRegister;
    }

    /**
     * @param bool $flag
     * @return void
     */
    public function setFlagMethodRegister($flag)
    {
        $this->_flagMethodRegister = $flag;
    }

    /**
     * @param null $store
     * @return mixed
     */
    public function getCheckoutTitle($store = null)
    {
        return $this->getConfigGeneral('title', $store) ?: 'One Step Checkout';
    }

    /************************ General Configuration *************************/

    /**
     * @param null $store
     * @return mixed
     */
    public function getCheckoutDescription($store = null)
    {
        return $this->getConfigGeneral('description', $store);
    }

    /**
     * @param null $store
     * @return mixed
     */
    public function getDefaultCountryId($store = null)
    {
        return $this->directoryData->getDefaultCountry($store);
    }

    /**
     * @param null $store
     * @return mixed
     */
    public function getDefaultShippingMethod($store = null)
    {
        return $this->getConfigGeneral('default_shipping_method', $store);
    }

    /**
     * @param null $store
     * @return mixed
     */
    public function getDefaultPaymentMethod($store = null)
    {
        return $this->getConfigGeneral('default_payment_method', $store);
    }

    /**
     * @param \Magento\Quote\Model\Quote $quote
     * @param null $store
     * @return bool
     * @SuppressWarnings("PHPMD.BooleanGetMethodName")
     */
    public function getAllowGuestCheckout($quote, $store = null)
    {
        $allowGuestCheckout = (bool)$this->getConfigGeneral('allow_guest_checkout', $store);

        if ($this->scopeConfig->isSetFlag(
            self::XML_PATH_DISABLE_GUEST_CHECKOUT,
            ScopeInterface::SCOPE_STORE,
            $store
        )
        ) {
            foreach ($quote->getAllItems() as $item) {
                if (($product = $item->getProduct())
                    && $product->getTypeId() == \Magento\Downloadable\Model\Product\Type::TYPE_DOWNLOADABLE
                ) {
                    return false;
                }
            }
        }

        return $allowGuestCheckout;
    }

    /**
     * @param null $store
     * @return mixed
     */
    public function getShowBillingAddress($store = null)
    {
        return $this->getConfigGeneral('show_billing_address', $store);
    }

    /**
     * @param null $store
     * @return mixed
     */
    public function getGoogleApiKey($store = null)
    {
        return $this->getConfigGeneral('google_api_key', $store);
    }

    /**
     * @param null $store
     * @return mixed
     */
    public function getGoogleSpecificCountry($store = null)
    {
        return $this->getConfigGeneral('google_specific_country', $store);
    }

    /**
     * @return bool
     */
    public function isGoogleHttps()
    {
        $isEnable = ($this->getAutoDetectedAddress() == 'google');

        return $isEnable && $this->_request->isSecure();
    }

    /**
     * @param null $store
     * @return mixed
     */
    public function getAutoDetectedAddress($store = null)
    {
        return $this->getConfigGeneral('auto_detect_address', $store);
    }

    /**
     * @param null $store
     * @return bool
     */
    public function isDisableAuthentication($store = null)
    {
        return !$this->getDisplayConfig('enabled_login_link', $store);
    }

    /********************************** Display Configuration *********************
     *
     * @param string $code
     * @param null $store
     * @return mixed
     */
    public function getDisplayConfig($code = '', $store = null)
    {
        $code = $code ? self::CONFIG_PATH_DISPLAY . '/' . $code : self::CONFIG_PATH_DISPLAY;

        return $this->getModuleConfig($code, $store);
    }

    /**
     * @param null $store
     * @return bool
     */
    public function isDisabledReviewCartSection($store = null)
    {
        return !$this->getDisplayConfig('enabled_review_cart_section', $store);
    }

    /**
     * @param null $store
     * @return bool
     */
    public function isShowItemListToggle($store = null)
    {
        return (bool)$this->getDisplayConfig('show_item_list_toggle', $store);
    }

    /**
     * @param null $store
     * @return bool
     */
    public function isHideProductImage($store = null)
    {
        return !$this->getDisplayConfig('show_product_image', $store);
    }

    /**
     * @param null $store
     * @return bool
     */
    public function disabledPaymentCoupon($store = null)
    {
        return $this->getDisplayConfig('show_coupon', $store) != ComponentPosition::SHOW_IN_PAYMENT;
    }

    /**
     * @param null $store
     * @return bool
     */
    public function disabledReviewCoupon($store = null)
    {
        return $this->getDisplayConfig('show_coupon', $store) != ComponentPosition::SHOW_IN_REVIEW;
    }

    /**
     * @param null $store
     * @return bool
     */
    public function isDisabledComment($store = null)
    {
        return !$this->getDisplayConfig('enabled_comments', $store);
    }

    /**
     * @param null $store
     * @return bool
     */
    public function isDisabledOrderComment($store = null)
    {
        return !$this->getDisplayConfig('enabled_order_comments', $store);
    }

    /**
     * @param null $store
     * @return bool
     */
    public function enabledDeliveryTime($store = null)
    {
        return !$this->getDisplayConfig('enabled_date', $store);
    }

    /**
     * @param null $store
     * @return bool
     */
    public function isEnabledNewsletter($store = null)
    {
        return (bool)$this->getDisplayConfig('enabled_newsletter', $store);
    }

    /**
     * @param null $store
     * @return bool
     */
    public function isDisabledNewsletter($store = null)
    {
        return !$this->isEnabledNewsletter($store);
    }

    /**
     * @param null $store
     * @return bool
     */
    public function enabledChecknewletter($store = null)
    {
        return !$this->getDisplayConfig('checked_newsletter', $store);
    }

    /**
     * @param null $store
     * @return string 'dd/mm/yy'|'mm/dd/yy'|'yy/mm/dd'
     */
    public function getDeliveryTimeFormat($store = null)
    {
        $deliveryTimeFormat = $this->getDisplayConfig('delivery_time_format', $store);

        return $deliveryTimeFormat ?: \Magepow\OnestepCheckout\Model\System\Config\Source\DeliveryTime::DAY_MONTH_YEAR;
    }

    /**
     * @param null $store
     * @return bool|mixed
     */
    public function getDeliveryTimeOff($store = null)
    {
        return $this->getDisplayConfig('delivery_time_off', $store);
    }

    /**
     * @param null $store
     * @return mixed
     */
    public function getNewletter($store = null)
    {
        return $this->getDisplayConfig('checked_newsletter', $store);
    }

    /**
     * @param null $store
     * @return mixed
     */
    public function getShowTOC($store = null)
    {
        return $this->getDisplayConfig('show_toc', $store);
    }

    /**
     * @param null $store
     * @return bool
     */
    public function isEnabledTOC($store = null)
    {
        return $this->getDisplayConfig('show_toc', $store) != ComponentPosition::NOT_SHOW;
    }

    /**
     * @param null $store
     * @return bool
     */
    public function disabledPaymentTOC($store = null)
    {
        return $this->getDisplayConfig('show_toc', $store) != ComponentPosition::SHOW_IN_PAYMENT;
    }

    /**
     * @param null $store
     * @return bool
     */
    public function disabledReviewTOC($store = null)
    {
        return $this->getDisplayConfig('show_toc', $store) != ComponentPosition::SHOW_IN_REVIEW;
    }

    /**
     * @param null $store
     * @return bool
     */
    public function isDisabledGiftMessage($store = null)
    {
        return !$this->getDisplayConfig('enabled_gift_message', $store);
    }

    /**
     * @param null $store
     * @return bool
     */
    public function isEnableGiftMessageItems($store = null)
    {
        return (bool)$this->getDisplayConfig('enabled_gift_message_items', $store);
    }

    /***************************** Design Configuration *****************************
     *
     * @param string $code
     * @param null $store
     * @return mixed
     */
    public function getDesignConfig($code = '', $store = null)
    {
        $code = $code ? self::CONFIG_PATH_DESIGN . '/' . $code : self::CONFIG_PATH_DESIGN;

        return $this->getModuleConfig($code, $store);
    }

    /**
     * @return bool
     */
    public function isUsedMaterialDesign()
    {
        return $this->getDesignConfig('page_design') == 'material';
    }

    /***************************** Compatible Modules *****************************
     *
     * @return bool
     */
    public function isEnabledMultiSafepay()
    {
        return $this->_moduleManager->isOutputEnabled('MultiSafepay_Connect');
    }

    /**
     * @return mixed
     */
    public function getCurrentThemeId()
    {
        return $this->getConfigValue(\Magento\Framework\View\DesignInterface::XML_PATH_THEME_ID);
    }

    /**
     * @param null $store
     * @return mixed
     */
    public function isShowHeaderFooter($store = null)
    {
        return $this->getDisplayConfig('display_foothead', $store);
    }
}
