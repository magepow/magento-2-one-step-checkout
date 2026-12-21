/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'Magento_Checkout/js/checkout-data'
], function (checkoutData) {
    'use strict';

    return {
        /**
         * Set default shipping method to local storage.
         */
        resolveDefaultShippingMethod: function () {
            var checkoutConfig = window.checkoutConfig || {};

            if (!checkoutData.getSelectedShippingRate() && checkoutConfig.selectedShippingRate) {
                checkoutData.setSelectedShippingRate(checkoutConfig.selectedShippingRate);
            }
        },

        /**
         * Set default payment method to local storage.
         */
        resolveDefaultPaymentMethod: function () {
            var checkoutConfig = window.checkoutConfig || {};

            if (!checkoutData.getSelectedPaymentMethod() && checkoutConfig.selectedPaymentMethod) {
                checkoutData.setSelectedPaymentMethod(checkoutConfig.selectedPaymentMethod);
            }
        }
    };
});
