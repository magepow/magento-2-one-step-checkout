/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'Magento_Checkout/js/model/quote',
    'Magento_Customer/js/model/customer',
    'Magepow_OnestepCheckout/js/model/guest-email-resolver'
], function (quote, customer, guestEmailResolver) {
    'use strict';

    /**
     * Defer Mollie payment-method saves until a guest email is available.
     *
     * @param {Function} SavePaymentMethod
     * @return {Function}
     */
    return function (SavePaymentMethod) {
        return SavePaymentMethod.extend({
            /**
             * @inheritdoc
             */
            savePaymentMethod: function (method) {
                var self = this;

                if (customer.isLoggedIn() || guestEmailResolver.resolveGuestEmail()) {
                    this._waitingForGuestEmail = false;
                    if (this._guestEmailWatcherCancel) {
                        this._guestEmailWatcherCancel();
                        this._guestEmailWatcherCancel = null;
                    }

                    return this._super(method);
                }

                this._waitingForGuestEmail = true;
                this._pendingMollieMethod = method;

                if (!this._guestEmailWatcherCancel) {
                    this._guestEmailWatcherCancel = guestEmailResolver.waitForGuestEmail(function () {
                        var pendingMethod = self._pendingMollieMethod;

                        self._guestEmailWatcherCancel = null;
                        self._waitingForGuestEmail = false;
                        self._pendingMollieMethod = null;

                        if (pendingMethod) {
                            self.savePaymentMethod(pendingMethod);
                        }
                    });
                }
            }
        });
    };
});
