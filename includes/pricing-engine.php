<?php
/**
 * pricing-engine.php
 *
 * Handles:
 * - B2B price calculations
 * - quantity tier discount calculations
 *
 * Purpose:
 * Central pricing engine used by:
 * - frontend display
 * - cart calculations
 * - future checkout/order logic
 */

if (!defined('ABSPATH')) {
    exit;
}

function hdm_get_b2b_price($product_id, $qty = 1, $explicit_tier = null) {

    $details = hdm_resolve_b2b_price($product_id, $qty, $explicit_tier);

    return $details['price'];
}

function hdm_get_b2b_price_details($product_id, $qty = 1, $explicit_tier = null) {

    return hdm_resolve_b2b_price($product_id, $qty, $explicit_tier);
}

/**
 * Resolve a B2B price and its diagnostic metadata.
 *
 * @access private
 */
function hdm_resolve_b2b_price($product_id, $qty = 1, $explicit_tier = null) {

    $pricing_mode = hdm_b2b_get_pricing_mode();

    $details = [
        'price'               => false,
        'pricing_mode'        => $pricing_mode,
        'requested_tier'      => is_string($explicit_tier) ? $explicit_tier : null,
        'effective_tier'      => null,
        'source'              => 'unavailable',
        'quantity'            => is_int($qty) || is_float($qty) ? $qty : (float) $qty,
        'fallback_used'       => false,
        'quantity_adjustment' => null,
        'quantity_threshold'  => null,
        'discount_percent'    => null,
    ];

    if ($explicit_tier !== null && !hdm_is_valid_reseller_tier($explicit_tier)) {
        $details['source'] = 'invalid_tier';

        return $details;
    }

    $product = wc_get_product($product_id);

    if (!$product) {
        return $details;
    }

    /**
     * Tiered mode
     * Uses reseller tier price.
     * If no tier price exists, fallback to normal WooCommerce price.
     */
    if ($pricing_mode === 'tiered') {

        $tier = $explicit_tier === null
            ? hdm_get_reseller_tier()
            : $explicit_tier;

        $details['effective_tier'] = $tier ?: null;

        if ($tier) {

            $tier_price = hdm_get_tier_price($product_id, $tier);

            if ($tier_price !== false) {
                $net_price = $tier_price;
                $details['source'] = 'tier_price';
            } else {
                $net_price = (float) $product->get_regular_price();
                $details['source'] = 'regular_price_fallback';
                $details['fallback_used'] = true;
            }

        } else {
            $net_price = (float) $product->get_regular_price();
            $details['source'] = 'regular_price_fallback';
            $details['fallback_used'] = true;
        }

        if (!$net_price) {
            $details['source'] = 'unavailable';

            return $details;
        }

        $details['price'] = $net_price;

        return $details;

    /**
     * Legacy mode
     * Uses old B2B net price.
     */
    } else {

        $net_price = (float) get_post_meta(
            $product_id,
            '_hdm_b2b_net_price',
            true
        );

        $details['source'] = 'legacy_b2b_price';

        if (!$net_price) {
            $details['source'] = 'unavailable';

            return $details;
        }
    }

    /**
     * Existing quantity discount logic.
     */
    $tier1_qty = (int) get_post_meta(
        $product_id,
        '_hdm_b2b_tier1_qty',
        true
    );

    $tier1_discount = (float) get_post_meta(
        $product_id,
        '_hdm_b2b_tier1_discount',
        true
    );

    $tier2_qty = (int) get_post_meta(
        $product_id,
        '_hdm_b2b_tier2_qty',
        true
    );

    $tier2_discount = (float) get_post_meta(
        $product_id,
        '_hdm_b2b_tier2_discount',
        true
    );

    $discount = 0;

    if ($tier2_qty && $qty >= $tier2_qty) {

        $discount = $tier2_discount;
        $details['quantity_adjustment'] = 'tier_2';
        $details['quantity_threshold'] = $tier2_qty;
        $details['discount_percent'] = $tier2_discount;

    } elseif ($tier1_qty && $qty >= $tier1_qty) {

        $discount = $tier1_discount;
        $details['quantity_adjustment'] = 'tier_1';
        $details['quantity_threshold'] = $tier1_qty;
        $details['discount_percent'] = $tier1_discount;
    }

    $details['price'] = $net_price * (1 - ($discount / 100));

    return $details;
}

function hdm_get_tier_price($product_id, $tier) {

    $meta_map = [
        'silver'   => '_hdm_b2b_price_silver',
        'gold'     => '_hdm_b2b_price_gold',
        'platinum' => '_hdm_b2b_price_platinum',
        'vip'      => '_hdm_b2b_price_vip',
    ];

    if (!isset($meta_map[$tier])) {
        return false;
    }

    $price = get_post_meta(
        $product_id,
        $meta_map[$tier],
        true
    );

    if ($price === '' || $price === null) {
        return false;
    }

    return (float) $price;
}
