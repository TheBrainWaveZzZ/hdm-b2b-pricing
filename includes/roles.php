<?php
/**
 * roles.php
 *
 * Handles:
 * - helper functions for detecting B2B users
 *
 * Purpose:
 * Central location for role-related checks.
 */

if (!defined('ABSPATH')) {
    exit;
}

function hdm_is_b2b_customer() {
    $user = wp_get_current_user();

    return in_array(
        'b2b_customer',
        (array) $user->roles,
        true
    );
}

/**
 * Determine whether the current user may receive customer B2B pricing.
 *
 * Management capabilities deliberately do not grant storefront eligibility.
 */
function hdm_current_user_can_receive_b2b_pricing() {
    return hdm_is_b2b_customer();
}

/**
 * Resolve the price presentation for the current storefront visitor.
 *
 * @return string One of: b2b, retail, hidden, login_message.
 */
function hdm_get_storefront_price_presentation() {

    if (hdm_current_user_can_receive_b2b_pricing()) {
        return 'b2b';
    }

    if (is_user_logged_in()) {
        return 'retail';
    }

    $guest_mode = hdm_b2b_get_guest_price_display_mode();

    if ($guest_mode === 'retail_only') {
        return 'retail';
    }

    if ($guest_mode === 'login_message') {
        return 'login_message';
    }

    return 'hidden';
}

/**
 * Determine whether the current user may view the Pricing Inspector.
 */
function hdm_current_user_can_inspect_pricing() {
    return hdm_b2b_debug_mode_enabled()
        && current_user_can('manage_woocommerce');
}

function hdm_is_valid_reseller_tier($tier) {
    $allowed_tiers = [
        'silver',
        'gold',
        'platinum',
        'vip',
    ];

    return is_string($tier) && in_array($tier, $allowed_tiers, true);
}

function hdm_get_reseller_tier($user_id = null) {

    if (!$user_id) {
        $user_id = get_current_user_id();
    }

    if (!$user_id) {
        return '';
    }

    $tier = get_user_meta($user_id, 'hdm_reseller_tier', true);

    if (!hdm_is_valid_reseller_tier($tier)) {
        return '';
    }

    return $tier;
}
