<?php
/**
 * Address
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Helper;

use Magento\Backend\App\ConfigInterface;
use Magento\Customer\Helper\Address as CustomerAddressHelper;
use Magento\Customer\Model\AttributeMetadataDataProvider;
use Magento\Directory\Helper\Data as DirectoryHelper;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\App\ProductMetadataInterface;
use Magento\Framework\App\State;
use Magento\Framework\Serialize\SerializerInterface;

class Address extends Data
{
    const SORTED_FIELD_POSITION = 'magepow_onestepcheckout/field/position';

    /**
     * @type \Magento\Framework\App\Filesystem\DirectoryList
     */
    protected $_directoryList;

    /**
     * @var CustomerAddressHelper
     */
    protected $addressHelper;

    /**
     * @var AttributeMetadataDataProvider
     */
    private $attributeMetadataDataProvider;

    /**
     * Address constructor.
     * @param Context $context
     * @param SerializerInterface $serializer
     * @param ProductMetadataInterface $productMetadata
     * @param State $state
     * @param DirectoryHelper $directoryData
     * @param ConfigInterface $backendConfig
     * @param AddressFactory $addressFactory
     * @param DirectoryList $directoryList
     * @param CustomerAddressHelper $addressHelper
     * @param AttributeMetadataDataProvider $attributeMetadataDataProvider
     */
    public function __construct(
        Context $context,
        SerializerInterface $serializer,
        ProductMetadataInterface $productMetadata,
        State $state,
        DirectoryHelper $directoryData,
        ConfigInterface $backendConfig,
        AddressFactory $addressFactory,
        DirectoryList $directoryList,
        CustomerAddressHelper $addressHelper,
        AttributeMetadataDataProvider $attributeMetadataDataProvider
    ) {
        $this->_directoryList                = $directoryList;
        $this->addressHelper                 = $addressHelper;
        $this->attributeMetadataDataProvider = $attributeMetadataDataProvider;

        parent::__construct(
            $context,
            $serializer,
            $productMetadata,
            $state,
            $directoryData,
            $backendConfig,
            $addressFactory
        );
    }

    /**
     * @return array
     */
    public function getAddressFields()
    {
        $fieldPosition = $this->getAddressFieldPosition();

        $fields = array_keys($fieldPosition);
        if (!in_array('country_id', $fields)) {
            array_unshift($fields, 'country_id');
        }
        if (in_array('region_id', $fields)) {
            $fields[] = 'region_id_input';
        }
        return $fields;
    }

    /**
     * @return array
     */
    public function getAddressFieldPosition()
    {
        $fieldPosition = [];
        $sortedField   = $this->getSortedField();
        foreach ($sortedField as $field) {
            $fieldPosition[$field->getAttributeCode()] = [
                'sortOrder' => $field->getSortOrder(),
                'colspan'   => $field->getColspan(),
                'isNewRow'  => $field->getIsNewRow()
            ];
        }

        return $fieldPosition;
    }

    /**
     * @param bool $onlySorted
     * @return array
     */
    public function getSortedField($onlySorted = true)
    {
        $availableFields = [];
        $sortedFields    = [];
        $sortOrder       = 1;

        /** @var \Magento\Eav\Model\Attribute[] $collection */
        $collection = $this->attributeMetadataDataProvider->loadAttributesCollection(
            'customer_address',
            'customer_register_address'
        );
        foreach ($collection as $key => $field) {
            if (!$this->isAddressAttributeVisible($field)) {
                continue;
            }
            $availableFields[] = $field;
        }

        /** @var \Magento\Eav\Model\Attribute[] $collection */
        $collection = $this->attributeMetadataDataProvider->loadAttributesCollection(
            'customer',
            'customer_account_create'
        );
        foreach ($collection as $key => $field) {
            if (!$this->isCustomerAttributeVisible($field)) {
                continue;
            }
            $availableFields[] = $field;
        }

        $isNewRow    = true;
        $fieldConfig = $this->getFieldPosition();
        foreach ($fieldConfig as $field) {
            if (!is_array($field) || empty($field['code']) || !isset($field['colspan'])) {
                continue;
            }
            foreach ($availableFields as $key => $avField) {
                if ($field['code'] == $avField->getAttributeCode()) {
                    $avField->setColspan($field['colspan'])
                        ->setSortOrder($sortOrder++)
                        ->setIsNewRow($isNewRow);
                    $sortedFields[] = $avField;
                    unset($availableFields[$key]);

                    $this->checkNewRow($field['colspan'], $isNewRow);
                    break;
                }
            }
        }
        return $onlySorted ? $sortedFields : [$sortedFields, $availableFields];
    }

    /**
     * @param \Magento\Eav\Model\Attribute $attribute
     * @return bool|null|string
     */
    public function isAddressAttributeVisible($attribute)
    {
        $code   = $attribute->getAttributeCode();
        $result = $attribute->getIsVisible();
        switch ($code) {
            case 'vat_id':
                $result = $this->addressHelper->isVatAttributeVisible();
                break;
            case 'region':
                $result = false;
                break;
        }
        return $result;
    }

    /**
     * @param \Magento\Eav\Model\Attribute $attribute
     * @return bool|null|string
     */
    public function isCustomerAttributeVisible($attribute)
    {
        $code = $attribute->getAttributeCode();
        if (in_array($code, ['gender', 'taxvat'])) {
            return $attribute->getIsVisible();
        } elseif (!$attribute->getIsUserDefined()) {
            return false;
        }
        return true;
    }

    /**
     * @return array
     */
    public function getFieldPosition()
    {
        $fields = $this->getConfigValue(self::SORTED_FIELD_POSITION);
        if (!is_string($fields) || $fields === '') {
            return [];
        }

        $decoded = self::jsonDecode($fields);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param int $colSpan
     * @param bool $isNewRow
     * @return $this
     */
    private function checkNewRow($colSpan, &$isNewRow)
    {
        if ($colSpan == 12) {
            $isNewRow = true;
        } elseif ($colSpan == 6) {
            $isNewRow = !$isNewRow;
        }
        return $this;
    }

    /***************************************** Maxmind Db GeoIp ******************************************************/

    /**
     * Check has library at path var/Magepow/OnestepCheckout/GeoIp/
     *
     * @return bool|string
     */
    public function checkHasLibrary()
    {
        $path = $this->_directoryList->getPath('var') . '/Magepow/OnestepCheckout/GeoIp';
        if (!is_dir($path)) {
            return false;
        }

        $directFile = $path . '/GeoLite2-City.mmdb';
        if (is_file($directFile)) {
            return $directFile;
        }

        $entries = scandir($path);
        if (!is_array($entries)) {
            return false;
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $pathFile = $path . '/' . $entry . '/GeoLite2-City.mmdb';
            if (is_file($pathFile)) {
                return $pathFile;
            }
        }

        return false;
    }
}
