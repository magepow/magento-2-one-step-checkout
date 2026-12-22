/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'jquery',
    'Magento_Checkout/js/model/quote',
    'Magento_Customer/js/model/customer',
    'Magepow_OnestepCheckout/js/model/guest-email-resolver'
], function ($, quote, customer, guestEmailResolver) {
    'use strict';

    return function (TnsHostedComponent) {
        return TnsHostedComponent.extend({
            /**
             * Check whether the given string is a usable guest email address.
             *
             * @param {String} email
             * @return {Boolean}
             */
            isValidEmail: function (email) {
                return guestEmailResolver.isValidEmail(email);
            },

            /**
             * Resolve the current guest email and persist it for checkout actions.
             *
             * @return {String}
             */
            getGuestEmail: function () {
                return guestEmailResolver.resolveGuestEmail();
            },

            /**
             * Display the checkout validation error and focus the email field.
             *
             * @return {void}
             */
            showGuestEmailError: function () {
                var $email = $('#customer-email:visible').first(),
                    $form;

                if (!$email.length) {
                    $email = $('#customer-email').first();
                }
                if (!$email.length) {
                    return;
                }

                $form = $email.closest('form');
                if (typeof $form.validation === 'function') {
                    $form.validation();
                    if (typeof $email.valid === 'function') {
                        $email.valid();
                    }
                }
                $email.trigger('focus');
            },

            /**
             * Watch the email field until a valid guest email is available.
             *
             * @return {void}
             */
            watchGuestEmail: function () {
                var self = this;

                if (this._guestEmailWatcherCancel) {
                    return;
                }

                this._guestEmailWatcherCancel = guestEmailResolver.waitForGuestEmail(function () {
                    var paymentMethod = quote.paymentMethod();

                    if (!self._waitingForGuestEmail) {
                        self.stopWatchingGuestEmail();

                        return;
                    }

                    self.stopWatchingGuestEmail();
                    self._waitingForGuestEmail = false;

                    if (paymentMethod &&
                        paymentMethod.method === self.getCode() &&
                        self.isChecked() === self.getCode()
                    ) {
                        self.savePaymentAndCheckout();
                    }
                });
            },

            /**
             * Stop watching the email field.
             *
             * @return {void}
             */
            stopWatchingGuestEmail: function () {
                if (this._guestEmailWatcherCancel) {
                    this._guestEmailWatcherCancel();
                    this._guestEmailWatcherCancel = null;
                }
            },

            /**
             * Guard Hosted Checkout auto-submission until a guest email is available.
             *
             * @return {Boolean|*}
             */
            savePaymentAndCheckout: function () {
                if (!customer.isLoggedIn() && !this.getGuestEmail()) {
                    this._waitingForGuestEmail = true;
                    this.watchGuestEmail();
                    this.showGuestEmailError();

                    return false;
                }

                this._waitingForGuestEmail = false;
                this.stopWatchingGuestEmail();

                return this._super();
            }
        });
    };
});
