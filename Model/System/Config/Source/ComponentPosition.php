<?php
/**
 * ComponentPosition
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

class ComponentPosition implements ArrayInterface
{
    const NOT_SHOW = 0;
    const SHOW_IN_PAYMENT = 1;
    const SHOW_IN_REVIEW = 2;

    /**
     * @return array
     */
    public function toOptionArray()
    {
        return [
            ['value' => self::NOT_SHOW, 'label' => __('No')],
            ['value' => self::SHOW_IN_PAYMENT, 'label' => __('In Payment Area')],
            ['value' => self::SHOW_IN_REVIEW, 'label' => __('In Review Area')],
        ];
    }
}
