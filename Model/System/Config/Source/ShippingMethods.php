<?php
/**
 * ShippingMethods
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Model\System\Config\Source;

use Magento\Framework\App\Config\ScopeConfigInterface as StoreConfig;
use Magento\Framework\Option\ArrayInterface;
use Magento\Shipping\Model\Carrier\CarrierInterface;
use Magento\Shipping\Model\Config as CarrierConfig;

class ShippingMethods implements ArrayInterface
{
    /**
     * @var StoreConfig
     */
    protected $scopeConfig;

    /**
     * @var CarrierConfig
     */
    protected $carrierConfig;

    /**
     * @param StoreConfig $scopeConfig
     * @param CarrierConfig $carrierConfig
     */
    public function __construct(
        StoreConfig $scopeConfig,
        CarrierConfig $carrierConfig
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->carrierConfig = $carrierConfig;
    }

    /**
     * {@inheritdoc}
     */
    public function toOptionArray()
    {
        $shippingMethodsOptionArray = [
            [
                'label' => __('-- Please select --'),
                'value' => '',
            ],
        ];
        $carrierMethodsList = $this->carrierConfig->getActiveCarriers();
        ksort($carrierMethodsList);
        foreach ($carrierMethodsList as $carrierMethodCode => $carrierModel) {
            if (!$carrierModel instanceof CarrierInterface) {
                continue;
            }
            foreach ($carrierModel->getAllowedMethods() as $shippingMethodCode => $shippingMethodTitle) {
                $shippingMethodsOptionArray[] = [
                    'label' => $this->getShippingMethodTitle($carrierMethodCode) . ' - ' . $shippingMethodTitle,
                    'value' => $carrierMethodCode . '_' . $shippingMethodCode,
                ];
            }
        }

        return $shippingMethodsOptionArray;
    }

    /**
     * @param string $shippingMethodCode
     * @return mixed
     */
    protected function getShippingMethodTitle($shippingMethodCode)
    {
        $shippingMethodTitle = $this->scopeConfig->getValue("carriers/$shippingMethodCode/title");
        if (!$shippingMethodTitle) {
            $shippingMethodTitle = $shippingMethodCode;
        }

        return $shippingMethodTitle;
    }
}
