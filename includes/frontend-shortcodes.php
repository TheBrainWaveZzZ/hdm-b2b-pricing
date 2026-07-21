<?php
/**
 * frontend-shortcodes.php
 *
 * Handles:
 * - B2B price box shortcode
 * - pricing inspector shortcode for administrators
 *
 * Purpose:
 * Gives Elementor/Block templates a reliable way to show plugin output.
 */

if (!defined('ABSPATH')) {
    exit;
}



/**
 * Show B2B price box
 */
function hdm_show_b2b_price_box() {

    if (!hdm_is_b2b_customer()) {
        return;
    }

    global $product;

    $price_product = $product instanceof WC_Product
        ? $product
        : wc_get_product(get_the_ID());

    if (!($price_product instanceof WC_Product) || $price_product->get_id() <= 0) {
        return;
    }

    $product_id = $price_product->get_id();
    $b2b_price = hdm_get_b2b_price($product_id, 1);

    if (!is_numeric($b2b_price)) {
        return;
    }

    $retail_price = $price_product->get_regular_price();

    $tier1_qty = (int) get_post_meta($product_id, '_hdm_b2b_tier1_qty', true);
    $tier2_qty = (int) get_post_meta($product_id, '_hdm_b2b_tier2_qty', true);
    $tier1_discount = (float) get_post_meta($product_id, '_hdm_b2b_tier1_discount', true);
    $tier2_discount = (float) get_post_meta($product_id, '_hdm_b2b_tier2_discount', true);

    echo '<div class="hdm-b2b-box">';

    echo '<div class="hdm-b2b-main-price">';
    echo '<div class="hdm-b2b-label">Your price</div>';
    echo '<div class="hdm-b2b-price">' . wc_price($b2b_price) . '</div>';
    echo '</div>';

    if (is_numeric($retail_price)) {
        echo '<div class="hdm-b2b-retail">Recommended Retail Price: ' . wc_price($retail_price) . '</div>';
    }

   if ($tier1_qty || $tier2_qty) {

    echo '<div class="hdm-b2b-tier-table">';
    echo '<div class="hdm-b2b-tier-title">Volume pricing</div>';

    echo '<table>';

    echo '<thead>';
    echo '<tr>';
    echo '<th>Qty</th>';
    echo '<th>Discount</th>';
    echo '<th>Net price</th>';
    echo '</tr>';
    echo '</thead>';

    echo '<tbody>';

    if ($tier1_qty) {
        $tier1_price = hdm_get_b2b_price($product_id, $tier1_qty);

        echo '<tr>';
        echo '<td>' . esc_html($tier1_qty) . '+</td>';
        echo '<td>-' . esc_html($tier1_discount) . '%</td>';
        echo '<td>' . (is_numeric($tier1_price) ? wc_price($tier1_price) : 'Price unavailable') . '</td>';
        echo '</tr>';
    }

    if ($tier2_qty) {
        $tier2_price = hdm_get_b2b_price($product_id, $tier2_qty);

        echo '<tr>';
        echo '<td>' . esc_html($tier2_qty) . '+</td>';
        echo '<td>-' . esc_html($tier2_discount) . '%</td>';
        echo '<td>' . (is_numeric($tier2_price) ? wc_price($tier2_price) : 'Price unavailable') . '</td>';
        echo '</tr>';
    }

    if (current_user_can('manage_woocommerce')) {
        $b2b_price = hdm_get_b2b_price($product_id, 1);

        echo '<strong>Pricing Engine Result:</strong> '
            . (is_numeric($b2b_price) ? wc_price($b2b_price) : 'No valid B2B price is available for this product.')
            . '<br>';
    }

    echo '</tbody>';
    echo '</table>';
    echo '</div>';
}
}

/**
 * Shortcode: [hdm_b2b_price_box]
 */
add_shortcode('hdm_b2b_price_box', function () {
    ob_start();
    hdm_show_b2b_price_box();
    return ob_get_clean();
});

/**
 * Shortcode: [hdm_debug_user_role]
 */
