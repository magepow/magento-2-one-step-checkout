/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'jquery',
    'Magento_Customer/js/customer-data'
], function ($, storage) {
    'use strict';

    var cacheKey = 'one-step-checkout-data',
        sensitiveKeys = ['password'],
        volatileData = {},

        getStoredData = function () {
            var data = storage.get(cacheKey)();

            return data && typeof data === 'object' ? data : {};
        },

        getData = function () {
            return $.extend({}, getStoredData(), volatileData);
        },

        saveData = function (checkoutData) {
            storage.set(cacheKey, checkoutData);
        };

    return {
        setData: function (key, data) {
            var obj;

            if (sensitiveKeys.indexOf(key) !== -1) {
                volatileData[key] = data;
                return;
            }

            obj = getStoredData();
            obj[key] = data;
            saveData(obj);
        },
        getData: function (key) {
            if (typeof key === 'undefined') {
                return getData();
            }

            return getData()[key];
        }
    };
});
