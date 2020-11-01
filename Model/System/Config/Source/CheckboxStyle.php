<?php
/**
 * CheckboxStyle
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */

namespace Magepow\OnestepCheckout\Model\System\Config\Source;

class CheckboxStyle
{
    const STYLE_DEFAULT = 'default';
    const FILLED_IN     = 'filled_in';

    /**
     * @return array
     */
    public function toOptionArray()
    {
        $options = [
            [
                'label' => __('Default'),
                'value' => self::STYLE_DEFAULT
            ],
            [
                'label' => __('Filled In'),
                'value' => self::FILLED_IN
            ]
        ];

        return $options;
    }
}
