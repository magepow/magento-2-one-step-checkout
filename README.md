# Magepow One Step Checkout for Magento 2

One page checkout module for Magento 2 with shipping, payment, order review,
newsletter, delivery date, comments, gift options and configurable address
fields.

## Compatibility

- Magento Open Source / Commerce 2.3.9 through 2.4.9
- PHP 7.1+ (no PHP 7.4+ only syntax in module source)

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

## License

See [LICENSE.txt](LICENSE.txt).
