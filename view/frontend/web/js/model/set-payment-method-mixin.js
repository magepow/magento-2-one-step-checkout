/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'uiRegistry',
    'Magento_Checkout/js/model/quote',
    'mage/utils/wrapper',
    'Magento_CheckoutAgreements/js/model/agreements-assigner'
], function (registry, quote, wrapper, agreementsAssigner) {
    'use strict';

    return function (setPaymentMethodAction) {
        return wrapper.wrap(setPaymentMethodAction, function (originalAction, messageContainer) {
            if (quote.paymentMethod()) {
                agreementsAssigner(quote.paymentMethod());
            }

            return originalAction(messageContainer);
        });
    };
});
