/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'jquery',
    'underscore',
    'Magento_Checkout/js/model/quote',
    'Magento_Checkout/js/model/url-builder',
    'mage/storage',
    'Magento_Checkout/js/model/error-processor',
    'Magento_Customer/js/model/customer',
    'Magento_Checkout/js/model/full-screen-loader',
    'Magento_CheckoutAgreements/js/model/agreements-assigner',
    'Magepow_OnestepCheckout/js/model/guest-email-resolver'
], function (
    $,
    _,
    quote,
    urlBuilder,
    storage,
    errorProcessor,
    customer,
    fullScreenLoader,
    agreementsAssigner,
    guestEmailResolver
) {
    'use strict';

    return function (messageContainer) {
        var serviceUrl,
            payload,
            guestEmail,
            paymentMethod = quote.paymentMethod(),
            paymentData;

        if (!paymentMethod) {
            return $.Deferred().reject();
        }

        paymentData = _.extend({}, paymentMethod);
        agreementsAssigner(paymentData);

        /**
         * Checkout for guest and registered customer.
         */
        if (!customer.isLoggedIn()) {
            guestEmail = guestEmailResolver.resolveGuestEmail();
            if (!guestEmail) {
                guestEmailResolver.focusGuestEmail();

                return $.Deferred().reject();
            }

            serviceUrl = urlBuilder.createUrl('/guest-carts/:cartId/set-payment-information', {
                cartId: quote.getQuoteId()
            });
            payload = {
                cartId: quote.getQuoteId(),
                email: guestEmail,
                paymentMethod: paymentData
            };
        } else {
            serviceUrl = urlBuilder.createUrl('/carts/mine/set-payment-information', {});
            payload = {
                cartId: quote.getQuoteId(),
                paymentMethod: paymentData
            };
        }
        fullScreenLoader.startLoader();

        return storage.post(
            serviceUrl, JSON.stringify(payload)
        ).fail(function (response) {
            errorProcessor.process(response, messageContainer);
        }).always(function () {
            fullScreenLoader.stopLoader();
        });
    };
});
