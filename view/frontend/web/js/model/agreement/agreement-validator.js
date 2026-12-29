/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'jquery',
    'mage/validation'
], function ($) {
    'use strict';

    var activePaymentAgreements = '.payment-method._active div.checkout-agreements input',
        reviewAgreements = '.onestepcheckout-place-order-wrapper div.checkout-agreements input';

    return {
        /**
         * Validate checkout agreements.
         *
         * This validator is used when the terms and conditions block is displayed
         * in the review/sidebar area, while the core validator is used for the
         * payment area. Supporting both locations keeps third-party payment
         * renderers (such as Stripe) working regardless of where Magepow shows
         * the agreements.
         *
         * @param {Boolean} [hideError]
         * @returns {Boolean}
         */
        validate: function (hideError) {
            var checkoutConfig = window.checkoutConfig || {},
                agreementsConfig = checkoutConfig.checkoutAgreements || {},
                inputs,
                isValid = true;

            if (!agreementsConfig.isEnabled) {
                return true;
            }

            inputs = $(activePaymentAgreements).add($(reviewAgreements));

            if (!inputs.length) {
                return true;
            }

            inputs.each(function (index, element) {
                if (!$.validator.validateSingleElement(element, {
                    errorElement: 'div',
                    hideError: hideError || false
                })) {
                    isValid = false;
                }
            });

            return isValid;
        }
    };
});
