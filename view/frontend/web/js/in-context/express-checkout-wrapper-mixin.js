/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'Magento_Paypal/js/in-context/express-checkout-smart-buttons'
], function (checkoutSmartButtons) {
    'use strict';

    window.paypalElement = false;

    return function (target) {
        target.renderPayPalButtons = function (element) {
            if (window.paypalElement === false) {
                window.paypalElement = element;
            }
            if (typeof window.checkoutConfig === 'undefined') {
                checkoutSmartButtons(this.prepareClientConfig(), element);
            }
        };

        return target;
    };
});
