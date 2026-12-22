/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'jquery',
    'mage/utils/wrapper',
    'Magento_Customer/js/model/customer',
    'Magepow_OnestepCheckout/js/model/guest-email-resolver'
], function ($, wrapper, customer, guestEmailResolver) {
    'use strict';

    /**
     * Defer guest set-payment-information requests until a valid guest email is
     * available instead of sending an empty email that the API rejects.
     *
     * @param {Function} originalAction
     * @return {Function}
     */
    return function (originalAction) {
        return wrapper.wrap(originalAction, function (originalSetPaymentInformation, messageContainer, paymentData, skipBilling) {
            var deferred;

            if (customer.isLoggedIn() || guestEmailResolver.resolveGuestEmail()) {
                return originalSetPaymentInformation(messageContainer, paymentData, skipBilling);
            }

            deferred = $.Deferred();
            guestEmailResolver.waitForGuestEmail(function () {
                originalSetPaymentInformation(messageContainer, paymentData, skipBilling)
                    .done(function (result) {
                        deferred.resolve(result);
                    })
                    .fail(function (response) {
                        deferred.reject(response);
                    });
            });

            return deferred.promise();
        });
    };
});
