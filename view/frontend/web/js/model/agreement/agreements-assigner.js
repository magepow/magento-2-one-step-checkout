/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'jquery'
], function ($) {
    'use strict';

    var checkoutConfig = window.checkoutConfig || {},
        agreementsConfig = checkoutConfig.checkoutAgreements || {},
        mageConfig = checkoutConfig.mageConfig || {},
        showToc = mageConfig.show_toc,
        SHOW_IN_PAYMENT = '1';

    /**
     * Override default place order action and add agreement_ids to request.
     */
    return function (paymentData) {
        var agreementForm,
            agreementFormContainer,
            agreementData,
            agreementIds;

        if (!paymentData || !agreementsConfig.isEnabled) {
            return;
        }

        agreementFormContainer = String(showToc) === SHOW_IN_PAYMENT ?
            $('.payment-method._active') :
            $('#co-place-order-agreement');
        agreementForm = agreementFormContainer.find('div[data-role=checkout-agreements] input');

        agreementData = agreementForm.serializeArray();
        agreementIds = [];

        agreementData.forEach(function (item) {
            agreementIds.push(item.value);
        });

        if (paymentData['extension_attributes'] === undefined) {
            paymentData['extension_attributes'] = {};
        }

        paymentData['extension_attributes']['agreement_ids'] = agreementIds;
    };
});
