/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'jquery'
], function ($) {
    'use strict';

    $.widget('mage.removelocal', {
        _init: function () {
            if (window.localStorage) {
                window.localStorage.removeItem('mage-cache-storage');
            }
        }
    });

    return $.mage.removelocal;
});