add_shortcode('hdm_debug_user_role', function () {

    if (!current_user_can('manage_woocommerce')) {
        return '';
    }

    $user = wp_get_current_user();

    ob_start();

    $tier = hdm_get_reseller_tier($user->ID);

    global $product;

    $debug_product = $product instanceof WC_Product
        ? $product
        : wc_get_product(get_the_ID());

    echo '<section class="hdm-pricing-inspector">';
    echo '<h3>HDM Pricing Inspector</h3>';

    if (
        $debug_product instanceof WC_Product
        && $debug_product->is_type('simple')
        && $debug_product->get_id() > 0
    ) {
        $product_id = $debug_product->get_id();

        echo '<p><strong>Product ID:</strong> ' . esc_html($product_id) . '<br>';
        echo '<strong>Pricing mode:</strong> ' . esc_html(hdm_b2b_get_pricing_mode()) . '</p>';
        echo '<table>';
        echo '<thead><tr>';
        echo '<th scope="col">Tier</th>';
        echo '<th scope="col">Configured tier price</th>';
        echo '<th scope="col">Effective engine result</th>';
        echo '<th scope="col">Source</th>';
        echo '</tr></thead>';
        echo '<tbody>';

        $source_labels = [
            'tier_price'             => 'Configured tier price',
            'regular_price_fallback' => 'Regular-price fallback',
            'legacy_b2b_price'       => 'Legacy B2B price',
            'unavailable'            => 'Unavailable',
            'invalid_tier'           => 'Invalid tier',
        ];

        $quantity_adjustment_labels = [
            'tier_1' => 'Quantity tier 1',
            'tier_2' => 'Quantity tier 2',
        ];

        foreach (['silver', 'gold', 'platinum', 'vip'] as $inspector_tier) {
            $configured_tier_price = hdm_get_tier_price($product_id, $inspector_tier);
            $price_details = hdm_get_b2b_price_details($product_id, 1, $inspector_tier);
            $inspector_price = $price_details['price'];
            $source_label = $source_labels[$price_details['source']] ?? 'Unavailable';

            if (isset($quantity_adjustment_labels[$price_details['quantity_adjustment']])) {
                $source_label .= ' — ' . $quantity_adjustment_labels[$price_details['quantity_adjustment']];
            }

            echo '<tr>';
            echo '<th scope="row">' . esc_html(ucfirst($inspector_tier)) . '</th>';
            echo '<td>' . (is_numeric($configured_tier_price) ? wc_price($configured_tier_price) : 'Not configured') . '</td>';
            echo '<td>' . (is_numeric($inspector_price) ? wc_price($inspector_price) : 'No valid B2B price is available.') . '</td>';
            echo '<td>' . esc_html($source_label) . '</td>';
            echo '</tr>';
        }

        echo '</tbody>';
        echo '</table>';
    } else {
        echo '<p><strong>Product ID:</strong> Unavailable<br>';
        echo '<strong>Pricing mode:</strong> ' . esc_html(hdm_b2b_get_pricing_mode()) . '</p>';
        echo '<p>No valid simple WooCommerce product is available in this context. A price cannot be calculated without a valid product.</p>';
    }

    echo '<details>';
    echo '<summary>Technical diagnostics</summary>';
    echo '<dl>';
    echo '<dt>Logged in</dt><dd>' . (is_user_logged_in() ? 'Yes' : 'No') . '</dd>';
    echo '<dt>User ID</dt><dd>' . esc_html($user->ID) . '</dd>';
    echo '<dt>Roles</dt><dd>' . esc_html(implode(', ', (array) $user->roles)) . '</dd>';
    echo '<dt>Current reseller tier</dt><dd>' . esc_html($tier ?: 'Not set') . '</dd>';
    echo '<dt>Payment terms</dt><dd>' . esc_html(get_user_meta($user->ID, 'hdm_payment_terms', true)) . '</dd>';
    echo '</dl>';
    echo '</details>';
    echo '</section>';

    return ob_get_clean();
});

/**
 * Auto show B2B price box on normal WooCommerce product pages.
 * Useful for testing without Elementor.
 */

add_action(
    'woocommerce_after_single_product_summary',
    'hdm_auto_show_b2b_price_box',
    5
);

function hdm_auto_show_b2b_price_box() {

    if (!hdm_is_b2b_customer()) {
        return;
    }

    echo do_shortcode('[hdm_b2b_price_box]');
}

/**
 * Show pricing inspector on single product page for administrators only.
 */
add_action(
    'woocommerce_after_single_product_summary',
    'hdm_show_debug_shortcode_on_product_page',
    6
);

function hdm_show_debug_shortcode_on_product_page() {

    if (!hdm_b2b_debug_mode_enabled()) {
        return;
    }

    if (!current_user_can('manage_woocommerce')) {
        return;
    }

    echo do_shortcode('[hdm_debug_user_role]');
}
