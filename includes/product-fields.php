<?php
/**
 * product-fields.php
 *
 * Handles:
 * - WooCommerce product admin fields
 * - saving B2B product pricing data
 *
 * Purpose:
 * Store B2B pricing and tier discount data per product.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('woocommerce_product_data_tabs', 'hdm_add_b2b_product_data_tab');

function hdm_add_b2b_product_data_tab($tabs) {

    $tabs['hdm_b2b_pricing'] = [
        'label'    => 'B2B Pricing',
        'target'   => 'hdm_b2b_pricing_product_data',
        'class'    => [],
        'priority' => 15,
    ];

    return $tabs;
}

add_action(
    'woocommerce_product_data_panels',
    'hdm_add_b2b_pricing_fields'
);

function hdm_add_b2b_pricing_fields() {

    $pricing_mode = hdm_b2b_get_pricing_mode();

    echo '<div id="hdm_b2b_pricing_product_data" class="panel woocommerce_options_panel hidden">';
    echo '<div class="options_group">';
    echo '<p class="form-field"><strong>' . esc_html(
        $pricing_mode === 'tiered'
            ? 'Active pricing mode: Tiered pricing'
            : 'Active pricing mode: Legacy pricing'
    ) . '</strong></p>';

    if ($pricing_mode === 'tiered') {
        woocommerce_wp_text_input([
            'id' => '_hdm_b2b_price_silver',
            'label' => 'B2B Silver Price (€)',
            'type' => 'number',
            'custom_attributes' => [
                'step' => '0.01',
                'min'  => '0'
            ]
        ]);

        woocommerce_wp_text_input([
            'id' => '_hdm_b2b_price_gold',
            'label' => 'B2B Gold Price (€)',
            'type' => 'number',
            'custom_attributes' => [
                'step' => '0.01',
                'min'  => '0'
            ]
        ]);

        woocommerce_wp_text_input([
            'id' => '_hdm_b2b_price_platinum',
            'label' => 'B2B Platinum Price (€)',
            'type' => 'number',
            'custom_attributes' => [
                'step' => '0.01',
                'min'  => '0'
            ]
        ]);

        woocommerce_wp_text_input([
            'id' => '_hdm_b2b_price_vip',
            'label' => 'B2B VIP Price (€)',
            'type' => 'number',
            'custom_attributes' => [
                'step' => '0.01',
                'min'  => '0'
            ]
        ]);
    } else {
        woocommerce_wp_text_input([
            'id' => '_hdm_b2b_net_price',
            'label' => 'B2B Net Price (€)',
            'type' => 'number',
            'custom_attributes' => [
                'step' => '0.01',
                'min'  => '0'
            ]
        ]);

        woocommerce_wp_text_input([
            'id' => '_hdm_b2b_tier1_qty',
            'label' => 'Tier 1 Quantity - Legacy NET PRICE',
            'type' => 'number'
        ]);

        woocommerce_wp_text_input([
            'id' => '_hdm_b2b_tier1_discount',
            'label' => 'Tier 1 Discount (%) - Legacy NET PRICE',
            'type' => 'number'
        ]);

        woocommerce_wp_text_input([
            'id' => '_hdm_b2b_tier2_qty',
            'label' => 'Tier 2 Quantity - Legacy NET PRICE',
            'type' => 'number'
        ]);

        woocommerce_wp_text_input([
            'id' => '_hdm_b2b_tier2_discount',
            'label' => 'Tier 2 Discount (%) - Legacy NET PRICE',
            'type' => 'number'
        ]);
    }

    echo '</div>';
    echo '</div>';
}

add_action(
    'woocommerce_process_product_meta',
    'hdm_save_b2b_pricing_fields'
);

function hdm_save_b2b_pricing_fields($product_id) {

    if (hdm_b2b_get_pricing_mode() === 'tiered') {
        $fields = [
            '_hdm_b2b_price_silver'   => 'Silver price',
            '_hdm_b2b_price_gold'     => 'Gold price',
            '_hdm_b2b_price_platinum' => 'Platinum price',
            '_hdm_b2b_price_vip'      => 'VIP price',
        ];

        foreach ($fields as $field => $label) {
            hdm_b2b_save_active_price_field($product_id, $field, $label);
        }

        return;
    }

    hdm_b2b_save_active_price_field(
        $product_id,
        '_hdm_b2b_net_price',
        'B2B net price'
    );
    hdm_b2b_save_legacy_quantity_fields($product_id);
}

/**
 * Add a standard WooCommerce product-save error without introducing a custom
 * notice framework.
 */
