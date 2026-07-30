<?php
/**
 * cart-pricing.php
 *
 * Handles:
 * - applying B2B prices in WooCommerce cart
 * - recalculating tier prices when quantities change
 *
 * Purpose:
 * Ensures checkout/cart totals use the actual B2B calculated price.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('woocommerce_before_calculate_totals', 'hdm_apply_b2b_cart_prices');
add_filter('woocommerce_add_to_cart_validation', 'hdm_validate_b2b_add_to_cart', 9999, 6);
add_action('woocommerce_check_cart_items', 'hdm_validate_b2b_cart_items');
add_action('woocommerce_after_checkout_validation', 'hdm_validate_b2b_checkout', 10, 2);
add_filter('woocommerce_cart_item_price', 'hdm_b2b_unavailable_cart_item_price', 9999, 3);
add_filter('woocommerce_cart_item_subtotal', 'hdm_b2b_unavailable_cart_item_subtotal', 9999, 3);
add_filter('woocommerce_cart_subtotal', 'hdm_b2b_unavailable_cart_subtotal', 9999, 3);
add_filter('woocommerce_cart_totals_order_total_html', 'hdm_b2b_unavailable_cart_total', 9999);

function hdm_apply_b2b_cart_prices($cart) {

    if (is_admin() && !defined('DOING_AJAX')) {
        return;
    }

    if (!hdm_current_user_can_receive_b2b_pricing()) {
        return;
    }

    foreach ($cart->get_cart() as $cart_item_key => $cart_item) {

        $product_id = $cart_item['product_id'];
        $qty = $cart_item['quantity'];

        if (
            !isset($cart_item['data'])
            || !($cart_item['data'] instanceof WC_Product)
        ) {
            continue;
        }

        $price_details = hdm_get_b2b_price_details($product_id, $qty);
        $b2b_price = $price_details['price'];

        if ($b2b_price !== false) {
            $cart_item['data']->set_price($b2b_price);
            $cart_item['data']->set_regular_price($b2b_price);
            $cart_item['data']->set_sale_price('');
            unset($cart->cart_contents[$cart_item_key]['hdm_b2b_price_unavailable']);
        } elseif ($cart_item['data']->is_type('simple')) {
            hdm_neutralize_unavailable_cart_item_price($cart_item['data']);
            $cart->cart_contents[$cart_item_key]['hdm_b2b_price_unavailable'] = true;
        }
    }
}

/**
 * IMPORTANT
 *
 * This zero price is NOT a commercial selling price.
 *
 * It exists only on the in-memory cart product to prevent retail price leakage
 * through WooCommerce Store API calculations and serialization. Independent
 * server-side validation prevents the item from being ordered.
 *
 * @param WC_Product $product Cart item product instance.
 */
function hdm_neutralize_unavailable_cart_item_price($product) {

    $product->set_price(0);
    $product->set_regular_price(0);
    $product->set_sale_price('');
}

/**
 * Reject direct or crafted add-to-cart requests when no B2B price is available.
 */
function hdm_validate_b2b_add_to_cart($passed, $product_id, $quantity, $variation_id = 0, $variations = [], $cart_item_data = []) {

    if (!$passed || !hdm_current_user_can_receive_b2b_pricing()) {
        return $passed;
    }

    $product = wc_get_product($variation_id ?: $product_id);

    if (!($product instanceof WC_Product) || !$product->is_type('simple')) {
        return $passed;
    }

    if (hdm_get_b2b_price($product_id, $quantity) !== false) {
        return $passed;
    }

    $message = sprintf(
        __('%s currently has no available B2B price. Please contact us.', 'hdm-b2b-pricing'),
        $product->get_name()
    );

    hdm_b2b_add_unique_notice($message);

    return false;
}

/**
 * Add an error notice once.
 */
function hdm_b2b_add_unique_notice($message) {

    if (function_exists('wc_has_notice') && wc_has_notice($message, 'error')) {
        return;
    }

    wc_add_notice($message, 'error');
}

