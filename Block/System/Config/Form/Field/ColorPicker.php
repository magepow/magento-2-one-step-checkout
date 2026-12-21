<?php
/**
 * ColorPicker
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);

namespace Magepow\OnestepCheckout\Block\System\Config\Form\Field;

class ColorPicker extends \Magento\Config\Block\System\Config\Form\Field
{
    /**
     * @param \Magento\Backend\Block\Template\Context $context
     * @param array $data
     */
    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Add color picker in admin configuration fields.
     *
     * @param \Magento\Framework\Data\Form\Element\AbstractElement $element
     * @return string
     */
    protected function _getElementHtml(\Magento\Framework\Data\Form\Element\AbstractElement $element)
    {
        $html  = $element->getElementHtml();
        $value = (string)$element->getData('value');
        if (!preg_match('/^#?[0-9a-fA-F]{3,8}$/', $value)) {
            $value = '';
        }

        $config = [
            '#' . $element->getHtmlId() => [
                'Magepow_OnestepCheckout/js/adminhtml/color-picker' => [
                    'color' => $value,
                ],
            ],
        ];
        $json = json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        if ($json === false) {
            $json = '{}';
        }

        $html .= '<script type="text/x-magento-init">' . $json . '</script>';

        return $html;
    }
}
