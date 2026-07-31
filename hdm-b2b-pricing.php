<?php
/**
 * Plugin Name: HDM B2B Pricing
 * Description: Fail-closed B2B pricing for WooCommerce Simple Products in Classic and Block Cart and Checkout.
 * Version: 1.0.0-rc.2
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 10.8
 * WC tested up to: 10.8.1
 * Author: HDM
 * Text Domain: hdm-b2b-pricing
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Plugin paths
 */
define('HDM_B2B_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('HDM_B2B_PLUGIN_URL', plugin_dir_url(__FILE__));
define('HDM_B2B_VERSION', '1.0.0-rc.2');

/**
 * Declare compatibility with WooCommerce High-Performance Order Storage.
 */
add_action('before_woocommerce_init', function () {

    if (class_exists(Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            __FILE__,
            true
        );
    }
});

/**
 * Create B2B customer role on plugin activation
 */
register_activation_hook(__FILE__, function () {

    add_role(
        'b2b_customer',
        'B2B Customer',
        [
            'read' => true,
        ]
    );
});

/**
 * Include plugin files
 */
require_once HDM_B2B_PLUGIN_PATH . 'includes/roles.php';
require_once HDM_B2B_PLUGIN_PATH . 'includes/reseller-tier.php';
require_once HDM_B2B_PLUGIN_PATH . 'includes/admin-settings.php';
require_once HDM_B2B_PLUGIN_PATH . 'includes/assets.php';
require_once HDM_B2B_PLUGIN_PATH . 'includes/product-fields.php';
require_once HDM_B2B_PLUGIN_PATH . 'includes/pricing-engine.php';
require_once HDM_B2B_PLUGIN_PATH . 'includes/frontend-shortcodes.php';
require_once HDM_B2B_PLUGIN_PATH . 'includes/cart-pricing.php';
require_once HDM_B2B_PLUGIN_PATH . 'includes/store-api.php';
require_once HDM_B2B_PLUGIN_PATH . 'includes/blocks-integration.php';
require_once HDM_B2B_PLUGIN_PATH . 'includes/payment-terms.php';
require_once HDM_B2B_PLUGIN_PATH . 'includes/frontend/product-price-display.php';
