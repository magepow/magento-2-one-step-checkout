/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'jquery',
    'Magento_Checkout/js/view/form/element/email',
    'Magento_Customer/js/model/customer',
    'Magepow_OnestepCheckout/js/model/one-step-checkout-data',
    'Magento_Checkout/js/model/payment/additional-validators',
    'Magepow_OnestepCheckout/js/action/check-email-availability',
    'Magento_Checkout/js/checkout-data',
    'Magento_Checkout/js/model/quote',
    'Magepow_OnestepCheckout/js/model/guest-email-resolver',
    'mage/validation'
], function (
    $,
    Component,
    customer,
    OneStepCheckoutData,
    additionalValidators,
    checkEmailAvailability,
    checkoutData,
    quote,
    guestEmailResolver
) {
    'use strict';

    var checkoutConfig = window.checkoutConfig || {},
        mageConfig = checkoutConfig.mageConfig || {},
        registerConfig = mageConfig.register || {},
        cacheKey = 'form_register_chechbox',
        allowGuestCheckout = mageConfig.allowGuestCheckout,
        passwordMinLength = registerConfig.dataPasswordMinLength || 8,
        passwordMinCharacter = registerConfig.dataPasswordMinCharacterSets || 3,
        customerEmailElement = '.form-login #customer-email',
        emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (!customer.isLoggedIn() && !allowGuestCheckout) {
        OneStepCheckoutData.setData(cacheKey, true);
    }

    return Component.extend({
        defaults: {
            email: checkoutData.getInputFieldEmailValue(),
            template: 'Magepow_OnestepCheckout/form/element/email',
            isLoginVisible: false
        },
        checkDelay: 0,
        savingEmailRequest: null,
        dataPasswordMinLength: passwordMinLength,
        dataPasswordMinCharacterSets: passwordMinCharacter,

        initialize: function () {
            this._super();
            this.syncGuestEmail(true);

            additionalValidators.registerValidator(this);
        },

        /**
         * Synchronize quote.guestEmail with the current or persisted guest email.
         *
         * @param {Boolean} allowPersistedFallback
         * @return {String}
         */
        syncGuestEmail: function (allowPersistedFallback) {
            var email;

            if (customer.isLoggedIn()) {
                return '';
            }

            email = (this.email() || '').trim();
            if (!email && allowPersistedFallback) {
                email = (
                    checkoutData.getValidatedEmailValue() ||
                    checkoutData.getInputFieldEmailValue() ||
                    ''
                ).trim();
            }

            if (email && emailPattern.test(email)) {
                quote.guestEmail = email;
                checkoutData.setValidatedEmailValue(email);
                guestEmailResolver.notifyGuestEmailChanged();

                return email;
            }

            quote.guestEmail = null;
            if (!email) {
                checkoutData.setValidatedEmailValue('');
            }

            return '';
        },

        /**
         * Sync guest email when the email observable changes.
         *
         * @return {void}
         */
        emailHasChanged: function () {
            this._super();
            this.syncGuestEmail(false);
        },

        initObservable: function () {
            this._super()
                .observe({
                    isCheckboxRegisterVisible: allowGuestCheckout,
                    isRegisterVisible: OneStepCheckoutData.getData(cacheKey)
                });

            this.isRegisterVisible.subscribe(function (newValue) {
                OneStepCheckoutData.setData(cacheKey, newValue);
            });

            return this;
        },

        /**
         * Check email existing.
         */
        checkEmailAvailability: function () {
            var self = this;

            this.validateRequest();
            this.isLoading(true);
            this.checkRequest = checkEmailAvailability(this.email());
            this.checkRequest.done(function (isEmailAvailable) {
                self.isPasswordVisible(!isEmailAvailable);
            }).fail(function () {
                self.isPasswordVisible(false);
            }).always(function () {
                self.isLoading(false);
            });
        },

        validate: function (type) {
            var selector,
                passwordSelector,
                password,
                confirm,
                result;

            if (customer.isLoggedIn() || !this.isRegisterVisible() || this.isPasswordVisible()) {
                OneStepCheckoutData.setData('register', false);
                OneStepCheckoutData.setData('password', '');
                return true;
            }

            if (typeof type !== 'undefined') {
                selector = $('#onestepcheckout-' + type);
                selector.parents('form').validation();
            }

            passwordSelector = $('#onestepcheckout-password');
            passwordSelector.parents('form').validation();

            password = !!passwordSelector.valid();
            confirm = !!$('#onestepcheckout-password-confirmation').valid();

            result = password && confirm;
            if (result) {
                OneStepCheckoutData.setData('register', true);
                OneStepCheckoutData.setData('password', passwordSelector.val());
            } else if (!password) {
                $('#onestepcheckout-password').trigger('focus');
            } else if (!confirm) {
                $('#onestepcheckout-password-confirmation').trigger('focus');
            }

            return result;
        },

        /**
         * Move label element when input has value.
         */
        hasValue: function () {
            if (mageConfig.isUsedMaterialDesign) {
                $(customerEmailElement).val() ?
                    $(customerEmailElement).addClass('active') :
                    $(customerEmailElement).removeClass('active');
            }
        }
    });
});
