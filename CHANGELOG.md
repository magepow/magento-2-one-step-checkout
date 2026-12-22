# Changelog

## 2.2.2

- Normalized module metadata, Composer constraints and Magento coding standard compliance.
- Replaced direct ObjectManager use in application code with constructor dependency injection.
- Removed the hard-coded Google Maps API key from default configuration.
- Fixed route, section and configuration typos and missing configuration defaults.
- Hardened controllers, observers, models, blocks, templates and layout XML.
- Migrated legacy install data script to declarative schema/data patch compatible setup.
- Fixed JavaScript defects affecting shipping, payment, agreements, gift messages and navigation while preserving third-party payment integration points.
- Aligned frontend and admin JavaScript with Magento ESLint rules and replaced deprecated jQuery helpers.
- Scoped frontend RequireJS overrides and mixins to the one step checkout page so default checkout and other modules keep their native behavior.
- Replaced the checkout agreements validator preference with a plugin on the core validator.
- Removed unused global quote item processor and quote management plugins.
- Updated Composer constraints for Magento 2.4.x and PHP 8.x.
- Added escaping and validation for configuration-driven templates.
- Aligned the one-step checkout email component with Magento core validation and guest email synchronization so `quote.guestEmail` is set before guest payment and payment-session requests.
- Documented the Mastercard Hosted Checkout gateway URL requirement used for both the hosted component and payment-session REST API.

## 2.2.1

- Previous release.
