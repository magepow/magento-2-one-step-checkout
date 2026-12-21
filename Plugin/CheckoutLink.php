<?php
/**
 * CheckoutLink
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);
namespace Magepow\OnestepCheckout\Plugin;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;
use Magepow\OnestepCheckout\Helper\Data;

/**
 * Redirect checkout URLs to the one step checkout page.
 */
class CheckoutLink
{
    /**
     * @var RequestInterface
     */
    protected $request;

    /**
     * @var Data
     */
    protected $dataHelper;

    /**
     * Link constructor.
     *
     * @param RequestInterface $httpRequest
     * @param Data $dataHelper
     */
    public function __construct(
        RequestInterface $httpRequest,
        Data $dataHelper
    ) {
        $this->request = $httpRequest;
        $this->dataHelper = $dataHelper;
    }

    /**
     * @param \Magento\Framework\Url $subject
     * @param string|null $routePath
     * @param array|null $routeParams
     * @return array|null
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function beforeGetUrl(\Magento\Framework\Url $subject, $routePath = null, $routeParams = null)
    {
        $request = $this->request;
        if ($this->dataHelper->isEnabled()
            && $routePath === 'checkout'
            && $request instanceof HttpRequest
            && $request->getFullActionName() !== 'checkout_index_index'
        ) {
            return ['onestepcheckout', $routeParams];
        }

        return null;
    }
}
