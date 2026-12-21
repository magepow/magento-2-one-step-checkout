/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */

define([
    'Magento_Ui/js/form/element/abstract',
    'Magepow_OnestepCheckout/js/model/address/type/google'
], function (Component, googleAutoComplete) {
    'use strict';

    return Component.extend({

        googleAutocomplete: null,

        /**
         * Invokes initialize method of parent class,
         * contains initialization logic
         */
        initialize: function () {
            this._super()
                .initAutocomplete();

            return this;
        },

        initAutocomplete: function () {
            var fieldsetName = this.parentName.split('.').slice(0, -1).join('.'),
                autocompleteConfig = window.checkoutConfig && window.checkoutConfig.mageConfig &&
                    window.checkoutConfig.mageConfig.autocomplete;

            switch (autocompleteConfig ? autocompleteConfig.type : null) {
                case 'google':
                    this.googleAutocomplete = new googleAutoComplete(fieldsetName);
                    break;
                case 'pca':
                    break;
                default :
                    break;
            }

            return this;
        }
    });
});
