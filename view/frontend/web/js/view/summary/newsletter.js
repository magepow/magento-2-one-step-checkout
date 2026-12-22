/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'ko',
    'uiComponent',
    'Magepow_OnestepCheckout/js/model/one-step-checkout-data'
], function (ko, Component, OneStepCheckoutData) {
    'use strict';

    var cacheKey = 'is_subscribed',
        toBoolean = function (value) {
            return value === true || value === 1 || value === '1';
        };

    return Component.extend({
        defaults: {
            template: 'Magepow_OnestepCheckout/summary/newsletter'
        },

        initObservable: function () {
            var checkoutConfig = window.checkoutConfig || {},
                mageConfig = checkoutConfig.mageConfig || {},
                storedValue = OneStepCheckoutData.getData(cacheKey),
                defaultValue = typeof storedValue === 'undefined' ?
                    mageConfig.newsletterDefault : storedValue;

            defaultValue = toBoolean(defaultValue);

            this._super()
                .observe({
                    isRegisterNewsletter: defaultValue
                });
            OneStepCheckoutData.setData(cacheKey, this.isRegisterNewsletter());
            this.isRegisterNewsletter.subscribe(function (newValue) {
                OneStepCheckoutData.setData(cacheKey, newValue);
            });

            return this;
        }
    });
});
