<?php
/**
 * IsAllowedGuestCheckoutObserver
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
namespace Magepow\OnestepCheckout\Observer\Manage;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Event\ObserverInterface;
use Magepow\OnestepCheckout\Helper\Data;
use Magento\Downloadable\Model\ResourceModel\Link\CollectionFactory as LinkCollectionFactory;
use Magento\Store\Model\StoreManagerInterface;

class IsAllowedGuestCheckoutObserver extends \Magento\Downloadable\Observer\IsAllowedGuestCheckoutObserver implements ObserverInterface
{
    /**
     * @var Data
     */
    protected $_helper;
     protected $linkCollectionFactory;
    protected $storeManager;

    public function __construct(
        ScopeConfigInterface $scopeConfig,
        Data $helper,
         LinkCollectionFactory $linkCollectionFactory,
        StoreManagerInterface $storeManager
    )
    {
        $this->_helper = $helper;
        //if bug compile plz comment LinkCollectionFactory and remove comment 2 line below
        //$this->storeManager = $storeManager;
        //parent::__construct($scopeConfig);

        parent::__construct($scopeConfig, $linkCollectionFactory, $storeManager);
    }

    public function execute(\Magento\Framework\Event\Observer $observer)
    {
        if ($this->_helper->isEnabled()) {
            return $this;
        }

        return parent::execute($observer);
    }
}
