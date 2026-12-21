/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'ko',
    'underscore',
    'Magento_Checkout/js/model/quote',
    'mage/storage',
    'Magento_Checkout/js/model/error-processor',
    'Magento_Checkout/js/action/select-billing-address',
    'Magento_Checkout/js/model/resource-url-manager',
    'Magento_Customer/js/model/customer'
], function (
    ko,
    _,
    quote,
    storage,
    errorProcessor,
    selectBillingAddressAction,
    resourceUrlManager,
    customer
) {
    'use strict';

    return {
        /**
         * @return {jQuery.Deferred}
         */
        saveShippingInformation: function () {
            var payload,
                shippingMethod = quote.shippingMethod(),
                billingAddress;

            if (!quote.billingAddress()) {
                selectBillingAddressAction(quote.shippingAddress());
            }

            billingAddress = quote.billingAddress();

            if (!customer.isLoggedIn() && billingAddress) {
                if (!_.isUndefined(billingAddress.street)) {
                    if (billingAddress.street.length === 0) {
                        delete billingAddress.street;
                    }
                } else {
                    delete billingAddress.street;
                }
            }

            payload = {
                addressInformation: {
                    'shipping_address': quote.shippingAddress(),
                    'billing_address': quote.billingAddress(),
                    'shipping_method_code': shippingMethod ? shippingMethod['method_code'] : null,
                    'shipping_carrier_code': shippingMethod ? shippingMethod['carrier_code'] : null
                }
            };
            return storage.post(
                resourceUrlManager.getUrlForSetShippingInformation(quote),
                JSON.stringify(payload)
            ).fail(
                function (response) {
                    errorProcessor.process(response);
                }
            );
        }
    };
});
