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

    var rejectDeferred,
        scrollToError,
        placeOrder,
        placeBraintreeOrder;

    /**
     * Reject a deferred with the given response.
     *
     * @param {jQuery.Deferred} deferred
     * @param {*} response
     * @return {void}
     */
    rejectDeferred = function (deferred, response) {
        deferred.reject(response);
    };

    /**
     * Scroll to the first visible checkout error message.
     *
     * @return {void}
     */
    scrollToError = function () {
        if ($('.message-error').length) {
            $('html, body').scrollTop(
                $('.message-error:visible:first').closest('div').offset().top - $(window).height() / 2
            );
        }
    };

    /**
     * Place the order through the original action.
     *
     * @param {jQuery.Deferred} deferred
     * @param {Function} originalAction
     * @param {Object} paymentData
     * @param {*} messageContainer
     * @return {void}
     */
    placeOrder = function (deferred, originalAction, paymentData, messageContainer) {
        originalAction(paymentData, messageContainer).done(function (result) {
            deferred.resolve(result);
        }).fail(function (response) {
            scrollToError();
            rejectDeferred(deferred, response);
        });
    };

    /**
     * Persist checkout information and then place a Braintree PayPal order.
     *
     * @param {jQuery.Deferred} deferred
     * @param {Function} originalAction
     * @param {Object} paymentData
     * @param {*} messageContainer
     * @return {void}
     */
    placeBraintreeOrder = function (deferred, originalAction, paymentData, messageContainer) {
        setCheckoutInformationAction().done(function () {
            originalAction(paymentData, messageContainer).done(function (result) {
                deferred.resolve(result);
            }).fail(function (response) {
                rejectDeferred(deferred, response);
            });
        }).fail(function (response) {
            rejectDeferred(deferred, response);
        });
    };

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
                formKey = window.checkoutConfig && window.checkoutConfig.formKey ||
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
                    rejectDeferred(deferred, response);
                    return;
                }

                if (paymentData && paymentData.method === 'braintree_paypal') {
                    placeBraintreeOrder(deferred, originalAction, paymentData, messageContainer);
                } else {
                    placeOrder(deferred, originalAction, paymentData, messageContainer);
                }
            }).fail(function (response) {
                rejectDeferred(deferred, response);
            });

            return deferred.promise();
        });
    };
});
