<?php
/**
 * Design
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);

namespace Magepow\OnestepCheckout\Block\LayoutOnestep;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\View\Design\Theme\ThemeProviderInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magepow\OnestepCheckout\Helper\Data;

class Design extends Template
{
    /**
     * @var Data
     */
    protected $dataHelper;

    /**
     * @var ThemeProviderInterface
     */
    protected $_themeProviderInterface;

    /**
     * @type \Magento\Checkout\Model\Session
     */
    private $checkoutSession;

    /**
     * Design constructor.
     * @param Context $context
     * @param Data $dataHelper
     * @param ThemeProviderInterface $themeProviderInterface
     * @param CheckoutSession $checkoutSession
     * @param array $data
     */
    public function __construct(
        Context $context,
        Data $dataHelper,
        ThemeProviderInterface $themeProviderInterface,
        CheckoutSession $checkoutSession,
        array $data = []
    ) {
        parent::__construct($context, $data);

        $this->dataHelper              = $dataHelper;
        $this->_themeProviderInterface = $themeProviderInterface;
        $this->checkoutSession         = $checkoutSession;
    }

    /**
     * @return Data
     */
    public function getHelperConfig()
    {
        return $this->dataHelper;
    }

    /**
     * @return bool
     */
    public function isEnableGoogleApi()
    {
        return $this->getHelperConfig()->getAutoDetectedAddress() == 'google';
    }

    /**
     * @return mixed
     */
    public function getGoogleApiKey()
    {
        return trim((string)$this->getHelperConfig()->getGoogleApiKey());
    }

    /**
     * @return array
     */
    public function getDesignConfiguration()
    {
        $config = $this->getHelperConfig()->getDesignConfig();

        return is_array($config) ? $config : [];
    }

    /**
     * @return string
     */
    public function getCurrentTheme()
    {
        $theme = $this->_themeProviderInterface->getThemeById($this->getHelperConfig()->getCurrentThemeId());

        return $theme->getCode();
    }

    /**
     * @return bool
     */
    public function isVirtual()
    {
        $quote = $this->checkoutSession->getQuote();

        return $quote ? $quote->isVirtual() : false;
    }
}
