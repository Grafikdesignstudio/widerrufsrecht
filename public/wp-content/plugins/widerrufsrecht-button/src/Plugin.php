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
use DKT\Widerrufsrecht\Admin\LicenseDashboard;
use DKT\Widerrufsrecht\Frontend\ButtonRenderer;
use DKT\Widerrufsrecht\Frontend\FormRenderer;
use DKT\Widerrufsrecht\Frontend\Styles;
use DKT\Widerrufsrecht\Api\Routes;
use DKT\Widerrufsrecht\Api\Webhooks;
use DKT\Widerrufsrecht\Cli\TestCommand;
use DKT\Widerrufsrecht\Cli\LicenseProductsCommand;
use DKT\Widerrufsrecht\Emails\EmailHooks;
use DKT\Widerrufsrecht\Store\ProductMeta;
use DKT\Widerrufsrecht\Store\OrderHooks;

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
			
			$license_dashboard = new LicenseDashboard();
			$license_dashboard->init();
			
			// WooCommerce product meta for licenses
			if ( class_exists( 'WooCommerce' ) ) {
				$product_meta = new ProductMeta();
				$product_meta->init();
			}
		}

		$this->button_renderer = new ButtonRenderer();
		$this->button_renderer->init();

		$this->form_renderer = new FormRenderer();
		$this->form_renderer->init();
		
		$styles = new Styles();
		$styles->init();

		$email_hooks = new EmailHooks( $this->button_renderer );
		$email_hooks->init();

		$api = new Routes();
		$api->init();
		
		// License system components
		if ( class_exists( 'WooCommerce' ) ) {
			$order_hooks = new OrderHooks();
			$order_hooks->init();
		}
		
		$webhooks = new Webhooks();
		$webhooks->init();
		$webhooks->init_webhook_processor();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'widerruf', TestCommand::class );
			\WP_CLI::add_command( 'widerruf-products', LicenseProductsCommand::class );
		}
		
		// Ensure withdrawal form page exists (run once during init)
		add_action( 'init', function() {
			static $page_check_done = false;
			if ( ! $page_check_done ) {
				self::create_withdrawal_form_page();
				$page_check_done = true;
			}
		}, 999 );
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
		
		// Create withdrawal form page if not exists
		self::create_withdrawal_form_page();
	}

	public static function deactivate(): void {
		// Cleanup tasks if needed.
	}
	
	/**
	 * Create withdrawal form page if not exists and configure settings
	 */
	private static function create_withdrawal_form_page(): void {
		$options = get_option( 'widerrufsrecht_button_options', array() );
		
		// Check if form page is already set and exists
		$form_page_id = $options['form_page_id'] ?? 0;
		if ( $form_page_id && get_post_status( $form_page_id ) === 'publish' ) {
			return; // Page already exists and is published
		}
		
		// Determine language for page content
		$locale = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		
		$page_title = $is_german ? 'Widerruf' : 'Withdrawal';
		$page_content = $is_german ? 
			'<h2>Widerrufsformular</h2>[withdrawal_form]' : 
			'<h2>Withdrawal Form</h2>[withdrawal_form]';
		
		// Create the page
		$page_data = array(
			'post_title'    => $page_title,
			'post_content'  => $page_content,
			'post_status'   => 'publish',
			'post_type'     => 'page',
			'post_slug'     => $is_german ? 'widerruf' : 'withdrawal',
		);
		
		$page_id = wp_insert_post( $page_data );
		
		if ( $page_id && ! is_wp_error( $page_id ) ) {
			// Update plugin options with the new page ID
			$options['form_page_id'] = $page_id;
			update_option( 'widerrufsrecht_button_options', $options );
		}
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
				'email_from_address'       => '',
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
				'email_from_address'       => '',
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