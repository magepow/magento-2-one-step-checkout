<?php
/**
 * SessionPassword
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);

namespace Magepow\OnestepCheckout\Model;

use Magento\Checkout\Model\Session;
use Magento\Framework\Encryption\EncryptorInterface;

/**
 * Store the temporary checkout registration password encrypted in the session.
 *
 * @SuppressWarnings("PHPMD.CookieAndSessionMisuse")
 */
class SessionPassword
{
    /**
     * Session key for the encrypted password.
     */
    private const SESSION_KEY = 'onestepcheckout_encrypted_password';

    /**
     * @var Session
     */
    private $checkoutSession;

    /**
     * @var EncryptorInterface
     */
    private $encryptor;

    /**
     * @param Session $checkoutSession
     * @param EncryptorInterface $encryptor
     */
    public function __construct(
        Session $checkoutSession,
        EncryptorInterface $encryptor
    ) {
        $this->checkoutSession = $checkoutSession;
        $this->encryptor = $encryptor;
    }

    /**
     * Store a password encrypted and remove any legacy plaintext copy.
     *
     * @param mixed $password
     * @return void
     */
    public function setPassword($password)
    {
        $password = is_scalar($password) ? (string)$password : '';
        if ($password === '') {
            $this->clear();
            return;
        }

        $this->checkoutSession->setData(self::SESSION_KEY, $this->encryptor->encrypt($password));
        $this->removeLegacyPassword();
    }

    /**
     * Retrieve the decrypted password, or an empty string when none is stored.
     *
     * @return string
     */
    public function getPassword()
    {
        $encrypted = $this->checkoutSession->getData(self::SESSION_KEY);
        if (is_string($encrypted) && $encrypted !== '') {
            try {
                $password = (string)$this->encryptor->decrypt($encrypted);
                $this->removeLegacyPassword();
                return $password;
            } catch (\Exception $e) {
                $this->checkoutSession->setData(self::SESSION_KEY, null);
            }
        }

        $legacyPassword = $this->getLegacyPassword();
        if ($legacyPassword !== '') {
            $this->setPassword($legacyPassword);
        }

        return $legacyPassword;
    }

    /**
     * Remove the stored password from the checkout session.
     *
     * @return void
     */
    public function clear()
    {
        $this->checkoutSession->setData(self::SESSION_KEY, null);
        $this->removeLegacyPassword();
    }

    /**
     * Read a plaintext password stored by an older version of the module.
     *
     * @return string
     */
    private function getLegacyPassword()
    {
        $oscData = $this->checkoutSession->getOnestepCheckoutData();
        if (is_array($oscData) && !empty($oscData['password']) && is_scalar($oscData['password'])) {
            return (string)$oscData['password'];
        }

        $password = $this->checkoutSession->getData('password');

        return is_scalar($password) ? (string)$password : '';
    }

    /**
     * Remove legacy plaintext password keys from the session.
     *
     * @return void
     */
    private function removeLegacyPassword()
    {
        $this->checkoutSession->setData('password', null);

        $oscData = $this->checkoutSession->getOnestepCheckoutData();
        if (is_array($oscData) && array_key_exists('password', $oscData)) {
            unset($oscData['password']);
            $this->checkoutSession->setOnestepCheckoutData($oscData);
        }
    }
}
