<?php
/**
 * Store API integration for B2B cart pricing availability.
 */

if (!defined('ABSPATH')) {
    exit;
}

use Automattic\WooCommerce\StoreApi\Schemas\V1\CartItemSchema;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema;

add_action('woocommerce_blocks_loaded', 'hdm_b2b_register_store_api_data');
add_action('woocommerce_store_api_cart_errors', 'hdm_b2b_add_store_api_cart_errors', 10, 2);

/**
 * Register namespaced cart and cart-item data through ExtendSchema.
 */
function hdm_b2b_register_store_api_data() {

    if (!function_exists('woocommerce_store_api_register_endpoint_data')) {
        return;
    }

    woocommerce_store_api_register_endpoint_data([
        'endpoint'        => CartItemSchema::IDENTIFIER,
        'namespace'       => 'hdm_b2b_pricing',
        'schema_callback' => 'hdm_b2b_get_store_api_cart_item_schema',
        'data_callback'   => 'hdm_b2b_get_store_api_cart_item_data',
        'schema_type'     => ARRAY_A,
    ]);

    woocommerce_store_api_register_endpoint_data([
        'endpoint'        => CartSchema::IDENTIFIER,
        'namespace'       => 'hdm_b2b_pricing',
        'schema_callback' => 'hdm_b2b_get_store_api_cart_schema',
        'data_callback'   => 'hdm_b2b_get_store_api_cart_data',
        'schema_type'     => ARRAY_A,
    ]);
}

/**
 * Define per-cart-item availability fields.
 */
function hdm_b2b_get_store_api_cart_item_schema() {

    return [
        'pricing_status' => [
            'description' => __('B2B price availability for this cart item.', 'hdm-b2b-pricing'),
            'type'        => 'string',
            'enum'        => ['not_applicable', 'available', 'unavailable'],
            'readonly'    => true,
        ],
        'message' => [
            'description' => __('Customer-facing B2B price availability message.', 'hdm-b2b-pricing'),
            'type'        => 'string',
            'readonly'    => true,
        ],
    ];
}

/**
 * Return resolver-derived availability for one cart item.
 *
 * No pricing is calculated here. The existing resolver/details API remains the
 * only pricing authority.
 */
function hdm_b2b_get_store_api_cart_item_data($cart_item) {

    if (!hdm_current_user_can_receive_b2b_pricing()) {
        return [
            'pricing_status' => 'not_applicable',
            'message'        => '',
        ];
    }

    if (
        !isset($cart_item['data'])
        || !($cart_item['data'] instanceof WC_Product)
        || !$cart_item['data']->is_type('simple')
    ) {
        return [
            'pricing_status' => 'not_applicable',
            'message'        => '',
        ];
    }

    $price_details = hdm_get_b2b_price_details(
        $cart_item['product_id'],
        $cart_item['quantity']
    );
    $unavailable = $price_details['price'] === false;

    return [
        'pricing_status' => $unavailable ? 'unavailable' : 'available',
        'message'        => $unavailable
            ? __('Price unavailable. Please contact us.', 'hdm-b2b-pricing')
            : '',
    ];
}

/**
 * Define cart-level availability fields used by aggregate Block presentation.
 */
function hdm_b2b_get_store_api_cart_schema() {

    return [
        'pricing_status' => [
            'description' => __('B2B price availability for the cart.', 'hdm-b2b-pricing'),
            'type'        => 'string',
            'enum'        => ['not_applicable', 'available', 'unavailable'],
            'readonly'    => true,
        ],
        'message' => [
            'description' => __('Customer-facing B2B cart availability message.', 'hdm-b2b-pricing'),
            'type'        => 'string',
            'readonly'    => true,
        ],
    ];
}

/**
 * Return cart-level availability for Block totals presentation.
 */
function hdm_b2b_get_store_api_cart_data() {

    if (!hdm_current_user_can_receive_b2b_pricing()) {
        return [
            'pricing_status' => 'not_applicable',
            'message'        => '',
        ];
    }

    $unavailable = hdm_b2b_cart_has_unavailable_price();

    return [
        'pricing_status' => $unavailable ? 'unavailable' : 'available',
        'message'        => $unavailable
            ? __('Price unavailable. Please contact us.', 'hdm-b2b-pricing')
            : '',
    ];
}

/**
 * Block Store API checkout while any eligible B2B line is unavailable.
 *
 * @param WP_Error $errors Store API cart validation errors.
 * @param WC_Cart  $cart   Cart being validated.
 */
function hdm_b2b_add_store_api_cart_errors($errors, $cart) {

    if (
        !hdm_current_user_can_receive_b2b_pricing()
        || !($errors instanceof WP_Error)
        || !($cart instanceof WC_Cart)
    ) {
        return;
    }

    foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
        if (!hdm_b2b_cart_item_price_is_unavailable($cart_item)) {
            continue;
        }

        $errors->add(
            'hdm_b2b_price_unavailable_' . sanitize_key($cart_item_key),
            hdm_b2b_get_unavailable_cart_item_message($cart_item)
        );
    }
}
