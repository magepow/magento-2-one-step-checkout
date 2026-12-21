<?php
/**
 * Totals
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Block\LayoutOnestep\Order;

use Magento\Framework\DataObjectFactory;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

class Totals extends Template
{
    /**
     * @var DataObjectFactory
     */
    protected $dataObjectFactory;

    /**
     * @param Context $context
     * @param DataObjectFactory $dataObjectFactory
     * @param array $data
     */
    public function __construct(
        Context $context,
        DataObjectFactory $dataObjectFactory,
        array $data = []
    ) {
        $this->dataObjectFactory = $dataObjectFactory;
        parent::__construct($context, $data);
    }

    /**
     * Initialize gift wrap total.
     *
     * @return $this
     */
    public function initTotals()
    {
        $totalsBlock = $this->getParentBlock();
        if (!$totalsBlock instanceof \Magento\Sales\Block\Order\Totals) {
            return $this;
        }
        $source = $totalsBlock->getSource();
        if (!empty($source->getGiftWrapAmount())) {
            $totalsBlock->addTotal($this->dataObjectFactory->create()->setData([
                'code'  => 'gift_wrap',
                'field' => 'onestepcheckout_gift_wrap_amount',
                'label' => __('Gift Wrap'),
                'value' => $source->getGiftWrapAmount(),
            ]));
        }

        return $this;
    }
}