function hdm_b2b_add_product_save_error($message) {

    if (class_exists('WC_Admin_Meta_Boxes')) {
        WC_Admin_Meta_Boxes::add_error($message);
    }
}

/**
 * Save one active price field.
 */
function hdm_b2b_save_active_price_field($product_id, $field, $label) {

    if (!array_key_exists($field, $_POST)) {
        return;
    }

    $raw_value = wp_unslash($_POST[$field]);

    if (!is_scalar($raw_value) || is_bool($raw_value)) {
        hdm_b2b_add_product_save_error(
            sprintf('%s was not saved because it is invalid.', $label)
        );

        return;
    }

    if (trim((string) $raw_value) === '') {
        delete_post_meta($product_id, $field);

        return;
    }

    $normalized = hdm_b2b_normalize_price($raw_value);

    if ($normalized === false) {
        hdm_b2b_add_product_save_error(
            sprintf('%s was not saved because it must be a positive price without currency symbols or thousands separators.', $label)
        );

        return;
    }

    update_post_meta($product_id, $field, $normalized);
}

/**
 * Save active legacy threshold and discount fields as one ordering-aware group.
 */
function hdm_b2b_save_legacy_quantity_fields($product_id) {

    $fields = [
        '_hdm_b2b_tier1_qty'      => [
            'label'      => 'Tier 1 quantity',
            'normalizer' => 'hdm_b2b_normalize_threshold',
        ],
        '_hdm_b2b_tier1_discount' => [
            'label'      => 'Tier 1 discount',
            'normalizer' => 'hdm_b2b_normalize_discount',
        ],
        '_hdm_b2b_tier2_qty'      => [
            'label'      => 'Tier 2 quantity',
            'normalizer' => 'hdm_b2b_normalize_threshold',
        ],
        '_hdm_b2b_tier2_discount' => [
            'label'      => 'Tier 2 discount',
            'normalizer' => 'hdm_b2b_normalize_discount',
        ],
    ];
    $changes = [];

    foreach ($fields as $field => $config) {
        if (!array_key_exists($field, $_POST)) {
            continue;
        }

        $raw_value = wp_unslash($_POST[$field]);

        if (!is_scalar($raw_value) || is_bool($raw_value)) {
            hdm_b2b_add_product_save_error(
                sprintf('%s was not saved because it is invalid.', $config['label'])
            );
            continue;
        }

        if (trim((string) $raw_value) === '') {
            $changes[$field] = null;
            continue;
        }

        $normalized = call_user_func($config['normalizer'], $raw_value);

        if ($normalized === false) {
            hdm_b2b_add_product_save_error(
                sprintf('%s was not saved because it is outside the accepted range or format.', $config['label'])
            );
            continue;
        }

        $changes[$field] = (string) $normalized;
    }

    $candidate_values = [];

    foreach (array_keys($fields) as $field) {
        $candidate_values[$field] = array_key_exists($field, $changes)
            ? $changes[$field]
            : get_post_meta($product_id, $field, true);
    }

    $tier1_qty      = hdm_b2b_normalize_threshold($candidate_values['_hdm_b2b_tier1_qty']);
    $tier1_discount = hdm_b2b_normalize_discount($candidate_values['_hdm_b2b_tier1_discount']);
    $tier2_qty      = hdm_b2b_normalize_threshold($candidate_values['_hdm_b2b_tier2_qty']);
    $tier2_discount = hdm_b2b_normalize_discount($candidate_values['_hdm_b2b_tier2_discount']);

    if (
        $tier1_qty !== false
        && $tier1_discount !== false
        && $tier2_qty !== false
        && $tier2_discount !== false
        && $tier2_qty <= $tier1_qty
    ) {
        hdm_b2b_add_product_save_error(
            'Legacy quantity pricing was not saved because the Tier 2 quantity must be greater than the Tier 1 quantity.'
        );

        return;
    }

    foreach ($changes as $field => $value) {
        if ($value === null) {
            delete_post_meta($product_id, $field);
        } else {
            update_post_meta($product_id, $field, $value);
        }
    }
}
