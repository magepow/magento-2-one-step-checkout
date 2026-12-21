<?php
/**
 * AgreementsValidator
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Plugin\CheckoutAgreements;

use Magento\CheckoutAgreements\Model\AgreementsValidator as CoreAgreementsValidator;
use Magepow\OnestepCheckout\Helper\Data;

/**
 * Skip checkout agreement validation when terms and conditions are hidden.
 */
class AgreementsValidator
{
    /**
     * @var Data
     */
    protected $dataHelper;

    /**
     * @param Data $dataHelper
     */
    public function __construct(Data $dataHelper)
    {
        $this->dataHelper = $dataHelper;
    }

    /**
     * Skip agreement validation when the module hides terms and conditions.
     *
     * @param CoreAgreementsValidator $subject
     * @param bool $result
     * @return bool
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function afterIsValid(CoreAgreementsValidator $subject, $result)
    {
        if (!$this->dataHelper->isEnabledTOC()) {
            return true;
        }

        return $result;
    }
}
