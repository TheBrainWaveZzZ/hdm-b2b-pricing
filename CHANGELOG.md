# HDM B2B Pricing Changelog

All notable changes to HDM B2B Pricing are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
where practical. This release candidate uses
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0-rc.2] - 2026-07-31

### Added

- Declared compatibility with WooCommerce High-Performance Order Storage
  (`custom_order_tables`) after auditing order access for HPOS compatibility.

## [1.0.0-rc.1] - 2026-07-30

### Added

- Added B2B pricing for WooCommerce Simple Products in Classic Cart and
  Checkout.
- Added Cart and Checkout Blocks presentation support using registered
  WooCommerce Blocks integration assets.
- Added namespaced Store API cart and cart-item extension data for B2B price
  availability and customer-facing unavailable-price messages.
- Added independent Store API cart validation that rejects checkout when a
  supported B2B cart line has no valid price.
- Added fail-closed handling for missing, blank, invalid, zero, or negative B2B
  prices.
- Added an administrator-only Pricing Inspector for product-level pricing and
  resolver diagnostics when debug mode is enabled.
- Added guest storefront modes to hide prices, show retail prices, or show a
  login/request message.
- Added reseller-tier pricing for Silver, Gold, Platinum, and VIP dealers.
- Added legacy B2B net pricing with up to two optional quantity-discount
  thresholds.
- Added a central pricing resolver shared by storefront display, cart pricing,
  validation, and diagnostic output.
- Added strict decimal, price, quantity-threshold, and discount normalization.
- Added B2B customer-role detection, reseller-tier assignment, and payment-term
  assignment.
- Added B2B payment-term labels and BACS availability rules for Prepayment,
  Net 14, and Net 30 terms.
- Added release scope, installation, packaged-artifact testing, deployment, and
  rollback documentation.

### Changed

- Unified price calculation and availability decisions through the central
  resolver and resolver-details API.
- Changed tiered pricing to require the exact configured positive price for the
  current dealer tier.
- Removed WooCommerce regular-price, sale-price, legacy-price, and alternate-tier
  fallback from tiered B2B pricing.
- Centralized Classic add-to-cart, cart, and checkout validation around the
  same current-user, current-tier, product, and quantity price decision.
- Recalculated supported B2B cart prices during WooCommerce totals calculation
  so current quantities and user-tier changes are reflected.
- Aligned Classic and Blocks availability decisions with the same pricing
  resolver.
- Added Blocks-specific unavailable-line and unavailable-total presentation
  without making JavaScript the checkout enforcement boundary.
- Updated plugin identity and release metadata for `1.0.0-rc.1`, including
  WordPress, PHP, WooCommerce, and required-plugin declarations.
- Centralized the plugin version used by registered assets.

### Fixed

- Prevented supported B2B cart lines with unavailable pricing from retaining an
  unintended WooCommerce retail or sale price.
- Prevented the in-memory neutralized zero value from being accepted as an
  orderable commercial price.
- Prevented Classic checkout from completing while an unavailable supported B2B
  line remains in the cart.
- Prevented Store API checkout from completing while an unavailable supported
  B2B line remains in the cart.
- Prevented crafted direct add-to-cart requests from adding a supported Simple
  Product without a valid B2B price.
- Fixed mixed-cart handling so one unavailable supported line blocks checkout
  without replacing valid B2B line prices.
- Improved price recalculation after quantity, user-role, or reseller-tier
  changes by resolving prices again during cart totals calculation.
- Restored valid totals and checkout availability after an unavailable cart
  line is removed or the current tier resolves to a valid price.
- Kept Classic and Blocks checkout enforcement consistent by deriving both from
  the same server-side availability rules.
- Preserved normal retail storefront pricing for logged-in users who do not
  have the B2B customer role.

### Security

- Applied fail-closed behavior to supported B2B Simple Products whenever the
  configured price cannot be resolved to a valid positive value.
- Added independent server-side enforcement for direct add-to-cart, Classic
  checkout, and Store API checkout requests.
- Restricted storefront B2B pricing eligibility to the `b2b_customer` role;
  WooCommerce management capabilities alone do not grant B2B prices.
- Restricted reseller-tier and payment-term profile management to users with
  appropriate WooCommerce and user-editing capabilities.
- Restricted Pricing Inspector output to users with
  `manage_woocommerce` while debug mode is enabled.
- Limited plugin Store API extension output to availability status and a
  customer-facing message; it does not serialize B2B prices, tier-price
  metadata, resolver diagnostics, pricing sources, payment terms, or other
  user-specific commercial data.
- Kept presentation scripts and styles outside the security boundary: checkout
  rejection remains server-side if Blocks JavaScript or CSS is unavailable.

### Known Limitations

- V1 supports WooCommerce Simple Products only.
- Variable, grouped, external, bundle, composite, subscription, and other
  non-simple product types are not supported.
- The pilot catalog and B2B purchasing paths must operationally restrict
  dealers to supported Simple Products.
- This release candidate is intended for a controlled pilot of approximately
  ten selected B2B dealers.
- The product price box presents B2B prices as excluding VAT; the WooCommerce
  tax configuration must be verified for the pilot.
- Automated regression coverage is not included in the current repository and
  is deferred to a future release.
