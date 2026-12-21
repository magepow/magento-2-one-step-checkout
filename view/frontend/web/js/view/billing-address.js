/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define(
    [
        'jquery',
        'ko',
        'underscore',
        'Magento_Checkout/js/view/billing-address',
        'Magento_Checkout/js/model/quote',
        'Magento_Checkout/js/checkout-data',
        'Magepow_OnestepCheckout/js/model/one-step-checkout-data',
        'Magento_Checkout/js/action/create-billing-address',
        'Magento_Checkout/js/action/select-billing-address',
        'Magento_Customer/js/model/customer',
        'Magento_Checkout/js/action/set-billing-address',
        'Magento_Checkout/js/model/address-converter',
        'Magento_Checkout/js/model/payment/additional-validators',
        'Magento_Ui/js/model/messageList',
        'Magento_Checkout/js/model/checkout-data-resolver',
        'Magepow_OnestepCheckout/js/model/address/auto-complete',
        'uiRegistry',
        'mage/translate',
        'rjsResolver'
    ],
    function ($,
              ko,
              _,
              Component,
              quote,
              checkoutData,
              OneStepCheckoutData,
              createBillingAddress,
              selectBillingAddress,
              customer,
              setBillingAddressAction,
              addressConverter,
              additionalValidators,
              globalMessageList,
              checkoutDataResolver,
              addressAutoComplete,
              registry,
              $t,
              resolver) {
        'use strict';

        var observedElements = [],
            checkoutConfig = window.checkoutConfig || {},
            mageConfig = checkoutConfig.mageConfig || {},
            canShowBillingAddress = mageConfig.showBillingAddress;

        return Component.extend({
            defaults: {
                template: 'Magepow_OnestepCheckout/address/billing/form',
                actionsTemplate: 'Magepow_OnestepCheckout/address/billing/actions',
                formTemplate: 'Magepow_OnestepCheckout/address/billing/form',
                detailsTemplate: 'Magepow_OnestepCheckout/address/billing/details',
                links: {
                    isAddressFormVisible: '${$.billingAddressListProvider}:isNewAddressSelected'
                }
            },
            isCustomerLoggedIn: customer.isLoggedIn,
            quoteIsVirtual: quote.isVirtual(),
            isAddressSameAsShipping: ko.observable(true),

            canUseShippingAddress: ko.computed(function () {
                var shippingAddress = quote.shippingAddress();

                return !quote.isVirtual() && shippingAddress &&
                    typeof shippingAddress.canUseForBilling === 'function' &&
                    shippingAddress.canUseForBilling() && canShowBillingAddress;
            }),

            /**
             * @return {exports}
             */
            initialize: function () {
                var self = this;

                this._super();
                this.observe({
                    isAddressSameAsShipping: true
                });

                this.initFields();

                additionalValidators.registerValidator(this);

                registry.async('checkoutProvider')(function (checkoutProvider) {
                    var billingAddressData = checkoutData.getBillingAddressFromData();

                    if (billingAddressData) {
                        checkoutProvider.set(
                            'billingAddress',
                            $.extend({}, checkoutProvider.get('billingAddress'), billingAddressData)
                        );
                    }
                    checkoutProvider.on('billingAddress', function (billingAddressFormData) {
                        checkoutData.setBillingAddressFromData(billingAddressFormData);
                    });
                });

                quote.shippingAddress.subscribe(function (newAddress) {
                    if (self.isAddressSameAsShipping() && newAddress) {
                        selectBillingAddress(newAddress);
                    }
                });

                resolver(this.afterResolveDocument.bind(this));

                return this;
            },

            useShippingAddress: function () {
                if (this.isAddressSameAsShipping()) {
                    if (quote.shippingAddress()) {
                        selectBillingAddress(quote.shippingAddress());
                    }
                    checkoutData.setSelectedBillingAddress(null);
                    if (checkoutConfig.reloadOnBillingAddress) {
                        setBillingAddressAction(globalMessageList);
                    }
                } else {
                    this.updateAddress();
                }

                return true;
            },

            afterResolveDocument: function () {
                this.saveBillingAddress();

                addressAutoComplete.register('billing');
            },

            onAddressChange: function (address) {
                this._super(address);

                if (!this.isAddressSameAsShipping() && canShowBillingAddress) {
                    this.updateAddress();
                }
            },

            updateAddress: function () {
                var addressData = this.source.get('billingAddress'),
                    newBillingAddress;

                if (this.selectedAddress() && !this.isAddressFormVisible()) {
                    newBillingAddress = createBillingAddress(this.selectedAddress());
                    selectBillingAddress(newBillingAddress);
                    checkoutData.setSelectedBillingAddress(this.selectedAddress().getKey());
                } else if (addressData) {
                    newBillingAddress = createBillingAddress(addressData);
                    selectBillingAddress(newBillingAddress);
                    checkoutData.setSelectedBillingAddress(newBillingAddress.getKey());
                    checkoutData.setNewCustomerBillingAddress(addressData);
                    this.renderAddressDetails(addressData);
                }

                if (checkoutConfig.reloadOnBillingAddress) {
                    setBillingAddressAction(globalMessageList);
                }
            },

            /**
             * Render the billing address summary without injecting customer input as HTML.
             *
             * @param {Object} addressData
             * @return {void}
             */
            renderAddressDetails: function (addressData) {
                var street = addressData.street || {},
                    streetParts = [street['0'], street['1'], street['2']].filter(function (part) {
                        return typeof part !== 'undefined' && part !== null && part !== '';
                    }),
                    fullName = $.trim((addressData.firstname || '') + ' ' + (addressData.lastname || ''));

                if (!fullName || !street['0'] || !addressData.city || !addressData.telephone) {
                    return;
                }

                $('.billing-address-details-mgp .billing-address-detail-child')
                    .empty()
                    .append($('<div>').text(fullName))
                    .append($('<br>'), $('<br>'))
                    .append($('<div>').text(streetParts.join(' ')))
                    .append($('<br>'), $('<br>'))
                    .append($('<div>').text(
                        addressData.city + ', ' + (addressData.postcode || '')
                    ))
                    .append($('<br>'), $('<br>'))
                    .append(
                        $('<a>')
                            .attr('href', 'tel:' + addressData.telephone)
                            .text(addressData.telephone)
                    );

                $('.form-mgp-billing-address').hide();
                $('.billing-address-details-mgp').show();
            },

            editAddressBilling: function () {
                var detailsBilling = $('.billing-address-details-mgp'),
                    formBillingAddress = $('.form-mgp-billing-address');

                formBillingAddress.show();
                detailsBilling.hide();
            },

            cancelAddressEdit: function () {
                var checkBox = $('#billing-address-same-as-shipping-shared');

                if (checkBox.length) {
                    checkBox.trigger('click');
                }
                this.restoreBillingAddress();
            },

            initFields: function () {
                var self = this,
                    addressFields = mageConfig.addressFields || [],
                    fieldsetName = 'checkout.steps.shipping-step.billingAddress.billing-address-fieldset';

                $.each(addressFields, function (index, field) {
                    registry.async(fieldsetName + '.' + field)(self.bindHandler.bind(self));
                });

                return this;
            },

            bindHandler: function (element) {
                var self = this;

                if (element.component.indexOf('/group') !== -1) {
                    $.each(element.elems(), function (index, elem) {
                        registry.async(elem.name)(function () {
                            self.bindHandler(elem);
                        });
                    });
                } else {
                    element.on('value', this.saveBillingAddress.bind(this, element.index));
                    observedElements.push(element);
                }
            },

            saveBillingAddress: function (fieldName) {
                var addressFlat,
                    newBillingAddress;

                if (!this.isAddressSameAsShipping()) {
                    if (!canShowBillingAddress && !this.quoteIsVirtual) {
                        if (quote.shippingAddress()) {
                            selectBillingAddress(quote.shippingAddress());
                        }
                    } else if (this.isAddressFormVisible()) {
                        addressFlat = addressConverter.formDataProviderToFlatData(
                            this.collectObservedData(),
                            'billingAddress'
                        );

                        newBillingAddress = createBillingAddress(addressFlat);
                        selectBillingAddress(newBillingAddress);
                        checkoutData.setSelectedBillingAddress(newBillingAddress.getKey());
                        checkoutData.setNewCustomerBillingAddress(addressFlat);

                        if (checkoutConfig.reloadOnBillingAddress && (fieldName == 'country_id')) { //eslint-disable-line eqeqeq
                            setBillingAddressAction(globalMessageList);
                        }
                    }
                }
            },

            collectObservedData: function () {
                var observedValues = {};

                $.each(observedElements, function (index, field) {
                    observedValues[field.dataScope] = field.value();
                });

                return observedValues;
            },

            validate: function () {
                if (this.isAddressSameAsShipping()) {
                    OneStepCheckoutData.setData('same_as_shipping', true);
                    return true;
                }

                if (!this.isAddressFormVisible()) {
                    return true;
                }

                this.source.set('params.invalid', false);
                this.source.trigger('billingAddress.data.validate');

                if (this.source.get('billingAddress.custom_attributes')) {
                    this.source.trigger('billingAddress.custom_attributes.data.validate');
                }

                OneStepCheckoutData.setData('same_as_shipping', false);
                return !this.source.get('params.invalid');
            },

            getAddressTemplate: function () {
                return 'Magepow_OnestepCheckout/address/billing/form';
            }
        });
    }
);
