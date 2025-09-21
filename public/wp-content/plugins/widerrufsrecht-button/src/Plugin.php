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
use DKT\Widerrufsrecht\Admin\ProductWithdrawalMeta;
use DKT\Widerrufsrecht\Frontend\ButtonRenderer;
use DKT\Widerrufsrecht\Frontend\WithdrawalCountdown;
use DKT\Widerrufsrecht\Frontend\PersistentButton;
use DKT\Widerrufsrecht\Frontend\WithdrawalForm;
use DKT\Widerrufsrecht\Frontend\ProductGroupExplanations;
use DKT\Widerrufsrecht\Frontend\GlobalWithdrawalManager;
use DKT\Widerrufsrecht\Frontend\MyOrdersWithdrawalButtons;
use DKT\Widerrufsrecht\Frontend\CheckoutWithdrawalNotice;
use DKT\Widerrufsrecht\Frontend\SingleProductWithdrawalNotice;
use DKT\Widerrufsrecht\Frontend\WithdrawalExclusionShortcodes;
use DKT\Widerrufsrecht\Frontend\Styles;
use DKT\Widerrufsrecht\Api\Routes;
use DKT\Widerrufsrecht\Api\Webhooks;
use DKT\Widerrufsrecht\Cli\TestCommand;
use DKT\Widerrufsrecht\Cli\LicenseProductsCommand;
use DKT\Widerrufsrecht\Emails\EmailHooks;
use DKT\Widerrufsrecht\Emails\WithdrawalInstruction;
use DKT\Widerrufsrecht\Emails\EnhancedWithdrawalInstruction;
use DKT\Widerrufsrecht\Store\ProductMeta;
use DKT\Widerrufsrecht\Store\OrderHooks;
use DKT\Widerrufsrecht\Legal\LegalIntegration;
use DKT\Widerrufsrecht\Legal\ButtonLabeling;
use DKT\Widerrufsrecht\Legal\WithdrawalExceptions;
use DKT\Widerrufsrecht\Legal\WithdrawalPeriods;
use DKT\Widerrufsrecht\Legal\WithdrawalDeadlineValidator;
use DKT\Widerrufsrecht\Legal\EUWithdrawalValidator;
use DKT\Widerrufsrecht\Legal\PremiumProductTypes;
use DKT\Widerrufsrecht\Compatibility\ThemeCompat;
use DKT\Widerrufsrecht\Compatibility\PluginCompat;
use DKT\Widerrufsrecht\Assets\ScriptManager;
use DKT\Widerrufsrecht\Performance\Optimizer;

class Plugin {

	private static ?Plugin $instance = null;
	private ?ButtonRenderer $button_renderer = null;
	private ?WithdrawalCountdown $withdrawal_countdown = null;
	private ?PersistentButton $persistent_button = null;

	public function __construct() {
		self::$instance = $this;
	}

	public static function get_instance(): ?Plugin {
		return self::$instance;
	}

