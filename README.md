# Magepow One Step Checkout for Magento 2

In fact, there are 2 reasons why customers leave the checkout page. The first reason is related to the product (price, review), and the second reason is due to the checkout process.

Setting up a smart, convenient checkout page helps you influence the shopping behavior of your customers, eliminating factors that hinder their shopping process.

[**One page checkout for Magento 2**](https://magepow.com/) released by Magepow team, allowing customer checkout process to happen in just one step. Integrating many outstanding features, this is a useful tool for any e-commerce website.

[![Latest Stable Version](https://poser.pugx.org/magepow/onestepcheckout/v/stable)](https://packagist.org/packages/magepow/onestepcheckout)
[![Total Downloads](https://poser.pugx.org/magepow/onestepcheckout/downloads)](https://packagist.org/packages/magepow/onestepcheckout)
[![Daily Downloads](https://poser.pugx.org/magepow/onestepcheckout/d/daily)](https://packagist.org/packages/magepow/onestepcheckout)

[![Magento 2 One page checkout](https://github.com/magepow/magento-2-one-step-checkout/blob/main/media/Checkout.png)](https://magepow.com/)

### General information

- **Shorten the check-out process**

After clicking the CTA button on the shopping cart page, the customer will be redirected directly to the checkout page. Here, they can see an overview of the payment process.

Eliminate unnecessary steps compared to Magento's default. Put all the steps in just one page, the information is displayed clearly, concisely, and the layout is tight to help customers pay easily.

- **Onepage checkout is safe and reputable**

All payment information is displayed in one page so customers can check the information correctly. This helps customers trust your e-commerce website more.

- **No monthly maintenance fee**

With all Magepow products, you only need to download and install them once and use them for life.

If you have any need for customization or support during the use of the product, check them out [here](https://magepow.com/).

### Highlight Features

![Magento 2 One page checkout config](https://github.com/magepow/magento-2-one-step-checkout/blob/main/media/config_onepagecheckout.png)

- Optional title, description for checkout page

- Shipping method options: Flat Rate or Best way

- Payment method options: No Payment Information Required Check, Check/Money order, Bank Transfer Payment, Cash on Delivery, Paypal Billing Address

- Allow checking out as a guest.

- Billing address display options: select yes if you want to block the billing address on the checkout page, and select no when the shipping address block and billing address are the same.

- Use Auto Suggestion Technology: enable/disable Google's automatic address suggestions

- Option to display login link for customers

- Option to display order review.

- Allow customers to choose a delivery date on the order

- Allow customers to note on the delivery.

- Allow customers to comment on the order.

- Option to show the Newsletter checkbox ticked as default

- Show Product List Toggle

- Option 3 date types of date format

- Option to display terms and conditions block,

- Option to display product thumbnail image

- Optional non-delivery date. That means the goods will not be shipped on these days.

- Checkout Page Configuration options: heading background color, heading text color, material color, place order button color or make a custom css

## User Guide

### How to install Magento 2 One page checkout

#### ✓ Install Magepow One page checkout via composer (recommend)

Run the following command in Magento 2 root folder:

```
composer require magepow/onestepcheckout
php bin/magento setup:upgrade
php bin/magento setup:static-content:deploy -f
```

### One page checkout Extension Detail User Guide

- [Document](https://docs.magepow.com/onestepcheckout/)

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

## Donation

If this project help you reduce time to develop, you can give me a cup of coffee :)

[![paypal](https://www.paypalobjects.com/en_US/i/btn/btn_donateCC_LG.gif)](https://www.paypal.com/paypalme/alopay)

**[Our Magento 2 Extensions](https://magepow.com/magento-2-extensions.html)**

- [Magento 2 Recent Sales Notification](https://magepow.com/magento-2-recent-order-notification.html)

- [Magento 2 Categories Extension](https://magepow.com/magento-categories-extension.html)

- [Magento 2 Sticky Cart](https://magepow.com/magento-sticky-cart.html)

- [Magento 2 Ajax Contact](https://magepow.com/magento-ajax-contact-form.html)

- [Magento 2 Lazy Load](https://magepow.com/magento-lazy-load.html)

- [Magento 2 Mutil Translate](https://magepow.com/magento-multi-translate.html)

- [Magento 2 Instagram Integration](https://magepow.com/magento-2-instagram.html)

- [Magento 2 Lookbook Pin Products](https://magepow.com/lookbook-pin-products.html)

- [Magento 2 Product Slider](https://magepow.com/magento-product-slider.html)

- [Magento 2 Product Banner](https://magepow.com/magento-2-banner-slider.html)

**[Our Magento 2 services](https://magepow.com/magento-services.html)**

- [PSD to Magento 2 Theme Conversion](https://alothemes.com/psd-to-magento-theme-conversion.html)

- [Magento 2 Speed Optimization Service](https://magepow.com/magento-speed-optimization-service.html)

- [Magento 2 Security Patch Installation](https://magepow.com/magento-security-patch-installation.html)

- [Magento 2 Website Maintenance Service](https://magepow.com/website-maintenance-service.html)

- [Magento 2 Professional Installation Service](https://magepow.com/professional-installation-service.html)

- [Magento 2 Upgrade Service](https://magepow.com/magento-upgrade-service.html)

- [Magento 2 Customization Service](https://magepow.com/customization-service.html)

- [Hire Magento 2 Developer](https://magepow.com/hire-magento-developer.html)

**[Our Magento 2 Themes](https://alothemes.com/)**

- [Expert Multipurpose Responsive Magento 2 Theme](https://1.envato.market/c/1314680/275988/4415?u=https://themeforest.net/item/expert-premium-responsive-magento-2-and-1-support-rtl-magento-2-/21667789)

- [Gecko Premium Responsive Magento 2 Theme](https://1.envato.market/c/1314680/275988/4415?u=https://themeforest.net/item/gecko-responsive-magento-2-theme-rtl-supported/24677410)

- [Milano Fashion Responsive Magento 2 Theme](https://1.envato.market/c/1314680/275988/4415?u=https://themeforest.net/item/milano-fashion-responsive-magento-1-2-theme/12141971)

- [Electro 2 Responsive Magento 2 Theme](https://1.envato.market/c/1314680/275988/4415?u=https://themeforest.net/item/electro2-premium-responsive-magento-2-rtl-supported/26875864)

- [Electro Responsive Magento 2 Theme](https://1.envato.market/c/1314680/275988/4415?u=https://themeforest.net/item/electro-responsive-magento-1-2-theme/17042067)

- [Pizzaro Food responsive Magento 2 Theme](https://1.envato.market/c/1314680/275988/4415?u=https://themeforest.net/item/pizzaro-food-responsive-magento-1-2-theme/19438157)

- [Biolife organic responsive Magento 2 Theme](https://1.envato.market/c/1314680/275988/4415?u=https://themeforest.net/item/biolife-organic-food-magento-2-theme-rtl-supported/25712510)

- [Market responsive Magento 2 Theme](https://1.envato.market/c/1314680/275988/4415?u=https://themeforest.net/item/market-responsive-magento-2-theme/22997928)

- [Kuteshop responsive Magento 2 Theme](https://1.envato.market/c/1314680/275988/4415?u=https://themeforest.net/item/kuteshop-multipurpose-responsive-magento-1-2-theme/12985435)

- [Bencher - Responsive Magento 2 Theme](https://1.envato.market/c/1314680/275988/4415?u=https://themeforest.net/item/bencher-responsive-magento-1-2-theme/15787772)

- [Supermarket Responsive Magento 2 Theme](https://1.envato.market/c/1314680/275988/4415?u=https://themeforest.net/item/supermarket-responsive-magento-1-2-theme/18447995)

**[Our Shopify Themes](https://themeforest.net/user/alotheme)**

- [Dukamarket - Multipurpose Shopify Theme](https://1.envato.market/c/1314680/275988/4415?u=https://themeforest.net/item/dukamarket-multipurpose-shopify-theme/36158349)

- [Ohey - Multipurpose Shopify Theme](https://1.envato.market/c/1314680/275988/4415?u=https://themeforest.net/item/ohey-multipurpose-shopify-theme/34624195)

- [Flexon - Multipurpose Shopify Theme](https://1.envato.market/c/1314680/275988/4415?u=https://themeforest.net/item/flexon-multipurpose-shopify-theme/33461048)

**[Our Shopify App](https://apps.shopify.com/partners/maggicart)**

- [Magepow Infinite Scroll](https://apps.shopify.com/magepow-infinite-scroll)

- [Magepow Promotionbar](https://apps.shopify.com/magepow-promotionbar)

- [Magepow Size Chart](https://apps.shopify.com/magepow-size-chart)

**[Our WordPress Theme](https://themeforest.net/user/alotheme/portfolio)**

- [SadesMarket - Multipurpose WordPress Theme](https://1.envato.market/c/1314680/275988/4415?u=https://themeforest.net/item/sadesmarket-multipurpose-wordpress-theme/35369933)
