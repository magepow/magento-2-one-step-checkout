<?php
/**
 * QuoteManagement
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Plugin\Quote;

use Magepow\OnestepCheckout\Model\CheckoutRegister;
use Magento\Quote\Model\Quote as QuoteEntity;
use Magento\Quote\Model\QuoteManagement as CoreQuoteManagement;

/**
 * Prepare new customer registration during quote submission.
 */
class QuoteManagement
{
    /**
     * @var CheckoutRegister
     */
    protected $checkoutRegister;

    /**
     * QuoteManagement constructor.
     *
     * @param CheckoutRegister $checkoutRegister
     */
    public function __construct(CheckoutRegister $checkoutRegister)
    {
        $this->checkoutRegister = $checkoutRegister;
    }

    /**
     * @param CoreQuoteManagement $subject
     * @param QuoteEntity $quote
     * @param array $orderData
     * @return array
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function beforeSubmit(
        CoreQuoteManagement $subject,
        QuoteEntity $quote,
        $orderData = []
    ) {
        $this->checkoutRegister->checkRegisterNewCustomer();

        return [$quote, $orderData];
    }
}
