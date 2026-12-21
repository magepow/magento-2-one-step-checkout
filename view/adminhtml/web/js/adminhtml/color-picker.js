/**
 * Copyright © 2020 Magepow. All rights reserved.
 * See LICENSE for license details.
 */
define([
    'jquery',
    'jquery/colorpicker/js/colorpicker'
], function ($) {
    'use strict';

    return function (config, element) {
        var color = config && config.color ? config.color : '',
            $el = $(element);

        if (!$el.length) {
            return;
        }

        $el.css('backgroundColor', color);
        $el.ColorPicker({
            color: color,
            onChange: function (hsb, hex) {
                $el.css('backgroundColor', '#' + hex).val('#' + hex);
            }
        });
    };
});
