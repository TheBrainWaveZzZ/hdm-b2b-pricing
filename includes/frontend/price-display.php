<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Check for users who should NOT see B2B pricing/order options.
 * Later expand this to include approval status or B2B role checks.
 */
function hdmb2b_is_restricted_visitor() {
    return !is_user_logged_in();
}

/**
 * Hide default WooCommerce prices for restricted visitors.
 */
add_filter('woocommerce_get_price_html', 'hdmb2b_hide_prices_for_restricted_visitors', 9999, 2);

function hdmb2b_hide_prices_for_restricted_visitors($price, $product) {

    if (hdmb2b_is_restricted_visitor()) {
        return '';
    }

    return $price;
}

/**
 * Disable purchasing for restricted visitors.
 */
add_filter('woocommerce_is_purchasable', 'hdmb2b_disable_purchase_for_restricted_visitors', 9999, 2);

function hdmb2b_disable_purchase_for_restricted_visitors($purchasable, $product) {

    if (hdmb2b_is_restricted_visitor()) {
        return false;
    }

    return $purchasable;
}

/**
 * Show login/request box for restricted visitors on single product pages.
 */
add_action('woocommerce_single_product_summary', 'hdmb2b_show_restricted_visitor_price_box', 25);

function hdmb2b_show_restricted_visitor_price_box() {

    if (!is_product()) {
        return;
    }

    if (!hdmb2b_is_restricted_visitor()) {
        return;
    }

    echo '<div class="hdmb2b-price-login-box">';
    echo '<strong>Price visible after B2B login</strong>';
    echo '<p>Log in or request B2B access to view your reseller price.</p>';

    echo '<div class="hdmb2b-price-login-actions">';
    echo '<a class="button" href="' . esc_url(wp_login_url(get_permalink())) . '">Log in</a> | ';
    echo '<a class="button hdmb2b-secondary-button" href="' . esc_url(site_url('/b2b-request/')) . '">Request a B2B account</a>';
    echo '</div>';

    echo '</div>';
}