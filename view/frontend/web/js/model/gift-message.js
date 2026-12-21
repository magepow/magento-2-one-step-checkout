/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'jquery',
    'ko',
    'uiElement',
    'underscore',
    'mage/translate'
], function ($, ko, uiElement, _, $t) {
    'use strict';

    var provider = uiElement();

    return function () {
        var model = {
            observables: {},
            initialize: function () {
                var checkoutConfig = window.checkoutConfig || {},
                    mageConfig = checkoutConfig.mageConfig || {},
                    giftMessageOptions = mageConfig.giftMessageOptions || {},
                    giftMessage = giftMessageOptions.giftMessage || {},
                    message = giftMessage.hasOwnProperty('orderLevel') ?
                        giftMessage.orderLevel : null;

                this.getObservable('alreadyAdded')(false);
                if (_.isObject(message)) {
                    this.getObservable('recipient')(message.recipient);
                    this.getObservable('sender')(message.sender);
                    this.getObservable('message')(message.message);
                    this.getObservable('alreadyAdded')(true);
                }
            },
            getObservable: function (key) {
                this.initObservable('message-orderLevel', key);

                return provider[this.getUniqueKey('message-orderLevel', key)];
            },
            initObservable: function (node, key) {
                if (node && !this.observables.hasOwnProperty(node)) {
                    this.observables[node] = [];
                }
                if (key && this.observables[node].indexOf(key) === -1) {
                    this.observables[node].push(key);
                    provider.observe(this.getUniqueKey(node, key));
                }
            },
            getUniqueKey: function (node, key) {
                return node + '-' + key;
            },
            getConfigValue: function (key) {
                var checkoutConfig = window.checkoutConfig || {},
                    mageConfig = checkoutConfig.mageConfig || {},
                    giftMessageOptions = mageConfig.giftMessageOptions || {};

                return giftMessageOptions.hasOwnProperty(key) ? giftMessageOptions[key] : null;
            },

            /**
             * Check if gift message can be displayed.
             *
             * @returns {Boolean}
             */
            isGiftMessageAvailable: function () {
                return this.getConfigValue('isOrderLevelGiftOptionsEnabled');
            },

            /**
             * Show message below order summary.
             *
             * @param {String} type
             * @param {String} message
             */
            showMessage: function (type, message) {
                var container = $('#opc-sidebar .block.items-in-cart'),
                    messageElement;

                if (!container.length) {
                    return;
                }

                messageElement = $('<div>', {
                    'class': 'message ' + type
                }).append($('<span>').text($t(message)));

                container.before(messageElement);
                setTimeout(function () {
                    $('#opc-sidebar .opc-block-summary .message.' + type).remove();
                }, 3000);
            }
        };

        model.initialize();

        return model;
    };
});
