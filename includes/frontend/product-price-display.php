<?php

if (!defined('ABSPATH')) {
    exit;
}

function hdmb2b_is_restricted_visitor() {
    return !is_user_logged_in();
}

/**
 * Hide default WooCommerce price display.
 * We render our own price box instead.
 */
add_filter('woocommerce_get_price_html', 'hdmb2b_hide_default_price_html', 9999, 2);

function hdmb2b_hide_default_price_html($price, $product) {

    if (is_admin()) {
        return $price;
    }

    return '';
}

/**
 * Disable purchasing for guests.
 */
add_filter('woocommerce_is_purchasable', 'hdmb2b_disable_purchase_for_restricted_visitors', 9999, 2);

function hdmb2b_disable_purchase_for_restricted_visitors($purchasable, $product) {

    if (hdmb2b_is_restricted_visitor()) {
        return false;
    }

    return $purchasable;
}

/**
 * Guest login/request box.
 */
add_action('woocommerce_single_product_summary', 'hdmb2b_show_restricted_visitor_price_box', 25);

function hdmb2b_show_restricted_visitor_price_box() {

    if (!is_product() || !hdmb2b_is_restricted_visitor()) {
        return;
    }

    echo '<div class="hdmb2b-price-login-box">';
    echo '<strong>Price visible after B2B login</strong>';
    echo '<p>Log in or request B2B access to view your reseller price.</p>';
    echo '<div class="hdmb2b-price-login-actions">';
    echo '<a class="button" href="' . esc_url(wp_login_url(get_permalink())) . '">Log in</a>';
    echo '<a class="button hdmb2b-secondary-button" href="' . esc_url(site_url('/b2b-request/')) . '">Request a B2B account</a>';
    echo '</div>';
    echo '</div>';
}

/**
 * Logged-in B2B price box.
 */
add_action('woocommerce_single_product_summary', 'hdmb2b_show_logged_in_b2b_price_box', 25);

function hdmb2b_show_logged_in_b2b_price_box() {

    if (!is_product() || hdmb2b_is_restricted_visitor()) {
        return;
    }

    global $product;

    if (!$product) {
        return;
    }

    $product_id = $product->get_id();
    $regular_price = (float) $product->get_regular_price();
    $b2b_price = hdm_get_b2b_price($product_id, 1);
    $tier = hdm_get_reseller_tier();

    if (!$b2b_price) {
        return;
    }

    echo '<div class="hdmb2b-b2b-price-box">';

    /*Show tier in price box - make it admin adjustable later*/
    /* if ($tier) {
        echo '<div class="hdmb2b-tier-badge">' . esc_html(strtoupper($tier)) . '</div>';
    } */

    if ($regular_price) {
        echo '<div class="hdmb2b-retail-price:">';
        echo '<span>Recommended Retail Price: </span>';
        echo '<strong>' . wp_kses_post(wc_price($regular_price)) . '</strong>';
        echo '</div>';
    }

    echo '<div class="hdmb2b-your-price">';
    echo '<span>Your B2B price: </span>';
    echo '<strong>' . wp_kses_post(wc_price($b2b_price)) . '</strong>';
    echo '</div>';

    echo '<small>Prices excl. VAT</small>';

    echo '</div>';
}