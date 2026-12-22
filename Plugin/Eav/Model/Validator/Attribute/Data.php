<?php
/**
 * Data
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Plugin\Eav\Model\Validator\Attribute;

use Closure;
use Magepow\OnestepCheckout\Helper\Data as HelperData;

/**
 * Skip EAV attribute validation while registering a customer from checkout.
 */
class Data
{
    /**
     * @var HelperData
     */
    protected $dataHelper;

    /**
     * @param HelperData $dataHelper
     */
    public function __construct(HelperData $dataHelper)
    {
        $this->dataHelper = $dataHelper;
    }

    /**
     * Skip EAV attribute validation while registering a customer from checkout.
     *
     * @param \Magento\Eav\Model\Validator\Attribute\Data $subject
     * @param Closure $proceed
     * @param mixed $entity
     * @return bool
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function aroundIsValid(
        \Magento\Eav\Model\Validator\Attribute\Data $subject,
        Closure $proceed,
        $entity
    ) {
        if ($this->dataHelper->isFlagMethodRegister()
            && ($entity instanceof \Magento\Customer\Model\Customer
                || $entity instanceof \Magento\Customer\Model\Address)
        ) {
            return true;
        }

        return $proceed($entity);
    }
}
