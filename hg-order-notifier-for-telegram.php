<?php
/**
 * Plugin Name: HG Order Notifier for Telegram
 * Plugin URI:  https://hgcode.dev/product/hg-woocommerce-telegram-notifier/
 * Description: Sends a Telegram message to your bot or chat whenever a new WooCommerce order is placed.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Author: HG
 * Author URI: https://hgcode.dev
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: hg-order-notifier-for-telegram
 *
 * @package HGWTN
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'HGWTN_VERSION', '1.0.0' );
define( 'HGWTN_FILE', __FILE__ );
define( 'HGWTN_DIR', plugin_dir_path( __FILE__ ) );
define( 'HGWTN_URL', plugin_dir_url( __FILE__ ) );

require_once HGWTN_DIR . 'includes/class-hgwtn-conflict.php';

/**
 * Activation: create the log table and schedule the purge, unless Pro is running.
 */
function hgwtn_activate() {
	if ( HGWTN_Conflict::pro_running() ) {
		return;
	}
	require_once HGWTN_DIR . 'includes/class-hgwtn-settings.php';
	require_once HGWTN_DIR . 'includes/class-hgwtn-db.php';
	HGWTN_DB::install();
}
register_activation_hook( __FILE__, 'hgwtn_activate' );

/**
 * Deactivation: remove only this plugin's own scheduled event.
 */
function hgwtn_deactivate() {
	wp_clear_scheduled_hook( 'hgwtn_purge_logs' );
}
register_deactivation_hook( __FILE__, 'hgwtn_deactivate' );

/**
 * Declare High-Performance Order Storage compatibility.
 */
function hgwtn_declare_hpos_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', HGWTN_FILE, true );
	}
}

/**
 * Start the plugin. When the Pro plugin is running this plugin stays inert.
 */
function hgwtn_boot() {
	HGWTN_Conflict::init();
	if ( HGWTN_Conflict::pro_running() ) {
		return;
	}

	require_once HGWTN_DIR . 'includes/class-hgwtn-settings.php';
	require_once HGWTN_DIR . 'includes/class-hgwtn-db.php';
	require_once HGWTN_DIR . 'includes/class-hgwtn-sender.php';

	add_action( 'before_woocommerce_init', 'hgwtn_declare_hpos_compatibility' );

	HGWTN_DB::maybe_upgrade();
	HGWTN_Sender::init();

	if ( is_admin() ) {
		require_once HGWTN_DIR . 'includes/class-hgwtn-admin.php';
		HGWTN_Admin::init();
	}
}
add_action( 'plugins_loaded', 'hgwtn_boot', 20 );
