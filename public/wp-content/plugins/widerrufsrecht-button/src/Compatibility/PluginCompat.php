<?php
/**
 * Plugin-Kompatibilität für gängige WordPress-Plugins
 * Verhindert Konflikte und verbessert Integration
 *
 * @package DKT\Widerrufsrecht\Compatibility
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Compatibility;

class PluginCompat {

	private array $active_plugins      = array();
	private array $compatibility_fixes = array();

	public function init(): void {
		$this->detect_active_plugins();
		$this->apply_compatibility_fixes();

		// Plugin-spezifische Hooks
		add_action( 'plugins_loaded', array( $this, 'late_compatibility_fixes' ), 20 );
	}

	/**
	 * Erkennt aktive Plugins, die Kompatibilitäts-Fixes benötigen
	 */
	private function detect_active_plugins(): void {
		$this->active_plugins = get_option( 'active_plugins', array() );

		// Multi-site Network-Plugins
		if ( is_multisite() ) {
			$network_plugins      = get_site_option( 'active_sitewide_plugins', array() );
			$this->active_plugins = array_merge( $this->active_plugins, array_keys( $network_plugins ) );
		}
	}

	/**
	 * Wendet Kompatibilitäts-Fixes basierend auf erkannten Plugins an
	 */
	private function apply_compatibility_fixes(): void {
		// WooCommerce German Market / Germanized
		if ( $this->is_plugin_active( 'woocommerce-germanized' ) || $this->is_plugin_active( 'german-market' ) ) {
			$this->compatibility_fixes[] = 'woocommerce_german';
			add_filter( 'widerrufsrecht_use_german_law', '__return_true' );
			add_action( 'woocommerce_germanized_after_order_table', array( $this, 'add_germanized_integration' ), 15, 1 );
		}

		// WPML / Polylang Multilingual
		if ( $this->is_plugin_active( 'sitepress-multilingual-cms' ) || $this->is_plugin_active( 'polylang' ) ) {
			$this->compatibility_fixes[] = 'multilingual';
			add_filter( 'widerrufsrecht_button_text', array( $this, 'translate_button_text' ), 10, 2 );
			add_filter( 'widerrufsrecht_email_subject', array( $this, 'translate_email_subject' ), 10, 2 );
		}

		// WooCommerce Subscriptions
		if ( $this->is_plugin_active( 'woocommerce-subscriptions' ) ) {
			$this->compatibility_fixes[] = 'subscriptions';
			add_filter( 'widerrufsrecht_show_button', array( $this, 'handle_subscription_orders' ), 10, 2 );
		}

		// WooCommerce PDF Invoices & Packing Slips
		if ( $this->is_plugin_active( 'woocommerce-pdf-invoices-packing-slips' ) ) {
			$this->compatibility_fixes[] = 'pdf_invoices';
			add_filter( 'wpo_wcpdf_order_actions', array( $this, 'remove_button_from_pdf' ), 10, 2 );
		}

		// Elementor
		if ( $this->is_plugin_active( 'elementor' ) ) {
			$this->compatibility_fixes[] = 'elementor';
			add_action( 'elementor/frontend/after_enqueue_styles', array( $this, 'elementor_css_fixes' ) );
		}

		// Contact Form 7
		if ( $this->is_plugin_active( 'contact-form-7' ) ) {
			$this->compatibility_fixes[] = 'contact_form_7';
			add_filter( 'wpcf7_form_tag', array( $this, 'cf7_form_compatibility' ), 10, 2 );
		}

		// Yoast SEO
		if ( $this->is_plugin_active( 'wordpress-seo' ) ) {
			$this->compatibility_fixes[] = 'yoast_seo';
			add_filter( 'wpseo_title', array( $this, 'yoast_withdrawal_page_title' ), 10, 1 );
		}

		// WP Rocket (Caching)
		if ( $this->is_plugin_active( 'wp-rocket' ) ) {
			$this->compatibility_fixes[] = 'wp_rocket';
			add_filter( 'rocket_exclude_css', array( $this, 'exclude_withdrawal_css_from_cache' ) );
			add_filter( 'rocket_exclude_js', array( $this, 'exclude_withdrawal_js_from_cache' ) );
		}

		// LiteSpeed Cache
		if ( $this->is_plugin_active( 'litespeed-cache' ) ) {
			$this->compatibility_fixes[] = 'litespeed_cache';
			add_filter( 'litespeed_exclude_optimization', array( $this, 'exclude_from_litespeed_optimization' ) );
		}
	}

	/**
	 * Späte Kompatibilitäts-Fixes nach Plugin-Ladung
	 */
	public function late_compatibility_fixes(): void {
		// WooCommerce German Market spezielle Integration
		if ( class_exists( 'WGM_Template' ) ) {
			add_action( 'wgm_after_my_account_order_details', array( $this, 'add_wgm_withdrawal_button' ), 10, 1 );
		}

		// Germanized Pro Integration
		if ( class_exists( 'WC_Germanized_Pro' ) ) {
			add_filter( 'wc_gzd_legal_checkbox_is_checked', array( $this, 'integrate_with_gzd_checkboxes' ), 10, 2 );
		}
	}

	/**
	 * Prüft ob ein Plugin aktiv ist
	 */
	private function is_plugin_active( string $plugin ): bool {
		foreach ( $this->active_plugins as $active_plugin ) {
			if ( strpos( $active_plugin, $plugin ) !== false ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * WooCommerce Germanized Integration
	 */
	public function add_germanized_integration( $order ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		// Prüfe ob Widerruf erlaubt ist
		$withdrawal_allowed = apply_filters( 'widerrufsrecht_show_button', true, $order );

		if ( $withdrawal_allowed ) {
			echo '<div class="wc-gzd-withdrawal-notice">';
			echo '<p><strong>' . esc_html__( 'Widerrufsrecht:', 'widerrufsrecht-button' ) . '</strong></p>';
			do_action( 'widerrufsrecht_render_button', $order->get_id() );
			echo '</div>';
		}
	}

	/**
	 * WPML/Polylang Button-Text Übersetzung
	 */
	public function translate_button_text( string $text, int $order_id ): string {
		// WPML
		if ( function_exists( 'icl_translate' ) ) {
			return icl_translate( 'widerrufsrecht-button', 'button_text', $text );
		}

		// Polylang
		if ( function_exists( 'pll__' ) ) {
			return pll__( $text );
		}

		return $text;
	}

	/**
	 * Email-Subject Übersetzung
	 */
	public function translate_email_subject( string $subject, int $order_id ): string {
		// WPML
		if ( function_exists( 'icl_translate' ) ) {
			return icl_translate( 'widerrufsrecht-button', 'email_subject', $subject );
		}

		// Polylang
		if ( function_exists( 'pll__' ) ) {
			return pll__( $subject );
		}

		return $subject;
	}

	/**
	 * WooCommerce Subscriptions Kompatibilität
	 */
	public function handle_subscription_orders( bool $show_button, $order ): bool {
		if ( ! $order instanceof \WC_Order ) {
			return $show_button;
		}

		// Prüfe ob Bestellung Subscriptions enthält
		if ( function_exists( 'wcs_order_contains_subscription' ) && wcs_order_contains_subscription( $order ) ) {
			// Zeige Button nur für erste Subscription-Zahlung, nicht für Renewals
			if ( function_exists( 'wcs_order_contains_renewal' ) && wcs_order_contains_renewal( $order ) ) {
				return false;
			}
		}

		return $show_button;
	}

	/**
	 * Entferne Widerruf-Button aus PDF-Dokumenten
	 */
	public function remove_button_from_pdf( array $actions, $order ): array {
		// Deaktiviere Widerruf-Button in PDF-Kontext
		if ( did_action( 'wpo_wcpdf_process_template_order' ) ) {
			remove_all_actions( 'woocommerce_order_details_after_order_table' );
		}

		return $actions;
	}

	/**
	 * Elementor CSS-Fixes
	 */
	public function elementor_css_fixes(): void {
		$custom_css = '
			.elementor-widget-container .widerrufsrecht-button {
				display: inline-block !important;
				margin: 10px 0 !important;
				text-decoration: none !important;
			}
			
			.elementor-section .widerrufsrecht-form-container {
				width: 100% !important;
				max-width: none !important;
			}
		';

		wp_add_inline_style( 'elementor-frontend', $custom_css );
	}

	/**
	 * Contact Form 7 Kompatibilität
	 */
	public function cf7_form_compatibility( $tag, $unused ): object {
		// Verhindere Konflikte mit CF7 Formularen auf der Widerruf-Seite
		if ( isset( $_GET['withdrawal_form'] ) || is_page( $this->get_withdrawal_page_id() ) ) {
			// CF7 Scripts nicht auf Widerruf-Seite laden
			wp_dequeue_script( 'contact-form-7' );
		}

		return $tag;
	}

	/**
	 * Yoast SEO Integration
	 */
	public function yoast_withdrawal_page_title( string $title ): string {
		if ( is_page( $this->get_withdrawal_page_id() ) ) {
			$locale    = get_locale();
			$is_german = strpos( $locale, 'de_' ) === 0;

			return $is_german ?
				'Widerruf - ' . get_bloginfo( 'name' ) :
				'Withdrawal - ' . get_bloginfo( 'name' );
		}

		return $title;
	}

	/**
	 * WP Rocket Cache-Ausschlüsse
	 */
	public function exclude_withdrawal_css_from_cache( array $excluded_files ): array {
		$excluded_files[] = '/wp-content/plugins/widerrufsrecht-button/assets/css/(.*)';
		return $excluded_files;
	}

	/**
	 * WP Rocket JavaScript-Ausschlüsse
	 */
	public function exclude_withdrawal_js_from_cache( array $excluded_files ): array {
		$excluded_files[] = '/wp-content/plugins/widerrufsrecht-button/assets/js/(.*)';
		return $excluded_files;
	}

	/**
	 * LiteSpeed Cache Optimierung-Ausschluss
	 */
	public function exclude_from_litespeed_optimization( array $excluded ): array {
		$excluded[] = 'widerrufsrecht-button';
		$excluded[] = 'widerrufsrecht-form';
		return $excluded;
	}

	/**
	 * German Market Widerruf-Button Integration
	 */
	public function add_wgm_withdrawal_button( $order ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		echo '<div class="wgm-withdrawal-section">';
		do_action( 'widerrufsrecht_render_button', $order->get_id() );
		echo '</div>';
	}

	/**
	 * Germanized Pro Checkbox-Integration
	 */
	public function integrate_with_gzd_checkboxes( bool $is_checked, $checkbox ): bool {
		// Integration mit Germanized Legal Checkboxes
		if ( $checkbox && method_exists( $checkbox, 'get_id' ) && $checkbox->get_id() === 'widerruf' ) {
			return true; // Widerruf-Checkbox als gecheckt behandeln
		}

		return $is_checked;
	}

	/**
	 * Hole Widerruf-Seiten-ID aus Optionen
	 */
	private function get_withdrawal_page_id(): int {
		$options = get_option( 'widerrufsrecht_button_options', array() );
		return absint( $options['form_page_id'] ?? 0 );
	}

	/**
	 * Liefere Kompatibilitäts-Status für Admin-Dashboard
	 */
	public function get_compatibility_status(): array {
		$status = array(
			'active_fixes'        => $this->compatibility_fixes,
			'detected_plugins'    => array(),
			'potential_conflicts' => array(),
			'recommendations'     => array(),
		);

		// Erkannte Plugin-Konflikte
		foreach ( $this->active_plugins as $plugin ) {
			if ( strpos( $plugin, 'cache' ) !== false ) {
				$status['detected_plugins'][] = array(
					'plugin' => $plugin,
					'type'   => 'caching',
					'status' => 'handled',
				);
			}

			if ( strpos( $plugin, 'optimization' ) !== false || strpos( $plugin, 'minify' ) !== false ) {
				$status['potential_conflicts'][] = array(
					'plugin'         => $plugin,
					'issue'          => 'CSS/JS Minification kann Widerruf-Funktionalität beeinträchtigen',
					'recommendation' => 'Widerruf-Assets von Optimierung ausschließen',
				);
			}
		}

		// Empfehlungen basierend auf erkannten Plugins
		if ( $this->is_plugin_active( 'woocommerce-germanized' ) ) {
			$status['recommendations'][] = 'Germanized-Integration ist aktiv - perfekt für deutsche Shops!';
		}

		if ( ! $this->is_plugin_active( 'woocommerce-germanized' ) && get_locale() === 'de_DE' ) {
			$status['recommendations'][] = 'Für deutsche Shops empfehlen wir WooCommerce Germanized für vollständige Rechtskonformität';
		}

		return $status;
	}

	/**
	 * Teste Plugin-Kompatibilität
	 */
	public function test_plugin_compatibility(): array {
		$test_results = array(
			'total_plugins'              => count( $this->active_plugins ),
			'compatibility_fixes_active' => count( $this->compatibility_fixes ),
			'known_conflicts'            => 0,
			'performance_impact'         => 'low',
		);

		// Teste bekannte Konflikte
		$problematic_plugins = array(
			'wp-super-cache',
			'w3-total-cache',
			'autoptimize',
			'wp-fastest-cache',
		);

		foreach ( $problematic_plugins as $plugin ) {
			if ( $this->is_plugin_active( $plugin ) ) {
				++$test_results['known_conflicts'];
			}
		}

		// Performance-Impact bewerten
		if ( count( $this->active_plugins ) > 50 ) {
			$test_results['performance_impact'] = 'medium';
		}

		if ( count( $this->active_plugins ) > 100 ) {
			$test_results['performance_impact'] = 'high';
		}

		return $test_results;
	}

	/**
	 * Conflict-Resolution für spezifische Plugin-Kombinationen
	 */
	public function resolve_plugin_conflicts(): array {
		$resolved_conflicts = array();

		// WP Rocket + Elementor Konflikt
		if ( $this->is_plugin_active( 'wp-rocket' ) && $this->is_plugin_active( 'elementor' ) ) {
			add_filter(
				'rocket_exclude_defer_js',
				function ( $excluded_files ) {
					$excluded_files[] = 'widerrufsrecht-button';
					return $excluded_files;
				}
			);

			$resolved_conflicts[] = 'WP Rocket + Elementor: JavaScript-Defer ausgeschlossen';
		}

		// Autoptimize + Contact Form 7 Konflikt
		if ( $this->is_plugin_active( 'autoptimize' ) && $this->is_plugin_active( 'contact-form-7' ) ) {
			add_filter(
				'autoptimize_filter_js_exclude',
				function ( $excluded ) {
					return $excluded . ', widerrufsrecht-button';
				}
			);

			$resolved_conflicts[] = 'Autoptimize + CF7: JavaScript-Optimierung ausgeschlossen';
		}

		return $resolved_conflicts;
	}
}