/**
 * Determine whether a supported B2B cart line currently has no valid price.
 */
function hdm_b2b_cart_item_price_is_unavailable($cart_item) {

    if (
        !hdm_current_user_can_receive_b2b_pricing()
        || !isset($cart_item['data'])
        || !($cart_item['data'] instanceof WC_Product)
        || !$cart_item['data']->is_type('simple')
    ) {
        return false;
    }

    return hdm_get_b2b_price(
        $cart_item['product_id'],
        $cart_item['quantity']
    ) === false;
}

/**
 * Determine whether any supported line makes the current B2B cart invalid.
 */
function hdm_b2b_cart_has_unavailable_price() {

    if (!hdm_current_user_can_receive_b2b_pricing() || !WC()->cart) {
        return false;
    }

    foreach (WC()->cart->get_cart() as $cart_item) {
        if (hdm_b2b_cart_item_price_is_unavailable($cart_item)) {
            return true;
        }
    }

    return false;
}

/**
 * Get the customer-facing checkout error for an unavailable cart line.
 */
function hdm_b2b_get_unavailable_cart_item_message($cart_item) {

    return sprintf(
        __('%s currently has no available B2B price. Remove it from your cart or contact us before checking out.', 'hdm-b2b-pricing'),
        $cart_item['data']->get_name()
    );
}

/**
 * Block the cart and checkout while an unavailable line remains.
 */
function hdm_validate_b2b_cart_items() {

    if (!hdm_current_user_can_receive_b2b_pricing() || !WC()->cart) {
        return;
    }

    foreach (WC()->cart->get_cart() as $cart_item) {
        if (!hdm_b2b_cart_item_price_is_unavailable($cart_item)) {
            continue;
        }

        hdm_b2b_add_unique_notice(
            hdm_b2b_get_unavailable_cart_item_message($cart_item)
        );
    }
}

/**
 * Final checkout validation independent of cart notice rendering.
 */
function hdm_validate_b2b_checkout($data, $errors) {

    if (
        !hdm_current_user_can_receive_b2b_pricing()
        || !WC()->cart
        || !($errors instanceof WP_Error)
    ) {
        return;
    }

    foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
        if (!hdm_b2b_cart_item_price_is_unavailable($cart_item)) {
            continue;
        }

        $errors->add(
            'hdm_b2b_price_unavailable_' . sanitize_key($cart_item_key),
            hdm_b2b_get_unavailable_cart_item_message($cart_item)
        );
    }
}

/**
 * Replace an unavailable line's displayed unit price with a clear message.
 */
function hdm_b2b_unavailable_cart_item_price($price_html, $cart_item, $cart_item_key) {

    if (hdm_b2b_cart_item_price_is_unavailable($cart_item)) {
        return esc_html__('Price unavailable', 'hdm-b2b-pricing');
    }

    return $price_html;
}

/**
 * Replace an unavailable line's displayed subtotal with a clear message.
 */
function hdm_b2b_unavailable_cart_item_subtotal($subtotal_html, $cart_item, $cart_item_key) {

    if (hdm_b2b_cart_item_price_is_unavailable($cart_item)) {
        return esc_html__('Price unavailable', 'hdm-b2b-pricing');
    }

    return $subtotal_html;
}

/**
 * Do not present a retail-derived subtotal while an unavailable item remains.
 */
function hdm_b2b_unavailable_cart_subtotal($subtotal_html, $compound, $cart) {

    if (hdm_b2b_cart_has_unavailable_price()) {
        return esc_html__('Price unavailable', 'hdm-b2b-pricing');
    }

    return $subtotal_html;
}

/**
 * Do not present a retail-derived total while checkout is blocked.
 */
function hdm_b2b_unavailable_cart_total($total_html) {

    if (hdm_b2b_cart_has_unavailable_price()) {
        return '<strong>' . esc_html__('Price unavailable', 'hdm-b2b-pricing') . '</strong>';
    }

    return $total_html;
}
