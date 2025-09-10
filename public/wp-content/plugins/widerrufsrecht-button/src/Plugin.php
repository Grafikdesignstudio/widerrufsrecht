<?php
/**
 * Main plugin class
 *
 * @package DKT\Widerrufsrecht
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht;

use DKT\Widerrufsrecht\Admin\SettingsPage;
use DKT\Widerrufsrecht\Frontend\ButtonRenderer;
use DKT\Widerrufsrecht\Api\Routes;
use DKT\Widerrufsrecht\Cli\TestCommand;

class Plugin {

	private static ?Plugin $instance = null;

	public function __construct() {
		self::$instance = $this;
	}

	public static function get_instance(): ?Plugin {
		return self::$instance;
	}

	public function init(): void {
		if ( is_admin() ) {
			$settings = new SettingsPage();
			$settings->init();
		}

		$frontend = new ButtonRenderer();
		$frontend->init();

		$api = new Routes();
		$api->init();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'widerruf', TestCommand::class );
		}
	}

	public static function activate(): void {
		if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
			deactivate_plugins( plugin_basename( WIDERRUFSRECHT_BUTTON_FILE ) );
			wp_die(
				esc_html__( 'This plugin requires PHP 8.1 or higher.', 'widerrufsrecht-button' ),
				esc_html__( 'Plugin Activation Error', 'widerrufsrecht-button' ),
				array( 'back_link' => true )
			);
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			deactivate_plugins( plugin_basename( WIDERRUFSRECHT_BUTTON_FILE ) );
			wp_die(
				esc_html__( 'This plugin requires WooCommerce to be installed and active.', 'widerrufsrecht-button' ),
				esc_html__( 'Plugin Activation Error', 'widerrufsrecht-button' ),
				array( 'back_link' => true )
			);
		}

		$default_options = array(
			'license_key'        => '',
			'placement'          => 'shortcode_only',
			'email_from_name'    => get_option( 'blogname' ),
			'email_from_address' => get_option( 'admin_email' ),
			'button_label'       => __( 'Vertrag widerrufen', 'widerrufsrecht-button' ),
			'confirm_headline'   => __( 'Widerruf erfolgreich eingereicht', 'widerrufsrecht-button' ),
			'confirm_body'       => __( 'Ihr Widerruf wurde erfolgreich entgegengenommen. Sie erhalten in Kürze eine Bestätigung per E-Mail.', 'widerrufsrecht-button' ),
		);

		if ( ! get_option( 'widerrufsrecht_button_options' ) ) {
			add_option( 'widerrufsrecht_button_options', $default_options );
		}

		if ( ! get_option( 'widerrufsrecht_button_log' ) ) {
			add_option( 'widerrufsrecht_button_log', array() );
		}
	}

	public static function deactivate(): void {
		// Cleanup tasks if needed.
	}
}

