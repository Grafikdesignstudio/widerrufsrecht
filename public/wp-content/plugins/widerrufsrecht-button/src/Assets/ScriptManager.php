<?php
/**
 * JavaScript und CSS Asset Management
 * Intelligente Verwaltung von Abhängigkeiten und Loading-Optimierung
 *
 * @package DKT\Widerrufsrecht\Assets
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Assets;

class ScriptManager {

	private array $registered_scripts = array();
	private array $registered_styles = array();
	private bool $assets_optimized = false;

	public function init(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_all_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( $this, 'conditional_asset_loading' ), 15 );
		
		// Admin-Assets
		add_action( 'admin_enqueue_scripts', array( $this, 'register_admin_assets' ), 5 );
		
		// Asset-Optimierung
		add_filter( 'script_loader_tag', array( $this, 'optimize_script_loading' ), 10, 3 );
		add_filter( 'style_loader_tag', array( $this, 'optimize_style_loading' ), 10, 4 );
		
		// Conflict Resolution
		add_action( 'wp_print_scripts', array( $this, 'resolve_script_conflicts' ), 5 );
	}

	/**
	 * Registriert alle Plugin-Assets
	 */
	public function register_all_assets(): void {
		$plugin_version = WIDERRUFSRECHT_BUTTON_VERSION;
		$plugin_url = WIDERRUFSRECHT_BUTTON_URL;
		
		// === JAVASCRIPT ASSETS ===
		
		// Button-Validierung JavaScript (existierende Datei)
		wp_register_script(
			'widerrufsrecht-button-validation',
			$plugin_url . 'assets/js/button-validation.js',
			array( 'jquery' ),
			$plugin_version,
			array( 'in_footer' => true, 'strategy' => 'defer' )
		);
		
		// Enhanced Form Validation (nur auf Formular-Seiten)
		wp_register_script(
			'widerrufsrecht-form-validation',
			$plugin_url . 'assets/js/form-validation-enhanced.js',
			array( 'jquery' ),
			$plugin_version,
			array( 'in_footer' => true, 'strategy' => 'defer' )
		);
		
		// EU-Validierung (nur wenn benötigt)
		wp_register_script(
			'widerrufsrecht-eu-validation',
			$plugin_url . 'assets/js/eu-validation.js',
			array( 'widerrufsrecht-form-validation' ),
			$plugin_version,
			array( 'in_footer' => true )
		);
		
		// Countdown-Timer (nur für Orders mit aktiver Deadline)
		wp_register_script(
			'widerrufsrecht-countdown',
			$plugin_url . 'assets/js/countdown.js',
			array( 'jquery' ),
			$plugin_version,
			array( 'in_footer' => true, 'strategy' => 'defer' )
		);
		
		// Modal-System (nur wenn Modals verwendet werden)
		wp_register_script(
			'widerrufsrecht-modal',
			$plugin_url . 'assets/js/modal.js',
			array( 'jquery' ),
			$plugin_version,
			array( 'in_footer' => true )
		);
		
		// Online-Widerruf (nur auf Widerruf-Seiten)
		wp_register_script(
			'widerrufsrecht-online-withdrawal',
			$plugin_url . 'assets/js/online-withdrawal.js',
			array( 'jquery', 'widerrufsrecht-form-validation' ),
			$plugin_version,
			array( 'in_footer' => true )
		);
		
		// Admin-JavaScript
		wp_register_script(
			'widerrufsrecht-admin',
			$plugin_url . 'assets/js/admin.js',
			array( 'jquery', 'wp-util' ),
			$plugin_version,
			array( 'in_footer' => true )
		);
		
		// === CSS ASSETS ===
		
		// Basis-Styles (verwende existierende frontend.css)
		wp_register_style(
			'widerrufsrecht-button',
			$plugin_url . 'assets/css/frontend.css',
			array(),
			$plugin_version
		);
		
		// Formular-Styles (nur auf Formular-Seiten)
		wp_register_style(
			'widerrufsrecht-form',
			$plugin_url . 'assets/css/form.css',
			array( 'widerrufsrecht-button' ),
			$plugin_version
		);
		
		// Modern Withdrawal Styles
		wp_register_style(
			'widerrufsrecht-modern',
			$plugin_url . 'assets/css/modern-withdrawal.css',
			array( 'widerrufsrecht-button' ),
			$plugin_version
		);
		
		// Admin-Styles
		wp_register_style(
			'widerrufsrecht-admin',
			$plugin_url . 'assets/css/admin-modern.css',
			array(),
			$plugin_version
		);
		
		// Responsive-Styles (nur mobile)
		wp_register_style(
			'widerrufsrecht-mobile',
			$plugin_url . 'assets/css/mobile.css',
			array( 'widerrufsrecht-button' ),
			$plugin_version,
			'screen and (max-width: 768px)'
		);
		
		$this->registered_scripts = array(
			'widerrufsrecht-button-validation',
			'widerrufsrecht-form-validation',
			'widerrufsrecht-eu-validation',
			'widerrufsrecht-countdown',
			'widerrufsrecht-modal',
			'widerrufsrecht-online-withdrawal',
			'widerrufsrecht-admin'
		);
		
		$this->registered_styles = array(
			'widerrufsrecht-button',
			'widerrufsrecht-form',
			'widerrufsrecht-modern',
			'widerrufsrecht-admin',
			'widerrufsrecht-mobile'
		);
	}

	/**
	 * Intelligente Asset-Ladung basierend auf Kontext
	 */
	public function conditional_asset_loading(): void {
		// Immer laden: Basis-Button-Styles
		wp_enqueue_style( 'widerrufsrecht-button' );
		
		// Mobile-Styles nur auf mobilen Geräten
		if ( wp_is_mobile() ) {
			wp_enqueue_style( 'widerrufsrecht-mobile' );
		}
		
		// Widerruf-Formular-Seite erkannt?
		if ( $this->is_withdrawal_page() ) {
			$this->enqueue_withdrawal_assets();
		}
		
		// WooCommerce-Seiten
		if ( $this->is_woocommerce_context() ) {
			$this->enqueue_woocommerce_assets();
		}
		
		// My-Account-Seiten
		if ( is_account_page() ) {
			$this->enqueue_account_assets();
		}
		
		// Single-Order-View
		if ( $this->is_order_page() ) {
			$this->enqueue_order_assets();
		}
		
		// Admin-Kontext
		if ( is_admin() ) {
			return; // Admin-Assets werden separat geladen
		}
	}

	/**
	 * Lade Assets für Widerruf-Seiten
	 */
	private function enqueue_withdrawal_assets(): void {
		wp_enqueue_style( 'widerrufsrecht-form' );
		wp_enqueue_style( 'widerrufsrecht-modern' );
		
		wp_enqueue_script( 'widerrufsrecht-form-validation' );
		wp_enqueue_script( 'widerrufsrecht-eu-validation' );
		wp_enqueue_script( 'widerrufsrecht-online-withdrawal' );
		
		// Localize form validation data
		$options = get_option( 'widerrufsrecht_button_options', array() );
		$locale = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		
		wp_localize_script( 'widerrufsrecht-form-validation', 'withdrawalFormData', array(
			'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
			'nonce'              => wp_create_nonce( 'withdrawal_form_nonce' ),
			'maxFiles'           => (int) ( $options['max_files'] ?? 3 ),
			'maxFileSizeMB'      => (int) ( $options['max_file_size_mb'] ?? 5 ),
			'allowedMimes'       => array( 'image/jpeg', 'image/png', 'application/pdf' ),
			'language'           => $is_german ? 'de' : 'en',
			'messages'           => array(
				'required'       => $is_german ? 'Dieses Feld ist erforderlich.' : 'This field is required.',
				'email'          => $is_german ? 'Bitte geben Sie eine gültige E-Mail-Adresse ein.' : 'Please enter a valid email address.',
				'fileSize'       => $is_german ? 'Datei zu groß (max {max} MB).' : 'File too large (max {max} MB).',
				'fileType'       => $is_german ? 'Dateityp nicht erlaubt.' : 'File type not allowed.',
				'submitting'     => $is_german ? 'Wird eingereicht...' : 'Submitting...',
			),
		) );
	}

	/**
	 * Lade Assets für WooCommerce-Kontext
	 */
	private function enqueue_woocommerce_assets(): void {
		wp_enqueue_script( 'widerrufsrecht-button-validation' );
		
		// Nur wenn Buttons auf WooCommerce-Seiten angezeigt werden sollen
		$options = get_option( 'widerrufsrecht_button_options', array() );
		if ( ! empty( $options['enable_thankyou'] ) || ! empty( $options['enable_myaccount_orders'] ) ) {
			wp_enqueue_script( 'widerrufsrecht-modal' );
		}
	}

	/**
	 * Lade Assets für My-Account-Seiten
	 */
	private function enqueue_account_assets(): void {
		wp_enqueue_script( 'widerrufsrecht-button-validation' );
	}

	/**
	 * Lade Assets für Bestellungs-Seiten mit Countdown
	 */
	private function enqueue_order_assets(): void {
		wp_enqueue_script( 'widerrufsrecht-button-validation' );
		
		// Countdown nur wenn Bestellung aktive Widerrufsfrist hat
		$order_id = get_query_var( 'order-received' ) ?: get_query_var( 'view-order' );
		if ( $order_id && $this->order_needs_countdown( intval( $order_id ) ) ) {
			wp_enqueue_script( 'widerrufsrecht-countdown' );
			
			$this->localize_countdown_data( intval( $order_id ) );
		}
	}

	/**
	 * Admin-Assets
	 */
	public function register_admin_assets(): void {
		$screen = get_current_screen();
		
		if ( ! $screen ) {
			return;
		}
		
		// Nur auf Plugin-Admin-Seiten
		if ( strpos( $screen->id, 'widerrufsrecht' ) !== false ) {
			wp_enqueue_style( 'widerrufsrecht-admin' );
			wp_enqueue_script( 'widerrufsrecht-admin' );
			
			// Localize admin data
			wp_localize_script( 'widerrufsrecht-admin', 'widerrufsrechtAdmin', array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'widerrufsrecht_admin_nonce' ),
				'strings' => array(
					'confirm_delete' => __( 'Sind Sie sicher, dass Sie diesen Eintrag löschen möchten?', 'widerrufsrecht-button' ),
					'processing'     => __( 'Verarbeitung...', 'widerrufsrecht-button' ),
				),
			) );
		}
	}

	/**
	 * Script-Loading optimieren
	 */
	public function optimize_script_loading( string $tag, string $handle, string $src ): string {
		// Nur Plugin-Scripts optimieren
		if ( ! in_array( $handle, $this->registered_scripts, true ) ) {
			return $tag;
		}
		
		// Defer für nicht-kritische Scripts
		$defer_scripts = array(
			'widerrufsrecht-countdown',
			'widerrufsrecht-modal',
			'widerrufsrecht-form-validation'
		);
		
		if ( in_array( $handle, $defer_scripts, true ) ) {
			return str_replace( '<script ', '<script defer ', $tag );
		}
		
		// Async für optionale Scripts
		$async_scripts = array(
			'widerrufsrecht-eu-validation'
		);
		
		if ( in_array( $handle, $async_scripts, true ) ) {
			return str_replace( '<script ', '<script async ', $tag );
		}
		
		return $tag;
	}

	/**
	 * Style-Loading optimieren
	 */
	public function optimize_style_loading( string $html, string $handle, string $href, string $media ): string {
		// Plugin-Styles optimieren
		if ( in_array( $handle, $this->registered_styles, true ) ) {
			// Critical CSS inline für bessere Performance
			$critical_styles = array( 'widerrufsrecht-button' );
			
			if ( in_array( $handle, $critical_styles, true ) && ! $this->assets_optimized ) {
				$css_file = str_replace( WIDERRUFSRECHT_BUTTON_URL, WIDERRUFSRECHT_BUTTON_PATH, $href );
				
				if ( file_exists( $css_file ) && filesize( $css_file ) < 2048 ) { // Nur kleine CSS-Dateien inline
					$css_content = file_get_contents( $css_file );
					$this->assets_optimized = true;
					
					return '<style id="' . esc_attr( $handle ) . '-inline">' . $css_content . '</style>';
				}
			}
			
			// Preload für wichtige Styles
			$preload_styles = array( 'widerrufsrecht-form', 'widerrufsrecht-modern' );
			
			if ( in_array( $handle, $preload_styles, true ) ) {
				add_action( 'wp_head', function() use ( $href ) {
					echo '<link rel="preload" href="' . esc_url( $href ) . '" as="style" onload="this.onload=null;this.rel=\'stylesheet\'">';
				}, 5 );
			}
		}
		
		return $html;
	}

	/**
	 * Script-Konflikte auflösen
	 */
	public function resolve_script_conflicts(): void {
		// jQuery-Konflikte auflösen
		if ( ! wp_script_is( 'jquery', 'enqueued' ) && $this->jquery_required() ) {
			wp_enqueue_script( 'jquery' );
		}
		
		// Entferne konfliktreiche Scripts auf Widerruf-Seiten
		if ( $this->is_withdrawal_page() ) {
			$conflicting_scripts = array(
				'contact-form-7', // Kann mit Formular-Validation konfligieren
				'wc-checkout',    // WooCommerce Checkout-Scripts nicht benötigt
			);
			
			foreach ( $conflicting_scripts as $script ) {
				if ( wp_script_is( $script, 'enqueued' ) ) {
					wp_dequeue_script( $script );
				}
			}
		}
	}

	/**
	 * Helper: Prüfe ob jQuery benötigt wird
	 */
	private function jquery_required(): bool {
		$jquery_dependent_scripts = array(
			'widerrufsrecht-button-validation',
			'widerrufsrecht-form-validation',
			'widerrufsrecht-countdown',
			'widerrufsrecht-modal'
		);
		
		foreach ( $jquery_dependent_scripts as $script ) {
			if ( wp_script_is( $script, 'enqueued' ) ) {
				return true;
			}
		}
		
		return false;
	}

	/**
	 * Helper: Ist aktuelle Seite eine Widerruf-Seite?
	 */
	private function is_withdrawal_page(): bool {
		if ( is_page() ) {
			$options = get_option( 'widerrufsrecht_button_options', array() );
			$form_page_id = $options['form_page_id'] ?? 0;
			
			if ( $form_page_id && is_page( $form_page_id ) ) {
				return true;
			}
		}
		
		// Prüfe URL-Pattern
		$request_uri = $_SERVER['REQUEST_URI'] ?? '';
		return strpos( $request_uri, '/widerruf' ) !== false || 
		       strpos( $request_uri, '/withdrawal' ) !== false ||
		       isset( $_GET['withdrawal_form'] );
	}

	/**
	 * Helper: WooCommerce-Kontext?
	 */
	private function is_woocommerce_context(): bool {
		if ( ! function_exists( 'is_woocommerce' ) ) {
			return false;
		}
		
		return is_woocommerce() || is_cart() || is_checkout() || is_account_page();
	}

	/**
	 * Helper: Einzelne Bestellungsseite?
	 */
	private function is_order_page(): bool {
		return is_wc_endpoint_url( 'view-order' ) || 
		       is_wc_endpoint_url( 'order-received' ) ||
		       ( is_page() && isset( $_GET['order_id'] ) );
	}

	/**
	 * Helper: Benötigt Bestellung Countdown?
	 */
	private function order_needs_countdown( int $order_id ): bool {
		if ( ! $order_id || ! function_exists( 'wc_get_order' ) ) {
			return false;
		}
		
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return false;
		}
		
		// Prüfe ob Widerrufsfrist noch aktiv ist
		if ( class_exists( 'DKT\Widerrufsrecht\Legal\WithdrawalDeadlineValidator' ) ) {
			// Verwende die vorhandenen statischen Methoden
			$is_within_period = \DKT\Widerrufsrecht\Legal\WithdrawalDeadlineValidator::is_within_withdrawal_period( $order );
			
			if ( $is_within_period ) {
				// Berechne verbleibende Tage
				$deadline = \DKT\Widerrufsrecht\Legal\WithdrawalDeadlineValidator::calculate_withdrawal_deadline( $order );
				$now = new \DateTime();
				$interval = $now->diff( $deadline );
				$days_remaining = $interval->days;
				
				// Zeige Countdown nur in den letzten 7 Tagen
				return $days_remaining <= 7;
			}
		}
		
		return false;
	}

	/**
	 * Countdown-Daten lokalisieren
	 */
	private function localize_countdown_data( int $order_id ): void {
		if ( ! class_exists( 'DKT\Widerrufsrecht\Legal\WithdrawalDeadlineValidator' ) ) {
			return;
		}
		
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		
		// Berechne Deadline-Informationen manuell
		$deadline = \DKT\Widerrufsrecht\Legal\WithdrawalDeadlineValidator::calculate_withdrawal_deadline( $order );
		$now = new \DateTime();
		$interval = $now->diff( $deadline );
		$days_remaining = $interval->days;
		$is_expired = $now > $deadline;
		
		// Bestimme Dringlichkeitslevel
		$urgency_level = 'normal';
		if ( $days_remaining <= 3 ) {
			$urgency_level = 'urgent';
		} elseif ( $days_remaining <= 7 ) {
			$urgency_level = 'warning';
		}
		
		wp_localize_script( 'widerrufsrecht-countdown', 'countdownData', array(
			'orderId'        => $order_id,
			'deadline'       => $deadline->format( 'Y-m-d H:i:s' ),
			'daysRemaining'  => $days_remaining,
			'urgencyLevel'   => $urgency_level,
			'expired'        => $is_expired,
			'strings'        => array(
				'days'    => __( 'Tage', 'widerrufsrecht-button' ),
				'hours'   => __( 'Stunden', 'widerrufsrecht-button' ),
				'minutes' => __( 'Minuten', 'widerrufsrecht-button' ),
				'expired' => __( 'Frist abgelaufen', 'widerrufsrecht-button' ),
			),
		) );
	}

	/**
	 * Debug-Informationen für Assets
	 */
	public function get_asset_debug_info(): array {
		global $wp_scripts, $wp_styles;
		
		return array(
			'registered_scripts' => $this->registered_scripts,
			'registered_styles'  => $this->registered_styles,
			'enqueued_scripts'   => array_keys( $wp_scripts->queue ?? array() ),
			'enqueued_styles'    => array_keys( $wp_styles->queue ?? array() ),
			'current_context'    => array(
				'is_withdrawal_page' => $this->is_withdrawal_page(),
				'is_woocommerce'     => $this->is_woocommerce_context(),
				'is_order_page'      => $this->is_order_page(),
				'is_admin'           => is_admin(),
				'is_mobile'          => wp_is_mobile(),
			),
		);
	}
}