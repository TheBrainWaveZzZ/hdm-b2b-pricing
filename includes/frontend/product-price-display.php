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

    if (in_array($presentation, ['b2b', 'hidden', 'login_message'], true)) {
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

function hdmb2b_render_b2b_price_box($product)
{
    static $rendered_product_ids = [];

    $product_id    = $product->get_id();
    $regular_price = (float) $product->get_regular_price();
    $b2b_price     = hdm_get_b2b_price($product_id, 1);
    $tier          = hdm_get_reseller_tier();

    if (
        !is_numeric($b2b_price)
        || isset($rendered_product_ids[$product_id])
    ) {
        return;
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

        <div class="hdmb2b-price-footer">

            Prices excl. VAT

        </div>

    </div>

    <?php
}
