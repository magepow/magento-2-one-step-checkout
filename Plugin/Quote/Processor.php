<?php
/**
 * Processor
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Plugin\Quote;

use Closure;
use Magento\Catalog\Model\Product;
use Magento\CatalogInventory\Api\StockStateInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\Data\CartItemInterface;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\Quote\Item\Processor as QuoteItemProcessor;

/**
 * Apply catalog stock quantity and custom price to quote items.
 */
class Processor
{
    /**
     * @var StockStateInterface
     */
    protected $stockState;

    /**
     * @param StockStateInterface $stockState
     */
    public function __construct(
        StockStateInterface $stockState
    ) {
        $this->stockState = $stockState;
    }

    /**
     * Set qty and custom price for quote item.
     *
     * @param QuoteItemProcessor $subject
     * @param Closure $proceed
     * @param Item $item
     * @param DataObject $request
     * @param Product $candidate
     * @return void
     * @throws LocalizedException
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function aroundPrepare(
        QuoteItemProcessor $subject,
        Closure $proceed,
        Item $item,
        DataObject $request,
        Product $candidate
    ) {
        $stockQty = $this->stockState->getStockQty($candidate->getId());
        if ($stockQty == 0 || $stockQty == $candidate->getCartQty()) {
            if ($request->getResetCount()
                && !$candidate->getStickWithinParent()
                && $item->getId() == $request->getId()
            ) {
                $item->setData(CartItemInterface::KEY_QTY, 0);
            }
            $item->setQty($candidate->getCartQty());

            $customPrice = $request->getCustomPrice();
            if (!empty($customPrice)) {
                $item->setCustomPrice($customPrice);
                $item->setOriginalCustomPrice($customPrice);
            }
        } else {
            $proceed($item, $request, $candidate);
        }
    }
}
