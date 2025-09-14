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
use DKT\Widerrufsrecht\Frontend\OnlineWithdrawal;
use DKT\Widerrufsrecht\Frontend\WithdrawalCountdown;
use DKT\Widerrufsrecht\Frontend\PersistentButton;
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
	private ?FormRenderer $form_renderer = null;
	private ?OnlineWithdrawal $online_withdrawal = null;
	private ?WithdrawalCountdown $withdrawal_countdown = null;
	private ?PersistentButton $persistent_button = null;

	public function __construct() {
		self::$instance = $this;
	}

	public static function get_instance(): ?Plugin {
		return self::$instance;
	}

	public function init(): void {
		// Set security headers early
		add_action( 'send_headers', array( 'DKT\Widerrufsrecht\Security\SecurityValidator', 'set_security_headers' ), 5 );
		
		// Initialize secure sessions
		add_action( 'init', array( 'DKT\Widerrufsrecht\Security\SecurityValidator', 'secure_session_start' ), 1 );
		
		// Warte auf 'init' für WooCommerce-abhängige Komponenten
		add_action( 'init', array( $this, 'init_woocommerce_components' ), 15 );
		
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

		// Nicht-WooCommerce abhängige Komponenten sofort initialisieren
		$styles = new Styles();
		$styles->init();
		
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

		// Initialize Premium Product Types first (needed for exemption logic)
		$premium_product_types = new PremiumProductTypes();
		$premium_product_types->init();

		$this->button_renderer = new ButtonRenderer();
		$this->button_renderer->init();

		$this->form_renderer = new FormRenderer();
		$this->form_renderer->init();
		
		$this->online_withdrawal = new OnlineWithdrawal();
		$this->online_withdrawal->init();
		
		$this->withdrawal_countdown = new WithdrawalCountdown();
		$this->withdrawal_countdown->init();
		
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
		
		// Check product meta for withdrawal exclusion
		$excluded = get_post_meta( $product->get_id(), '_withdrawal_excluded', true );
		if ( $excluded === 'yes' ) {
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
}