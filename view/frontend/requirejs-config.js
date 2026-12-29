/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
var config = {};

if (window.location.href.indexOf('onestepcheckout') !== -1) {
    config = {
        map: {
            '*': {
                'Magento_Checkout/js/model/shipping-rate-service':
                    'Magepow_OnestepCheckout/js/model/shipping/shipping-rate-service',
                'Magento_Checkout/js/model/shipping-rates-validator':
                    'Magepow_OnestepCheckout/js/model/shipping/shipping-rates-validator',
                'Magento_CheckoutAgreements/js/model/agreements-assigner':
                    'Magepow_OnestepCheckout/js/model/agreement/agreements-assigner',
                'Mastercard_Mastercard/js/checkout/shipping-update':
                    'Magepow_OnestepCheckout/js/view/checkout/shipping-update',
                'StripeIntegration_Payments/js/view/checkout/future_subscriptions':
                    'Magepow_OnestepCheckout/js/view/stripe/future-subscriptions'
            },
            'Magepow_OnestepCheckout/js/model/shipping/shipping-rates-validator': {
                'Magento_Checkout/js/model/shipping-rates-validator':
                    'Magento_Checkout/js/model/shipping-rates-validator'
            },
            'Magento_Checkout/js/model/shipping-save-processor/default': {
                'Magento_Checkout/js/model/full-screen-loader':
                    'Magepow_OnestepCheckout/js/model/one-step-checkout-loader'
            },
            'Magento_Checkout/js/action/set-billing-address': {
                'Magento_Checkout/js/model/full-screen-loader':
                    'Magepow_OnestepCheckout/js/model/one-step-checkout-loader'
            },
            'Magento_SalesRule/js/action/set-coupon-code': {
                'Magento_Checkout/js/model/full-screen-loader':
                    'Magepow_OnestepCheckout/js/model/onestepcheckout-loader/discount'
            },
            'Magento_SalesRule/js/action/cancel-coupon': {
                'Magento_Checkout/js/model/full-screen-loader':
                    'Magepow_OnestepCheckout/js/model/onestepcheckout-loader/discount'
            },
            'Magepow_OnestepCheckout/js/model/one-step-checkout-loader': {
                'Magento_Checkout/js/model/full-screen-loader':
                    'Magento_Checkout/js/model/full-screen-loader'
            }
        },
        config: {
            mixins: {
                'Magento_Braintree/js/view/payment/method-renderer/paypal': {
                    'Magepow_OnestepCheckout/js/view/payment/braintree-paypal-mixins': true
                },
                'Magento_Checkout/js/action/place-order': {
                    'Magepow_OnestepCheckout/js/action/place-order-mixins': true
                },
                'Magento_Paypal/js/action/set-payment-method': {
                    'Magepow_OnestepCheckout/js/action/set-payment-method-mixin': true
                },
                'Magento_Checkout/js/action/set-payment-information-extended': {
                    'Magepow_OnestepCheckout/js/action/set-payment-information-extended-mixin': true
                },
                'Mollie_Payment/js/view/checkout/save-payment-method': {
                    'Magepow_OnestepCheckout/js/view/checkout/save-payment-method-mixin': true
                },
                'Mastercard_Mastercard/js/view/payment/method-renderer/tns-hosted': {
                    'Magepow_OnestepCheckout/js/view/payment/method-renderer/tns-hosted-mixin': true
                },
                'StripeIntegration_Payments/js/view/payment/express_checkout': {
                    'Magepow_OnestepCheckout/js/view/payment/express-checkout-mixin': true
                }
            }
        }
    };
}
