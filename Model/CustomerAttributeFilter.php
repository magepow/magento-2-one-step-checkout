<?php
/**
 * CustomerAttributeFilter
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);

namespace Magepow\OnestepCheckout\Model;

use Magento\Customer\Api\CustomerMetadataInterface;

/**
 * Allowlist customer attributes accepted from checkout requests.
 */
class CustomerAttributeFilter
{
    /**
     * Standard customer attributes that are always safe to map from checkout data.
     */
    private const STANDARD_ATTRIBUTES = [
        'email',
        'firstname',
        'middlename',
        'lastname',
        'prefix',
        'suffix',
        'dob',
        'gender',
        'taxvat',
    ];

    /**
     * System attributes that must never be set from checkout request data.
     */
    private const DISALLOWED_ATTRIBUTES = [
        'id',
        'entity_id',
        'group_id',
        'website_id',
        'store_id',
        'is_active',
        'confirmation',
        'created_at',
        'updated_at',
        'created_in',
        'default_billing',
        'default_shipping',
        'addresses',
        'disable_auto_group_change',
        'password',
        'password_hash',
        'rp_token',
        'rp_token_created_at',
        'ignore_validation_flag',
        'should_ignore_validation',
        'extension_attributes',
        'custom_attributes',
    ];

    /**
     * @var CustomerMetadataInterface
     */
    private $customerMetadata;

    /**
     * @var array|null
     */
    private $allowedAttributeCodes;

    /**
     * @param CustomerMetadataInterface $customerMetadata
     */
    public function __construct(CustomerMetadataInterface $customerMetadata)
    {
        $this->customerMetadata = $customerMetadata;
    }

    /**
     * Keep only known, non-system customer attributes with sanitized values.
     *
     * @param array $attributes
     * @return array
     */
    public function filter(array $attributes): array
    {
        $allowed = $this->getAllowedAttributeCodes();
        $result = [];

        foreach ($attributes as $code => $value) {
            if (!is_string($code)
                || !isset($allowed[$code])
                || in_array($code, self::DISALLOWED_ATTRIBUTES, true)
            ) {
                continue;
            }

            $filteredValue = $this->sanitizeValue($value);
            if ($filteredValue !== null) {
                $result[$code] = $filteredValue;
            }
        }

        return $result;
    }

    /**
     * Build the allowlist of customer attribute codes.
     *
     * @return array
     */
    private function getAllowedAttributeCodes(): array
    {
        if ($this->allowedAttributeCodes !== null) {
            return $this->allowedAttributeCodes;
        }

        $codes = array_fill_keys(self::STANDARD_ATTRIBUTES, true);
        try {
            foreach ($this->customerMetadata->getAllAttributesMetadata() as $metadata) {
                $code = $metadata->getAttributeCode();
                if (is_string($code) && $code !== '') {
                    $codes[$code] = true;
                }
            }
        } catch (\Exception $e) {
            // Fall back to the standard attribute list when metadata is unavailable.
        }

        foreach (self::DISALLOWED_ATTRIBUTES as $disallowed) {
            unset($codes[$disallowed]);
        }

        $this->allowedAttributeCodes = $codes;

        return $this->allowedAttributeCodes;
    }

    /**
     * Sanitize a scalar or nested multiselect attribute value.
     *
     * @param mixed $value
     * @param int $depth
     * @return mixed
     */
    private function sanitizeValue($value, int $depth = 0)
    {
        if (is_array($value)) {
            if ($depth >= 3) {
                return null;
            }

            $result = [];
            foreach ($value as $key => $item) {
                if (!is_int($key) && !is_string($key)) {
                    continue;
                }
                $sanitized = $this->sanitizeValue($item, $depth + 1);
                if ($sanitized !== null) {
                    $result[$key] = $sanitized;
                }
            }

            return $result;
        }

        if (is_scalar($value)) {
            return trim(strip_tags((string)$value));
        }

        return null;
    }
}
