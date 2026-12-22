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
use Magepow\OnestepCheckout\Model\CustomerAttributeFilter;
use Magepow\OnestepCheckout\Model\SessionPassword;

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
     * @var SessionPassword
     */
    protected $sessionPassword;

    /**
     * @var CustomerAttributeFilter
     */
    protected $customerAttributeFilter;

    /**
     * @param Context $context
     * @param Session $checkoutSession
     * @param JsonFactory $resultJsonFactory
     * @param Validator $formKeyValidator
     * @param SessionPassword $sessionPassword
     * @param CustomerAttributeFilter $customerAttributeFilter
     */
    public function __construct(
        Context $context,
        Session $checkoutSession,
        JsonFactory $resultJsonFactory,
        Validator $formKeyValidator,
        SessionPassword $sessionPassword,
        CustomerAttributeFilter $customerAttributeFilter
    ) {
        parent::__construct($context);
        $this->checkoutSession = $checkoutSession;
        $this->resultJsonFactory = $resultJsonFactory;
        $this->formKeyValidator = $formKeyValidator;
        $this->sessionPassword = $sessionPassword;
        $this->customerAttributeFilter = $customerAttributeFilter;
    }

    /**
     * Persist one step checkout client state in the checkout session.
     *
     * @return \Magento\Framework\Controller\Result\Json
     * @SuppressWarnings("PHPMD.CyclomaticComplexity")
     * @SuppressWarnings("PHPMD.NPathComplexity")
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
                $sanitized = $this->sanitizeArray($value);
                $data[$key] = $key === 'customerAttributes'
                    ? $this->customerAttributeFilter->filter($sanitized)
                    : $sanitized;
            } elseif (is_scalar($value)) {
                $data[$key] = $this->sanitizeScalar((string)$value);
            }
        }

        $this->updateSessionPassword($post, $data);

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
     * Store or clear the registration password outside of the persisted checkout data.
     *
     * @param array $post
     * @param array $data
     * @return void
     */
    private function updateSessionPassword(array $post, array $data)
    {
        $register = !empty($data['register']);
        $passwordProvided = array_key_exists('password', $post);
        $password = $passwordProvided && is_scalar($post['password'])
            ? (string)$post['password']
            : '';

        if ($register && $password !== '') {
            $this->sessionPassword->setPassword($password);
        } elseif ($passwordProvided || (array_key_exists('register', $post) && !$register)) {
            $this->sessionPassword->clear();
        }
    }

    /**
     * Sanitize a scalar request value.
     *
     * @param string $value
     * @return string
     */
    private function sanitizeScalar($value)
    {
        return trim(strip_tags($value));
    }
}
