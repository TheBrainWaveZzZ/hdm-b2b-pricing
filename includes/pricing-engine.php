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

/**
 * Normalize a strict decimal value to dot-decimal notation.
 *
 * Currency symbols, grouping separators, exponent notation, booleans and
 * non-scalar values are deliberately rejected.
 *
 * @param mixed    $value     Raw value.
 * @param int|bool $precision Decimal places, or false to preserve precision.
 * @return string|false
 */
function hdm_b2b_normalize_decimal($value, $precision = false) {

    if (!is_scalar($value) || is_bool($value)) {
        return false;
    }

    if (is_float($value) && !is_finite($value)) {
        return false;
    }

    $value = trim((string) $value);

    if ($value === '') {
        return false;
    }

    $decimal_separator = function_exists('wc_get_price_decimal_separator')
        ? wc_get_price_decimal_separator()
        : '.';
    $separators = ['.'];

    if ($decimal_separator !== '.') {
        $separators[] = $decimal_separator;
    }

    $separator_pattern = implode('|', array_map(function ($separator) {
        return preg_quote($separator, '/');
    }, $separators));

    if (!preg_match('/^-?(?:\d+(?:(?:' . $separator_pattern . ')\d*)?|(?:' . $separator_pattern . ')\d+)$/u', $value)) {
        return false;
    }

    $used_separators = 0;

    foreach ($separators as $separator) {
        if (strpos($value, $separator) !== false) {
            $used_separators++;
        }
    }

    if ($used_separators > 1) {
        return false;
    }

    if ($decimal_separator !== '.') {
        $value = str_replace($decimal_separator, '.', $value);
    }

    $normalized = wc_format_decimal($value, $precision, false);

    if ($normalized === '' || !is_numeric($normalized)) {
        return false;
    }

    $number = (float) $normalized;

    if (!is_finite($number)) {
        return false;
    }

    return $normalized;
}

/**
 * Normalize a configured price using the WooCommerce currency precision.
 *
 * @param mixed $value Raw price.
 * @return string|false
 */
function hdm_b2b_normalize_price($value) {

    $normalized = hdm_b2b_normalize_decimal($value, wc_get_price_decimals());

    if ($normalized === false || (float) $normalized <= 0) {
        return false;
    }

    return $normalized;
}

/**
 * Normalize a legacy quantity threshold.
 *
 * @param mixed $value Raw threshold.
 * @return int|false
 */
function hdm_b2b_normalize_threshold($value) {

    if (!is_scalar($value) || is_bool($value)) {
        return false;
    }

    $value = trim((string) $value);

    if ($value === '' || !preg_match('/^\d+$/', $value)) {
        return false;
    }

    $integer_digits = ltrim($value, '0');

    if ($integer_digits === '') {
        return false;
    }

    $maximum_integer = (string) PHP_INT_MAX;

    if (
        strlen($integer_digits) > strlen($maximum_integer)
        || (
            strlen($integer_digits) === strlen($maximum_integer)
            && strcmp($integer_digits, $maximum_integer) > 0
        )
    ) {
        return false;
    }

    $threshold = (int) $integer_digits;

    if ($threshold <= 1) {
        return false;
    }

    return $threshold;
}

/**
 * Normalize a legacy discount percentage.
 *
 * @param mixed $value Raw discount.
 * @return string|false
 */
function hdm_b2b_normalize_discount($value) {

    $normalized = hdm_b2b_normalize_decimal($value);

    if (
        $normalized === false
        || (float) $normalized < 0
        || (float) $normalized >= 100
    ) {
        return false;
    }

    return $normalized;
}

/**
 * Classify price metadata without confusing blank data with invalid data.
 *
 * @return array{state:string,value:string|false}
 */
function hdm_b2b_get_price_meta_state($product_id, $meta_key) {

    if (!metadata_exists('post', $product_id, $meta_key)) {
        return [
            'state' => 'missing',
            'value' => false,
        ];
    }

    $raw_value = get_post_meta($product_id, $meta_key, true);

    if (is_scalar($raw_value) && !is_bool($raw_value) && trim((string) $raw_value) === '') {
        return [
            'state' => 'blank',
            'value' => false,
        ];
    }

    $normalized = hdm_b2b_normalize_price($raw_value);

    return [
        'state' => $normalized === false ? 'invalid' : 'valid',
        'value' => $normalized,
    ];
}

/**
 * Read a complete, valid optional legacy quantity rule.
 *
 * Invalid and incomplete optional rules are ignored at runtime.
 *
 * @return array{threshold:int,discount:float}|null
 */
