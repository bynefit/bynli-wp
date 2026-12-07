<?php
/**
 * Plugin Name:       Bynefit Connect
 * Plugin URI:        https://bynefit.com/help/wordpress
 * Description:       Connect a WordPress site to Bynefit — reports daily usage and exposes Bynefit shortcodes for forms, modals, toasts, confirms, and the floating widget.
 * Version:           0.32.0
 * Requires at least: 6.1
 * Requires PHP:      7.4
 * Author:            Bynefit
 * Author URI:        https://bynefit.org
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bynli-connect
 * Update URI:        https://bynefit.com/api/site-host/version
 */

if (!defined('ABSPATH')) {
    exit;
}

define('BYNLI_CONNECT_VERSION', '0.32.0');
define('BYNLI_CONNECT_PLUGIN_FILE', __FILE__);
define('BYNLI_CONNECT_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('BYNLI_CONNECT_DEFAULT_API_BASE', 'https://bynefit.com');

require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-asset-origin.php';
Bynli_Connect_Asset_Origin::register();
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-settings.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-signer.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-api.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-emitter.php';
// class-blocks.php FIRST: the publish contract's bounds are constant expressions
// referencing Bynli_Connect_Blocks. PHP resolves those lazily, so nothing breaks
// today — but it becomes a fatal the moment anything loaded in between reads one,
// and load order is not where that should be discovered.
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-blocks.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-publish-contract.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-products.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-control-plane.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-reporter.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-shortcodes.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-visibility.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-client-mode.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-release-signature.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-updater.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-tickets.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-woo.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-inbound.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-badge.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-beacon.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-browser-key.php';
require_once BYNLI_CONNECT_PLUGIN_DIR . 'includes/class-plugin.php';

add_action('plugins_loaded', ['Bynli_Connect_Plugin', 'instance']);

// Declared at file-load time (not inside plugins_loaded) because WooCommerce can
// fire before_woocommerce_init before our bootstrap, depending on plugin load
// order — this is WooCommerce's documented placement for the declaration.
add_action('before_woocommerce_init', static function () {
    if (class_exists('Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'cart_checkout_blocks',
            BYNLI_CONNECT_PLUGIN_FILE,
            true
        );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            BYNLI_CONNECT_PLUGIN_FILE,
            true
        );
    }
});

register_activation_hook(__FILE__,  ['Bynli_Connect_Plugin', 'on_activate']);
register_deactivation_hook(__FILE__, ['Bynli_Connect_Plugin', 'on_deactivate']);
