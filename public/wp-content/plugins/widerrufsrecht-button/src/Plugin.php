<?php
/**
 * Main plugin class
 *
 * @package DKT\Widerrufsrecht
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht;

use DKT\Widerrufsrecht\Admin\SettingsPage;
use DKT\Widerrufsrecht\Admin\LogListPage;
use DKT\Widerrufsrecht\Frontend\ButtonRenderer;
use DKT\Widerrufsrecht\Frontend\FormRenderer;
use DKT\Widerrufsrecht\Api\Routes;
use DKT\Widerrufsrecht\Cli\TestCommand;
use DKT\Widerrufsrecht\Emails\EmailHooks;

class Plugin {

	private static ?Plugin $instance = null;
	private ?ButtonRenderer $button_renderer = null;
	private ?FormRenderer $form_renderer = null;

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
			
			$log_list_page = new LogListPage();
			$log_list_page->init();
		}

		$this->button_renderer = new ButtonRenderer();
		$this->button_renderer->init();

		$this->form_renderer = new FormRenderer();
		$this->form_renderer->init();

		$email_hooks = new EmailHooks( $this->button_renderer );
		$email_hooks->init();

		$api = new Routes();
		$api->init();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'widerruf', TestCommand::class );
		}
	}

	public function get_button_renderer(): ?ButtonRenderer {
		return $this->button_renderer;
	}

	public function get_form_renderer(): ?FormRenderer {
		return $this->form_renderer;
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

		$existing_options = get_option( 'widerrufsrecht_button_options' );
		if ( ! $existing_options ) {
			$default_options = self::get_default_options();
			add_option( 'widerrufsrecht_button_options', $default_options );
		}

		if ( ! get_option( 'widerrufsrecht_button_log' ) ) {
			add_option( 'widerrufsrecht_button_log', array() );
		}
	}

	public static function deactivate(): void {
		// Cleanup tasks if needed.
	}

	/**
	 * Get default options based on site locale
	 */
	private static function get_default_options(): array {
		$locale = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		if ( $is_german ) {
			return array(
				'license_key'              => '',
				'button_label'             => 'Vertrag widerrufen',
				'confirm_headline'         => 'Widerruf erfolgreich eingereicht',
				'confirm_body'             => 'Ihr Widerruf wurde erfolgreich entgegengenommen. Sie erhalten in Kürze eine Bestätigung per E-Mail.',
				'email_from_name'          => get_option( 'blogname' ),
				'email_from_address'       => get_option( 'admin_email' ),
				'enable_thankyou'          => false,
				'enable_myaccount_orders'  => false,
				'enable_myaccount_single'  => false,
				'enable_emails'            => false,
				'enable_in_processing'     => false,
				'enable_in_completed'      => false,
				'enable_in_on_hold'        => false,
				'enable_in_invoice'        => false,
				'enable_acknowledgement'   => true,
				'acknowledgement_subject'  => 'Bestätigung Ihres Widerrufs - {site_name}',
				'max_files'                => 5,
				'max_file_size_mb'         => 10,
				'allowed_types'            => array( 'images' => 1, 'pdf' => 1 ),
			);
		} else {
			return array(
				'license_key'              => '',
				'button_label'             => 'Withdraw from contract',
				'confirm_headline'         => 'Withdrawal successfully submitted',
				'confirm_body'             => 'Your withdrawal request has been received successfully. You will receive a confirmation email shortly.',
				'email_from_name'          => get_option( 'blogname' ),
				'email_from_address'       => get_option( 'admin_email' ),
				'enable_thankyou'          => false,
				'enable_myaccount_orders'  => false,
				'enable_myaccount_single'  => false,
				'enable_emails'            => false,
				'enable_in_processing'     => false,
				'enable_in_completed'      => false,
				'enable_in_on_hold'        => false,
				'enable_in_invoice'        => false,
				'enable_acknowledgement'   => true,
				'acknowledgement_subject'  => 'Bestätigung Ihres Widerrufs - {site_name}',
				'max_files'                => 5,
				'max_file_size_mb'         => 10,
				'allowed_types'            => array( 'images' => 1, 'pdf' => 1 ),
			);
		}
	}
}