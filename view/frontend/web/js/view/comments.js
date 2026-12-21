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

    var cacheKey = 'order_comment';

    return Component.extend({
        defaults: {
            template: 'Magepow_OnestepCheckout/order-comment'
        },
        orderCommentValue: ko.observable(),
        isVisible: ko.observable(false),

        initialize: function () {
            var self = this,
                storedValue = OneStepCheckoutData.getData(cacheKey);

            this._super();
            this.orderCommentValue(storedValue === undefined ? '' : storedValue);
            this.isVisible(!!storedValue);
            this.orderCommentValue.subscribe(function (newValue) {
                OneStepCheckoutData.setData(cacheKey, newValue);
                self.isVisible(!!newValue);
            });

            return this;
        }
    });
});
