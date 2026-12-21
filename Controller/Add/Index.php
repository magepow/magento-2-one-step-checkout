<?php
/**
 * Index
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Controller\Add;

use Magento\Catalog\Model\Product;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;

class Index extends \Magento\Checkout\Controller\Cart\Add
{
    /**
     * @return ResponseInterface|ResultInterface
     * @SuppressWarnings("PHPMD.CyclomaticComplexity")
     */
    public function execute()
    {
        if (!$this->_formKeyValidator->validate($this->getRequest())) {
            $this->messageManager->addErrorMessage(__('Your session has expired'));

            return $this->resultRedirectFactory->create()->setPath('*/*/');
        }

        $productId = (int)$this->getRequest()->getParam('id');
        if ($productId <= 0) {
            $this->messageManager->addErrorMessage(__('We can\'t add this item to your shopping cart right now.'));

            return $this->goBack($this->_url->getUrl('onestepcheckout'));
        }

        try {
            $storeId = (int)$this->_storeManager->getStore()->getId();
            $product = $this->productRepository->getById($productId, false, $storeId);
            $options = $this->getRequest()->getParam('options', []);
            if (!is_array($options)) {
                $options = [];
            }

            $this->cart->addProduct($product instanceof Product ? $product : $productId, $options);
            $this->cart->save();
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(__('We can\'t add this item to your shopping cart right now.'));
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage(
                $e,
                __('We can\'t add this item to your shopping cart right now.')
            );
        }

        return $this->goBack($this->_url->getUrl('onestepcheckout'));
    }
}
