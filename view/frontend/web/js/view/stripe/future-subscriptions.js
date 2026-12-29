/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 *
 * Null-safe replacement for StripeIntegration_Payments/js/view/checkout/future_subscriptions.
 * The Stripe component reads window.checkoutConfig.payment.stripe_payments directly when it is
 * defined, which throws when Stripe is not initialized or its checkout config is unavailable.
 */
define(
    [
        'ko',
        'Magento_Checkout/js/view/summary/abstract-total',
        'Magento_Checkout/js/model/quote',
        'StripeIntegration_Payments/js/action/get-future-subscriptions'
    ],
    function (ko, Component, quote, getFutureSubscriptions) {
        'use strict';

        var getStripeConfig = function () {
            return window.checkoutConfig &&
                window.checkoutConfig.payment &&
                window.checkoutConfig.payment.stripe_payments ?
                window.checkoutConfig.payment.stripe_payments : {};
        };

        return Component.extend({
            defaults: {
                isFullTaxSummaryDisplayed: window.checkoutConfig &&
                    window.checkoutConfig.isFullTaxSummaryDisplayed || false,
                template: 'StripeIntegration_Payments/checkout/future_subscriptions',
                futureSubscriptions: ko.observable(getStripeConfig().futureSubscriptions || null),
                hasFutureSubscriptions: ko.observable(!!getStripeConfig().hasFutureSubscriptions),
                fetching: ko.observable(false)
            },
            totals: quote.getTotals(),
            isTaxDisplayedInGrandTotal: window.checkoutConfig &&
                window.checkoutConfig.includeTaxInGrandTotal || false,

            initialize: function () {
                this._super();

                this.observe(['futureSubscriptions', 'hasFutureSubscriptions']);
                this.futureSubscriptions(getStripeConfig().futureSubscriptions || null);
                this.hasFutureSubscriptions(!!getStripeConfig().hasFutureSubscriptions);

                this.canDisplay = ko.computed(function () {
                    return this.hasFutureSubscriptions();
                }, this);

                this.getTitle = ko.computed(function () {
                    return this.getData('title');
                }, this);

                this.getStartDateLabel = ko.computed(function () {
                    return this.getData('start_date_label');
                }, this);

                this.getFrequencyLabel = ko.computed(function () {
                    return this.getData('frequency_label');
                }, this);

                this.getFormattedAmount = ko.computed(function () {
                    return this.getData('formatted_amount');
                }, this);

                this.futureSubscriptions(this.getFutureSubscriptions());

                var grandTotal = quote.totals().grand_total;

                quote.totals.subscribe(function (totals) {
                    if (grandTotal == totals.grand_total) {
                        return;
                    }

                    grandTotal = totals.grand_total;
                    this.refresh(quote);
                }, this);

                if (quote.isVirtual()) {
                    quote.billingAddress.subscribe(function (billingAddress) {
                        if (billingAddress && this.hasFutureSubscriptions()) {
                            this.refresh(quote);
                        }
                    }, this);
                } else {
                    quote.shippingAddress.subscribe(function (shippingAddress) {
                        if (shippingAddress && this.hasFutureSubscriptions()) {
                            this.refresh(quote);
                        }
                    }, this);
                }
            },

            getFutureSubscriptions: function () {
                var config = getStripeConfig();

                if (config.hasFutureSubscriptions && config.futureSubscriptions) {
                    return config.futureSubscriptions;
                }

                return null;
            },

            refresh: function () {
                if (!this.getFutureSubscriptions()) {
                    return;
                }

                if (this.fetching()) {
                    return;
                }

                var self = this;
                this.fetching(true);

                getFutureSubscriptions(quote)
                    .always(function () {
                        self.fetching(false);
                    })
                    .done(function (subscriptions) {
                        try {
                            var data = JSON.parse(subscriptions);

                            getStripeConfig().futureSubscriptions = data;
                            self.futureSubscriptions(data);
                        } catch (e) {
                            console.warn('Could not retrieve future subscriptions details: ' + e.message);
                            self.futureSubscriptions(getStripeConfig().futureSubscriptions || null);
                        }
                    })
                    .fail(function (xhr) {
                        console.warn('Could not retrieve future subscriptions details: ' +
                            (xhr && xhr.responseText ? xhr.responseText : 'unknown error'));
                    });
            },

            getData: function (key) {
                var config = this.futureSubscriptions();

                if (config == null) {
                    return '';
                }

                if (key in config) {
                    return config[key];
                }

                return '';
            },

            config: function () {
                return getStripeConfig();
            }
        });
    }
);
