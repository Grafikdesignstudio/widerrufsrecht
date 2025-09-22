<?php
/**
 * Premium Product Types for Withdrawal Exemptions
 * Implements EU Directive 2011/83/EU Article 16 exemptions
 *
 * @package DKT\Widerrufsrecht\Legal
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Legal;

class PremiumProductTypes {

	/**
	 * Premium product types with EU legal basis
	 */
	private array $premium_types = [
		'widerruf_massanfertigungen'    => [
			'label'       => 'Maßanfertigungen',
			'description' => 'Nach Kundenspezifikation gefertigte oder eindeutig personalisierte Waren',
			'eu_article'  => 'Art. 16 Abs. 1 lit. c EU-Verbraucherrechte-RL',
			'color'       => '#e74c3c',
			'examples'    => [ 'Maßgeschneiderte Kleidung', 'Personalisierte Möbel', 'Gravierte Schmuckstücke' ],
		],
		'widerruf_verderbliche_waren'   => [
			'label'       => 'Verderbliche Waren',
			'description' => 'Waren, die schnell verderben können oder deren Verfallsdatum schnell überschritten würde',
			'eu_article'  => 'Art. 16 Abs. 1 lit. a EU-Verbraucherrechte-RL',
			'color'       => '#27ae60',
			'examples'    => [ 'Frische Lebensmittel', 'Blumen', 'Medikamente mit kurzer Haltbarkeit' ],
		],
		'widerruf_hygieneartikel'       => [
			'label'       => 'Hygieneartikel',
			'description' => 'Waren, die aus Gründen des Gesundheitsschutzes oder der Hygiene nicht zur Rückgabe geeignet sind',
			'eu_article'  => 'Art. 16 Abs. 1 lit. a EU-Verbraucherrechte-RL',
			'color'       => '#3498db',
			'examples'    => [ 'Kosmetika', 'Unterwäsche', 'Piercing-Schmuck', 'Kontaktlinsen' ],
		],
		'widerruf_versiegelte_medien'   => [
			'label'       => 'Audio/Video/Software (versiegelt)',
			'description' => 'Versiegelte Ton- oder Videoaufnahmen oder Computersoftware, wenn sie nach Lieferung entsiegelt wurden',
			'eu_article'  => 'Art. 16 Abs. 1 lit. f EU-Verbraucherrechte-RL',
			'color'       => '#9b59b6',
			'examples'    => [ 'DVDs/Blu-rays', 'Videospiele', 'Software-Pakete', 'Hörbücher' ],
		],
		'widerruf_digitale_inhalte'     => [
			'label'       => 'Digitale Inhalte (Downloads/Streaming)',
			'description' => 'Digitale Inhalte, die nicht auf einem körperlichen Datenträger geliefert werden, wenn die Leistung begonnen hat',
			'eu_article'  => 'Art. 16 Abs. 1 lit. m EU-Verbraucherrechte-RL',
			'color'       => '#34495e',
			'examples'    => [ 'E-Books', 'Musik-Downloads', 'Streaming-Abos', 'Online-Kurse' ],
		],
		'widerruf_dienstleistungen'     => [
			'label'       => 'Dienstleistungen (vollständig erbracht)',
			'description' => 'Dienstleistungsverträge, wenn die Dienstleistung vollständig erbracht wurde und die Ausführung mit ausdrücklicher Zustimmung begonnen hat',
			'eu_article'  => 'Art. 16 Abs. 1 lit. a EU-Verbraucherrechte-RL',
			'color'       => '#f39c12',
			'examples'    => [ 'Beratungsleistungen', 'Reinigungsdienste', 'Reparaturen', 'Online-Services' ],
		],
		'widerruf_presseprodukte'       => [
			'label'       => 'Presseprodukte',
			'description' => 'Zeitungen, Zeitschriften oder Illustrierte, außer bei Abonnement-Verträgen',
			'eu_article'  => 'Art. 16 Abs. 1 lit. j EU-Verbraucherrechte-RL',
			'color'       => '#95a5a6',
			'examples'    => [ 'Tageszeitungen', 'Magazine', 'Fachzeitschriften' ],
		],
		'widerruf_termingebunden'       => [
			'label'       => 'Termingebundene Leistungen',
			'description' => 'Waren oder Dienstleistungen für spezifische Termine oder Zeiträume (Freizeit, Beförderung, Beherbergung)',
			'eu_article'  => 'Art. 16 Abs. 1 lit. h EU-Verbraucherrechte-RL',
			'color'       => '#e67e22',
			'examples'    => [ 'Konzerttickets', 'Flugbuchungen', 'Hotelreservierungen', 'Event-Tickets' ],
		],
		'widerruf_untrennbar_vermischt' => [
			'label'       => 'Untrennbar vermischte Waren',
			'description' => 'Waren, die nach der Lieferung untrennbar mit anderen Gütern vermischt wurden',
			'eu_article'  => 'Art. 16 Abs. 1 lit. d EU-Verbraucherrechte-RL',
			'color'       => '#1abc9c',
			'examples'    => [ 'Farben', 'Öle', 'Chemikalien', 'Baustoffe zum Mischen' ],
		],
		'widerruf_versteigerungen'      => [
			'label'       => 'Öffentliche Versteigerungen',
			'description' => 'Verträge, die im Rahmen einer öffentlichen Versteigerung geschlossen wurden',
			'eu_article'  => 'Art. 16 Abs. 1 lit. k EU-Verbraucherrechte-RL',
			'color'       => '#8e44ad',
			'examples'    => [ 'Auktionshäuser', 'Online-Auktionen', 'Zwangsversteigerungen' ],
		],
		'widerruf_notdienste'           => [
			'label'       => 'Dringende Reparaturen/Wartungen',
			'description' => 'Dringende Reparatur- und Instandhaltungsarbeiten, die der Verbraucher ausdrücklich verlangt hat',
			'eu_article'  => 'Art. 16 Abs. 1 lit. i EU-Verbraucherrechte-RL',
			'color'       => '#c0392b',
			'examples'    => [ 'Notfall-Reparaturen', '24h-Services', 'Rohrreinigung', 'Schlüsseldienst' ],
		],
	];

	public function init(): void {
		// Register product types on plugin activation
		register_activation_hook( WIDERRUFSRECHT_BUTTON_FILE, array( $this, 'create_premium_product_types' ) );
		register_deactivation_hook( WIDERRUFSRECHT_BUTTON_FILE, array( $this, 'remove_premium_product_types' ) );

		// Check and ensure product types exist on each admin load
		add_action( 'admin_init', array( $this, 'ensure_premium_product_types_exist' ) );

		// Add product type selector in admin
		add_filter( 'product_type_selector', array( $this, 'add_product_type_selector' ) );
		add_filter( 'woocommerce_product_class', array( $this, 'get_product_class' ), 10, 2 );

		// Handle product type saving with lower priority to run after ProductWithdrawalMeta
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_premium_product_type' ), 20, 1 );
		add_action( 'save_post', array( $this, 'handle_product_type_save' ), 20, 2 );

		// Ensure product type is loaded correctly in admin
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'preserve_premium_product_type' ) );

		// Integrate with withdrawal logic
		add_filter( 'widerrufsrecht_is_product_exempt', array( $this, 'check_product_exemption' ), 10, 2 );

		// Admin enhancements
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

		// Ensure pricing fields are available for premium types
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'ensure_pricing_tab_visibility' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'ensure_pricing_fields_visibility' ) );

		// AJAX handlers
		add_action( 'wp_ajax_widerrufsrecht_get_exemption_data', array( $this, 'ajax_get_exemption_data' ) );
		add_action( 'wp_ajax_widerrufsrecht_get_exemption_stats', array( $this, 'ajax_get_exemption_stats' ) );
		add_action( 'wp_ajax_widerrufsrecht_save_exempt_reason', array( $this, 'ajax_save_exempt_reason' ) );
	}

	/**
	 * Ensure premium product types exist (called on admin_init)
	 */
	public function ensure_premium_product_types_exist(): void {
		// Check if types are already registered
		$created_types = get_option( 'widerrufsrecht_created_premium_types', array() );

		// If no types are registered, create them
		if ( empty( $created_types ) ) {
			$this->create_premium_product_types();
		}
	}

	/**
	 * Create premium product types on plugin activation and restore assignments
	 */
	public function create_premium_product_types(): void {
		global $wpdb;

		// Store created types for cleanup
		$created_types = array();

		foreach ( $this->premium_types as $type_key => $type_data ) {
			// Store type data in options instead of taxonomy terms
			// WooCommerce product types are handled differently
			$created_types[] = $type_key;
		}

		// Store list of created types for cleanup
		update_option( 'widerrufsrecht_created_premium_types', $created_types );

		// RESTORE STORED ASSIGNMENTS from previous deactivation
		$stored_assignments = get_option( 'widerrufsrecht_stored_premium_assignments', array() );
		$restored_count     = 0;

		if ( ! empty( $stored_assignments ) ) {
			foreach ( $stored_assignments as $product_id => $premium_type ) {
				// Verify product still exists and premium type is valid
				if ( get_post( $product_id ) && isset( $this->premium_types[ $premium_type ] ) ) {
					// Restore premium type
					update_post_meta( $product_id, '_product_type', $premium_type );

					// AUTOMATICALLY re-exclude (new simplified logic)
					update_post_meta( $product_id, '_withdrawal_excluded', 'yes' );
					update_post_meta( $product_id, '_withdrawal_exclusion_type', $this->get_exclusion_type_for_premium_type( $premium_type ) );

					// Add back to exceptions category
					$exceptions_category_id = get_option( 'widerrufsrecht_exceptions_category_id' );
					if ( $exceptions_category_id ) {
						wp_set_object_terms( $product_id, intval( $exceptions_category_id ), 'product_cat', true );
					}

					++$restored_count;
				}
			}

			// Clean up stored assignments after restoration
			delete_option( 'widerrufsrecht_stored_premium_assignments' );
		}

		// Create database table for exemption logs
		$this->create_exemption_log_table();

		// Log creation and restoration
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'Widerrufsrecht Plugin: Created ' . count( $created_types ) . " premium product types and restored {$restored_count} product assignments" );
		}
	}

	/**
	 * Store premium product assignments before deactivation
	 */
	public function remove_premium_product_types(): void {
		$created_types = get_option( 'widerrufsrecht_created_premium_types', array() );

		if ( empty( $created_types ) ) {
			return;
		}

		global $wpdb;
		$reassigned_products = 0;
		$stored_assignments  = array();

		foreach ( $created_types as $type_key ) {
			// Find all products with this type and STORE their assignments
			$products = get_posts(
				array(
					'post_type'      => 'product',
					'meta_query'     => array(
						array(
							'key'   => '_product_type',
							'value' => $type_key,
						),
					),
					'posts_per_page' => -1,
					'fields'         => 'ids',
				)
			);

			// Store assignments for restoration
			foreach ( $products as $product_id ) {
				$stored_assignments[ $product_id ] = $type_key;
			}

			// Reassign products to 'simple' type temporarily
			foreach ( $products as $product_id ) {
				update_post_meta( $product_id, '_product_type', 'simple' );
				// Remove exclusion status temporarily
				update_post_meta( $product_id, '_withdrawal_excluded', 'no' );
				delete_post_meta( $product_id, '_withdrawal_exclusion_type' );
				++$reassigned_products;
			}
		}

		// STORE ASSIGNMENTS for restoration on reactivation
		update_option( 'widerrufsrecht_stored_premium_assignments', $stored_assignments );

		// Clean up types (but keep assignments for restoration)
		delete_option( 'widerrufsrecht_created_premium_types' );

		// Log cleanup but indicate assignments are stored
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( "Widerrufsrecht Plugin: Temporarily removed premium product types and stored {$reassigned_products} assignments for restoration" );
		}
	}

	/**
	 * Add premium types to product type selector
	 */
	public function add_product_type_selector( array $types ): array {
		$created_types = get_option( 'widerrufsrecht_created_premium_types', array() );

		foreach ( $created_types as $type_key ) {
			if ( isset( $this->premium_types[ $type_key ] ) ) {
				$type_data          = $this->premium_types[ $type_key ];
				$types[ $type_key ] = $type_data['label'] . ' (Kein Widerruf)';
			}
		}

		return $types;
	}

	/**
	 * Override product class for premium types
	 */
	public function get_product_class( string $classname, string $product_type ): string {
		if ( $this->is_premium_exempt_type( $product_type ) ) {
			// Return WC_Product_Simple for all premium types (they behave like simple products)
			return 'WC_Product_Simple';
		}

		return $classname;
	}

	/**
	 * Save premium product type when product is saved
	 */
	public function save_premium_product_type( int $product_id ): void {
		// Get the current product type from database
		$current_type = get_post_meta( $product_id, '_product_type', true );

		// Check both standard field and our backup field for new type
		$new_product_type = '';

		if ( isset( $_POST['premium_product_type'] ) ) {
			$new_product_type = sanitize_text_field( $_POST['premium_product_type'] );
		} elseif ( isset( $_POST['product-type'] ) ) {
			$new_product_type = sanitize_text_field( $_POST['product-type'] );
		}

		// FALLBACK: If no product type is sent but we had a premium type, preserve it
		if ( empty( $new_product_type ) && $this->is_premium_exempt_type( $current_type ) ) {
			$new_product_type = $current_type;
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( "Product $product_id: No product type in POST, preserving existing premium type: $current_type" );
			}
		}

		// ADDITIONAL CHECK: If a premium type is being changed to 'simple', ask if this is intentional
		if ( $this->is_premium_exempt_type( $current_type ) && $new_product_type === 'simple' ) {
			// Check if this was an intentional change via our specific field
			if ( ! isset( $_POST['intentional_premium_to_simple'] ) ) {
				// Preserve the premium type instead of changing to simple
				$new_product_type = $current_type;
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( "Product $product_id: Prevented unintentional change from premium type '$current_type' to 'simple'" );
				}
			}
		}

		if ( empty( $new_product_type ) ) {
			return;
		}

		// Check if we're changing FROM a premium type TO a regular type
		if ( $this->is_premium_exempt_type( $current_type ) && ! $this->is_premium_exempt_type( $new_product_type ) ) {
			// Clean up all withdrawal exclusion data when changing from premium to regular
			update_post_meta( $product_id, '_product_type', $new_product_type );
			delete_post_meta( $product_id, '_withdrawal_excluded' );
			delete_post_meta( $product_id, '_withdrawal_exclusion_type' );
			delete_post_meta( $product_id, '_withdrawal_custom_reason' );

			// Remove from withdrawal exceptions category
			$exceptions_category_id = get_option( 'widerrufsrecht_exceptions_category_id' );
			if ( $exceptions_category_id ) {
				wp_remove_object_terms( $product_id, intval( $exceptions_category_id ), 'product_cat' );
			}

			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {

				error_log( "Product $product_id changed from premium type '$current_type' to regular type '$new_product_type' - withdrawal exclusion data cleared" );

			}
			return;
		}

		// Check if it's one of our premium types
		if ( $this->is_premium_exempt_type( $new_product_type ) ) {
			// Save the premium type
			update_post_meta( $product_id, '_product_type', $new_product_type );

			// NEW SIMPLIFIED LOGIC: Premium types are AUTOMATICALLY excluded
			update_post_meta( $product_id, '_withdrawal_excluded', 'yes' );
			update_post_meta( $product_id, '_withdrawal_exclusion_type', $this->get_exclusion_type_for_premium_type( $new_product_type ) );

			// Set default display settings if not already set
			$show_on_product  = get_post_meta( $product_id, '_withdrawal_show_on_product', true );
			$show_on_checkout = get_post_meta( $product_id, '_withdrawal_show_on_checkout', true );

			if ( $show_on_product === '' ) {
				update_post_meta( $product_id, '_withdrawal_show_on_product', 'yes' );
			}
			if ( $show_on_checkout === '' ) {
				update_post_meta( $product_id, '_withdrawal_show_on_checkout', 'yes' );
			}

			// Clean up old manual settings
			delete_post_meta( $product_id, '_withdrawal_custom_reason' );

			// Add to withdrawal exceptions category
			$exceptions_category_id = get_option( 'widerrufsrecht_exceptions_category_id' );
			if ( $exceptions_category_id ) {
				wp_set_object_terms( $product_id, intval( $exceptions_category_id ), 'product_cat', true );
			}

			// Log the exemption assignment
			$this->log_exemption_assignment( $product_id, $new_product_type );

			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {

				error_log( "Premium product type saved: $new_product_type for product $product_id - AUTOMATICALLY EXCLUDED" );

			}
		} else {
			// Regular product type - just save it
			update_post_meta( $product_id, '_product_type', $new_product_type );
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( "Regular product type saved: $new_product_type for product $product_id" );
			}
		}
	}

	/**
	 * Handle product type saving on general save_post hook
	 */
	public function handle_product_type_save( int $post_id, $post ): void {
		if ( $post->post_type !== 'product' ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$this->save_premium_product_type( $post_id );
	}

	/**
	 * Get exclusion type for premium product type
	 */
	private function get_exclusion_type_for_premium_type( string $premium_type ): string {
		$mapping = array(
			'widerruf_massanfertigungen'    => 'custom_products',
			'widerruf_verderbliche_waren'   => 'perishable_goods',
			'widerruf_hygieneartikel'       => 'hygiene_products',
			'widerruf_versiegelte_medien'   => 'audio_video_software',
			'widerruf_digitale_inhalte'     => 'digital_content',
			'widerruf_dienstleistungen'     => 'services',
			'widerruf_presseprodukte'       => 'press_products',
			'widerruf_termingebunden'       => 'scheduled_services',
			'widerruf_untrennbar_vermischt' => 'mixed_goods',
			'widerruf_versteigerungen'      => 'public_auctions',
			'widerruf_notdienste'           => 'urgent_repairs',
		);

		return $mapping[ $premium_type ] ?? 'custom';
	}

	/**
	 * Check if product type is a premium exempt type
	 */
	public function is_premium_exempt_type( string $product_type ): bool {
		return array_key_exists( $product_type, $this->premium_types );
	}

	/**
	 * Preserve premium product type in admin form
	 */
	public function preserve_premium_product_type(): void {
		global $post;
		if ( ! $post || $post->post_type !== 'product' ) {
			return;
		}

		$product_type = get_post_meta( $post->ID, '_product_type', true );
		if ( $this->is_premium_exempt_type( $product_type ) ) {
			// Force the correct type to be selected in the dropdown
			echo '<script type="text/javascript">
				jQuery(document).ready(function($) {
					var premiumType = "' . esc_js( $product_type ) . '";
					
					// Set the correct premium type in the dropdown
					$("#product-type").val(premiumType);
					
					// Mark as preserved to prevent overriding
					$("#product-type").attr("data-premium-preserved", "true");
					
					// Trigger change event to update the display
					$("#product-type").trigger("change");
					
					// Monitor for changes that would reset to simple
					$("#product-type").on("change", function() {
						var newValue = $(this).val();
						if (newValue === "simple" && $(this).attr("data-premium-preserved") === "true") {
							// Ask for confirmation before changing from premium to simple
							if (!confirm("Möchten Sie wirklich die Premium-Produktgruppe entfernen und zu einem einfachen Produkt wechseln?")) {
								// Revert to premium type
								$(this).val(premiumType);
								return false;
							} else {
								// User confirmed, add hidden field to indicate intentional change
								if (!$("input[name=\"intentional_premium_to_simple\"]").length) {
									$("<input>").attr({
										type: "hidden",
										name: "intentional_premium_to_simple",
										value: "1"
									}).appendTo("#post");
								}
							}
						}
					});
					
					// Log for debugging
					console.log("Premium type preserved: " + premiumType);
				});
				
				// Also override form submission to ensure premium type is sent
				jQuery(document).on("submit", "#post", function() {
					var currentType = jQuery("#product-type").val();
					if (currentType && currentType.startsWith("widerruf_")) {
						// Ensure the premium type is included in form data
						if (!jQuery("input[name=\"premium_product_type\"]").length) {
							jQuery("<input>").attr({
								type: "hidden",
								name: "premium_product_type",
								value: currentType
							}).appendTo("#post");
						}
						console.log("Premium type will be saved: " + currentType);
					}
				});
			</script>';
		}
	}

	/**
	 * Check if product is exempt from withdrawal - SIMPLIFIED LOGIC
	 */
	public function check_product_exemption( bool $is_exempt, \WC_Product $product ): bool {
		$product_type = $product->get_type();

		// Premium types are ALWAYS exempt - no additional checks needed
		if ( $this->is_premium_exempt_type( $product_type ) ) {
			return true;
		}

		return $is_exempt;
	}


	/**
	 * Enqueue admin assets
	 */
	public function enqueue_admin_assets( string $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ) ) ) {
			return;
		}

		global $post;
		if ( ! $post || $post->post_type !== 'product' ) {
			return;
		}

		wp_enqueue_style(
			'widerrufsrecht-premium-types',
			plugin_dir_url( dirname( __DIR__ ) ) . 'assets/css/premium-product-types.css',
			array(),
			'1.0.0'
		);

		wp_enqueue_script(
			'widerrufsrecht-premium-types',
			plugin_dir_url( dirname( __DIR__ ) ) . 'assets/js/premium-product-types.js',
			array( 'jquery', 'wc-admin-product-meta-boxes' ),
			'1.0.0',
			true
		);

		wp_localize_script(
			'widerrufsrecht-premium-types',
			'widerrufsrechtPremiumTypes',
			array(
				'types'   => $this->premium_types,
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'widerrufsrecht_premium_types' ),
			)
		);
	}

	/**
	 * Create exemption log table
	 */
	private function create_exemption_log_table(): void {
		global $wpdb;

		$table_name = $wpdb->prefix . 'widerrufsrecht_exemption_log';

		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE $table_name (
			id mediumint(9) NOT NULL AUTO_INCREMENT,
			product_id bigint(20) NOT NULL,
			exemption_type varchar(100) NOT NULL,
			assigned_date datetime DEFAULT CURRENT_TIMESTAMP,
			eu_article varchar(255) DEFAULT NULL,
			reason text DEFAULT NULL,
			admin_user_id bigint(20) DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY product_id (product_id),
			KEY exemption_type (exemption_type),
			KEY assigned_date (assigned_date)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Log exemption assignment
	 */
	private function log_exemption_assignment( int $product_id, string $exemption_type ): void {
		if ( ! $this->is_premium_exempt_type( $exemption_type ) ) {
			return;
		}

		global $wpdb;

		$type_data       = $this->premium_types[ $exemption_type ];
		$current_user_id = get_current_user_id();

		$wpdb->insert(
			$wpdb->prefix . 'widerrufsrecht_exemption_log',
			array(
				'product_id'     => $product_id,
				'exemption_type' => $exemption_type,
				'eu_article'     => $type_data['eu_article'],
				'reason'         => get_post_meta( $product_id, '_withdrawal_exempt_reason', true ),
				'admin_user_id'  => $current_user_id ?: null,
			),
			array( '%d', '%s', '%s', '%s', '%d' )
		);
	}

	/**
	 * Get all premium types
	 */
	public function get_premium_types(): array {
		return $this->premium_types;
	}

	/**
	 * Get exemption statistics
	 */
	public function get_exemption_stats(): array {
		global $wpdb;

		$stats = array();

		foreach ( $this->premium_types as $type_key => $type_data ) {
			$count = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->posts} p 
				 INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id 
				 WHERE p.post_type = 'product' 
				 AND p.post_status = 'publish' 
				 AND pm.meta_key = '_product_type' 
				 AND pm.meta_value = %s",
					$type_key
				)
			);

			$stats[ $type_key ] = array(
				'label' => $type_data['label'],
				'count' => (int) $count,
				'color' => $type_data['color'],
			);
		}

		return $stats;
	}

	/**
	 * Generate customer information text for exemption
	 */
	public function get_customer_exemption_notice( string $exemption_type ): string {
		if ( ! isset( $this->premium_types[ $exemption_type ] ) ) {
			return '';
		}

		$type_data = $this->premium_types[ $exemption_type ];
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		if ( $is_german ) {
			return sprintf(
				'<strong>Kein Widerrufsrecht:</strong> %s<br><small>Rechtliche Grundlage: %s</small>',
				$type_data['description'],
				$type_data['eu_article']
			);
		} else {
			return sprintf(
				'<strong>No withdrawal right:</strong> %s<br><small>Legal basis: %s</small>',
				$type_data['description'],
				$type_data['eu_article']
			);
		}
	}

	/**
	 * AJAX handler for getting exemption data
	 */
	public function ajax_get_exemption_data(): void {
		check_ajax_referer( 'widerrufsrecht_premium_types', 'nonce' );

		if ( ! current_user_can( 'edit_products' ) ) {
			wp_die( -1 );
		}

		$product_id = absint( $_POST['product_id'] ?? 0 );

		if ( ! $product_id ) {
			wp_send_json_error( 'Invalid product ID' );
		}

		// Get exemption history from log
		global $wpdb;
		$history = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}widerrufsrecht_exemption_log 
			 WHERE product_id = %d 
			 ORDER BY assigned_date DESC 
			 LIMIT 10",
				$product_id
			)
		);

		// Format history data
		$formatted_history = array();
		foreach ( $history as $entry ) {
			$user                = get_userdata( $entry->admin_user_id );
			$formatted_history[] = array(
				'date'   => date_i18n( get_option( 'date_format' ), strtotime( $entry->assigned_date ) ),
				'type'   => $this->premium_types[ $entry->exemption_type ]['label'] ?? $entry->exemption_type,
				'reason' => $entry->reason,
				'user'   => $user ? $user->display_name : 'System',
			);
		}

		wp_send_json_success(
			array(
				'history' => $formatted_history,
			)
		);
	}

	/**
	 * AJAX handler for getting exemption statistics
	 */
	public function ajax_get_exemption_stats(): void {
		check_ajax_referer( 'widerrufsrecht_premium_types', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( -1 );
		}

		$stats = $this->get_exemption_stats();
		wp_send_json_success( $stats );
	}

	/**
	 * AJAX handler for saving exempt reason
	 */
	public function ajax_save_exempt_reason(): void {
		check_ajax_referer( 'widerrufsrecht_premium_types', 'nonce' );

		if ( ! current_user_can( 'edit_products' ) ) {
			wp_die( -1 );
		}

		$product_id = absint( $_POST['product_id'] ?? 0 );
		$reason     = sanitize_textarea_field( $_POST['reason'] ?? '' );

		if ( ! $product_id ) {
			wp_send_json_error( 'Invalid product ID' );
		}

		update_post_meta( $product_id, '_withdrawal_exempt_reason', $reason );

		wp_send_json_success(
			array(
				'message' => 'Reason saved successfully',
			)
		);
	}

	/**
	 * Ensure pricing tab is always visible for premium types
	 */
	public function ensure_pricing_tab_visibility( array $tabs ): array {
		global $post;

		if ( ! $post || $post->post_type !== 'product' ) {
			return $tabs;
		}

		$product_type = get_post_meta( $post->ID, '_product_type', true );

		if ( $this->is_premium_exempt_type( $product_type ) ) {
			// Ensure general tab is always visible and has pricing class
			if ( isset( $tabs['general'] ) ) {
				$tabs['general']['class'][] = 'show_if_simple';
				$tabs['general']['class'][] = 'show_if_external';
				$tabs['general']['class'][] = 'show_if_variable';
				$tabs['general']['class']   = array_unique( $tabs['general']['class'] );
			}
		}

		return $tabs;
	}

	/**
	 * Ensure pricing fields are visible for premium types
	 */
	public function ensure_pricing_fields_visibility(): void {
		global $post;

		if ( ! $post || $post->post_type !== 'product' ) {
			return;
		}

		$product_type = get_post_meta( $post->ID, '_product_type', true );

		if ( $this->is_premium_exempt_type( $product_type ) ) {
			// Add inline CSS to force pricing fields visibility
			echo '<style type="text/css">
				.product_data_tabs .general_options .options_group.pricing,
				.product_data_tabs .general_options ._regular_price_field,
				.product_data_tabs .general_options ._sale_price_field,
				.product_data_tabs .general_options ._price_field,
				.product_data_tabs .inventory_options {
					display: block !important;
				}
				.product_data_tabs .general_tab {
					display: list-item !important;
				}
			</style>';
		}
	}
}
