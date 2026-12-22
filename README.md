# Magepow One Step Checkout for Magento 2

One page checkout module for Magento 2 with shipping, payment, order review,
newsletter, delivery date, comments, gift options and configurable address
fields.

## Compatibility

- Magento Open Source / Commerce 2.4.x
- PHP 8.x

## Installation

1. Copy the module to `app/code/Magepow/OnestepCheckout`.
2. Enable the module:

   ```bash
   bin/magento module:enable Magepow_OnestepCheckout
   bin/magento setup:upgrade
   bin/magento setup:di:compile
   bin/magento setup:static-content:deploy
   bin/magento cache:flush
   ```

3. Configure the module under **Stores > Configuration > Magepow > One Step Checkout**.

## Configuration

The module adds a dedicated checkout page at `/onestepcheckout` and can
redirect standard checkout links to it. All options are store-view scoped.
Google Maps address autocomplete is optional and requires a site-specific API
key configured in the admin; no API key is shipped with the module.

### Newsletter

- **Show Newsletter Signup** (`enabled_newsletter`, default **Yes**) controls
  whether the **Sign Up for Our Newsletter** checkbox is displayed on the
  checkout page.
- **Checked Newsletter** (`checked_newsletter`, default **No**) controls
  whether that checkbox is selected by default. This option is available only
  when newsletter signup is enabled.

### Mastercard Hosted Checkout (`tns_hosted`)

When using the Mastercard Hosted Checkout payment method, also configure its
**Gateway URL** at **Stores > Configuration > Sales > Payment Methods >
Mastercard Gateway > Hosted Checkout**. This maps to
`payment/tns_hosted/api_gateway_other`. Both the hosted-checkout JavaScript
component URL and the gateway REST API URL are derived from this value; if it
is empty, the storefront requests `static/checkout/checkout.min.js` relative
to the checkout page and payment-session creation fails.

Enter the HTTPS gateway URL supplied by the payment provider (for example,
Mastercard's legacy regional endpoints are
`https://na-gateway.mastercard.com/` for North America,
`https://eu-gateway.mastercard.com/` for Europe,
`https://ap-gateway.mastercard.com/` for Asia Pacific and
`https://in-gateway.mastercard.com/` for India). If certificate
authentication is enabled, also configure **Custom PKI Gateway URL**
(`payment/tns_hosted/api_gateway_other_pki`). Clear the Magento cache and
redeploy static content after updating configuration or module assets.

This gateway URL setting is required store configuration and is separate from
the module's code-level safeguards. On `/onestepcheckout` only, the module uses
a page-scoped RequireJS mapping to prevent Mastercard's shipping-update
component from reloading the page in a loop when Hosted Checkout is selected,
and a renderer mixin that synchronizes and validates the guest email before
Hosted Checkout submits payment/session requests. These safeguards do not
configure the gateway endpoint and do not alter the default checkout page.

## License

See [LICENSE.txt](LICENSE.txt).
