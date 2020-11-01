<?php
/**
 * StaticBlock
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
namespace Magepow\OnestepCheckout\Block\LayoutOnestep;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Cms\Api\BlockRepositoryInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magepow\OnestepCheckout\Helper\Data;

class StaticBlock extends Template
{
    /**
     * @var Data
     */
    protected $dataHelper;

    /**
     * @type CheckoutSession
     */
    private $checkoutSession;

    /**
     * @var BlockRepositoryInterface
     */
    protected $blockRepository;

    /**
     * StaticBlock constructor.
     * @param Context $context
     * @param Data $dataHelper
     * @param CheckoutSession $checkoutSession
     * @param BlockRepositoryInterface $blockRepository
     * @param array $data
     */
    public function __construct(
        Context $context,
        Data $dataHelper,
        CheckoutSession $checkoutSession,
        BlockRepositoryInterface $blockRepository,
        array $data = []
    )
    {
        parent::__construct($context, $data);

        $this->dataHelper      = $dataHelper;
        $this->checkoutSession = $checkoutSession;
        $this->blockRepository = $blockRepository;
    }

    /**
     * @return array
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getStaticBlock()
    {
        $result = [];

        $config = $this->dataHelper->isEnableStaticBlock() ? $this->dataHelper->getStaticBlockList() : [];
        foreach ($config as $key => $row) {
            /** @var \Magento\Cms\Block\Block $block */
            $block = $this->getLayout()->createBlock('Magento\Cms\Block\Block')->setBlockId($row['block'])->toHtml();
            if (($row['position'] == 1  && $this->getNameInLayout() == 'onestepcheckout.static-block.success')
                || ($row['position'] == 2 && $this->getNameInLayout() == 'onestepcheckout.static-block.top')
                || ($row['position'] == 3 && $this->getNameInLayout() == 'onestepcheckout.static-block.bottom')) {
                $result[] = [
                    'content'   => $block,
                    'sortOrder' => $row['sort_order']
                ];
            }
        }

        usort($result, function ($a, $b) {
            return ($a['sortOrder'] <= $b['sortOrder']) ? -1 : 1;
        });

        return $result;
    }
}
