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
    'Magepow_OnestepCheckout/js/model/resource-url-manager',
    'Magepow_OnestepCheckout/js/model/gift-message',
    'mage/storage'
], function ($, quote, resourceUrlManager, giftMessageModelFactory, storage) {
    'use strict';

    var checkoutConfig = window.checkoutConfig || {},
        mageConfig = checkoutConfig.mageConfig || {},
        giftMessageOptions = mageConfig.giftMessageOptions || {},
        giftMessageItems = giftMessageOptions.giftMessage &&
            giftMessageOptions.giftMessage.itemLevel ?
            giftMessageOptions.giftMessage.itemLevel : {},
        giftMessageModel = new giftMessageModelFactory();

    return function (data, itemId, remove) {
        return storage.post(
            resourceUrlManager.getUrlForGiftMessageItemInformation(quote, itemId),
            JSON.stringify(data)
        ).done(function (response) {
            if (response === true || response === 'true') {
                if (remove) {
                    if (giftMessageItems[itemId]) {
                        delete giftMessageItems[itemId].message;
                    }
                    giftMessageModel.showMessage('success', 'Delete gift message item success.');
                    return;
                }

                if (!giftMessageItems[itemId]) {
                    giftMessageItems[itemId] = {};
                }
                giftMessageItems[itemId].message = data.gift_message;
                giftMessageModel.showMessage('success', 'Update gift message item success.');
            }
        }).fail(function () {
            if (remove) {
                giftMessageModel.showMessage('error', 'Can not delete gift message item. Please try again!');
                return;
            }
            giftMessageModel.showMessage('error', 'Can not update gift message item. Please try again!');
        });
    };
});