function hdm_b2b_get_legacy_quantity_rule($product_id, $threshold_key, $discount_key) {

    $threshold_raw = get_post_meta($product_id, $threshold_key, true);
    $discount_raw  = get_post_meta($product_id, $discount_key, true);
    $threshold     = hdm_b2b_normalize_threshold($threshold_raw);
    $discount      = hdm_b2b_normalize_discount($discount_raw);

    if ($threshold === false || $discount === false) {
        return null;
    }

    return [
        'threshold' => $threshold,
        'discount'  => (float) $discount,
    ];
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
        'quantity'            => is_scalar($qty) && !is_bool($qty) && is_numeric($qty) ? (float) $qty : 0,
        'fallback_used'       => false,
        'quantity_adjustment' => null,
        'quantity_threshold'  => null,
        'discount_percent'    => null,
    ];

    if ($explicit_tier !== null && !hdm_is_valid_reseller_tier($explicit_tier)) {
        $details['source'] = 'invalid_tier';

        return $details;
    }

    if (
        !is_scalar($qty)
        || is_bool($qty)
        || !is_numeric($qty)
        || !is_finite((float) $qty)
        || (float) $qty <= 0
    ) {
        return $details;
    }

    $qty = (float) $qty;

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

            $tier_meta_keys = [
                'silver'   => '_hdm_b2b_price_silver',
                'gold'     => '_hdm_b2b_price_gold',
                'platinum' => '_hdm_b2b_price_platinum',
                'vip'      => '_hdm_b2b_price_vip',
            ];
            $tier_price_state = hdm_b2b_get_price_meta_state(
                $product_id,
                $tier_meta_keys[$tier]
            );

            if ($tier_price_state['state'] === 'valid') {
                $net_price = (float) $tier_price_state['value'];
                $details['source'] = 'tier_price';
            } elseif (in_array($tier_price_state['state'], ['missing', 'blank'], true)) {
                $regular_price = hdm_b2b_normalize_price($product->get_regular_price());

                if ($regular_price === false) {
                    return $details;
                }

                $net_price = (float) $regular_price;
                $details['source'] = 'regular_price_fallback';
                $details['fallback_used'] = true;
            } else {
                return $details;
            }

        } else {
            $regular_price = hdm_b2b_normalize_price($product->get_regular_price());

            if ($regular_price === false) {
                return $details;
            }

            $net_price = (float) $regular_price;
            $details['source'] = 'regular_price_fallback';
            $details['fallback_used'] = true;
        }

        $normalized_price = hdm_b2b_normalize_price($net_price);

        if ($normalized_price === false) {
            $details['source'] = 'unavailable';

            return $details;
        }

        $details['price'] = (float) $normalized_price;

        return $details;

    /**
     * Legacy mode
     * Uses old B2B net price.
     */
    } else {

        $base_price_state = hdm_b2b_get_price_meta_state(
            $product_id,
            '_hdm_b2b_net_price'
        );

        $details['source'] = 'legacy_b2b_price';

        if ($base_price_state['state'] !== 'valid') {
            $details['source'] = 'unavailable';

            return $details;
        }

        $net_price = (float) $base_price_state['value'];
    }

    /**
     * Existing quantity discount logic.
     */
    $tier1_rule = hdm_b2b_get_legacy_quantity_rule(
        $product_id,
        '_hdm_b2b_tier1_qty',
        '_hdm_b2b_tier1_discount'
    );

    $tier2_rule = hdm_b2b_get_legacy_quantity_rule(
        $product_id,
        '_hdm_b2b_tier2_qty',
        '_hdm_b2b_tier2_discount'
    );

    if (
        $tier1_rule !== null
        && $tier2_rule !== null
        && $tier2_rule['threshold'] <= $tier1_rule['threshold']
    ) {
        $tier1_rule = null;
        $tier2_rule = null;
    }

    $discount = 0;

    if ($tier2_rule !== null && $qty >= $tier2_rule['threshold']) {

        $discount = $tier2_rule['discount'];
        $details['quantity_adjustment'] = 'tier_2';
        $details['quantity_threshold'] = $tier2_rule['threshold'];
        $details['discount_percent'] = $tier2_rule['discount'];

    } elseif ($tier1_rule !== null && $qty >= $tier1_rule['threshold']) {

        $discount = $tier1_rule['discount'];
        $details['quantity_adjustment'] = 'tier_1';
        $details['quantity_threshold'] = $tier1_rule['threshold'];
        $details['discount_percent'] = $tier1_rule['discount'];
    }

    $calculated_price = $net_price * (1 - ($discount / 100));
    $normalized_price = hdm_b2b_normalize_price($calculated_price);

    if (
        $normalized_price === false
        || (float) $normalized_price > $net_price
    ) {
        $details['source'] = 'unavailable';
        $details['quantity_adjustment'] = null;
        $details['quantity_threshold'] = null;
        $details['discount_percent'] = null;

        return $details;
    }

    $details['price'] = (float) $normalized_price;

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

    $price_state = hdm_b2b_get_price_meta_state(
        $product_id,
        $meta_map[$tier]
    );

    if ($price_state['state'] !== 'valid') {
        return false;
    }

    return (float) $price_state['value'];
}
