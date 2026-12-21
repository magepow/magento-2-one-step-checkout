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
namespace Magepow\OnestepCheckout\Plugin\Customer;

use Closure;
use Magento\Customer\Api\Data\AddressInterface;
use Magento\Framework\DataObject;

/**
 * Preserve validation ignore flags when updating customer addresses.
 */
class Address
{
    /**
     * @param \Magento\Customer\Model\Address $subject
     * @param Closure $proceed
     * @param AddressInterface $address
     * @return mixed
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function aroundUpdateData(
        \Magento\Customer\Model\Address $subject,
        Closure $proceed,
        AddressInterface $address
    ) {
        $object = $proceed($address);

        if ($address instanceof DataObject && $address->hasData('should_ignore_validation')) {
            $object->setShouldIgnoreValidation($address->getData('should_ignore_validation'));
        }

        return $object;
    }
}
