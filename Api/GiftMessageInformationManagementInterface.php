<?php
/**
 * GiftMessageInformationManagementInterface
 *
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license <https://www.magepow.com/license-agreement.html>
 * @Author: magepow<support@magepow.com>
 * @github: <https://github.com/magepow>
 */
declare(strict_types=1);

namespace Magepow\OnestepCheckout\Api;

/**
 * Gift message information management service contract.
 *
 * @api
 */
interface GiftMessageInformationManagementInterface
{
    /**
     * Update gift messages for a quote and/or its items.
     *
     * @param int $cartId
     * @param array $giftMessage List of gift message data arrays containing item_id, sender, recipient and message.
     * @return bool
     * @throws \Magento\Framework\Exception\InputException
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\CouldNotSaveException
     */
    public function update($cartId, $giftMessage);
}
