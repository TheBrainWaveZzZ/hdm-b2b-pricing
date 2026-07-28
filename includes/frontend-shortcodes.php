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

    if (!hdm_current_user_can_receive_b2b_pricing()) {
        return;
    }

    global $product;

    $price_product = $product instanceof WC_Product
        ? $product
        : wc_get_product(get_the_ID());

    if (!($price_product instanceof WC_Product) || $price_product->get_id() <= 0) {
        return;
    }

    hdmb2b_render_b2b_price_box($price_product);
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
        $pricing_mode = hdm_b2b_get_pricing_mode();

        echo '<p><strong>Product ID:</strong> ' . esc_html($product_id) . '<br>';
        echo '<strong>Pricing mode:</strong> ' . esc_html($pricing_mode) . '</p>';

        $source_labels = [
            'tier_price'             => 'Configured tier price',
            'regular_price_fallback' => 'Regular-price fallback',
            'legacy_b2b_price'       => 'Legacy B2B price',
            'unavailable'            => 'Unavailable',
            'invalid_tier'           => 'Invalid tier',
        ];

        if ($pricing_mode === 'tiered') {
            $tier_meta_keys = [
                'silver'   => '_hdm_b2b_price_silver',
                'gold'     => '_hdm_b2b_price_gold',
                'platinum' => '_hdm_b2b_price_platinum',
                'vip'      => '_hdm_b2b_price_vip',
            ];
            $configured_state_labels = [
                'missing' => 'Missing — no tier price is configured',
                'blank'   => 'Blank — no tier price is configured',
                'invalid' => 'Invalid — a valid positive tier price is required',
            ];

            echo '<p>Tier prices are active. Each tier requires its own valid positive price; no WooCommerce price fallback is used. Legacy net-price and quantity-discount metadata is inactive.</p>';
            echo '<table>';
            echo '<thead><tr>';
            echo '<th scope="col">Tier</th>';
            echo '<th scope="col">Configured tier price / status</th>';
            echo '<th scope="col">Effective engine result</th>';
            echo '<th scope="col">Source</th>';
            echo '</tr></thead>';
            echo '<tbody>';

            foreach (['silver', 'gold', 'platinum', 'vip'] as $inspector_tier) {
                $configured_price_state = hdm_b2b_get_price_meta_state(
                    $product_id,
                    $tier_meta_keys[$inspector_tier]
                );
                $price_details = hdm_get_b2b_price_details($product_id, 1, $inspector_tier);
                $inspector_price = $price_details['price'];
                $source_label = $source_labels[$price_details['source']] ?? 'Unavailable';
                $configured_price_display = $configured_price_state['state'] === 'valid'
                    ? wc_price($configured_price_state['value'])
                    : esc_html($configured_state_labels[$configured_price_state['state']] ?? 'Invalid — a valid positive tier price is required');

                echo '<tr>';
                echo '<th scope="row">' . esc_html(ucfirst($inspector_tier)) . '</th>';
                echo '<td>' . wp_kses_post($configured_price_display) . '</td>';
                echo '<td>' . (is_numeric($inspector_price) ? wc_price($inspector_price) : 'No valid B2B price is available.') . '</td>';
                echo '<td>' . esc_html($source_label) . '</td>';
                echo '</tr>';
            }

            echo '</tbody>';
            echo '</table>';
        } else {
            $legacy_price = get_post_meta($product_id, '_hdm_b2b_net_price', true);
            $legacy_quantities = [
                1 => 'Base price',
            ];

            foreach ([
                '_hdm_b2b_tier1_qty' => 'Quantity tier 1',
                '_hdm_b2b_tier2_qty' => 'Quantity tier 2',
            ] as $quantity_meta_key => $quantity_label) {
                $quantity = (int) get_post_meta($product_id, $quantity_meta_key, true);

                if ($quantity > 1) {
                    $legacy_quantities[$quantity] = $quantity_label;
                }
            }

            ksort($legacy_quantities, SORT_NUMERIC);

            echo '<p>Legacy net price and quantity discounts are active. Reseller-tier prices are inactive.</p>';
            echo '<p><strong>Configured legacy net price:</strong> '
                . (is_numeric($legacy_price) && $legacy_price !== '' ? wc_price($legacy_price) : 'Not configured')
                . '</p>';
            echo '<table>';
            echo '<thead><tr>';
            echo '<th scope="col">Context</th>';
            echo '<th scope="col">Quantity</th>';
            echo '<th scope="col">Effective engine result</th>';
            echo '<th scope="col">Source</th>';
            echo '</tr></thead>';
            echo '<tbody>';

            foreach ($legacy_quantities as $quantity => $quantity_label) {
                $price_details = hdm_get_b2b_price_details($product_id, $quantity);
                $inspector_price = $price_details['price'];
                $source_label = $source_labels[$price_details['source']] ?? 'Unavailable';

                if ($price_details['quantity_adjustment'] === 'tier_1') {
                    $source_label .= ' — Quantity tier 1';
                } elseif ($price_details['quantity_adjustment'] === 'tier_2') {
                    $source_label .= ' — Quantity tier 2';
                }

                echo '<tr>';
                echo '<th scope="row">' . esc_html($quantity_label) . '</th>';
                echo '<td>' . esc_html($quantity) . '</td>';
                echo '<td>' . (is_numeric($inspector_price) ? wc_price($inspector_price) : 'No valid B2B price is available.') . '</td>';
                echo '<td>' . esc_html($source_label) . '</td>';
                echo '</tr>';
            }

            echo '</tbody>';
            echo '</table>';
        }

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
 * Show pricing inspector on single product page for administrators only.
 */
add_action(
    'woocommerce_after_single_product_summary',
    'hdm_show_debug_shortcode_on_product_page',
    6
);

function hdm_show_debug_shortcode_on_product_page() {

    if (!hdm_current_user_can_inspect_pricing()) {
        return;
    }

    echo do_shortcode('[hdm_debug_user_role]');
}
