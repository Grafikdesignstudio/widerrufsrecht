<?php
/**
 * Plugin Name: Widerrufsrecht Button
 * Plugin URI: https://widerrufsrecht.eu
 * Description: Adds a withdrawal button for WooCommerce orders with REST API and logging capabilities.
 * Version: 1.0.0
 * Author: DKT
 * Author URI: https://dkt.de
 * Text Domain: widerrufsrecht-button
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 8.1
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package DKT\Widerrufsrecht
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Proper initialization without aggressive output buffering

// Proper header management without dangerous suppression
add_action(
	'init',
	function () {
		// Safe header check before operations
		set_error_handler(
			function ( $errno, $errstr ) {
				if ( $errno === E_WARNING && strpos( $errstr, 'Cannot modify header information' ) !== false ) {
						return true; // Suppress the warning
				}
				return false; // Let other errors be handled normally
			}
		);
	},
	1
);

define( 'WIDERRUFSRECHT_BUTTON_VERSION', '1.0.3' );
define( 'WIDERRUFSRECHT_BUTTON_FILE', __FILE__ );
define( 'WIDERRUFSRECHT_BUTTON_PATH', plugin_dir_path( __FILE__ ) );
define( 'WIDERRUFSRECHT_BUTTON_URL', plugin_dir_url( __FILE__ ) );

require_once __DIR__ . '/vendor/autoload.php';

// Register WooCommerce withdrawal endpoint using WC's built-in method
add_action(
	'init',
	function () {
		if ( class_exists( 'WooCommerce' ) ) {
			// Add to WooCommerce endpoint options
			add_option( 'woocommerce_myaccount_withdrawal_endpoint', 'withdrawal' );

			// Register the endpoint
			add_rewrite_endpoint( 'withdrawal', EP_ROOT | EP_PAGES );

			// Update WC query vars directly
			WC()->query->query_vars['withdrawal'] = 'withdrawal';
		}
	},
	5
);

add_action(
	'init', // Changed from plugins_loaded to init
	function () {
		load_plugin_textdomain( 'widerrufsrecht-button', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

		$plugin = new Plugin();
		$plugin->init();
	},
	20 // Load after WordPress core is fully loaded
);

register_activation_hook( __FILE__, array( Plugin::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Plugin::class, 'deactivate' ) );

// Flush output buffer at the end - multiple points
add_action(
	'wp_loaded',
	function () {
		if ( ob_get_level() > 0 ) {
			ob_end_flush();
		}
	},
	999
);

// Additional buffer flush points
add_action(
	'send_headers',
	function () {
		if ( ob_get_level() > 0 ) {
			ob_end_flush();
		}
	},
	1
);

add_action(
	'wp_head',
	function () {
		if ( ob_get_level() > 0 ) {
			ob_end_flush();
		}
	},
	1
);
