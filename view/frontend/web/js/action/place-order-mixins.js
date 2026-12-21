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
    'mage/url',
    'Magepow_OnestepCheckout/js/action/set-checkout-information'
], function ($, wrapper, url, setCheckoutInformationAction) {
    'use strict';

    /**
     * Persist the one step checkout fields that are stored in the session before
     * submitting the order, and keep the original place order promise contract.
     *
     * @param {Function} placeOrderAction
     * @return {Function}
     */
    return function (placeOrderAction) {
        return wrapper.wrap(placeOrderAction, function (originalAction, paymentData, messageContainer) {
            var deferred = $.Deferred(),
                formKey = (window.checkoutConfig && window.checkoutConfig.formKey) ||
                    $('input[name="form_key"]').val() ||
                    window.FORM_KEY || '',
                deliveryComment = $('#comments').val(),
                orderComment = $('[name="order_comment"]').val(),
                deliveryTime = $('#onestepcheckout-delivery-time').val(),
                isSubscribed = $('#place-order-newsletter').is(':checked'),
                payload = {
                    form_key: formKey,
                    order_comment: orderComment !== undefined ? orderComment : '',
                    deliveryTime: deliveryTime !== undefined ? deliveryTime : '',
                    deliveryComment: deliveryComment !== undefined ? deliveryComment : '',
                    is_subscribed: isSubscribed ? '1' : ''
                };

            $.ajax({
                url: url.build('onestepcheckout/index/save'),
                data: payload,
                dataType: 'json',
                type: 'POST'
            }).done(function (response) {
                if (response && response.success === false) {
                    deferred.reject(response);
                    return;
                }

                if (paymentData && paymentData.method === 'braintree_paypal') {
                    setCheckoutInformationAction().done(function () {
                        originalAction(paymentData, messageContainer).done(function (result) {
                            deferred.resolve(result);
                        }).fail(function (response) {
                            deferred.reject(response);
                        });
                    }).fail(function (response) {
                        deferred.reject(response);
                    });
                } else {
                    originalAction(paymentData, messageContainer).done(function (result) {
                        deferred.resolve(result);
                    }).fail(function (response) {
                        if ($('.message-error').length) {
                            $('html, body').scrollTop(
                                $('.message-error:visible:first').closest('div').offset().top - $(window).height() / 2
                            );
                        }
                        deferred.reject(response);
                    });
                }
            }).fail(function (response) {
                deferred.reject(response);
            });

            return deferred.promise();
        });
    };
});
