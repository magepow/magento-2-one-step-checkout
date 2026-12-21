/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'ko',
    'underscore',
    'uiRegistry',
    'rjsResolver',
    'Magento_Checkout/js/model/quote',
    'Magento_Checkout/js/model/payment/method-list'
], function (ko, _, registry, onJsLoad, quote, paymentMethods) {
    'use strict';

    return function (Component) {
        return Component.extend({
            validationTimeout: 0,

            /**
             * Fix paypal behavior for one step checkout:
             * reactivate button on shipping save.
             */
            initListeners: function () {
                this._super();
                onJsLoad(function () {
                    var fields = registry.filter(function (module) {
                        return ko.isObservable(module.required) &&
                            module.required.peek() === true &&
                            ko.isObservable(module.value) &&
                            ko.isObservable(module.visible) &&
                            ko.isObservable(module.disabled);
                    });

                    paymentMethods.subscribe(this.mageDeferredValidation, this);
                    _.each(fields, function (element) {
                        element.value.subscribe(function (value) {
                            if ((value || value === 0 || value === false) &&
                                element.required() &&
                                element.visible() &&
                                !element.disabled()
                            ) {
                                this.mageDeferredValidation();
                            }
                        }.bind(this));
                    }.bind(this));
                }.bind(this));
            },

            validate: function () {
                this._super();
                clearTimeout(this.validationTimeout);
            },

            mageDeferredValidation: function () {
                clearTimeout(this.validationTimeout);

                if (quote.paymentMethod() && quote.paymentMethod().method === this.item.method) {
                    this.validationTimeout = setTimeout(function () {
                        window.shippingErrorHideIsNotAllowed = true;
                        this.validate();
                        delete window.shippingErrorHideIsNotAllowed;
                    }.bind(this), 200);
                }
            }
        });
    };
});
