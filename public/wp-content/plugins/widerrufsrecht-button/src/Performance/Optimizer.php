<?php
/**
 * Performance-Optimierung für das Widerrufsrecht Plugin
 * Reduziert DB-Abfragen, optimiert Caching und verbessert Ladezeiten
 *
 * @package DKT\Widerrufsrecht\Performance
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Performance;

class Optimizer {

	private array $cached_options = array();
	private array $cached_orders  = array();
	private int $db_queries_saved = 0;

	public function init(): void {
		// Caching-Hooks
		add_action( 'init', array( $this, 'setup_caching' ), 5 );

		// DB-Optimierung
		add_filter( 'widerrufsrecht_get_options', array( $this, 'cache_options' ) );

		// Query-Optimierung
		add_action( 'pre_get_posts', array( $this, 'optimize_queries' ) );

		// Asset-Optimierung
		add_action( 'wp_enqueue_scripts', array( $this, 'optimize_assets' ), 999 );

		// Cleanup-Hooks
		add_action( 'widerrufsrecht_daily_cleanup', array( $this, 'cleanup_old_data' ) );
		add_action( 'wp', array( $this, 'schedule_daily_cleanup' ) );

		// Performance-Monitoring
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			add_action( 'wp_footer', array( $this, 'output_performance_stats' ) );
		}
	}

	/**
	 * Setup Caching-Mechanismen
	 */
	public function setup_caching(): void {
		// Object-Cache für häufig verwendete Daten
		add_filter(
			'widerrufsrecht_cache_timeout',
			function ( $timeout ) {
				return HOUR_IN_SECONDS; // 1 Stunde Standard-Cache
			}
		);

		// Transient-Cache für schwere Berechnungen
		add_action( 'save_post', array( $this, 'clear_relevant_caches' ) );
		add_action( 'woocommerce_order_status_changed', array( $this, 'clear_order_cache' ), 10, 3 );
	}

	/**
	 * Cache Plugin-Optionen aggressiv
	 */
	public function cache_options( array $options = array() ): array {
		$cache_key = 'widerrufsrecht_options_cached';

		if ( isset( $this->cached_options[ $cache_key ] ) ) {
			++$this->db_queries_saved;
			return $this->cached_options[ $cache_key ];
		}

		$cached_options = wp_cache_get( $cache_key, 'widerrufsrecht' );

		if ( false === $cached_options ) {
			$cached_options = get_option( 'widerrufsrecht_button_options', array() );
			wp_cache_set( $cache_key, $cached_options, 'widerrufsrecht', HOUR_IN_SECONDS );
		} else {
			++$this->db_queries_saved;
		}

		$this->cached_options[ $cache_key ] = $cached_options;
		return $cached_options;
	}

	/**
	 * Optimiere Bestellungs-Abfragen
	 */
	public function get_order_withdrawal_data( int $order_id ): ?array {
		$cache_key = "widerrufsrecht_order_data_{$order_id}";

		if ( isset( $this->cached_orders[ $cache_key ] ) ) {
			++$this->db_queries_saved;
			return $this->cached_orders[ $cache_key ];
		}

		$cached_data = wp_cache_get( $cache_key, 'widerrufsrecht' );

		if ( false === $cached_data ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				return null;
			}

			// Alle relevanten Daten auf einmal sammeln
			$cached_data = array(
				'order_date'          => $order->get_date_created(),
				'status'              => $order->get_status(),
				'total'               => $order->get_total(),
				'customer_email'      => $order->get_billing_email(),
				'customer_name'       => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
				'items'               => array(),
				'withdrawal_eligible' => true,
				'withdrawal_deadline' => null,
			);

			// Items mit Widerruf-Status sammeln
			foreach ( $order->get_items() as $item_id => $item ) {
				$product = $item->get_product();
				if ( $product ) {
					$cached_data['items'][ $item_id ] = array(
						'name'                => $item->get_name(),
						'quantity'            => $item->get_quantity(),
						'product_id'          => $product->get_id(),
						'withdrawal_excluded' => get_post_meta( $product->get_id(), '_withdrawal_excluded', true ) === 'yes',
					);
				}
			}

			// Widerrufsfrist berechnen
			if ( class_exists( 'DKT\Widerrufsrecht\Legal\WithdrawalDeadlineValidator' ) ) {
				$validator     = new \DKT\Widerrufsrecht\Legal\WithdrawalDeadlineValidator();
				$deadline_info = $validator->get_withdrawal_deadline_info( $order );

				$cached_data['withdrawal_eligible'] = ! $deadline_info['expired'];
				$cached_data['withdrawal_deadline'] = $deadline_info['deadline_date'];
				$cached_data['days_remaining']      = $deadline_info['days_remaining'];
				$cached_data['urgency_level']       = $deadline_info['urgency_level'];
			}

			wp_cache_set( $cache_key, $cached_data, 'widerrufsrecht', 6 * HOUR_IN_SECONDS );
		} else {
			++$this->db_queries_saved;
		}

		$this->cached_orders[ $cache_key ] = $cached_data;
		return $cached_data;
	}

	/**
	 * Optimiere DB-Queries
	 */
	public function optimize_queries( $query ): void {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		// Verhindere unnötige Meta-Queries auf Widerruf-Seiten
		if ( $this->is_withdrawal_context() ) {
			// Reduziere Post-Meta-Abfragen
			remove_action( 'pre_get_posts', 'wc_track_product_view', 20 );
		}
	}

	/**
	 * Asset-Optimierung
	 */
	public function optimize_assets(): void {
		// Entferne unnötige WooCommerce-Scripts auf Nicht-Shop-Seiten
		if ( ! $this->is_woocommerce_context() && ! $this->is_withdrawal_context() ) {
			wp_dequeue_script( 'wc-cart-fragments' );
			wp_dequeue_script( 'woocommerce' );
			wp_dequeue_style( 'woocommerce-general' );
		}

		// Lazy-Loading für nicht-kritische Assets
		$this->implement_lazy_loading();

		// CSS-Minification für eigene Styles
		add_filter( 'style_loader_tag', array( $this, 'minify_inline_css' ), 10, 2 );
	}

	/**
	 * Implementiere Lazy-Loading für Assets
	 */
	private function implement_lazy_loading(): void {
		// Lazy-Load für nicht-kritische JavaScript-Dateien
		$lazy_load_scripts = array(
			'widerrufsrecht-countdown',
			'widerrufsrecht-modal',
		);

		foreach ( $lazy_load_scripts as $script ) {
			if ( wp_script_is( $script, 'enqueued' ) ) {
				wp_script_add_data( $script, 'defer', true );
			}
		}
	}

	/**
	 * Minifiziere Inline-CSS
	 */
	public function minify_inline_css( string $tag, string $handle ): string {
		if ( strpos( $handle, 'widerrufsrecht' ) !== false && strpos( $tag, '<style' ) !== false ) {
			// Entferne Kommentare und unnötige Whitespace
			$tag = preg_replace( '/\/\*.*?\*\//s', '', $tag );
			$tag = preg_replace( '/\s+/', ' ', $tag );
			$tag = str_replace( array( '; ', ' {', '{ ', ' }', '} ' ), array( ';', '{', '{', '}', '}' ), $tag );
		}

		return $tag;
	}

	/**
	 * Batch-Verarbeitung für mehrere Bestellungen
	 */
	public function get_multiple_orders_withdrawal_data( array $order_ids ): array {
		$results      = array();
		$uncached_ids = array();

		// Prüfe Cache für alle IDs
		foreach ( $order_ids as $order_id ) {
			$cache_key   = "widerrufsrecht_order_data_{$order_id}";
			$cached_data = wp_cache_get( $cache_key, 'widerrufsrecht' );

			if ( false !== $cached_data ) {
				$results[ $order_id ] = $cached_data;
				++$this->db_queries_saved;
			} else {
				$uncached_ids[] = $order_id;
			}
		}

		// Batch-Abfrage für nicht-gecachte Bestellungen
		if ( ! empty( $uncached_ids ) ) {
			$batch_data = $this->batch_load_orders( $uncached_ids );
			$results    = array_merge( $results, $batch_data );
		}

		return $results;
	}

	/**
	 * Batch-Lade Bestellungen mit einer Abfrage
	 */
	private function batch_load_orders( array $order_ids ): array {
		global $wpdb;

		if ( empty( $order_ids ) ) {
			return array();
		}

		$placeholders = implode( ',', array_fill( 0, count( $order_ids ), '%d' ) );

		// Single Query für alle Bestellungen
		$query = $wpdb->prepare(
			"
			SELECT 
				p.ID as order_id,
				p.post_date as order_date,
				p.post_status as order_status,
				GROUP_CONCAT(DISTINCT CASE WHEN pm.meta_key = '_billing_email' THEN pm.meta_value END) as billing_email,
				GROUP_CONCAT(DISTINCT CASE WHEN pm.meta_key = '_billing_first_name' THEN pm.meta_value END) as first_name,
				GROUP_CONCAT(DISTINCT CASE WHEN pm.meta_key = '_billing_last_name' THEN pm.meta_value END) as last_name,
				GROUP_CONCAT(DISTINCT CASE WHEN pm.meta_key = '_order_total' THEN pm.meta_value END) as order_total
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
			WHERE p.ID IN ($placeholders)
			AND p.post_type = 'shop_order'
			GROUP BY p.ID
		",
			$order_ids
		);

		$orders_data = $wpdb->get_results( $query, ARRAY_A );
		$results     = array();

		foreach ( $orders_data as $row ) {
			$order_id = (int) $row['order_id'];

			$processed_data = array(
				'order_date'          => $row['order_date'],
				'status'              => str_replace( 'wc-', '', $row['order_status'] ),
				'total'               => (float) $row['order_total'],
				'customer_email'      => $row['billing_email'],
				'customer_name'       => trim( ( $row['first_name'] ?? '' ) . ' ' . ( $row['last_name'] ?? '' ) ),
				'withdrawal_eligible' => true,
				'items'               => array(), // Würde separate Abfrage für Details benötigen
			);

			// Cache für zukünftige Verwendung
			wp_cache_set(
				"widerrufsrecht_order_data_{$order_id}",
				$processed_data,
				'widerrufsrecht',
				6 * HOUR_IN_SECONDS
			);

			$results[ $order_id ] = $processed_data;
		}

		return $results;
	}

	/**
	 * Cache-Invalidierung
	 */
	public function clear_relevant_caches( int $post_id ): void {
		$post_type = get_post_type( $post_id );

		if ( $post_type === 'shop_order' ) {
			$this->clear_order_cache( $post_id );
		} elseif ( $post_type === 'product' ) {
			// Lösche alle Bestellungs-Caches, die dieses Produkt enthalten
			wp_cache_flush_group( 'widerrufsrecht' );
		}
	}

	/**
	 * Bestellungs-Cache löschen
	 */
	public function clear_order_cache( int $order_id, string $from = '', string $to = '' ): void {
		$cache_key = "widerrufsrecht_order_data_{$order_id}";
		wp_cache_delete( $cache_key, 'widerrufsrecht' );

		if ( isset( $this->cached_orders[ $cache_key ] ) ) {
			unset( $this->cached_orders[ $cache_key ] );
		}
	}

	/**
	 * Täglich Cleanup alter Daten
	 */
	public function cleanup_old_data(): void {
		global $wpdb;

		// Lösche alte Log-Einträge (älter als 6 Monate)
		$log = get_option( 'widerrufsrecht_button_log', array() );
		if ( count( $log ) > 5000 ) {
			// Behalte nur die neuesten 5000 Einträge
			$log = array_slice( $log, -5000 );
			update_option( 'widerrufsrecht_button_log', $log );
		}

		// Lösche alte Transients - SECURITY: Use prepared statement
		$wpdb->query(
			$wpdb->prepare(
				"
			DELETE FROM {$wpdb->options} 
			WHERE option_name LIKE %s 
			AND option_value < UNIX_TIMESTAMP(DATE_SUB(NOW(), INTERVAL %d DAY))
		",
				'_transient_widerrufsrecht_%',
				7
			)
		);

		// Lösche alte Security-Logs
		$security_log = get_option( 'widerrufsrecht_security_log', array() );
		if ( count( $security_log ) > 1000 ) {
			$security_log = array_slice( $security_log, -1000 );
			update_option( 'widerrufsrecht_security_log', $security_log );
		}

		// Object-Cache leeren
		wp_cache_flush_group( 'widerrufsrecht' );

		do_action( 'widerrufsrecht_after_cleanup' );
	}

	/**
	 * Schedule täglich Cleanup
	 */
	public function schedule_daily_cleanup(): void {
		if ( ! wp_next_scheduled( 'widerrufsrecht_daily_cleanup' ) ) {
			wp_schedule_event( time(), 'daily', 'widerrufsrecht_daily_cleanup' );
		}
	}

	/**
	 * Helper: Ist Widerruf-Kontext?
	 */
	private function is_withdrawal_context(): bool {
		return is_page() && (
			strpos( $_SERVER['REQUEST_URI'] ?? '', '/widerruf' ) !== false ||
			isset( $_GET['withdrawal_form'] )
		);
	}

	/**
	 * Helper: Ist WooCommerce-Kontext?
	 */
	private function is_woocommerce_context(): bool {
		return function_exists( 'is_woocommerce' ) &&
				( is_woocommerce() || is_cart() || is_checkout() || is_account_page() );
	}

	/**
	 * Performance-Statistiken ausgeben (nur im Debug-Modus)
	 */
	public function output_performance_stats(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$stats = array(
			'db_queries_saved' => $this->db_queries_saved,
			'cached_options'   => count( $this->cached_options ),
			'cached_orders'    => count( $this->cached_orders ),
			'memory_usage'     => memory_get_peak_usage( true ),
			'cache_hits'       => $this->get_cache_hits(),
		);

		echo '<!-- Widerrufsrecht Performance Stats: ' . json_encode( $stats ) . ' -->';
	}

	/**
	 * Performance-Report für Admin-Dashboard
	 */
	public function get_performance_report(): array {
		global $wpdb;

		// Database-Größe prüfen
		$log_size = $wpdb->get_var(
			"
			SELECT LENGTH(option_value) 
			FROM {$wpdb->options} 
			WHERE option_name = 'widerrufsrecht_button_log'
		"
		);

		$security_log_size = $wpdb->get_var(
			"
			SELECT LENGTH(option_value) 
			FROM {$wpdb->options} 
			WHERE option_name = 'widerrufsrecht_security_log'
		"
		);

		// Cache-Status
		$cache_status = wp_using_ext_object_cache() ? 'active' : 'inactive';

		// Asset-Größen
		$asset_sizes = array(
			'css_total' => 0,
			'js_total'  => 0,
		);

		$css_files = glob( WIDERRUFSRECHT_BUTTON_PATH . 'assets/css/*.css' );
		$js_files  = glob( WIDERRUFSRECHT_BUTTON_PATH . 'assets/js/*.js' );

		foreach ( $css_files as $file ) {
			$asset_sizes['css_total'] += filesize( $file );
		}

		foreach ( $js_files as $file ) {
			$asset_sizes['js_total'] += filesize( $file );
		}

		return array(
			'database'        => array(
				'log_size'          => $log_size ? round( $log_size / 1024, 2 ) : 0, // KB
				'security_log_size' => $security_log_size ? round( $security_log_size / 1024, 2 ) : 0, // KB
			),
			'cache'           => array(
				'status'         => $cache_status,
				'queries_saved'  => $this->db_queries_saved,
				'objects_cached' => count( $this->cached_options ) + count( $this->cached_orders ),
			),
			'assets'          => array(
				'css_size_kb'   => round( $asset_sizes['css_total'] / 1024, 2 ),
				'js_size_kb'    => round( $asset_sizes['js_total'] / 1024, 2 ),
				'total_size_kb' => round( ( $asset_sizes['css_total'] + $asset_sizes['js_total'] ) / 1024, 2 ),
			),
			'recommendations' => $this->get_performance_recommendations(),
		);
	}

	/**
	 * Performance-Empfehlungen
	 */
	private function get_performance_recommendations(): array {
		$recommendations = array();

		// Cache-Empfehlungen
		if ( ! wp_using_ext_object_cache() ) {
			$recommendations[] = array(
				'type'     => 'cache',
				'priority' => 'high',
				'message'  => 'Object-Cache (Redis/Memcached) aktivieren für bessere Performance',
			);
		}

		// Database-Empfehlungen
		$log = get_option( 'widerrufsrecht_button_log', array() );
		if ( count( $log ) > 10000 ) {
			$recommendations[] = array(
				'type'     => 'database',
				'priority' => 'medium',
				'message'  => 'Log-Bereinigung empfohlen - mehr als 10.000 Einträge vorhanden',
			);
		}

		// Asset-Empfehlungen
		if ( ! defined( 'SCRIPT_DEBUG' ) || ! SCRIPT_DEBUG ) {
			$recommendations[] = array(
				'type'     => 'assets',
				'priority' => 'low',
				'message'  => 'Asset-Minification ist aktiv - gut für Performance',
			);
		}

		return $recommendations;
	}

	/**
	 * Memory-Usage optimieren
	 */
	public function optimize_memory_usage(): void {
		// Reduziere Memory-Footprint durch Array-Cleanup
		if ( count( $this->cached_orders ) > 100 ) {
			$this->cached_orders = array_slice( $this->cached_orders, -50, 50, true );
		}

		if ( count( $this->cached_options ) > 10 ) {
			$this->cached_options = array_slice( $this->cached_options, -5, 5, true );
		}

		// Force Garbage Collection
		if ( function_exists( 'gc_collect_cycles' ) ) {
			gc_collect_cycles();
		}
	}

	/**
	 * Get cache hit statistics
	 */
	private function get_cache_hits(): array {
		global $wp_object_cache;

		// Try to get cache statistics if available
		$stats = array(
			'hits'      => 0,
			'misses'    => 0,
			'hit_ratio' => 0.0,
		);

		// Check if we have object cache stats
		if ( isset( $wp_object_cache->cache_hits ) && isset( $wp_object_cache->cache_misses ) ) {
			$hits   = intval( $wp_object_cache->cache_hits );
			$misses = intval( $wp_object_cache->cache_misses );
			$total  = $hits + $misses;

			$stats = array(
				'hits'      => $hits,
				'misses'    => $misses,
				'hit_ratio' => $total > 0 ? round( ( $hits / $total ) * 100, 2 ) : 0.0,
			);
		}

		return $stats;
	}
}
