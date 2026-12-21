<?php
/**
 * Design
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

class Design implements ArrayInterface
{
    const DESIGN_DEFAULT = 'default';
    const DESIGN_FLAT = 'flat';
    const DESIGN_MATERIAL = 'material';

    /**
     * @return array
     */
    public function toOptionArray()
    {
        return [
            ['label' => __('Default'), 'value' => self::DESIGN_DEFAULT],
            ['label' => __('Flat'), 'value' => self::DESIGN_FLAT],
            ['label' => __('Material'), 'value' => self::DESIGN_MATERIAL],
        ];
    }
}
