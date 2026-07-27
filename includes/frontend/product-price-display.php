<?php
/**
 * product-price-display.php
 *
 * Handles product-page price visibility and B2B price box output.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * ------------------------------------------------------------------------
 * WooCommerce hooks
 * ------------------------------------------------------------------------
 */

/**
 * Hide default WooCommerce price.
 */
add_filter('woocommerce_get_price_html', 'hdmb2b_hide_default_price_html', 9999, 2);

function hdmb2b_hide_default_price_html($price, $product)
{
    if (is_admin() && !wp_doing_ajax()) {
        return $price;
    }

    $presentation = hdm_get_storefront_price_presentation();

    if ($presentation === 'b2b') {
        if (
            $product instanceof WC_Product
            && $product->is_type('simple')
            && hdm_get_b2b_price($product->get_id(), 1) === false
            && !is_product()
        ) {
            return '<span class="hdmb2b-price-unavailable">'
                . esc_html__('Price unavailable. Please contact us.', 'hdm-b2b-pricing')
                . '</span>';
        }

        return '';
    }

    if (in_array($presentation, ['hidden', 'login_message'], true)) {
        return '';
    }

    return $price;
}

/**
 * Disable purchasing for guests.
 */
add_filter('woocommerce_is_purchasable', 'hdmb2b_disable_purchase_for_restricted_visitors', 9999, 2);

function hdmb2b_disable_purchase_for_restricted_visitors($purchasable, $product)
{
    if (!is_user_logged_in()) {
        return false;
    }

    if (
        hdm_current_user_can_receive_b2b_pricing()
        && $product instanceof WC_Product
        && $product->is_type('simple')
        && hdm_get_b2b_price($product->get_id(), 1) === false
    ) {
        return false;
    }

    return $purchasable;
}

/**
 * Render product price box.
 */
add_action('woocommerce_single_product_summary', 'hdmb2b_show_product_price_box', 25);

function hdmb2b_show_product_price_box()
{
    if (!is_product()) {
        return;
    }

    global $product;

    if (!$product) {
        return;
    }

    $presentation = hdm_get_storefront_price_presentation();

    if ($presentation === 'login_message') {
        hdmb2b_render_guest_price_box();
        return;
    }

    if ($presentation === 'b2b') {
        hdmb2b_render_b2b_price_box($product);
    }
}

/**
 * ------------------------------------------------------------------------
 * Guest price box
 * ------------------------------------------------------------------------
 */

function hdmb2b_render_guest_price_box()
{
    ?>

    <div class="hdmb2b-price-login-box">

        <strong>Price visible after B2B login</strong>

        <p>
            Log in or request B2B access to view your reseller price.
        </p>

        <div class="hdmb2b-price-login-actions">

            <a class="button"
               href="<?php echo esc_url(wp_login_url(get_permalink())); ?>">
                Log in
            </a>

            <a class="button hdmb2b-secondary-button"
               href="<?php echo esc_url(site_url('/b2b-request/')); ?>">
                Request a B2B account
            </a>

        </div>

    </div>

    <?php
}

/**
 * ------------------------------------------------------------------------
 * Logged-in B2B price box
 * ------------------------------------------------------------------------
 */

/**
 * Build a display row for a resolver-confirmed legacy quantity adjustment.
 */
function hdmb2b_get_legacy_quantity_price_row($product_id, $threshold, $expected_adjustment, $base_price)
{
    if (!is_scalar($threshold) || !is_numeric($threshold)) {
        return null;
    }

    $numeric_threshold = (float) $threshold;

    if (!is_finite($numeric_threshold)) {
        return null;
    }

    $normalized_threshold = (int) $numeric_threshold;

    if ($normalized_threshold <= 1) {
        return null;
    }

    $details = hdm_get_b2b_price_details($product_id, $normalized_threshold);
    $price   = $details['price'] ?? false;

    if (
        ($details['pricing_mode'] ?? null) !== 'legacy'
        || ($details['quantity_adjustment'] ?? null) !== $expected_adjustment
        || (int) ($details['quantity_threshold'] ?? 0) !== $normalized_threshold
        || !is_numeric($price)
    ) {
        return null;
    }

    $price = (float) $price;

    if (!is_finite($price) || $price <= 0 || $price >= $base_price) {
        return null;
    }

    return [
        'threshold' => $normalized_threshold,
        'price'     => $price,
    ];
}

/**
 * Get unique legacy quantity-price rows for the customer-facing price box.
 */
