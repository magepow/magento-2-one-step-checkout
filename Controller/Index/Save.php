<?php
/**
 * Save
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);

namespace Magepow\OnestepCheckout\Controller\Index;

use Magento\Checkout\Model\Session;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Data\Form\FormKey\Validator;

/**
 * Persist one step checkout form state in the checkout session.
 */
class Save extends Action implements HttpPostActionInterface
{
    /**
     * @var Session
     */
    protected $checkoutSession;

    /**
     * @var JsonFactory
     */
    protected $resultJsonFactory;

    /**
     * @var Validator
     */
    protected $formKeyValidator;

    /**
     * @param Context $context
     * @param Session $checkoutSession
     * @param JsonFactory $resultJsonFactory
     * @param Validator $formKeyValidator
     */
    public function __construct(
        Context $context,
        Session $checkoutSession,
        JsonFactory $resultJsonFactory,
        Validator $formKeyValidator
    ) {
        parent::__construct($context);
        $this->checkoutSession = $checkoutSession;
        $this->resultJsonFactory = $resultJsonFactory;
        $this->formKeyValidator = $formKeyValidator;
    }

    /**
     * Persist one step checkout client state in the checkout session.
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $result = $this->resultJsonFactory->create();
        if (!$this->formKeyValidator->validate($this->getRequest())) {
            return $result->setData([
                'success' => false,
                'message' => (string)__('Your session has expired. Please reload the page and try again.'),
            ]);
        }

        $request = $this->getRequest();
        $post = $request instanceof HttpRequest ? $request->getPostValue() : $request->getParams();
        if (!is_array($post)) {
            $post = [];
        }

        $allowed = [
            'order_comment',
            'deliveryComment',
            'deliveryTime',
            'houseSecurityCode',
            'is_subscribed',
            'register',
            'password',
            'same_as_shipping',
            'customerAttributes',
        ];
        $data = [];
        foreach ($allowed as $key) {
            if (!array_key_exists($key, $post)) {
                continue;
            }
            $value = $post[$key];
            if (is_array($value)) {
                $data[$key] = $this->sanitizeArray($value);
            } elseif (is_scalar($value)) {
                $data[$key] = $this->sanitizeScalar((string)$value, $key === 'password');
            }
        }

        $existing = $this->checkoutSession->getOnestepCheckoutData();
        if (!is_array($existing)) {
            $existing = [];
        }
        $this->checkoutSession->setOnestepCheckoutData(array_merge($existing, $data));
        foreach ($data as $key => $value) {
            $this->checkoutSession->setData($key, $value);
        }

        return $result->setData(['success' => true]);
    }

    /**
     * Sanitize nested request values recursively.
     *
     * @param array $values
     * @return array
     */
    private function sanitizeArray(array $values)
    {
        $result = [];
        foreach ($values as $key => $value) {
            $key = is_string($key) ? preg_replace('/[^a-zA-Z0-9_\-]/', '', $key) : $key;
            if ($key === '' || $key === null) {
                continue;
            }
            if (is_array($value)) {
                $result[$key] = $this->sanitizeArray($value);
            } elseif (is_scalar($value)) {
                $result[$key] = $this->sanitizeScalar((string)$value);
            }
        }

        return $result;
    }

    /**
     * Sanitize a scalar request value.
     *
     * @param string $value
     * @param bool $preservePassword
     * @return string
     */
    private function sanitizeScalar($value, $preservePassword = false)
    {
        if (!$preservePassword) {
            $value = strip_tags($value);
        }

        return trim($value);
    }
}
