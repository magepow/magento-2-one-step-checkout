/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'Magepow_OnestepCheckout/js/model/shipping-save-processor/validate'
], function (validateProcessor) {
    'use strict';

    return function () {
        return validateProcessor.saveShippingInformation();
    };
});
