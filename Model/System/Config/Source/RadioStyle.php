<?php
/**
 * RadioStyle
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Model\System\Config\Source;

use Magento\Framework\Option\ArrayInterface;

class RadioStyle implements ArrayInterface
{
    const STYLE_DEFAULT = 'default';
    const WITH_GAP = 'with_gap';

    /**
     * @return array
     */
    public function toOptionArray()
    {
        return [
            ['label' => __('Default'), 'value' => self::STYLE_DEFAULT],
            ['label' => __('With Gap'), 'value' => self::WITH_GAP],
        ];
    }
}
