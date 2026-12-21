<?php
/**
 * Comment
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Block\Adminhtml\Order\View;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Registry;

class Comment extends Template
{
    /**
     * @var Registry
     */
    protected $coreRegistry;

    /**
     * @param Context $context
     * @param Registry $registry
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        array $data = []
    ) {
        $this->coreRegistry = $registry;
        parent::__construct($context, $data);
    }

    /**
     * @return string
     */
    public function getOrderComment()
    {
        $order = $this->getOrder();

        return $order ? (string)$order->getOnestepcheckoutOrderComment() : '';
    }

    /**
     * @return string
     */
    public function getOrderDateTime()
    {
        $order = $this->getOrder();

        return $order ? (string)$order->getOnestepcheckoutDeliveryTime() : '';
    }

    /**
     * @return \Magento\Sales\Model\Order|null
     */
    protected function getOrder()
    {
        $order = $this->coreRegistry->registry('current_order');
        if (!$order) {
            $order = $this->coreRegistry->registry('sales_order');
        }

        return $order;
    }
}
