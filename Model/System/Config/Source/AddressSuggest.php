<?php
/**
 * AddressSuggest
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

class AddressSuggest implements ArrayInterface
{
    /**
     * @return array
     */
    public function getTriggerOption()
    {
        return [
            '' => __('No'),
            'google' => __('Google'),
        ];
    }

    /**
     * @return array
     */
    public function toOptionArray()
    {
        $options = [];
        foreach ($this->getTriggerOption() as $code => $label) {
            $options[] = [
                'value' => $code,
                'label' => $label
            ];
        }

        return $options;
    }
}
