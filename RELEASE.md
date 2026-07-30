# HDM B2B Pricing 1.0.0-rc.1 Release Record

This document is the release-control record for the restricted supbe.eu pilot.
Unchecked items are not release evidence and must not be treated as passed.

## Artifact identity

- Version: `1.0.0-rc.1`
- Base commit SHA: to be recorded after release changes are committed
- Archive filename: to be recorded
- SHA-256: to be recorded
- Build date (UTC): to be recorded
- Deployment owner: to be named
- Rollback owner: to be named
- Previous known-good commit: to be recorded
- Previous archive filename and SHA-256: to be recorded
- Database backup identifier: to be recorded

The deployable archive must be built from an exact committed release state.
An archive built from an uncommitted working tree is a preparation artifact
only and must not be deployed.

## Supported scope

- WooCommerce Simple Products only
- Legacy and exact-tier B2B pricing
- Classic Cart and Checkout
- Cart and Checkout Blocks
- Approximately ten selected B2B dealers

All other product types are unsupported and must be unreachable through pilot
B2B purchasing paths.

## Catalog and user audit

- [ ] Every B2B-purchasable product is a Simple Product.
- [ ] No unsupported type is addable from catalog, search, related products,
      cross-sells or a direct add-to-cart URL.
- [ ] Every allowed product has a positive legacy price when legacy mode is
      active.
- [ ] Every allowed product has a positive price for every tier assigned to a
      pilot dealer when tiered mode is active.
- [ ] Every pilot dealer has only the intended role, tier and payment term.

Any reachable unsupported product is a HIGH release risk.

## Store API and REST API audit

Inspect public product responses as anonymous, retail and B2B users under every
configured guest-display mode.

- [ ] Ordinary regular-price exposure recorded (acceptable).
- [ ] Ordinary sale-price exposure recorded (acceptable).
- [ ] No B2B net or tier price is exposed.
- [ ] No B2B post-meta key or value is exposed.
- [ ] No resolver diagnostic, source or internal engine data is exposed.
- [ ] No tier, payment term or other user-specific commercial data is exposed.

If confidential B2B data is found, stop the release assessment. Do not infer a
pass from source inspection alone; retain representative response evidence.

## Packaged-artifact smoke tests

### Classic

- [ ] Valid B2B Simple Product in Cart.
- [ ] Unavailable B2B Simple Product in Cart.
- [ ] Valid Classic Checkout creates the intended order totals.
- [ ] Unavailable Classic Checkout creates no order.
- [ ] Mixed valid/unavailable cart creates no order.

### Blocks

- [ ] Valid Cart Block.
- [ ] Unavailable Cart Block.
- [ ] Valid Checkout Block.
- [ ] Unavailable Checkout Block creates no order.
- [ ] Mixed valid/unavailable cart creates no order.
- [ ] Neutralized zero is not available as a commercial checkout price.
- [ ] Checkout Block announces the unavailable-price message accessibly.

### Security and failure behavior

- [ ] Crafted Store API checkout rejects an unavailable product.
- [ ] Checkout remains blocked with Blocks JavaScript disabled/broken.
- [ ] Checkout remains blocked with Blocks CSS unavailable.
- [ ] Role and tier switching recalculates pricing.
- [ ] Page cache and persistent sessions do not retain stale B2B pricing.
- [ ] Removing the invalid item restores totals and checkout.
- [ ] No unavailable line produces an order.

### Commercial presentation

- [ ] Product and cart presentation is tax-exclusive as intended.
- [ ] Belgian/EU tax configuration produces intended totals.
- [ ] Flat-rate shipping.
- [ ] Free shipping.
- [ ] Shipping recalculates after address changes.
- [ ] Coupons operate on valid B2B prices.
- [ ] A coupon cannot create an unintended free/zero-value order.
- [ ] BACS availability matches the recorded retail/B2B policy.

## Production configuration

- [ ] Pricing Inspector is disabled.
- [ ] Pricing mode recorded:
- [ ] Guest-display mode recorded:
- [ ] Tax configuration recorded:
- [ ] Shipping configuration recorded:
- [ ] Payment-method policy recorded:
- [ ] Application-cache purge procedure verified.
- [ ] Object-cache purge procedure verified.
- [ ] Page/CDN-cache purge procedure verified.

## Deployment rehearsal

- [ ] Install the exact checksum-verified archive on staging.
- [ ] Confirm WordPress reports `1.0.0-rc.1`.
- [ ] Complete the packaged-artifact smoke tests.
- [ ] Record staging evidence and approver.

## Rollback rehearsal

- [ ] Stop checkout traffic.
- [ ] Restore the previous checksum-verified archive.
- [ ] Restore the database backup if required.
- [ ] Purge all relevant caches.
- [ ] Verify retail checkout.
- [ ] Verify one known-good B2B cart.
- [ ] Record owner, duration and outcome.
