/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'uiComponent'
], function (Component) {
    'use strict';

    /**
     * Safe one-step checkout replacement for
     * Mastercard_Mastercard/js/checkout/shipping-update.
     *
     * The vendor component reloads the page whenever quote.shippingMethod changes
     * while Hosted Checkout (tns_hosted) is selected. Because the selected shipping
     * method is restored during page initialization, that reload starts an endless
     * reload loop. One-step checkout already updates shipping information through
     * its own shipping method subscription, so no page reload is required here.
     */
    return Component.extend({});
});
