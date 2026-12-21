<?php
/**
 * PaymentMethods
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Model\System\Config\Source;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Option\ArrayInterface;
use Magento\Payment\Model\Method\Factory;
use Magento\Store\Model\ScopeInterface;
use Magepow\OnestepCheckout\Helper\Data;

class PaymentMethods implements ArrayInterface
{
    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
     * @var Factory
     */
    protected $paymentMethodFactory;

    /**
     * @var Data
     */
    protected $dataHelper;

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param Factory $paymentMethodFactory
     * @param Data $dataHelper
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        Factory $paymentMethodFactory,
        Data $dataHelper
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->paymentMethodFactory = $paymentMethodFactory;
        $this->dataHelper = $dataHelper;
    }

    /**
     * {@inheritdoc}
     */
    public function toOptionArray()
    {
        $options = [['label' => __('-- Please select --'), 'value' => '']];

        $payments = $this->getActiveMethods();
        foreach ($payments as $paymentCode => $paymentModel) {
            $options[] = [
                'label' => $paymentModel->getTitle(),
                'value' => $paymentCode
            ];
        }

        return $options;
    }

    /**
     * Get all active payment methods.
     *
     * @return array
     */
    public function getActiveMethods()
    {
        $methods = [];
        $paymentConfig = $this->scopeConfig->getValue('payment', ScopeInterface::SCOPE_STORE, null);
        if (!$this->dataHelper->isEnabledMultiSafepay()) {
            $paymentConfig = is_array($paymentConfig) ? $paymentConfig : [];
        } else {
            $gatewayConfig = $this->scopeConfig->getValue('gateways', ScopeInterface::SCOPE_STORE, null);
            $paymentConfig = array_merge(
                is_array($paymentConfig) ? $paymentConfig : [],
                is_array($gatewayConfig) ? $gatewayConfig : []
            );
        }

        foreach ($paymentConfig as $code => $data) {
            if (isset($data['active'], $data['model']) && (bool)$data['active']) {
                try {
                    $methodModel = $this->paymentMethodFactory->create($data['model']);
                    $methodModel->setStore(0);
                    if ($methodModel->getConfigData('active', null)) {
                        $methods[$code] = $methodModel;
                    }
                } catch (\Exception $e) {
                    continue;
                }
            }
        }

        return $methods;
    }
}
