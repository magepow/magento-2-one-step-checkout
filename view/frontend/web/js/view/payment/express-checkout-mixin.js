/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([], function () {
    'use strict';

    return function (Component) {
        return Component.extend({
            /**
             * Stripe renders the express checkout component in beforeMethods even when its
             * checkout configuration is unavailable (for example when Stripe is not initialized).
             * Always return a safe configuration object instead of reading a missing one.
             *
             * @returns {Object}
             */
            config: function () {
                return window.checkoutConfig &&
                    window.checkoutConfig.payment &&
                    window.checkoutConfig.payment.express_checkout ?
                    window.checkoutConfig.payment.express_checkout : {};
            },

            /**
             * Do not initialize Stripe express checkout without a usable configuration.
             *
             * @returns {void}
             */
            initECE: function () {
                var config = this.config();

                if (!config || !config.enabled || !config.initParams) {
                    return;
                }

                return this._super();
            }
        });
    };
});
