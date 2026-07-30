<?php
/**
 * Cart and Checkout Blocks asset integration.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('woocommerce_blocks_cart_block_registration', 'hdm_b2b_register_blocks_integration');
add_action('woocommerce_blocks_checkout_block_registration', 'hdm_b2b_register_blocks_integration');
add_action('woocommerce_blocks_loaded', 'hdm_b2b_define_blocks_integration');

/**
 * Register the B2B presentation integration with a Blocks registry.
 *
 * @param Automattic\WooCommerce\Blocks\Integrations\IntegrationRegistry $registry Blocks integration registry.
 */
function hdm_b2b_register_blocks_integration($registry) {

    if (
        !class_exists('HDM_B2B_Blocks_Integration')
        || !interface_exists('Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface')
        || !is_object($registry)
        || !method_exists($registry, 'register')
    ) {
        return;
    }

    $registry->register(new HDM_B2B_Blocks_Integration());
}

/**
 * Define the integration only after WooCommerce Blocks has loaded its API.
 */
function hdm_b2b_define_blocks_integration() {

    if (
        class_exists('HDM_B2B_Blocks_Integration')
        || !interface_exists('Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface')
    ) {
        return;
    }

    /**
     * Registers presentation-only assets for Cart and Checkout Blocks.
     */
    class HDM_B2B_Blocks_Integration implements Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface {

        /**
         * Return the integration namespace.
         */
        public function get_name() {
            return 'hdm-b2b-pricing';
        }

        /**
         * Register frontend assets without enqueuing them globally.
         */
        public function initialize() {

            wp_register_script(
                'hdm-b2b-blocks-pricing',
                HDM_B2B_PLUGIN_URL . 'assets/js/blocks-pricing.js',
                ['wc-blocks-checkout', 'wc-blocks-data-store', 'wp-data'],
                hdm_b2b_get_asset_version('assets/js/blocks-pricing.js'),
                true
            );

            wp_register_style(
                'hdm-b2b-blocks-pricing',
                HDM_B2B_PLUGIN_URL . 'assets/css/blocks-pricing.css',
                [],
                hdm_b2b_get_asset_version('assets/css/blocks-pricing.css')
            );
        }

        /**
         * Enqueue presentation CSS and return the frontend script dependency.
         */
        public function get_script_handles() {
            wp_enqueue_style('hdm-b2b-blocks-pricing');

            return ['hdm-b2b-blocks-pricing'];
        }

        /**
         * No editor behavior is required.
         */
        public function get_editor_script_handles() {
            return [];
        }

        /**
         * Dynamic availability arrives through Store API extension data.
         */
        public function get_script_data() {
            return [];
        }
    }
}

/**
 * Return a cache-safe version for a plugin asset.
 */
function hdm_b2b_get_asset_version($relative_path) {

    $path = HDM_B2B_PLUGIN_PATH . ltrim($relative_path, '/');

    return file_exists($path) ? (string) filemtime($path) : HDM_B2B_VERSION;
}
