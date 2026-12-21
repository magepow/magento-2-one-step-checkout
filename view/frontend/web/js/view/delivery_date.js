/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'jquery',
    'ko',
    'uiComponent',
    'Magepow_OnestepCheckout/js/model/one-step-checkout-data',
    'jquery-ui-modules/widget',
    'jquery/jquery-ui-timepicker-addon'
], function ($, ko, Component, OneStepCheckoutData) {
    'use strict';

    var cacheKey = 'deliveryTime',
        cacheKeyHouseSecurityCode = 'houseSecurityCode',
        isVisible = !!OneStepCheckoutData.getData(cacheKey);

    return Component.extend({
        defaults: {
            template: 'Magepow_OnestepCheckout/delivery-time'
        },
        houseSecurityCodeValue: ko.observable(),
        deliveryTimeValue: ko.observable(),
        isVisible: ko.observable(isVisible),

        initialize: function () {
            var checkoutConfig = window.checkoutConfig || {},
                mageConfig = checkoutConfig.mageConfig || {},
                deliveryTimeOptions = mageConfig.deliveryTimeOptions || {};

            this._super();
            this.deliveryTimeFormat = deliveryTimeOptions.deliveryTimeFormat;
            this.deliveryTimeOff = deliveryTimeOptions.deliveryTimeOff;
            this.houseSecurityCodeEnabled = !!deliveryTimeOptions.houseSecurityCode;

            this.bindDatepicker();
            this.deliveryTimeValue(OneStepCheckoutData.getData(cacheKey) || '');
            this.deliveryTimeValue.subscribe(function (newValue) {
                OneStepCheckoutData.setData(cacheKey, newValue);
                this.isVisible(!!newValue);
            }.bind(this));

            this.houseSecurityCodeValue(OneStepCheckoutData.getData(cacheKeyHouseSecurityCode) || '');
            this.houseSecurityCodeValue.subscribe(function (newValue) {
                OneStepCheckoutData.setData(cacheKeyHouseSecurityCode, newValue);
            });

            return this;
        },

        bindDatepicker: function () {
            var self = this;

            ko.bindingHandlers.datepicker = {
                init: function (element) {
                    var daysOff = self.deliveryTimeOff,
                        options = {
                            minDate: 0,
                            showButtonPanel: false,
                            dateFormat: self.deliveryTimeFormat,
                            showOn: 'both',
                            buttonText: '',
                            beforeShowDay: function (date) {
                                if (!daysOff || !daysOff.length) {
                                    return [true];
                                }

                                return [daysOff.indexOf(date.getDay()) === -1];
                            }
                        };

                    $(element).datetimepicker(options);
                }
            };
        },

        removeDeliveryTime: function () {
            if (OneStepCheckoutData.getData(cacheKey)) {
                OneStepCheckoutData.setData(cacheKey, '');
                $('#onestepcheckout-delivery-time').attr('value', '');
                this.isVisible(false);
            }
        },

        canUseHouseSecurityCode: function () {
            return !this.houseSecurityCodeEnabled;
        }
    });
});
