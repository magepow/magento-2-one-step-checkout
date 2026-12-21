<?php
/**
 * LayoutProcessor
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);

namespace Magepow\OnestepCheckout\Block\LayoutOnestep;

use Magento\Checkout\Block\Checkout\AttributeMerger;
use Magento\Checkout\Block\Checkout\LayoutProcessorInterface;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\AttributeMetadataDataProvider;
use Magento\Customer\Model\Options;
use Magento\Ui\Component\Form\AttributeMapper;
use Magepow\OnestepCheckout\Helper\Address;
use Magepow\OnestepCheckout\Helper\Data;

class LayoutProcessor implements LayoutProcessorInterface
{
    /**
     * @var Data
     */
    private $dataHelper;

    /**
     * @var Address
     */
    private $addressDataHelper;

    /**
     * @var AttributeMetadataDataProvider
     */
    private $attributeMetadataDataProvider;

    /**
     * @var AttributeMapper
     */
    protected $attributeMapper;

    /**
     * @var AttributeMerger
     */
    protected $merger;

    /**
     * @var Options
     */
    private $options;

    /**
     * @var CheckoutSession
     */
    private $checkoutSession;

    /**
     * LayoutProcessor constructor.
     * @param CheckoutSession $checkoutSession
     * @param Data $dataHelper
     * @param Address $addressDataHelper
     * @param AttributeMetadataDataProvider $attributeMetadataDataProvider
     * @param AttributeMapper $attributeMapper
     * @param AttributeMerger $merger
     * @param Options $options
     */
    public function __construct(
        CheckoutSession $checkoutSession,
        Data $dataHelper,
        Address $addressDataHelper,
        AttributeMetadataDataProvider $attributeMetadataDataProvider,
        AttributeMapper $attributeMapper,
        AttributeMerger $merger,
        Options $options
    ) {
        $this->checkoutSession              = $checkoutSession;
        $this->dataHelper                   = $dataHelper;
        $this->addressDataHelper            = $addressDataHelper;
        $this->attributeMetadataDataProvider = $attributeMetadataDataProvider;
        $this->attributeMapper              = $attributeMapper;
        $this->merger                       = $merger;
        $this->options                      = $options;
    }

    /**
     * Process js Layout of block
     *
     * @param array $jsLayout
     * @return array
     * @throws \Magento\Framework\Exception\LocalizedException
     * @SuppressWarnings("PHPMD.CyclomaticComplexity")
     * @SuppressWarnings("PHPMD.NPathComplexity")
     */
    public function process($jsLayout)
    {
        if (!$this->dataHelper->isOnePage()) {
            return $jsLayout;
        }

        /** Shipping address fields */
        $shippingAddressPath = [
            'components', 'checkout', 'children', 'steps', 'children',
            'shipping-step', 'children', 'shippingAddress'
        ];
        if ($this->hasNested($jsLayout, array_merge($shippingAddressPath, [
            'children', 'shipping-address-fieldset', 'children'
        ]))) {
            $fields = $jsLayout['components']['checkout']['children']['steps']['children']['shipping-step']['children']
            ['shippingAddress']['children']['shipping-address-fieldset']['children'];
            $jsLayout['components']['checkout']['children']['steps']['children']['shipping-step']['children']
            ['shippingAddress']['children']['shipping-address-fieldset']['children'] = $this->getAddressFieldset(
                $fields,
                'shippingAddress'
            );

            if ($this->dataHelper->isEnabled()) {
                $shippingConfig = &$jsLayout['components']['checkout']['children']['steps']['children']
                ['shipping-step']['children']['shippingAddress'];
                $shippingConfig['component'] = 'Magepow_OnestepCheckout/js/view/shipping-method';
                if (isset($shippingConfig['children']['customer-email'])) {
                    $shippingConfig['children']['customer-email']['component'] =
                        'Magepow_OnestepCheckout/js/view/form/element/email';
                }
            }
        }

        if (isset($jsLayout['components']['checkout']['children']['sidebar']['children']['children']['summary']
            ['children']['comments'])) {
            $fields = $jsLayout['components']['checkout']['children']['sidebar']['children']['children']['summary']
            ['children']['comments'];
            $jsLayout['components']['checkout']['children']['sidebar']['children']['children']['summary']
            ['children'] = $this->getAddressFieldset($fields, 'summary');
        }

        /** Billing address fields */
        if ($this->hasNested($jsLayout, [
            'components', 'checkout', 'children', 'steps', 'children', 'billing-step',
            'children', 'billingAddress', 'children', 'billing-address-fieldset', 'children'
        ])) {
            $fields = $jsLayout['components']['checkout']['children']['steps']['children']['billing-step']['children']
            ['billingAddress']['children']['billing-address-fieldset']['children'];
            $jsLayout['components']['checkout']['children']['steps']['children']['billing-step']['children']
            ['billingAddress']['children']['billing-address-fieldset']['children'] = $this->getAddressFieldset(
                $fields,
                'billingAddress'
            );
        }

        /** Remove billing customer email if quote is not virtual */
        $quote = $this->checkoutSession->getQuote();
        if (!$quote->isVirtual()) {
            unset(
                $jsLayout['components']['checkout']['children']['steps']['children']['shipping-step']['children']
                ['billingAddress']['children']['customer-email']
            );
        }

        /** Remove billing address in payment method content */
        if ($this->hasNested($jsLayout, [
            'components', 'checkout', 'children', 'steps', 'children', 'billing-step',
            'children', 'payment', 'children', 'payments-list', 'children'
        ])) {
            $fields = &$jsLayout['components']['checkout']['children']['steps']['children']['billing-step']['children']
            ['payment']['children']['payments-list']['children'];
            if (is_array($fields)) {
                foreach ($fields as $code => $field) {
                    if (isset($field['component'])
                        && $field['component'] == 'Magento_Checkout/js/view/billing-address'
                    ) {
                        unset($fields[$code]);
                    }
                }
            }
        }

        return $jsLayout;
    }

    /**
     * Check nested array path exists.
     *
     * @param array $data
     * @param array $path
     * @return bool
     */
    private function hasNested(array $data, array $path)
    {
        foreach ($path as $key) {
            if (!is_array($data) || !array_key_exists($key, $data)) {
                return false;
            }
            $data = $data[$key];
        }

        return true;
    }

    /**
     * Get address fieldset for shipping/billing address
     *
     * @param array $fields
     * @param string $type
     * @return array
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getAddressFieldset($fields, $type)
    {
        $elements = $this->getAddressAttributes();

        $systemAttribute = $elements['default'];
        if (sizeof($systemAttribute)) {
            $attributesToConvert = [
                'prefix' => [$this->getOptions(), 'getNamePrefixOptions'],
                'suffix' => [$this->getOptions(), 'getNameSuffixOptions'],
            ];
            $systemAttribute = $this->convertElementsToSelect($systemAttribute, $attributesToConvert);
            $fields = $this->merger->merge(
                $systemAttribute,
                'checkoutProvider',
                $type,
                $fields
            );
        }

        $customAttribute = $elements['custom'];
        if (sizeof($customAttribute)) {
            $fields = $this->merger->merge(
                $customAttribute,
                'checkoutProvider',
                $type . '.custom_attributes',
                $fields
            );
        }

        $this->addCustomerAttribute($fields, $type);
        $this->addAddressOption($fields);

        return $fields;
    }

    /**
     * Add customer attribute like gender, dob, taxvat
     *
     * @param array $fields
     * @param string $type
     * @return $this
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    private function addCustomerAttribute(&$fields, $type)
    {
        $attributes = $this->attributeMetadataDataProvider->loadAttributesCollection(
            'customer',
            'customer_account_create'
        );
        $addressElements = [];
        foreach ($attributes as $attribute) {
            if (!$this->addressDataHelper->isCustomerAttributeVisible($attribute)) {
                continue;
            }
            $addressElements[$attribute->getAttributeCode()] = $this->attributeMapper->map($attribute);
        }

        if (sizeof($addressElements)) {
            $fields = $this->merger->merge(
                $addressElements,
                'checkoutProvider',
                $type . '.custom_attributes',
                $fields
            );
        }

        foreach ($fields as &$field) {
            if (isset($field['label'])) {
                $field['label'] = __($field['label']);
            }
        }
        unset($field);

        return $this;
    }

    /**
     * Apply configured field position and templates.
     *
     * @param array $fields
     * @return $this
     * @SuppressWarnings("PHPMD.CyclomaticComplexity")
     */
    private function addAddressOption(&$fields)
    {
        $fieldPosition   = $this->addressDataHelper->getAddressFieldPosition();
        $arrayField      = [];
        $allFieldSection = $this->addressDataHelper->getSortedField(true);
        foreach ($allFieldSection as $allField) {
            $arrayField[] = $allField->getAttributeCode();
        }

        $this->rewriteFieldStreet($fields);

        foreach ($fields as $code => &$field) {
            $this->applyFieldPosition($fields, $code, $field, $fieldPosition, $arrayField);
        }
        unset($field);

        return $this;
    }

    /**
     * Apply sorting, visibility and templates for a single address field.
     *
     * @param array $fields
     * @param string $code
     * @param array $field
     * @param array $fieldPosition
     * @param array $arrayField
     * @return void
     */
    private function applyFieldPosition(&$fields, $code, &$field, array $fieldPosition, array $arrayField)
    {
        $fieldConfig = isset($fieldPosition[$code]) ? $fieldPosition[$code] : [];
        if (!sizeof($fieldConfig)) {
            if ($code == 'country_id') {
                $field['config']['additionalClasses'] = 'col-hidden';
            } elseif (in_array($code, $arrayField)) {
                unset($fields[$code]);
            }

            return;
        }

        $field['sortOrder'] = (isset($field['sortOrder']) && !in_array($code, $arrayField))
            ? $field['sortOrder']
            : $fieldConfig['sortOrder'];
        if ($code == 'dob') {
            $field['options'] = [
                'yearRange'   => '-120y:c+nn',
                'maxDate'     => '-1d',
                'changeMonth' => true,
                'changeYear'  => true
            ];
        }

        $this->rewriteTemplate($field);
    }

    /**
     * Change template to remove valueUpdate = 'keyup'
     *
     * @param array $field
     * @param string $template
     * @return $this
     * @SuppressWarnings("PHPMD.CyclomaticComplexity")
     */
    public function rewriteTemplate(&$field, $template = 'Magepow_OnestepCheckout/form/element/input')
    {
        if (isset($field['type']) && $field['type'] == 'group') {
            foreach ($field['children'] as $key => &$child) {
                if ($key == 0
                    && isset($field['dataScope'])
                    && in_array('street', explode('.', $field['dataScope']))
                    && $this->dataHelper->isGoogleHttps()
                ) {
                    $this->rewriteTemplate($child, 'Magepow_OnestepCheckout/form/element/street');
                    continue;
                }
                $this->rewriteTemplate($child);
            }
        } elseif (isset($field['config']['elementTmpl'])
            && $field['config']['elementTmpl'] == 'ui/form/element/input'
        ) {
            $field['config']['elementTmpl'] = $template;
            if ($this->dataHelper->isUsedMaterialDesign()) {
                $field['config']['template'] = 'Magepow_OnestepCheckout/form/field';
            }
        }

        return $this;
    }

    /**
     * Change template street when enable material design
     *
     * @param array $fields
     * @return $this
     */
    public function rewriteFieldStreet(&$fields)
    {
        if ($this->dataHelper->isUsedMaterialDesign()) {
            if (isset($fields['country_id'])) {
                $fields['country_id']['config']['template'] = 'Magepow_OnestepCheckout/form/field';
            }
            if (isset($fields['region_id'])) {
                $fields['region_id']['config']['template'] = 'Magepow_OnestepCheckout/form/field';
            }
            if (isset($fields['street']['children']) && is_array($fields['street']['children'])) {
                foreach (array_keys($fields['street']['children']) as $key) {
                    if (isset($fields['street']['label'])) {
                        $fields['street']['children'][0]['label'] = $fields['street']['label'];
                    }
                    $fields['street']['children'][$key]['config']['template'] =
                        'Magepow_OnestepCheckout/form/field';
                }
                $fields['street']['config']['fieldTemplate'] = 'Magepow_OnestepCheckout/form/field';
                unset($fields['street']['label']);
            }
        }

        return $this;
    }

    /**
     * @return Options
     */
    private function getOptions()
    {
        return $this->options;
    }

    /**
     * @return array
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    private function getAddressAttributes()
    {
        /** @var \Magento\Eav\Api\Data\AttributeInterface[] $attributes */
        $attributes = $this->attributeMetadataDataProvider->loadAttributesCollection(
            'customer_address',
            'customer_register_address'
        );

        $elements = [
            'custom'  => [],
            'default' => []
        ];
        foreach ($attributes as $attribute) {
            $code = $attribute->getAttributeCode();
            $element = $this->attributeMapper->map($attribute);
            if (isset($element['label'])) {
                $label = $element['label'];
                $element['label'] = __($label);
            }

            ($attribute->getIsUserDefined())
                ? $elements['custom'][$code] = $element
                : $elements['default'][$code] = $element;
        }

        return $elements;
    }

    /**
     * @param array $elements
     * @param array $attributesToConvert
     * @return array
     */
    private function convertElementsToSelect($elements, $attributesToConvert)
    {
        $codes = array_keys($attributesToConvert);
        foreach (array_keys($elements) as $code) {
            if (!in_array($code, $codes)) {
                continue;
            }
            $options = call_user_func($attributesToConvert[$code]);
            if (!is_array($options)) {
                continue;
            }
            $elements[$code]['dataType'] = 'select';
            $elements[$code]['formElement'] = 'select';

            foreach ($options as $key => $value) {
                $elements[$code]['options'][] = [
                    'value' => $key,
                    'label' => $value,
                ];
            }
        }

        return $elements;
    }

    /**
     * @param array $elements
     * @return array
     */
    public function getCustomBillingAddressComponent($elements)
    {
        $fields = [
            'component' => 'Magepow_OnestepCheckout/js/view/billing-address',
            'displayArea' => 'billing-address',
            'provider' => 'checkoutProvider',
            'deps' => ['checkoutProvider'],
            'dataScopePrefix' => 'billingAddress',
            'children' => [
                'form-fields' => [
                    'component' => 'uiComponent',
                    'displayArea' => 'additional-fieldsets',
                    'children' => $this->merger->merge(
                        $elements,
                        'checkoutProvider',
                        'billingAddress',
                        [
                            'country_id' => [
                                'sortOrder' => 115,
                            ],
                            'region' => [
                                'visible' => false,
                            ],
                            'region_id' => [
                                'component' => 'Magento_Ui/js/form/element/region',
                                'config' => [
                                    'template' => 'ui/form/field',
                                    'elementTmpl' => 'ui/form/element/select',
                                    'customEntry' => 'billingAddress.region',
                                ],
                                'validation' => [
                                    'required-entry' => true,
                                ],
                                'filterBy' => [
                                    'target' => '${ $.provider }:${ $.parentScope }.country_id',
                                    'field' => 'country_id',
                                ],
                            ],
                            'postcode' => [
                                'component' => 'Magento_Ui/js/form/element/post-code',
                                'validation' => [
                                    'required-entry' => true,
                                ],
                            ],
                            'company' => [
                                'validation' => [
                                    'min_text_length' => 0,
                                ],
                            ],
                            'fax' => [
                                'validation' => [
                                    'min_text_length' => 0,
                                ],
                            ],
                            'telephone' => [
                                'config' => [
                                    'tooltip' => [
                                        'description' => __('For delivery questions.'),
                                    ],
                                ],
                            ],
                        ]
                    ),
                ],
            ],
        ];
        foreach ($elements as $attributeCode => $attribute) {
            if (!empty($attribute['is_user_defined'])) {
                $fields['children']['form-fields']['children'][$attributeCode]['config']['customScope'] =
                    'billingAddress.custom_attributes';
                $fields['children']['form-fields']['children'][$attributeCode]['dataScope'] =
                    'billingAddress.custom_attributes.' . $attributeCode;
            }
        }
        return $fields;
    }
}