	public function init(): void {
		// DISABLED: Security headers causing header warnings
		// add_action( 'send_headers', array( 'DKT\Widerrufsrecht\Security\SecurityValidator', 'set_security_headers' ), 5 );
		
		// DISABLED: Secure sessions might cause header issues
		// add_action( 'init', array( 'DKT\Widerrufsrecht\Security\SecurityValidator', 'secure_session_start' ), 1 );
		
		// Initialisiere WooCommerce-Komponenten sofort, falls WooCommerce verfügbar ist
		if ( class_exists( 'WooCommerce' ) ) {
			$this->init_woocommerce_components();
		} else {
			// Warte auf 'init' für WooCommerce-abhängige Komponenten falls WC noch nicht geladen
			add_action( 'init', array( $this, 'init_woocommerce_components' ), 15 );
		}
		
		// Initialize WithdrawalForm for form handling
		$withdrawal_form = new WithdrawalForm();
		$withdrawal_form->init();
		
		// CAREFULLY RE-ENABLE admin components one by one
		if ( is_admin() ) {
			// Only enable SettingsPage first to test
			$settings = new SettingsPage();
			$settings->init();
			
			// DISABLED: These might cause header issues
			// $log_list_page = new LogListPage();
			// $log_list_page->init();
			// 
			// $license_dashboard = new LicenseDashboard();
			// $license_dashboard->init();
			
			// DISABLED: WooCommerce product meta for licenses
			// if ( class_exists( 'WooCommerce' ) ) {
			//	$product_meta = new ProductMeta();
			//	$product_meta->init();
			//	
			//	// Product withdrawal exclusion meta
			//	$product_withdrawal_meta = new ProductWithdrawalMeta();
			//	$product_withdrawal_meta->init();
			// }
		}

		// Add minimal inline styles via wp_enqueue_scripts instead of wp_head
		add_action( 'wp_enqueue_scripts', array( $this, 'add_minimal_button_styles' ) );
		
		// Widerrufsformular - ESSENTIAL
		$withdrawal_form = new WithdrawalForm();
		$withdrawal_form->init();
		
		// API für Formulare - ESSENTIAL
		$api = new Routes();
		$api->init();
		
		// Global Withdrawal Manager (automatic page creation and dual accessibility)
		$global_withdrawal_manager = new GlobalWithdrawalManager();
		$global_withdrawal_manager->init();
		
		// WooCommerce Mein Konto Withdrawal Endpoint Content Handler
		add_action( 'woocommerce_account_withdrawal_endpoint', array( $this, 'handle_account_withdrawal_endpoint' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'add_withdrawal_account_menu_item' ) );
		
		// DISABLED: Add withdrawal buttons to My Orders directly
		// This was causing duplicate buttons, ButtonRenderer handles this now
		// add_filter( 'woocommerce_my_account_my_orders_actions', array( $this, 'add_withdrawal_button_to_orders' ), 10, 2 );
		
		// PHPMailer Hook für Return-Path
		add_action( 'phpmailer_init', array( $this, 'set_phpmailer_return_path' ) );
		
		// DISABLED: Widerruf Button Styles - causing header warnings
		// add_action( 'wp_head', array( $this, 'add_withdrawal_button_styles' ) );
		
		// Produktgruppen-Erklärungen
		$product_group_explanations = new ProductGroupExplanations();
		$product_group_explanations->init();
		
		// Checkout Widerrufsausschluss-Hinweise
		$checkout_withdrawal_notice = new CheckoutWithdrawalNotice();
		$checkout_withdrawal_notice->init();
		
		// Single Product Widerrufsausschluss-Hinweise
		$single_product_withdrawal_notice = new SingleProductWithdrawalNotice();
		$single_product_withdrawal_notice->init();
		
		// Widerrufsausschluss-Shortcodes
		$withdrawal_exclusion_shortcodes = new WithdrawalExclusionShortcodes();
		$withdrawal_exclusion_shortcodes->init();
		
		$api = new Routes();
		$api->init();
		
		$webhooks = new Webhooks();
		$webhooks->init();
		$webhooks->init_webhook_processor();
		
		// EU Legal Compliance Integration
		$legal_integration = new LegalIntegration();
		$legal_integration->init();
		
		// EU Button Labeling Compliance
		$button_labeling = new ButtonLabeling();
		$button_labeling->init();
		
		// EU Withdrawal Periods for Orders
		if ( is_admin() ) {
			WithdrawalPeriods::add_order_admin_fields();
		}
		
		// Theme- und Plugin-Kompatibilität
		$theme_compat = new ThemeCompat();
		$theme_compat->init();
		
		$plugin_compat = new PluginCompat();
		$plugin_compat->init();
		
		// CSS-Kompatibilitätsdateien erstellen falls nicht vorhanden
		add_action( 'admin_init', array( 'DKT\Widerrufsrecht\Compatibility\ThemeCompat', 'create_compatibility_css_files' ), 5 );
		
		// Asset-Management
		$script_manager = new ScriptManager();
		$script_manager->init();
		
		// Performance-Optimierung
		$performance_optimizer = new Optimizer();
		$performance_optimizer->init();
		
		// Tägliche Cron-Jobs für Widerrufs-Erinnerungen
		add_action( 'init', array( $this, 'setup_withdrawal_cron_jobs' ), 20 );
		
		// Register shortcodes
		add_action( 'init', array( $this, 'register_shortcodes' ), 25 );

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'widerruf', TestCommand::class );
			\WP_CLI::add_command( 'widerruf-products', LicenseProductsCommand::class );
		}
		
		// Removed automatic page creation during init to prevent unwanted page creation
	}

	/**
	 * Initialisiere WooCommerce-abhängige Komponenten nach 'init'
	 */
	public function init_woocommerce_components(): void {
		// Prüfe ob WooCommerce verfügbar ist
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		// Register withdrawal endpoint for My Account
		add_rewrite_endpoint( 'withdrawal', EP_ROOT | EP_PAGES );
		
		// Initialize Premium Product Types first (needed for exemption logic)
		$premium_product_types = new PremiumProductTypes();
		$premium_product_types->init();

		$this->button_renderer = new ButtonRenderer();
		$this->button_renderer->init();
		
		$this->withdrawal_countdown = new WithdrawalCountdown();
		$this->withdrawal_countdown->init();
		
		// Initialize withdrawal form for shortcode handling
		$withdrawal_form = new WithdrawalForm();
		$withdrawal_form->init();
		
		$this->persistent_button = new PersistentButton();

		$email_hooks = new EmailHooks( $this->button_renderer );
		$email_hooks->init();
		
		$withdrawal_instruction = new WithdrawalInstruction();
		$withdrawal_instruction->init();
		
		// Erweiterte Widerrufsbelehrung
		$enhanced_withdrawal_instruction = new EnhancedWithdrawalInstruction();
		$enhanced_withdrawal_instruction->init();
		
		// License system components
		$order_hooks = new OrderHooks();
		$order_hooks->init();
	}

	public function get_button_renderer(): ?ButtonRenderer {
		return $this->button_renderer;
	}

	/**
	 * Add withdrawal item to WooCommerce account menu
	 */
	public function add_withdrawal_account_menu_item( array $items ): array {
		// Insert withdrawal before logout
		$logout = $items['customer-logout'] ?? null;
		unset( $items['customer-logout'] );
		
		$items['withdrawal'] = __( 'Widerruf', 'widerrufsrecht-button' );
		
		if ( $logout ) {
			$items['customer-logout'] = $logout;
		}
		
		return $items;
	}

	/**
	 * Add withdrawal button directly to order actions (DISABLED - handled by ButtonRenderer)
	 * This method was causing duplicate buttons, so it's disabled.
	 */
	public function add_withdrawal_button_to_orders( array $actions, \WC_Order $order ): array {
		// DISABLED: This was causing duplicate buttons on the order detail page
		// The ButtonRenderer class now handles all withdrawal button placement
		return $actions;
	}

	/**
	 * Handle WooCommerce My Account withdrawal endpoint content
	 */
	public function handle_account_withdrawal_endpoint(): void {
		// Handle form submission first
		if ( isset( $_POST['simple_withdrawal_submit'] ) ) {
			// SECURITY: Verify nonce to prevent CSRF attacks
			if ( ! isset( $_POST['withdrawal_nonce'] ) || ! wp_verify_nonce( $_POST['withdrawal_nonce'], 'withdrawal_form_action' ) ) {
				wp_die( __( 'Sicherheitsfehler: Ungültiger Nonce. Bitte versuchen Sie es erneut.', 'widerrufsrecht-button' ) );
			}
			
			// SECURITY: Sanitize all POST data before processing
			$sanitized_data = $this->sanitize_post_data( $_POST );
			
			// Process the withdrawal properly
			$this->process_withdrawal_submission( $sanitized_data );
			
			// Show success message and redirect
			echo '<div style="background: #d4edda; padding: 20px; margin: 20px 0; border: 1px solid #c3e6cb; color: #155724; border-radius: 8px;">
				<h3>✅ Widerruf erfolgreich eingereicht!</h3>
				<p>Vielen Dank für Ihren Widerruf. Wir haben Ihre Anfrage erhalten und werden sie umgehend bearbeiten.</p>
				<p><strong>Zusammenfassung Ihrer Angaben:</strong></p>
				<ul style="list-style: none; padding: 0;">
					<li><strong>Name:</strong> ' . esc_html( $sanitized_data['customer_firstname'] . ' ' . $sanitized_data['customer_lastname'] ) . '</li>
					<li><strong>E-Mail:</strong> ' . esc_html( $sanitized_data['customer_email'] ) . '</li>
					<li><strong>Bestellnummer:</strong> ' . esc_html( $sanitized_data['order_id'] ?: 'Nicht angegeben' ) . '</li>
					<li><strong>Rückerstattung:</strong> ' . esc_html( $sanitized_data['refund_type'] ) . '</li>
					<li><strong>Eingereicht am:</strong> ' . current_time( 'd.m.Y H:i' ) . '</li>
				</ul>
				<p><em>Sie erhalten in Kürze eine Bestätigung per E-Mail mit allen Details.</em></p>
			</div>';
		}
		
		echo '<div class="woocommerce-my-account-withdrawal">';
		echo '<h2>' . esc_html__( 'Widerruf einreichen', 'widerrufsrecht-button' ) . '</h2>';
		echo '<p>' . esc_html__( 'Hier können Sie einen Widerruf für Ihre Bestellung einreichen.', 'widerrufsrecht-button' ) . '</p>';
		
		// Enhanced withdrawal form
		echo '<form method="post" action="" enctype="multipart/form-data" style="background: #f9f9f9; padding: 20px; border-radius: 8px; margin: 20px 0;">
			<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
				<div>
					<label style="display: block; margin-bottom: 5px; font-weight: bold;">Vorname *</label>
					<input type="text" name="customer_firstname" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
				</div>
				<div>
					<label style="display: block; margin-bottom: 5px; font-weight: bold;">Nachname *</label>
					<input type="text" name="customer_lastname" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
				</div>
			</div>
			
			<div style="margin-bottom: 20px;">
				<label style="display: block; margin-bottom: 5px; font-weight: bold;">E-Mail-Adresse *</label>
				<input type="email" name="customer_email" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
			</div>
			
			<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
				<div>
					<label style="display: block; margin-bottom: 5px; font-weight: bold;">Bestellnummer</label>
					<input type="text" name="order_id" value="' . esc_attr( $_GET['order_id'] ?? '' ) . '" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;" placeholder="z.B. 12345">
				</div>
				<div>
					<label style="display: block; margin-bottom: 5px; font-weight: bold;">Bestelldatum</label>
					<input type="date" name="order_date" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
				</div>
			</div>
			
			<div style="margin-bottom: 20px;">
				<label style="display: block; margin-bottom: 5px; font-weight: bold;">Adresse</label>
				<input type="text" name="customer_address" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;" placeholder="Straße und Hausnummer">
			</div>
			
			<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px; margin-bottom: 20px;">
				<div>
					<label style="display: block; margin-bottom: 5px; font-weight: bold;">PLZ</label>
					<input type="text" name="customer_zipcode" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
				</div>
				<div>
					<label style="display: block; margin-bottom: 5px; font-weight: bold;">Ort</label>
					<input type="text" name="customer_city" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
				</div>
			</div>
			
			<div style="margin-bottom: 20px;">
				<label style="display: block; margin-bottom: 5px; font-weight: bold;">Widerrufsgrund</label>
				<select name="withdrawal_reason_type" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 10px;">
					<option value="">Grund auswählen (optional)</option>
					<option value="nicht_zufrieden">Nicht zufrieden mit dem Produkt</option>
					<option value="falsches_produkt">Falsches Produkt bestellt</option>
					<option value="defekt">Produkt defekt</option>
					<option value="nicht_erhalten">Produkt nicht erhalten</option>
					<option value="anderer_grund">Anderer Grund</option>
				</select>
				<textarea name="withdrawal_reason" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; height: 100px;" placeholder="Zusätzliche Bemerkungen (optional)"></textarea>
			</div>
			
			<div style="margin-bottom: 20px;">
				<label style="display: block; margin-bottom: 5px; font-weight: bold;">Art der Rückerstattung</label>
				<select name="refund_type" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
					<option value="money">Geld zurück auf das ursprüngliche Zahlungsmittel</option>
					<option value="voucher">Gutschein</option>
					<option value="exchange">Umtausch gegen anderes Produkt</option>
				</select>
			</div>
			
			<div style="margin-bottom: 20px;">
				<label style="display: block; margin-bottom: 5px; font-weight: bold;">Rücksendung der Ware</label>
				<label style="display: block; margin-bottom: 10px;">
					<input type="radio" name="return_method" value="pickup" style="margin-right: 8px;">
					Abholung durch den Händler
				</label>
				<label style="display: block; margin-bottom: 10px;">
					<input type="radio" name="return_method" value="send" checked style="margin-right: 8px;">
					Eigene Rücksendung
				</label>
				<label style="display: block;">
					<input type="radio" name="return_method" value="keep" style="margin-right: 8px;">
					Ware behalten (bei geringwertigem Gut)
				</label>
			</div>
			
			<div style="margin-bottom: 20px;">
				<label style="display: block; margin-bottom: 5px; font-weight: bold;">Anhänge (optional)</label>
				<input type="file" name="withdrawal_files[]" multiple accept="image/*,.pdf" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
				<small style="color: #666; display: block; margin-top: 5px;">Maximal 5 Dateien, je max. 10MB. Erlaubt: Bilder und PDF</small>
			</div>
			
			<div style="margin-bottom: 20px;">
				<label style="display: block;">
					<input type="checkbox" name="confirm_return" required style="margin-right: 8px;">
					Ich bestätige, dass ich die Ware in unverändertem Zustand zurücksenden werde (soweit möglich) *
				</label>
			</div>
			
			<div style="margin-bottom: 20px;">
				<label style="display: block;">
					<input type="checkbox" name="accept_terms" required style="margin-right: 8px;">
					Ich habe die <a href="#" target="_blank">Widerrufsbelehrung</a> gelesen und akzeptiert *
				</label>
			</div>
			
			' . wp_nonce_field( 'withdrawal_form_action', 'withdrawal_nonce', true, false ) . '
			
			<button type="submit" name="simple_withdrawal_submit" class="withdrawal-submit-button" style="color: white; padding: 15px 30px; border: none; font-size: 16px; cursor: pointer; width: 100%; border-radius: 4px; transition: background-color 0.3s;">
				Widerruf einreichen
			</button>
		</form>';
		
		echo '</div>';
	}
	
	/**
	 * Set PHPMailer Return-Path for withdrawal emails
	 * 
	 * @param \PHPMailer\PHPMailer\PHPMailer $phpmailer PHPMailer instance
	 */
	public function set_phpmailer_return_path( $phpmailer ): void {
		// Set default Return-Path if not already configured
		if ( empty( $phpmailer->Sender ) ) {
			$phpmailer->Sender = 'reply@widerrufsrecht.eu';
		}
	}
	
	/**
	 * Add withdrawal button styles to page head
	 */
	public function add_withdrawal_button_styles(): void {
		// Get plugin settings for button colors and dimensions
		$plugin_options = get_option( 'widerrufsrecht_button_options', array() );
		$button_color = sanitize_hex_color( $plugin_options['button_bg_color'] ?? '#6F42BF' );
		$button_hover_color = sanitize_hex_color( $plugin_options['button_hover_color'] ?? '#8E43AD' );
		$button_width = absint( $plugin_options['button_width_px'] ?? 100 );
		$button_height = absint( $plugin_options['button_height_px'] ?? 48 );
		
		echo '<style id="widerrufsrecht-button-styles">
			/* Widerruf Button Styles - ONLY for buttons and links */
			.woocommerce-button.withdrawal-button,
			.button.withdrawal-button,
			.woocommerce-button.button.withdrawal,
			.button.withdrawal.order-actions-button,
			a.withdrawal.order-actions-button,
			/* Form submit buttons */
			.withdrawal-submit-button,
			button.withdrawal-submit-button,
			.withdrawal-submit-btn,
			button[name="simple_withdrawal_submit"],
			button[name="online_withdrawal_submit"],
			/* Specific table button selectors */
			.woocommerce-orders-table a.withdrawal,
			.woocommerce-orders-table .button.withdrawal,
			/* My Account button selectors */
			.woocommerce-MyAccount-content a.withdrawal,
			.woocommerce-MyAccount-content .button.withdrawal,
			/* High specificity for order action buttons */
			.woocommerce .woocommerce-orders-table a.withdrawal,
			.woocommerce a.withdrawal.order-actions-button,
			table.woocommerce-orders-table a.withdrawal {
				background-color: ' . esc_attr( $button_color ) . ' !important;
				background: ' . esc_attr( $button_color ) . ' !important;
				color: #ffffff !important;
				border-color: ' . esc_attr( $button_color ) . ' !important;
				border: 1px solid ' . esc_attr( $button_color ) . ' !important;
				transition: all 0.3s ease !important;
				text-decoration: none !important;
				min-width: ' . esc_attr( $button_width ) . 'px !important;
				height: ' . esc_attr( $button_height ) . 'px !important;
				line-height: ' . esc_attr( $button_height ) . 'px !important;
				padding: 0 15px !important;
				display: inline-block !important;
			}
			.woocommerce-button.withdrawal-button:hover,
			.button.withdrawal-button:hover,
			.woocommerce-button.button.withdrawal:hover,
			.button.withdrawal.order-actions-button:hover,
			a.withdrawal.order-actions-button:hover,
			/* Form submit buttons hover */
			.withdrawal-submit-button:hover,
			button.withdrawal-submit-button:hover,
			.withdrawal-submit-btn:hover,
			button[name="simple_withdrawal_submit"]:hover,
			button[name="online_withdrawal_submit"]:hover,
			/* Specific table button hover selectors */
			.woocommerce-orders-table a.withdrawal:hover,
			.woocommerce-orders-table .button.withdrawal:hover,
			/* My Account button hover selectors */
			.woocommerce-MyAccount-content a.withdrawal:hover,
			.woocommerce-MyAccount-content .button.withdrawal:hover,
			/* High specificity hover for order action buttons */
			.woocommerce .woocommerce-orders-table a.withdrawal:hover,
			.woocommerce a.withdrawal.order-actions-button:hover,
			table.woocommerce-orders-table a.withdrawal:hover {
				background-color: ' . esc_attr( $button_hover_color ) . ' !important;
				background: ' . esc_attr( $button_hover_color ) . ' !important;
				color: #ffffff !important;
				border-color: ' . esc_attr( $button_hover_color ) . ' !important;
				border: 1px solid ' . esc_attr( $button_hover_color ) . ' !important;
				text-decoration: none !important;
			}
			
			/* Hide duplicate order actions withdrawal button */
			.woocommerce-MyAccount-orders .order-actions .withdrawal,
			.woocommerce-orders-table .order-actions .withdrawal,
			.woocommerce-MyAccount-content .order-actions .button.withdrawal,
			.order-actions .withdrawal a,
			th.order-actions--heading {
				display: none !important;
			}
		</style>' . "\n";
	}

	private function process_withdrawal_submission( array $data ): void {
		// Handle file uploads first
		$uploaded_files = array();
		if ( isset( $_FILES['withdrawal_files'] ) && !empty( $_FILES['withdrawal_files']['name'][0] ) ) {
			$uploaded_files = $this->handle_file_uploads( $_FILES['withdrawal_files'] );
		}
		
		// Sanitize data
		$withdrawal_data = array(
			'customer_firstname' => sanitize_text_field( $data['customer_firstname'] ?? '' ),
			'customer_lastname' => sanitize_text_field( $data['customer_lastname'] ?? '' ),
			'customer_email' => sanitize_email( $data['customer_email'] ?? '' ),
			'customer_address' => sanitize_text_field( $data['customer_address'] ?? '' ),
			'customer_zipcode' => sanitize_text_field( $data['customer_zipcode'] ?? '' ),
			'customer_city' => sanitize_text_field( $data['customer_city'] ?? '' ),
			'order_id' => sanitize_text_field( $data['order_id'] ?? '' ),
			'order_date' => sanitize_text_field( $data['order_date'] ?? '' ),
			'withdrawal_reason_type' => sanitize_text_field( $data['withdrawal_reason_type'] ?? '' ),
			'withdrawal_reason' => sanitize_textarea_field( $data['withdrawal_reason'] ?? '' ),
			'refund_type' => sanitize_text_field( $data['refund_type'] ?? 'money' ),
			'return_method' => sanitize_text_field( $data['return_method'] ?? 'send' ),
			'confirm_return' => isset( $data['confirm_return'] ) ? 1 : 0,
			'accept_terms' => isset( $data['accept_terms'] ) ? 1 : 0,
			'uploaded_files' => $uploaded_files,
			'submitted_at' => current_time( 'mysql' ),
			'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
		);
		
		// Log the withdrawal
		$this->save_withdrawal_log( $withdrawal_data );
		
		// Send confirmation email
		$this->send_withdrawal_confirmation_email( $withdrawal_data );
		
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'WITHDRAWAL PROCESSED: ' . json_encode( $withdrawal_data ) );
			}
		}
	}
	
	/**
	 * SECURITY: Sanitize POST data to prevent XSS and injection attacks
	 */
	private function sanitize_post_data( array $data ): array {
		$sanitized = array();
		
		// Text fields
		$text_fields = array(
			'customer_firstname', 'customer_lastname', 'customer_email', 
			'customer_address', 'customer_zipcode', 'customer_city',
			'order_id', 'withdrawal_reason', 'refund_type', 'return_method'
		);
		
		foreach ( $text_fields as $field ) {
			$sanitized[$field] = isset( $data[$field] ) ? sanitize_text_field( $data[$field] ) : '';
		}
		
		// Email validation
		if ( ! empty( $sanitized['customer_email'] ) ) {
			$sanitized['customer_email'] = sanitize_email( $sanitized['customer_email'] );
			if ( ! is_email( $sanitized['customer_email'] ) ) {
				$sanitized['customer_email'] = '';
			}
		}
		
		// Textarea fields (allow some HTML but sanitize)
		if ( isset( $data['withdrawal_reason'] ) ) {
			$sanitized['withdrawal_reason'] = wp_kses( $data['withdrawal_reason'], array() );
		}
		
		// Boolean/checkbox fields
		$sanitized['accept_terms'] = isset( $data['accept_terms'] ) ? true : false;
		$sanitized['confirm_return'] = isset( $data['confirm_return'] ) ? true : false;
		
		// Validate refund_type against allowed values
		$allowed_refund_types = array( 'money', 'voucher', 'exchange' );
		if ( ! in_array( $sanitized['refund_type'], $allowed_refund_types ) ) {
			$sanitized['refund_type'] = 'money';
		}
		
		// Validate return_method against allowed values
		$allowed_return_methods = array( 'pickup', 'send' );
		if ( ! in_array( $sanitized['return_method'], $allowed_return_methods ) ) {
			$sanitized['return_method'] = 'send';
		}
		
		return $sanitized;
	}
	
	private function handle_file_uploads( array $files ): array {
		$uploaded_files = array();
		$max_files = 5;
		$max_size = 10 * 1024 * 1024; // 10MB
		$allowed_types = array( 'image/jpeg', 'image/png', 'image/gif', 'application/pdf' );
		$allowed_extensions = array( 'jpg', 'jpeg', 'png', 'gif', 'pdf' );
		
		// Create uploads directory
		$upload_dir = wp_upload_dir();
		$withdrawal_dir = $upload_dir['basedir'] . '/withdrawal-files';
		if ( ! file_exists( $withdrawal_dir ) ) {
			wp_mkdir_p( $withdrawal_dir );
			
			// SECURITY: Create .htaccess to prevent script execution
			$htaccess_content = "Options -ExecCGI\nphp_flag engine off\nAddHandler cgi-script .php .pl .py .jsp .asp .sh .cgi\n";
			file_put_contents( $withdrawal_dir . '/.htaccess', $htaccess_content );
			
			// SECURITY: Create index.php to prevent directory listing
			file_put_contents( $withdrawal_dir . '/index.php', '<?php // Silence is golden' );
		}
		
		$file_count = count( array_filter( $files['name'] ) );
		if ( $file_count > $max_files ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'WITHDRAWAL: Too many files uploaded: ' . $file_count );
			}
			return array();
		}
		
		foreach ( $files['name'] as $index => $filename ) {
			if ( empty( $filename ) ) continue;
			
			$file_size = $files['size'][$index];
			$file_type = $files['type'][$index];
			$file_tmp = $files['tmp_name'][$index];
			
			// Validate file size
			if ( $file_size > $max_size ) {
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( 'WITHDRAWAL: File too large: ' . $filename );
				}
				continue;
			}
			
			// Validate file type (MIME type can be spoofed)
			if ( ! in_array( $file_type, $allowed_types ) ) {
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
						error_log( 'WITHDRAWAL: Invalid file type: ' . $file_type );
					}
				}
				continue;
			}
			
			// SECURITY: Validate file extension (prevent double extensions)
			$file_extension = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
			if ( ! in_array( $file_extension, $allowed_extensions ) ) {
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
						error_log( 'WITHDRAWAL: Invalid file extension: ' . $file_extension );
					}
				}
				continue;
			}
			
			// SECURITY: Use finfo to detect actual file type
			if ( function_exists( 'finfo_open' ) ) {
				$finfo = finfo_open( FILEINFO_MIME_TYPE );
				$actual_type = finfo_file( $finfo, $file_tmp );
				finfo_close( $finfo );
				
				if ( ! in_array( $actual_type, $allowed_types ) ) {
					if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
						if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
							error_log( 'WITHDRAWAL: File content does not match MIME type. Actual: ' . $actual_type );
						}
					}
					continue;
				}
			}
			
			// SECURITY: Sanitize filename to prevent path traversal
			$safe_filename = sanitize_file_name( $filename );
			$file_extension = strtolower( pathinfo( $safe_filename, PATHINFO_EXTENSION ) );
			$unique_filename = 'withdrawal_' . time() . '_' . wp_generate_password( 8, false ) . '.' . $file_extension;
			$file_path = $withdrawal_dir . '/' . $unique_filename;
			
			// Move uploaded file
			if ( move_uploaded_file( $file_tmp, $file_path ) ) {
				$uploaded_files[] = array(
					'original_name' => $filename,
					'stored_name' => $unique_filename,
					'file_path' => $file_path,
					'file_size' => $file_size,
					'file_type' => $file_type
				);
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( 'WITHDRAWAL: File uploaded successfully: ' . $unique_filename );
				}
			} else {
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( 'WITHDRAWAL: Failed to upload file: ' . $filename );
				}
			}
		}
		
		return $uploaded_files;
	}
	
	private function save_withdrawal_log( array $data ): void {
		$logs = get_option( 'withdrawal_logs', array() );
		$logs[] = $data;
		
		// Keep only last 1000 entries
		if ( count( $logs ) > 1000 ) {
			$logs = array_slice( $logs, -1000 );
		}
		
		update_option( 'withdrawal_logs', $logs );
	}
	
	private function send_withdrawal_confirmation_email( array $data ): void {
		$customer_name = trim( ($data['customer_firstname'] ?? '') . ' ' . ($data['customer_lastname'] ?? '') );
		$order_info = !empty( $data['order_id'] ) ? 'Bestellung #' . $data['order_id'] : 'Bestellung (keine Nummer angegeben)';
		
		// Format refund type
		$refund_types = array(
			'money' => 'Geld zurück auf das ursprüngliche Zahlungsmittel',
			'voucher' => 'Gutschein',
			'exchange' => 'Umtausch gegen anderes Produkt'
		);
		$refund_type_text = $refund_types[ $data['refund_type'] ] ?? $data['refund_type'];
		
		// Format return method
		$return_methods = array(
			'pickup' => 'Abholung durch den Händler',
			'send' => 'Eigene Rücksendung',
			'keep' => 'Ware behalten (bei geringwertigem Gut)'
		);
		$return_method_text = $return_methods[ $data['return_method'] ] ?? $data['return_method'];
		
		$subject = 'Widerrufsbestätigung - ' . $order_info;
		
		$message = sprintf(
			"Hallo %s,\n\nhiermit bestätigen wir den Eingang Ihres Widerrufs.\n\n" .
			"=== IHRE ANGABEN ===\n" .
			"Name: %s\n" .
			"E-Mail: %s\n" .
			"Adresse: %s\n" .
			"PLZ/Ort: %s %s\n\n" .
			"=== BESTELLINFORMATIONEN ===\n" .
			"Bestellnummer: %s\n" .
			"Bestelldatum: %s\n\n" .
			"=== WIDERRUFSDETAILS ===\n" .
			"Grund (Kategorie): %s\n" .
			"Zusätzliche Bemerkungen: %s\n" .
			"Art der Rückerstattung: %s\n" .
			"Rücksendung: %s\n\n" .
			"=== ANHÄNGE ===\n" .
			"%s\n\n" .
			"Eingereicht am: %s\n\n" .
			"Wir werden Ihren Widerruf umgehend bearbeiten und Sie über den weiteren Verlauf informieren.\n\n" .
			"Mit freundlichen Grüßen\n" .
			"Ihr Team",
			$customer_name,
			$customer_name,
			$data['customer_email'],
			$data['customer_address'] ?? 'Nicht angegeben',
			$data['customer_zipcode'] ?? '',
			$data['customer_city'] ?? '',
			$data['order_id'] ?? 'Nicht angegeben',
			$data['order_date'] ?? 'Nicht angegeben',
			$data['withdrawal_reason_type'] ?? 'Nicht angegeben',
			$data['withdrawal_reason'] ?? 'Keine zusätzlichen Bemerkungen',
			$refund_type_text,
			$return_method_text,
			$this->format_uploaded_files_for_email( $data['uploaded_files'] ?? array() ),
			$data['submitted_at']
		);
		
		// Set default email headers for withdrawal emails
		$default_from_name = 'Widerruf.eu';
		$default_from_email = 'noreply@widerrufsrecht.eu';
		
		// Get custom settings from plugin options if available
		$plugin_options = get_option( 'widerrufsrecht_button_options', array() );
		$from_name = $plugin_options['email_from_name'] ?? $default_from_name;
		$from_email = $plugin_options['email_from_address'] ?? $default_from_email;
		
		// Ensure from_email is not empty or just '@'
		if ( empty( $from_email ) || $from_email === '@' ) {
			$from_email = $default_from_email;
		}
		
		// Set email headers
		$headers = array(
			'From: ' . $from_name . ' <' . $from_email . '>',
			'Reply-To: ' . $from_email,
			'Return-Path: ' . $from_email,
			'Content-Type: text/plain; charset=UTF-8'
		);
		
		// Send customer confirmation email
		wp_mail( $data['customer_email'], $subject, $message, $headers );
		
		// Also send to admin with additional info
		$admin_subject = 'Neuer Widerruf eingereicht - ' . $order_info;
		$admin_message = $message . "\n\n=== TECHNISCHE DETAILS ===\n" .
			"IP-Adresse: " . ($data['ip_address'] ?? 'unbekannt') . "\n" .
			"Bestätigungen:\n" .
			"- Ware zurücksenden: " . ($data['confirm_return'] ? 'Ja' : 'Nein') . "\n" .
			"- AGBs akzeptiert: " . ($data['accept_terms'] ? 'Ja' : 'Nein');
		
		// Send to admin email (can be configured in WordPress or plugin settings)
		$admin_email = $plugin_options['contact_email'] ?? get_option( 'admin_email' );
		if ( $admin_email === '@' ) {
			$admin_email = get_option( 'admin_email' );
		}
		
		wp_mail( $admin_email, $admin_subject, $admin_message, $headers );
	}
	
	private function format_uploaded_files_for_email( array $files ): string {
		if ( empty( $files ) ) {
			return 'Keine Dateien hochgeladen';
		}
		
		$file_list = array();
		foreach ( $files as $file ) {
			$size_mb = round( $file['file_size'] / 1024 / 1024, 2 );
			$file_list[] = sprintf( '- %s (%s MB)', $file['original_name'], $size_mb );
		}
		
		return implode( "\n", $file_list );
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
		
		// Automatic page creation disabled - users must manually create and select a withdrawal form page
		// This prevents unwanted automatic page creation during plugin activation or settings changes
		
		// Create withdrawal exceptions category
		self::create_withdrawal_exceptions_category();
		
		// Add admin notice about the new category
		add_action( 'admin_notices', array( __CLASS__, 'show_category_creation_notice' ) );
		
		// Only flush rewrite rules if needed (not on every activation)
		if ( ! get_option( 'widerrufsrecht_rewrite_flushed' ) ) {
			flush_rewrite_rules();
			update_option( 'widerrufsrecht_rewrite_flushed', true );
		}
	}

	public static function deactivate(): void {
		// Remove withdrawal exceptions category and reassign products
		self::remove_withdrawal_exceptions_category();
		
		// Reset rewrite rules flag
		delete_option( 'widerrufsrecht_rewrite_flushed' );
		flush_rewrite_rules();
	}
	
	/**
	 * Create withdrawal form page if not exists and configure settings
	 */
	private static function create_withdrawal_form_page( $force = false ): void {
		// Safety check: Only create pages if explicitly forced
		if ( ! $force ) {
			return;
		}
		$options = get_option( 'widerrufsrecht_button_options', array() );
		
		// Check if form page is already set and exists
		$form_page_id = $options['form_page_id'] ?? 0;
		if ( $form_page_id && get_post_status( $form_page_id ) === 'publish' ) {
			return; // Page already exists and is published
		}
		
		// Determine language for page content
		$locale = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		
		$page_slug = $is_german ? 'widerruf' : 'withdrawal';
		
		// Check if a page with this slug already exists to prevent duplicates
		$existing_page = get_page_by_path( $page_slug );
		if ( $existing_page && $existing_page->post_status === 'publish' ) {
			// Update options to reference existing page
			$options['form_page_id'] = $existing_page->ID;
			update_option( 'widerrufsrecht_button_options', $options );
			return;
		}
		
		$page_title = $is_german ? 'Widerruf' : 'Withdrawal';
		$page_content = $is_german ? 
			'<h2>Widerrufsformular</h2>[withdrawal_form]' : 
			'<h2>Withdrawal Form</h2>[withdrawal_form]';
		
		// Create the page only if we really need to
		$page_data = array(
			'post_title'    => $page_title,
			'post_content'  => $page_content,
			'post_status'   => 'publish',
			'post_type'     => 'page',
			'post_slug'     => $page_slug,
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
				'email_from_name'          => 'Widerruf.eu',
				'email_from_address'       => 'noreply@widerrufsrecht.eu',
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
				'contact_phone'            => '',
				'contact_email'            => '@',
				'complaint_address'        => '',
				'enable_auto_withdrawal_instruction' => true,
			);
		} else {
			return array(
				'license_key'              => '',
				'button_label'             => 'Withdraw from contract',
				'confirm_headline'         => 'Withdrawal successfully submitted',
				'confirm_body'             => 'Your withdrawal request has been received successfully. You will receive a confirmation email shortly.',
				'email_from_name'          => 'Widerruf.eu',
				'email_from_address'       => 'noreply@widerrufsrecht.eu',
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
				'contact_phone'            => '',
				'contact_email'            => '@',
				'complaint_address'        => '',
				'enable_auto_withdrawal_instruction' => true,
			);
		}
	}

	/**
	 * Cron-Jobs für Widerrufs-Erinnerungen einrichten
	 */
	public function setup_withdrawal_cron_jobs(): void {
		// Tägliche Überprüfung für Erinnerungs-E-Mails
		if ( ! wp_next_scheduled( 'widerrufsrecht_daily_check' ) ) {
			wp_schedule_event( time(), 'daily', 'widerrufsrecht_daily_check' );
		}
	}
	
	/**
	 * Register plugin shortcodes
	 */
	public function register_shortcodes(): void {
		add_shortcode( 'pre_contractual_info', array( $this, 'render_pre_contractual_info_shortcode' ) );
	}
	
	/**
	 * Render pre-contractual information shortcode
	 * According to Art. 6 EU Consumer Rights Directive
	 * 
	 * @param array $atts Shortcode attributes
	 * @return string Rendered HTML
	 */
	public function render_pre_contractual_info_shortcode( $atts ): string {
		// Parse attributes
		$atts = shortcode_atts( array(
			'product_id' => get_the_ID(),
			'compact'    => 'false',
		), $atts );

		$product_id = intval( $atts['product_id'] );
		$compact = $atts['compact'] === 'true';
		
		// Validate WooCommerce is available
		if ( ! function_exists( 'wc_get_product' ) ) {
			return '<p style="color: #dc3545;"><strong>WooCommerce not available</strong></p>';
		}
		
		// If no product_id provided or get_the_ID() returns null, try to get first available product as fallback
		if ( ! $product_id ) {
			$products = wc_get_products( array( 'limit' => 1, 'status' => 'publish' ) );
			if ( ! empty( $products ) ) {
				$product_id = $products[0]->get_id();
			}
		}
		
		// Final validation
		if ( ! $product_id ) {
			return '<p style="color: #dc3545;"><strong>No product ID provided and no products available</strong></p>';
		}

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return '<p style="color: #dc3545;"><strong>Product with ID ' . $product_id . ' not found</strong></p>';
		}
		
		// Enqueue CSS when shortcode is used
		wp_enqueue_style(
			'widerruf-pre-contractual-info',
			WIDERRUFSRECHT_BUTTON_URL . 'assets/css/pre-contractual-info.css',
			array(),
			WIDERRUFSRECHT_BUTTON_VERSION
		);

		// Detect language
		$locale = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		// Build CSS classes
		$css_classes = array( 'pre-contractual-information' );
		if ( $compact ) {
			$css_classes[] = 'compact';
		}

		// Start output
		ob_start();
		?>
		<div class="<?php echo esc_attr( implode( ' ', $css_classes ) ); ?>">
			<h3><?php echo $is_german ? 'Vor-Vertrags-Informationen' : 'Pre-Contractual Information'; ?></h3>
			
			<div class="main-characteristics">
				<h4><?php echo $is_german ? 'Wesentliche Eigenschaften' : 'Main Characteristics'; ?></h4>
				<p><?php echo wp_kses_post( $product->get_short_description() ?: $product->get_name() ); ?></p>
			</div>

			<div class="price-information">
				<h4><?php echo $is_german ? 'Preis' : 'Price'; ?></h4>
				<p>
					<?php echo $product->get_price_html(); ?>
					<?php if ( wc_tax_enabled() && $product->is_taxable() ): ?>
						<span class="tax-info">
							<?php echo $is_german ? '(inkl. MwSt.)' : '(incl. tax)'; ?>
						</span>
					<?php endif; ?>
				</p>
			</div>

			<div class="delivery-information">
				<h4><?php echo $is_german ? 'Lieferung' : 'Delivery'; ?></h4>
				<p>
					<?php
					$delivery_time = get_post_meta( $product_id, '_delivery_time', true );
					if ( $delivery_time ) {
						echo esc_html( $delivery_time );
					} else {
						echo $is_german ? 'Standard-Lieferzeit' : 'Standard delivery time';
					}
					?>
				</p>
			</div>

			<div class="withdrawal-information">
				<h4><?php echo $is_german ? 'Widerrufsrecht' : 'Right of Withdrawal'; ?></h4>
				<?php
				// Check if product has withdrawal exceptions
				$has_withdrawal_right = ! $this->is_product_excluded_from_withdrawal( $product );
				
				if ( $has_withdrawal_right ): ?>
					<p>
						<?php echo $is_german ? 
							'Sie haben das Recht, binnen vierzehn Tagen ohne Angabe von Gründen diesen Vertrag zu widerrufen.' : 
							'You have the right to withdraw from this contract within fourteen days without giving any reason.'; ?>
					</p>
				<?php else: ?>
					<p class="no-withdrawal">
						<?php echo $is_german ? 'Ausgeschlossen vom Widerrufsrecht' : 'Excluded from withdrawal right'; ?>
					</p>
					<p class="exclusion-reason">
						<?php 
						$exclusion_reason = $this->get_withdrawal_exclusion_reason( $product );
						echo esc_html( $exclusion_reason );
						?>
					</p>
				<?php endif; ?>
				
				<?php
				// Get withdrawal form page link
				$options = get_option( 'widerrufsrecht_button_options', array() );
				$form_page_id = $options['form_page_id'] ?? 0;
				if ( $form_page_id && get_post_status( $form_page_id ) === 'publish' ):
					$form_page_url = get_permalink( $form_page_id );
					?>
					<p>
						<a href="<?php echo esc_url( $form_page_url ); ?>" target="_blank">
							<?php echo $is_german ? 'Widerrufsformular' : 'Withdrawal Form'; ?>
						</a>
					</p>
				<?php endif; ?>
			</div>
		</div>
		<?php
		
		return ob_get_clean();
	}
	
	/**
	 * Check if product is excluded from withdrawal rights
	 * 
	 * @param WC_Product $product
	 * @return bool
	 */
	private function is_product_excluded_from_withdrawal( $product ): bool {
		// Check if product is in withdrawal exceptions category
		if ( self::is_product_in_exceptions_category( $product->get_id() ) ) {
			return true;
		}
		
		// Check if product has withdrawal exclusion meta field set
		$withdrawal_excluded = get_post_meta( $product->get_id(), '_withdrawal_excluded', true );
		if ( $withdrawal_excluded === 'yes' ) {
			return true;
		}
		
		// Check by product type (digital downloads, custom products, etc.)
		$product_type = $product->get_type();
		$excluded_types = array( 'booking', 'accommodation-booking' );
		
		if ( in_array( $product_type, $excluded_types, true ) ) {
			return true;
		}
		
		return false;
	}
	
	/**
	 * Get withdrawal exclusion reason for product
	 * 
	 * @param WC_Product $product
	 * @return string
	 */
	private function get_withdrawal_exclusion_reason( $product ): string {
		$locale = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		
		// Check for custom exclusion reason
		$custom_reason = get_post_meta( $product->get_id(), '_withdrawal_exclusion_reason', true );
		if ( $custom_reason ) {
			return $custom_reason;
		}
		
		// Check for premium product types first
		$product_type = $product->get_type();
		$premium_reasons = array(
			'widerruf_massanfertigungen' => $is_german ? 
				'Maßanfertigungen/personalisierte Waren (Art. 16c EU-RL)' : 
				'Custom-made/personalized goods (Art. 16c EU Directive)',
			'widerruf_verderbliche_waren' => $is_german ?
				'Verderbliche Waren (Art. 16d EU-RL)' :
				'Perishable goods (Art. 16d EU Directive)',
			'widerruf_hygieneartikel' => $is_german ?
				'Hygieneartikel (Art. 16e EU-RL)' :
				'Hygiene products (Art. 16e EU Directive)',
			'widerruf_versiegelte_medien' => $is_german ?
				'Versiegelte Medien (Art. 16i EU-RL)' :
				'Sealed media (Art. 16i EU Directive)',
			'widerruf_digitale_inhalte' => $is_german ?
				'Digitale Inhalte (Art. 16m EU-RL)' :
				'Digital content (Art. 16m EU Directive)',
			'widerruf_dienstleistungen' => $is_german ?
				'Vollständig erbrachte Dienstleistungen (Art. 16a EU-RL)' :
				'Fully performed services (Art. 16a EU Directive)',
			'widerruf_presseprodukte' => $is_german ?
				'Zeitungen/Zeitschriften (Art. 16j EU-RL)' :
				'Press products (Art. 16j EU Directive)',
			'widerruf_termingebunden' => $is_german ?
				'Termingebundene Leistungen (Art. 16l EU-RL)' :
				'Time-specific services (Art. 16l EU Directive)',
			'widerruf_untrennbar_vermischt' => $is_german ?
				'Untrennbar vermischte Waren (Art. 16f EU-RL)' :
				'Inseparably mixed goods (Art. 16f EU Directive)',
			'widerruf_versteigerungen' => $is_german ?
				'Öffentliche Versteigerungen (Art. 16k EU-RL)' :
				'Public auctions (Art. 16k EU Directive)',
			'widerruf_notdienste' => $is_german ?
				'Notdienste/Reparaturen (Art. 16h EU-RL)' :
				'Emergency services/repairs (Art. 16h EU Directive)'
		);
		
		if ( isset( $premium_reasons[ $product_type ] ) ) {
			return $premium_reasons[ $product_type ];
		}
		
		// Default reasons based on product characteristics
		if ( self::is_product_in_exceptions_category( $product->get_id() ) ) {
			return $is_german ? 
				'Produkt in Widerrufsrecht-Ausnahmen Kategorie' : 
				'Product in withdrawal exceptions category';
		}
		
		$product_type = $product->get_type();
		switch ( $product_type ) {
			case 'booking':
			case 'accommodation-booking':
				return $is_german ? 
					'Dienstleistungsvertrag mit festem Termin' : 
					'Service contract with fixed date';
			
			default:
				return $is_german ? 
					'Gesetzliche Ausnahme vom Widerrufsrecht' : 
					'Legal exception from withdrawal right';
		}
	}
	
	/**
	 * Create withdrawal exceptions product category
	 */
	private static function create_withdrawal_exceptions_category(): void {
		// Check if WooCommerce is active
		if ( ! taxonomy_exists( 'product_cat' ) ) {
			return;
		}
		
		$locale = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		
		// Category name and slug
		$cat_name = $is_german ? 'Widerrufsrecht-Ausnahmen' : 'Withdrawal Exceptions';
		$cat_slug = 'widerrufsrecht-ausnahmen';
		$cat_description = $is_german ? 
			'Produkte in dieser Kategorie sind automatisch vom Widerrufsrecht ausgeschlossen. Diese Kategorie wird vom Widerrufsrecht-Button Plugin verwaltet.' : 
			'Products in this category are automatically excluded from withdrawal rights. This category is managed by the Withdrawal Button Plugin.';
		
		// Check if category already exists
		$existing_term = term_exists( $cat_slug, 'product_cat' );
		
		if ( ! $existing_term ) {
			// Create the category
			$result = wp_insert_term(
				$cat_name,
				'product_cat',
				array(
					'slug' => $cat_slug,
					'description' => $cat_description,
				)
			);
			
			if ( ! is_wp_error( $result ) ) {
				// Store the category ID in options for later reference
				update_option( 'widerrufsrecht_exceptions_category_id', $result['term_id'] );
				
				// Add custom meta to identify this as plugin-managed category
				update_term_meta( $result['term_id'], '_widerrufsrecht_managed', 'yes' );
				update_term_meta( $result['term_id'], '_widerrufsrecht_plugin_version', WIDERRUFSRECHT_BUTTON_VERSION );
			}
		} else {
			// Category exists, store its ID
			if ( is_array( $existing_term ) ) {
				update_option( 'widerrufsrecht_exceptions_category_id', $existing_term['term_id'] );
				update_term_meta( $existing_term['term_id'], '_widerrufsrecht_managed', 'yes' );
			}
		}
	}
	
	/**
	 * Remove withdrawal exceptions category and reassign products
	 */
	private static function remove_withdrawal_exceptions_category(): void {
		// Get the category ID from options
		$category_id = get_option( 'widerrufsrecht_exceptions_category_id' );
		
		if ( ! $category_id ) {
			// Try to find by slug as fallback
			$term = get_term_by( 'slug', 'widerrufsrecht-ausnahmen', 'product_cat' );
			if ( $term ) {
				$category_id = $term->term_id;
			}
		}
		
		if ( $category_id ) {
			// Get all products in this category
			$args = array(
				'post_type' => 'product',
				'posts_per_page' => -1,
				'tax_query' => array(
					array(
						'taxonomy' => 'product_cat',
						'field' => 'term_id',
						'terms' => $category_id,
					),
				),
				'fields' => 'ids',
			);
			
			$products = get_posts( $args );
			
			// Get default WooCommerce category (usually "Uncategorized")
			$default_cat = get_option( 'default_product_cat' );
			
			if ( ! $default_cat ) {
				// Try to find or create uncategorized
				$uncategorized = get_term_by( 'slug', 'uncategorized', 'product_cat' );
				if ( ! $uncategorized ) {
					$locale = get_locale();
					$is_german = strpos( $locale, 'de_' ) === 0;
					$uncategorized_name = $is_german ? 'Unkategorisiert' : 'Uncategorized';
					
					$result = wp_insert_term( $uncategorized_name, 'product_cat', array( 'slug' => 'uncategorized' ) );
					if ( ! is_wp_error( $result ) ) {
						$default_cat = $result['term_id'];
					}
				} else {
					$default_cat = $uncategorized->term_id;
				}
			}
			
			// Reassign products to default category
			if ( $default_cat && ! empty( $products ) ) {
				foreach ( $products as $product_id ) {
					// Remove from withdrawal exceptions category
					wp_remove_object_terms( $product_id, $category_id, 'product_cat' );
					
					// Add to default category if not already assigned to any category
					$current_cats = wp_get_object_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
					if ( empty( $current_cats ) ) {
						wp_set_object_terms( $product_id, $default_cat, 'product_cat', true );
					}
				}
			}
			
			// Delete the category
			wp_delete_term( $category_id, 'product_cat' );
			
			// Remove from options
			delete_option( 'widerrufsrecht_exceptions_category_id' );
		}
	}
	
	/**
	 * Check if a product is in the withdrawal exceptions category
	 * 
	 * @param int $product_id Product ID
	 * @return bool
	 */
	public static function is_product_in_exceptions_category( int $product_id ): bool {
		$category_id = get_option( 'widerrufsrecht_exceptions_category_id' );
		
		if ( ! $category_id ) {
			return false;
		}
		
		return has_term( $category_id, 'product_cat', $product_id );
	}
	
	/**
	 * Show admin notice about category creation (only once after activation)
	 */
	public static function show_category_creation_notice(): void {
		// Only show once and only if we just created the category
		if ( get_transient( 'widerrufsrecht_category_notice_shown' ) ) {
			return;
		}
		
		$category_id = get_option( 'widerrufsrecht_exceptions_category_id' );
		if ( ! $category_id ) {
			return;
		}
		
		$locale = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		$category_name = $is_german ? 'Widerrufsrecht-Ausnahmen' : 'Withdrawal Exceptions';
		
		$message = $is_german ? 
			sprintf( 
				'<strong>Widerrufsrecht-Button Plugin:</strong> Die Produktkategorie "%s" wurde automatisch erstellt. Alle Produkte in dieser Kategorie sind automatisch vom Widerrufsrecht ausgeschlossen. <a href="%s" target="_blank">Kategorie verwalten</a>',
				$category_name,
				admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' )
			) : 
			sprintf( 
				'<strong>Withdrawal Button Plugin:</strong> The product category "%s" has been created automatically. All products in this category are automatically excluded from withdrawal rights. <a href="%s" target="_blank">Manage category</a>',
				$category_name,
				admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' )
			);
		
		echo '<div class="notice notice-success is-dismissible">';
		echo '<p>' . wp_kses_post( $message ) . '</p>';
		echo '</div>';
		
		// Set transient to prevent showing again (expires in 7 days)
		set_transient( 'widerrufsrecht_category_notice_shown', true, 7 * DAY_IN_SECONDS );
	}

	/**
	 * Add minimal button styles safely without header conflicts
	 */
	public function add_minimal_button_styles(): void {
		$options = get_option( 'widerrufsrecht_button_options', array() );
		
		$width = absint( $options['button_width_px'] ?? 220 );
		$height = absint( $options['button_height_px'] ?? 48 );
		$bg_color = sanitize_hex_color( $options['button_bg_color'] ?? '#6F42BF' );
		$hover_color = sanitize_hex_color( $options['button_hover_color'] ?? '#8E43AD' );
		
		// Ensure we have valid colors
		if ( empty( $bg_color ) ) {
			$bg_color = '#6F42BF';
		}
		if ( empty( $hover_color ) ) {
			$hover_color = '#8E43AD';
		}
		
		$css = "
		.widerruf-btn {
			width: {$width}px !important;
			height: {$height}px !important;
			line-height: " . ($height - 24) . "px !important;
			max-width: 100%;
			background-color: {$bg_color} !important;
			border: none !important;
			color: white !important;
			padding: 12px 24px !important;
			font-size: 16px !important;
			font-weight: 600 !important;
			border-radius: 4px !important;
			cursor: pointer !important;
			text-align: center !important;
			text-decoration: none !important;
			display: inline-block !important;
			transition: background-color 0.3s ease !important;
			box-sizing: border-box !important;
		}
		
		.widerruf-btn:hover {
			background-color: {$hover_color} !important;
			color: white !important;
			text-decoration: none !important;
		}
		";
		
		wp_add_inline_style( 'wp-block-library', $css );
	}
}