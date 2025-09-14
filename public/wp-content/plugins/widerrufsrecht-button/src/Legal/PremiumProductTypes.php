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
		'widerruf_massanfertigungen' => [
			'label' => 'Maßanfertigungen',
			'description' => 'Nach Kundenspezifikation gefertigte oder eindeutig personalisierte Waren',
			'eu_article' => 'Art. 16 Abs. 1 lit. c EU-Verbraucherrechte-RL',
			'color' => '#e74c3c',
			'examples' => ['Maßgeschneiderte Kleidung', 'Personalisierte Möbel', 'Gravierte Schmuckstücke'],
		],
		'widerruf_verderbliche_waren' => [
			'label' => 'Verderbliche Waren',
			'description' => 'Waren, die schnell verderben können oder deren Verfallsdatum schnell überschritten würde',
			'eu_article' => 'Art. 16 Abs. 1 lit. a EU-Verbraucherrechte-RL',
			'color' => '#27ae60',
			'examples' => ['Frische Lebensmittel', 'Blumen', 'Medikamente mit kurzer Haltbarkeit'],
		],
		'widerruf_hygieneartikel' => [
			'label' => 'Hygieneartikel',
			'description' => 'Waren, die aus Gründen des Gesundheitsschutzes oder der Hygiene nicht zur Rückgabe geeignet sind',
			'eu_article' => 'Art. 16 Abs. 1 lit. a EU-Verbraucherrechte-RL',
			'color' => '#3498db',
			'examples' => ['Kosmetika', 'Unterwäsche', 'Piercing-Schmuck', 'Kontaktlinsen'],
		],
		'widerruf_versiegelte_medien' => [
			'label' => 'Audio/Video/Software (versiegelt)',
			'description' => 'Versiegelte Ton- oder Videoaufnahmen oder Computersoftware, wenn sie nach Lieferung entsiegelt wurden',
			'eu_article' => 'Art. 16 Abs. 1 lit. f EU-Verbraucherrechte-RL',
			'color' => '#9b59b6',
			'examples' => ['DVDs/Blu-rays', 'Videospiele', 'Software-Pakete', 'Hörbücher'],
		],
		'widerruf_digitale_inhalte' => [
			'label' => 'Digitale Inhalte (Downloads/Streaming)',
			'description' => 'Digitale Inhalte, die nicht auf einem körperlichen Datenträger geliefert werden, wenn die Leistung begonnen hat',
			'eu_article' => 'Art. 16 Abs. 1 lit. m EU-Verbraucherrechte-RL',
			'color' => '#34495e',
			'examples' => ['E-Books', 'Musik-Downloads', 'Streaming-Abos', 'Online-Kurse'],
		],
		'widerruf_dienstleistungen' => [
			'label' => 'Dienstleistungen (vollständig erbracht)',
			'description' => 'Dienstleistungsverträge, wenn die Dienstleistung vollständig erbracht wurde und die Ausführung mit ausdrücklicher Zustimmung begonnen hat',
			'eu_article' => 'Art. 16 Abs. 1 lit. a EU-Verbraucherrechte-RL',
			'color' => '#f39c12',
			'examples' => ['Beratungsleistungen', 'Reinigungsdienste', 'Reparaturen', 'Online-Services'],
		],
		'widerruf_presseprodukte' => [
			'label' => 'Presseprodukte',
			'description' => 'Zeitungen, Zeitschriften oder Illustrierte, außer bei Abonnement-Verträgen',
			'eu_article' => 'Art. 16 Abs. 1 lit. j EU-Verbraucherrechte-RL',
			'color' => '#95a5a6',
			'examples' => ['Tageszeitungen', 'Magazine', 'Fachzeitschriften'],
		],
		'widerruf_termingebunden' => [
			'label' => 'Termingebundene Leistungen',
			'description' => 'Waren oder Dienstleistungen für spezifische Termine oder Zeiträume (Freizeit, Beförderung, Beherbergung)',
			'eu_article' => 'Art. 16 Abs. 1 lit. h EU-Verbraucherrechte-RL',
			'color' => '#e67e22',
			'examples' => ['Konzerttickets', 'Flugbuchungen', 'Hotelreservierungen', 'Event-Tickets'],
		],
		'widerruf_untrennbar_vermischt' => [
			'label' => 'Untrennbar vermischte Waren',
			'description' => 'Waren, die nach der Lieferung untrennbar mit anderen Gütern vermischt wurden',
			'eu_article' => 'Art. 16 Abs. 1 lit. d EU-Verbraucherrechte-RL',
			'color' => '#1abc9c',
			'examples' => ['Farben', 'Öle', 'Chemikalien', 'Baustoffe zum Mischen'],
		],
		'widerruf_versteigerungen' => [
			'label' => 'Öffentliche Versteigerungen',
			'description' => 'Verträge, die im Rahmen einer öffentlichen Versteigerung geschlossen wurden',
			'eu_article' => 'Art. 16 Abs. 1 lit. k EU-Verbraucherrechte-RL',
			'color' => '#8e44ad',
			'examples' => ['Auktionshäuser', 'Online-Auktionen', 'Zwangsversteigerungen'],
		],
		'widerruf_notdienste' => [
			'label' => 'Dringende Reparaturen/Wartungen',
			'description' => 'Dringende Reparatur- und Instandhaltungsarbeiten, die der Verbraucher ausdrücklich verlangt hat',
			'eu_article' => 'Art. 16 Abs. 1 lit. i EU-Verbraucherrechte-RL',
			'color' => '#c0392b',
			'examples' => ['Notfall-Reparaturen', '24h-Services', 'Rohrreinigung', 'Schlüsseldienst'],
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
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_withdrawal_exempt_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'add_withdrawal_exempt_panel' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_withdrawal_exempt_data' ) );
		
		// Integrate with withdrawal logic
		add_filter( 'widerrufsrecht_is_product_exempt', array( $this, 'check_product_exemption' ), 10, 2 );
		
		// Admin enhancements
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		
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
	 * Create premium product types on plugin activation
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
		
		// Create database table for exemption logs
		$this->create_exemption_log_table();
		
		// Log creation
		error_log( 'Widerrufsrecht Plugin: Created ' . count( $created_types ) . ' premium product types' );
	}

	/**
	 * Remove premium product types on plugin deactivation
	 */
	public function remove_premium_product_types(): void {
		$created_types = get_option( 'widerrufsrecht_created_premium_types', array() );
		
		if ( empty( $created_types ) ) {
			return;
		}
		
		global $wpdb;
		$reassigned_products = 0;
		
		foreach ( $created_types as $type_key ) {
			// Find all products with this type
			$products = get_posts( array(
				'post_type' => 'product',
				'meta_query' => array(
					array(
						'key' => '_product_type',
						'value' => $type_key,
					)
				),
				'posts_per_page' => -1,
				'fields' => 'ids',
			) );
			
			// Reassign products to 'simple' type
			foreach ( $products as $product_id ) {
				update_post_meta( $product_id, '_product_type', 'simple' );
				$reassigned_products++;
				
				// Clean up premium type metadata
				delete_post_meta( $product_id, '_withdrawal_exempt_reason' );
				delete_post_meta( $product_id, '_withdrawal_exempt_customer_info' );
			}
		}
		
		// Clean up options
		delete_option( 'widerrufsrecht_created_premium_types' );
		
		// Drop exemption log table
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}widerrufsrecht_exemption_log" );
		
		// Log cleanup
		error_log( "Widerrufsrecht Plugin: Removed premium product types and reassigned {$reassigned_products} products to 'simple' type" );
	}

	/**
	 * Add premium types to product type selector
	 */
	public function add_product_type_selector( array $types ): array {
		$created_types = get_option( 'widerrufsrecht_created_premium_types', array() );
		
		foreach ( $created_types as $type_key ) {
			if ( isset( $this->premium_types[ $type_key ] ) ) {
				$type_data = $this->premium_types[ $type_key ];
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
	 * Add withdrawal exemption tab to product data
	 */
	public function add_withdrawal_exempt_tab( array $tabs ): array {
		$tabs['withdrawal_exempt'] = array(
			'label'    => 'Widerrufsausnahme',
			'target'   => 'withdrawal_exempt_data',
			'class'    => array( 'show_if_widerruf_exempt' ),
			'priority' => 25,
		);
		
		return $tabs;
	}

	/**
	 * Add withdrawal exemption data panel
	 */
	public function add_withdrawal_exempt_panel(): void {
		global $post;
		
		$product = wc_get_product( $post->ID );
		$current_type = $product ? $product->get_type() : 'simple';
		$is_exempt = $this->is_premium_exempt_type( $current_type );
		
		?>
		<div id="withdrawal_exempt_data" class="panel woocommerce_options_panel">
			<div class="options_group">
				
				<?php if ( $is_exempt ): ?>
					<?php $type_data = $this->premium_types[ $current_type ] ?? null; ?>
					<?php if ( $type_data ): ?>
						<div class="widerruf-exempt-info">
							<h3><?php echo esc_html( $type_data['label'] ); ?></h3>
							<p><strong>Rechtliche Grundlage:</strong> <?php echo esc_html( $type_data['eu_article'] ); ?></p>
							<p><strong>Beschreibung:</strong> <?php echo esc_html( $type_data['description'] ); ?></p>
							
							<div class="exempt-examples">
								<strong>Beispiele:</strong>
								<ul>
									<?php foreach ( $type_data['examples'] as $example ): ?>
										<li><?php echo esc_html( $example ); ?></li>
									<?php endforeach; ?>
								</ul>
							</div>
							
							<div class="exempt-notice">
								<p><strong>⚠️ Wichtiger Hinweis:</strong> Produkte dieses Typs sind automatisch vom Widerrufsrecht ausgenommen. 
								Kunden werden entsprechend informiert und sehen keinen Widerruf-Button.</p>
							</div>
						</div>
					<?php endif; ?>
				<?php else: ?>
					<p>ℹ️ Dieses Produkt unterliegt dem normalen 14-tägigen Widerrufsrecht.</p>
					<p>Um eine Widerrufsausnahme zu aktivieren, wählen Sie einen entsprechenden Produkttyp aus der Liste oben.</p>
				<?php endif; ?>
				
				<?php
				woocommerce_wp_text_input( array(
					'id'          => '_withdrawal_exempt_reason',
					'label'       => 'Zusätzliche Begründung (optional)',
					'placeholder' => 'Spezifische Begründung für diese Ausnahme...',
					'desc_tip'    => true,
					'description' => 'Optionale zusätzliche Erklärung für Kunden',
				) );
				
				woocommerce_wp_checkbox( array(
					'id'          => '_withdrawal_exempt_customer_info',
					'label'       => 'Kunden über Ausnahme informieren',
					'description' => 'Zeigt einen Hinweis auf der Produktseite',
					'value'       => get_post_meta( $post->ID, '_withdrawal_exempt_customer_info', true ) ?: 'yes',
				) );
				?>
				
			</div>
		</div>
		
		<style>
		.widerruf-exempt-info {
			background: #f8f9fa;
			border: 2px solid #e9ecef;
			border-radius: 6px;
			padding: 20px;
			margin: 15px 0;
		}
		.widerruf-exempt-info h3 {
			color: #495057;
			margin: 0 0 15px 0;
			font-size: 16px;
		}
		.exempt-examples ul {
			margin: 10px 0;
			padding-left: 20px;
		}
		.exempt-examples li {
			margin: 5px 0;
			color: #6c757d;
		}
		.exempt-notice {
			background: #fff3cd;
			border: 1px solid #ffeaa7;
			border-radius: 4px;
			padding: 12px;
			margin: 15px 0 0 0;
		}
		.exempt-notice p {
			margin: 0;
			color: #856404;
		}
		</style>
		<?php
	}

	/**
	 * Save withdrawal exemption data
	 */
	public function save_withdrawal_exempt_data( int $product_id ): void {
		$reason = sanitize_textarea_field( $_POST['_withdrawal_exempt_reason'] ?? '' );
		$customer_info = isset( $_POST['_withdrawal_exempt_customer_info'] ) ? 'yes' : 'no';
		
		update_post_meta( $product_id, '_withdrawal_exempt_reason', $reason );
		update_post_meta( $product_id, '_withdrawal_exempt_customer_info', $customer_info );
		
		// Log exemption assignment
		$this->log_exemption_assignment( $product_id, get_post_meta( $product_id, '_product_type', true ) );
	}

	/**
	 * Check if product is exempt from withdrawal
	 */
	public function check_product_exemption( bool $is_exempt, \WC_Product $product ): bool {
		$product_type = $product->get_type();
		
		if ( $this->is_premium_exempt_type( $product_type ) ) {
			return true;
		}
		
		return $is_exempt;
	}

	/**
	 * Check if type is premium exempt type
	 */
	private function is_premium_exempt_type( string $type ): bool {
		return array_key_exists( $type, $this->premium_types );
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
		
		wp_localize_script( 'widerrufsrecht-premium-types', 'widerrufsrechtPremiumTypes', array(
			'types' => $this->premium_types,
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'widerrufsrecht_premium_types' ),
		) );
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
		
		require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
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
		
		$type_data = $this->premium_types[ $exemption_type ];
		$current_user_id = get_current_user_id();
		
		$wpdb->insert(
			$wpdb->prefix . 'widerrufsrecht_exemption_log',
			array(
				'product_id' => $product_id,
				'exemption_type' => $exemption_type,
				'eu_article' => $type_data['eu_article'],
				'reason' => get_post_meta( $product_id, '_withdrawal_exempt_reason', true ),
				'admin_user_id' => $current_user_id ?: null,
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
			$count = $wpdb->get_var( $wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->posts} p 
				 INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id 
				 WHERE p.post_type = 'product' 
				 AND p.post_status = 'publish' 
				 AND pm.meta_key = '_product_type' 
				 AND pm.meta_value = %s",
				$type_key
			) );
			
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
		$locale = get_locale();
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
		$history = $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}widerrufsrecht_exemption_log 
			 WHERE product_id = %d 
			 ORDER BY assigned_date DESC 
			 LIMIT 10",
			$product_id
		) );
		
		// Format history data
		$formatted_history = array();
		foreach ( $history as $entry ) {
			$user = get_userdata( $entry->admin_user_id );
			$formatted_history[] = array(
				'date' => date_i18n( get_option( 'date_format' ), strtotime( $entry->assigned_date ) ),
				'type' => $this->premium_types[ $entry->exemption_type ]['label'] ?? $entry->exemption_type,
				'reason' => $entry->reason,
				'user' => $user ? $user->display_name : 'System',
			);
		}
		
		wp_send_json_success( array(
			'history' => $formatted_history,
		) );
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
		$reason = sanitize_textarea_field( $_POST['reason'] ?? '' );
		
		if ( ! $product_id ) {
			wp_send_json_error( 'Invalid product ID' );
		}
		
		update_post_meta( $product_id, '_withdrawal_exempt_reason', $reason );
		
		wp_send_json_success( array(
			'message' => 'Reason saved successfully',
		) );
	}
}