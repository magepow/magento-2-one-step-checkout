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
    'Magento_Customer/js/model/customer'
], function ($, quote, checkoutData, customer) {
    'use strict';

    var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
        waiters = [],
        listenerAttached = false;

    /**
     * Check whether the given string is a usable email address.
     *
     * @param {String} email
     * @return {Boolean}
     */
    function isValidEmail(email) {
        return !!email && emailPattern.test(email);
    }

    /**
     * Return the checkout email input wrapping the current value, or null if
     * the input is not rendered yet.
     *
     * @return {String|null}
     */
    function getInputEmail() {
        var $input = $('#customer-email:visible').first();

        if (!$input.length) {
            $input = $('#customer-email').first();
        }

        if (!$input.length) {
            return null;
        }

        return ($input.val() || '').trim();
    }

    /**
     * Persist a valid guest email for all checkout requests and storage.
     *
     * @param {String} email
     * @return {void}
     */
    function syncEmail(email) {
        quote.guestEmail = email;

        if (checkoutData.getInputFieldEmailValue() !== email) {
            checkoutData.setInputFieldEmailValue(email);
        }
        if (checkoutData.getValidatedEmailValue() !== email) {
            checkoutData.setValidatedEmailValue(email);
        }
    }

    /**
     * Resolve and synchronize the guest email required by guest checkout
     * requests.
     *
     * @return {String}
     */
    function resolveGuestEmail() {
        var inputEmail,
            email;

        if (customer.isLoggedIn()) {
            return '';
        }

        inputEmail = getInputEmail();
        if (inputEmail) {
            if (!isValidEmail(inputEmail)) {
                quote.guestEmail = null;

                return '';
            }

            syncEmail(inputEmail);

            return inputEmail;
        }

        email = (
            quote.guestEmail ||
            checkoutData.getValidatedEmailValue() ||
            checkoutData.getInputFieldEmailValue() ||
            ''
        ).trim();

        if (!isValidEmail(email)) {
            return '';
        }

        syncEmail(email);

        return email;
    }

    /**
     * Detach the DOM listener used while waiters are registered.
     *
     * @return {void}
     */
    function detachListener() {
        if (!listenerAttached) {
            return;
        }

        $(document).off('input change focusout', '#customer-email', notifyGuestEmailChanged);
        listenerAttached = false;
    }

    /**
     * Notify pending callers once a valid guest email is available.
     *
     * @return {void}
     */
    function notifyGuestEmailChanged() {
        var email,
            pending;

        if (!waiters.length) {
            detachListener();

            return;
        }

        email = resolveGuestEmail();
        if (!email) {
            return;
        }

        pending = waiters.slice();
        waiters = [];

        if (!waiters.length) {
            detachListener();
        }

        pending.forEach(function (waiter) {
            waiter.callback(email);
        });
    }

    /**
     * Register the shared DOM listener used to wake waiters.
     *
     * @return {void}
     */
    function attachListener() {
        if (listenerAttached) {
            return;
        }

        $(document).on('input change focusout', '#customer-email', notifyGuestEmailChanged);
        listenerAttached = true;
    }

    /**
     * Run a callback as soon as a valid guest email is available.
     *
     * @param {Function} callback
     * @return {Function} Cancel function
     */
    function waitForGuestEmail(callback) {
        var email = resolveGuestEmail(),
            waiter;

        if (email) {
            callback(email);

            return function () {};
        }

        waiter = {callback: callback};
        waiters.push(waiter);
        attachListener();

        return function () {
            var index = waiters.indexOf(waiter);

            if (index !== -1) {
                waiters.splice(index, 1);
            }
            if (!waiters.length) {
                detachListener();
            }
        };
    }

    /**
     * Focus the guest email field so the customer can complete it.
     *
     * @return {void}
     */
    function focusGuestEmail() {
        var $email = $('#customer-email:visible').first();

        if (!$email.length) {
            $email = $('#customer-email').first();
        }
        if ($email.length) {
            $email.trigger('focus');
        }
    }

    // Populate quote.guestEmail as early as possible from persisted checkout
    // data to avoid races with components that initialize before the email UI.
    resolveGuestEmail();

    return {
        isValidEmail: isValidEmail,
        resolveGuestEmail: resolveGuestEmail,
        notifyGuestEmailChanged: notifyGuestEmailChanged,
        waitForGuestEmail: waitForGuestEmail,
        focusGuestEmail: focusGuestEmail
    };
});
