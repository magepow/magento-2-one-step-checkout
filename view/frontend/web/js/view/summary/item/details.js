/**
 * details
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'underscore',
    'jquery',
    'Magento_Checkout/js/view/summary/item/details',
    'Magento_Checkout/js/model/quote',
    'Magepow_OnestepCheckout/js/action/update-item',
    'Magepow_OnestepCheckout/js/action/gift-message-item',
    'mage/url',
    'mage/translate',
    'Magento_Ui/js/modal/modal'
], function (_, $, Component, quote, updateItemAction, giftMessageItem, url, $t, modal) {
    'use strict';

    var checkoutConfig = window.checkoutConfig || {},
        mageConfig = checkoutConfig.mageConfig || {},
        products = checkoutConfig.quoteItemData || [],
        qtyIncrements = mageConfig.qtyIncrements || {};

    return Component.extend({
        defaults: {
            template: 'Magepow_OnestepCheckout/summary/item/details'
        },
        updateQtyDelay: 500,
        updateQtyTimeout: 0,

        getProductUrl: function (parent) {
            var productList = _.isArray(products) ? products : _.values(products),
                item = _.find(productList, function (product) {
                    return parent && product.item_id == parent.item_id; //eslint-disable-line eqeqeq
                });

            if (item && item.hasOwnProperty('product') &&
                item.product.hasOwnProperty('request_path') && item.product.request_path
            ) {
                return url.build(item.product.request_path);
            }

            return false;
        },

        /**
         * Parse item options and sanitize their rendered values.
         *
         * @param {Object} parent
         * @return {Array}
         */
        getOptions: function (parent) {
            var options = parent && parent.options,
                self = this;

            if (typeof options === 'string') {
                try {
                    options = JSON.parse(options);
                } catch (e) {
                    options = [];
                }
            }

            if (!_.isArray(options)) {
                return [];
            }

            return _.map(options, function (option) {
                var result = _.extend({}, option);

                result.sanitizedHtml = self.sanitizeOptionHtml(option);

                return result;
            });
        },

        /**
         * Remove unsafe markup and attributes from a rendered product option.
         *
         * @param {Object} option
         * @return {String}
         */
        sanitizeOptionHtml: function (option) {
            var html = option && (option.full_view || option.value),
                parser,
                doc,
                body;

            if (typeof html !== 'string' || !html) {
                return '';
            }

            if (typeof DOMParser === 'undefined') {
                return $('<div>').text(html).html();
            }

            parser = new DOMParser();
            doc = parser.parseFromString(html, 'text/html');
            body = doc.body;
            $(body).find('script,style,iframe,object,embed,link,meta,base,form,' +
                'input,button,textarea,select').remove();
            $(body).find('*').addBack().each(function () {
                var i,
                    attr,
                    name,
                    value;

                if (!this.attributes) {
                    return;
                }
                for (i = this.attributes.length - 1; i >= 0; i--) {
                    attr = this.attributes[i];
                    name = attr.name.toLowerCase();
                    value = (attr.value || '').replace(/[\u0000-\u0020]/g, '').toLowerCase();
                    if (name.indexOf('on') === 0 ||
                        name === 'srcdoc' ||
                        name === 'style' ||
                        ((name === 'href' || name === 'src' || name === 'xlink:href') &&
                            (value.indexOf('javascript:') === 0 ||
                                value.indexOf('vbscript:') === 0 ||
                                value.indexOf('data:text/html') === 0))
                    ) {
                        this.removeAttribute(attr.name);
                    }
                }
            });

            return body.innerHTML;
        },

        /**
         * Close popup gift message item.
         */
        closePopup: function () {
            $('.action-close').trigger('click');
        },

        plusQty: function (item, event) {
            var self = this,
                target,
                itemId,
                qty;

            clearTimeout(this.updateQtyTimeout);

            target = $(event.target).parent().siblings('.item_qty');
            itemId = parseInt(target.attr('id'), 10);
            qty = parseInt(target.val(), 10);

            if (qtyIncrements.hasOwnProperty(itemId)) {
                var qtyDelta = qtyIncrements[itemId];

                qty = (Math.floor(qty / qtyDelta) + 1) * qtyDelta;
            } else {
                qty += 1;
            }

            target.val(qty);

            this.updateQtyTimeout = setTimeout(function () {
                self.updateItem(itemId, qty, target);
            }, this.updateQtyDelay);
        },

        minusQty: function (item, event) {
            var self = this,
                target,
                itemId,
                qty;

            clearTimeout(this.updateQtyTimeout);

            target = $(event.target).parent().siblings('.item_qty');
            itemId = parseInt(target.attr('id'), 10);
            qty = parseInt(target.val(), 10);

            if (qtyIncrements.hasOwnProperty(itemId)) {
                var qtyDelta = qtyIncrements[itemId];

                qty = (Math.ceil(qty / qtyDelta) - 1) * qtyDelta;
            } else {
                qty -= 1;
            }

            target.val(qty);

            this.updateQtyTimeout = setTimeout(function () {
                self.updateItem(itemId, qty, target);
            }, this.updateQtyDelay);
        },

        changeQty: function (item, event) {
            var target = $(event.target),
                itemId = parseInt(target.attr('id'), 10),
                qty = parseInt(target.val(), 10);

            if (qtyIncrements.hasOwnProperty(itemId) && (qty % qtyIncrements[itemId])) {
                var qtyDelta = qtyIncrements[itemId];

                qty = (Math.ceil(qty / qtyDelta) - 1) * qtyDelta;
            }

            this.updateItem(itemId, qty, target);
        },

        removeItem: function (itemId) {
            this.updateItem(itemId);
        },

        updateItem: function (itemId, itemQty, target) {
            var self = this,
                payload = {
                    item_id: itemId
                };

            if (typeof itemQty !== 'undefined') {
                payload['item_qty'] = itemQty;
            }

            updateItemAction(payload).fail(function () {
                if (target) {
                    target.val(self.getProductQty(itemId));
                }
            });

            return this;
        },

        getProductQty: function (itemId) {
            var totals = typeof quote.totals === 'function' ? quote.totals() : null,
                items = totals && totals.items ? totals.items : [],
                item;

            item = _.find(items, function (product) {
                return product.item_id == itemId; //eslint-disable-line eqeqeq
            });

            if (item && item.hasOwnProperty('qty')) {
                return item.qty;
            }

            return 0;
        }
    });
});