function hdmb2b_get_legacy_quantity_price_rows($product_id, $base_price)
{
    $rows = [];

    $tier_1_row = hdmb2b_get_legacy_quantity_price_row(
        $product_id,
        get_post_meta($product_id, '_hdm_b2b_tier1_qty', true),
        'tier_1',
        $base_price
    );

    $tier_2_row = hdmb2b_get_legacy_quantity_price_row(
        $product_id,
        get_post_meta($product_id, '_hdm_b2b_tier2_qty', true),
        'tier_2',
        $base_price
    );

    foreach ([$tier_1_row, $tier_2_row] as $row) {
        if ($row !== null) {
            $rows[] = $row;
        }
    }

    usort($rows, function ($left, $right) {
        return $left['threshold'] <=> $right['threshold'];
    });

    $unique_rows       = [];
    $seen_thresholds   = [];
    $seen_prices       = [];
    $price_precision   = wc_get_price_decimals();

    foreach ($rows as $row) {
        $threshold_key = (string) $row['threshold'];
        $price_key     = wc_format_decimal($row['price'], $price_precision);

        if (isset($seen_thresholds[$threshold_key]) || isset($seen_prices[$price_key])) {
            continue;
        }

        $seen_thresholds[$threshold_key] = true;
        $seen_prices[$price_key]         = true;
        $unique_rows[]                   = $row;
    }

    return $unique_rows;
}

function hdmb2b_render_b2b_price_box($product)
{
    static $rendered_product_ids = [];

    $product_id    = $product->get_id();
    $regular_price = (float) $product->get_regular_price();
    $price_details = hdm_get_b2b_price_details($product_id, 1);
    $b2b_price     = $price_details['price'] ?? false;
    $tier          = hdm_get_reseller_tier();

    if (
        !is_numeric($b2b_price)
        || !is_finite((float) $b2b_price)
        || (float) $b2b_price <= 0
    ) {
        if (!isset($rendered_product_ids[$product_id]) && $product->is_type('simple')) {
            $rendered_product_ids[$product_id] = true;
            echo '<div class="hdmb2b-price-box hdmb2b-price-unavailable">';
            echo '<strong>' . esc_html__('Price unavailable. Please contact us.', 'hdm-b2b-pricing') . '</strong>';
            echo '</div>';
        }

        return;
    }

    if (isset($rendered_product_ids[$product_id])) {
        return;
    }

    $b2b_price = (float) $b2b_price;

    $quantity_price_rows = [];

    if (
        ($price_details['pricing_mode'] ?? null) === 'legacy'
        && is_product()
        && $product->is_type('simple')
    ) {
        $quantity_price_rows = hdmb2b_get_legacy_quantity_price_rows($product_id, $b2b_price);
    }

    $rendered_product_ids[$product_id] = true;

    ?>

    <div class="hdmb2b-price-box">

        <?php if ($tier) : ?>

            <div class="hdmb2b-tier-badge hdmb2b-tier-<?php echo esc_attr($tier); ?>">

                <?php echo esc_html(strtoupper($tier)); ?>

            </div>

        <?php endif; ?>

        <?php if ($regular_price) : ?>

            <div class="hdmb2b-price-row hdmb2b-retail-price">

                <span class="hdmb2b-price-label">
                    Recommended Retail Price
                </span>

                <strong class="hdmb2b-price-value">

                    <?php echo wp_kses_post(wc_price($regular_price)); ?>

                </strong>

            </div>

        <?php endif; ?>

        <div class="hdmb2b-price-row hdmb2b-your-price">

            <span class="hdmb2b-price-label">
                Your B2B Price
            </span>

            <strong class="hdmb2b-price-value">

                <?php echo wp_kses_post(wc_price($b2b_price)); ?>

            </strong>

        </div>

        <?php if ($quantity_price_rows) : ?>

            <div class="hdmb2b-volume-pricing">

                <div class="hdmb2b-volume-pricing-title">
                    Volume pricing
                </div>

                <?php foreach ($quantity_price_rows as $quantity_price_row) : ?>

                    <div class="hdmb2b-price-row hdmb2b-volume-price-row">

                        <span class="hdmb2b-price-label">
                            <?php echo esc_html($quantity_price_row['threshold'] . '+ items'); ?>
                        </span>

                        <strong class="hdmb2b-price-value">
                            <?php echo wp_kses_post(wc_price($quantity_price_row['price'])); ?>
                        </strong>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <div class="hdmb2b-price-footer">

            Prices excl. VAT

        </div>

    </div>

    <?php
}
