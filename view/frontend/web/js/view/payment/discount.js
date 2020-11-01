/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
define(
    [
        'ko',
        'Magento_SalesRule/js/view/payment/discount',
        'Magepow_OnestepCheckout/js/model/onestepcheckout-loader/discount'
    ],
    function (ko, Component, discountLoader) {
        'use strict';

        return Component.extend({
            defaults: {
                template: 'Magepow_OnestepCheckout/review/discount'
            },
            isBlockLoading: discountLoader.isLoading
        });
    }
);
