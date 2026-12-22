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
    'Magento_Checkout/js/checkout-data',
    'Magento_Customer/js/model/customer',
    'mage/validation'
], function ($, quote, checkoutData, customer) {
    'use strict';

    var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    /**
     * Resolve and synchronize the guest email required by Hosted Checkout requests.
     *
     * @return {String}
     */
    function resolveGuestEmail() {
        var $input = $('#customer-email:visible').first(),
            email;

        if (!$input.length) {
            $input = $('#customer-email').first();
        }

        if ($input.length) {
            email = ($input.val() || '').trim();
        } else {
            email = (
                quote.guestEmail ||
                checkoutData.getInputFieldEmailValue() ||
                checkoutData.getValidatedEmailValue() ||
                ''
            ).trim();
        }

        if (!email || !emailPattern.test(email)) {
            return '';
        }

        quote.guestEmail = email;
        checkoutData.setInputFieldEmailValue(email);
        checkoutData.setValidatedEmailValue(email);

        return email;
    }

    return function (TnsHostedComponent) {
        return TnsHostedComponent.extend({
            /**
             * Check whether the given string is a usable guest email address.
             *
             * @param {String} email
             * @return {Boolean}
             */
            isValidEmail: function (email) {
                return !!email && emailPattern.test(email);
            },

            /**
             * Resolve the current guest email and persist it for checkout actions.
             *
             * @return {String}
             */
            getGuestEmail: function () {
                return resolveGuestEmail();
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

                if (this._guestEmailWatcher) {
                    return;
                }

                this._guestEmailWatcher = function () {
                    var email = ($(this).val() || '').trim(),
                        paymentMethod = quote.paymentMethod();

                    if (!self._waitingForGuestEmail || !self.isValidEmail(email)) {
                        return;
                    }

                    quote.guestEmail = email;
                    checkoutData.setInputFieldEmailValue(email);
                    checkoutData.setValidatedEmailValue(email);

                    if (paymentMethod &&
                        paymentMethod.method === self.getCode() &&
                        self.isChecked() === self.getCode()
                    ) {
                        self.stopWatchingGuestEmail();
                        self._waitingForGuestEmail = false;
                        self.savePaymentAndCheckout();
                    }
                };
                $(document).on('input change focusout', '#customer-email', this._guestEmailWatcher);
            },

            /**
             * Stop watching the email field.
             *
             * @return {void}
             */
            stopWatchingGuestEmail: function () {
                if (this._guestEmailWatcher) {
                    $(document).off('input change focusout', '#customer-email', this._guestEmailWatcher);
                    this._guestEmailWatcher = null;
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
