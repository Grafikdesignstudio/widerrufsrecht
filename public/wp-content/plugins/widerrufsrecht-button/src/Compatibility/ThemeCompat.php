<?php
/**
 * Theme-Kompatibilität für gängige WordPress-Themes
 * Verhindert Konflikte mit Styling und JavaScript
 *
 * @package DKT\Widerrufsrecht\Compatibility
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Compatibility;

class ThemeCompat {

	private array $theme_fixes = array();
	private string $current_theme = '';

	public function init(): void {
		$this->current_theme = get_option( 'stylesheet' );
		$this->detect_theme_conflicts();
		
		// Frühe Hooks für CSS/JS-Fixes
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_compatibility_fixes' ), 15 );
		add_action( 'wp_head', array( $this, 'add_inline_fixes' ), 999 );
		
		// Theme-spezifische Fixes
		$this->apply_theme_specific_fixes();
	}

	/**
	 * Erkennt bekannte Theme-Konflikte
	 */
	private function detect_theme_conflicts(): void {
		$theme = wp_get_theme();
		$theme_name = strtolower( $theme->get( 'Name' ) );
		$theme_template = strtolower( $theme->get_template() );
		
		// Astra Theme-Familie
		if ( strpos( $theme_name, 'astra' ) !== false || $theme_template === 'astra' ) {
			$this->theme_fixes[] = 'astra';
		}
		
		// Divi Theme
		if ( strpos( $theme_name, 'divi' ) !== false || $theme_template === 'divi' ) {
			$this->theme_fixes[] = 'divi';
		}
		
		// Avada Theme
		if ( strpos( $theme_name, 'avada' ) !== false || $theme_template === 'avada' ) {
			$this->theme_fixes[] = 'avada';
		}
		
		// OceanWP Theme
		if ( strpos( $theme_name, 'oceanwp' ) !== false || $theme_template === 'oceanwp' ) {
			$this->theme_fixes[] = 'oceanwp';
		}
		
		// Storefront (WooCommerce default)
		if ( $theme_template === 'storefront' ) {
			$this->theme_fixes[] = 'storefront';
		}
		
		// GeneratePress Theme
		if ( strpos( $theme_name, 'generatepress' ) !== false || $theme_template === 'generatepress' ) {
			$this->theme_fixes[] = 'generatepress';
		}
		
		// Elementor Hello Theme
		if ( $theme_template === 'hello-elementor' ) {
			$this->theme_fixes[] = 'hello-elementor';
		}
		
		// Twenty Twenty-Familie
		if ( strpos( $theme_template, 'twentytwenty' ) !== false ) {
			$this->theme_fixes[] = 'twentytwenty';
		}
	}

	/**
	 * Lädt Kompatibilitäts-CSS für erkannte Themes
	 */
	public function enqueue_compatibility_fixes(): void {
		foreach ( $this->theme_fixes as $theme_fix ) {
			$css_file = WIDERRUFSRECHT_BUTTON_PATH . 'assets/css/compatibility/' . $theme_fix . '.css';
			$css_url = WIDERRUFSRECHT_BUTTON_URL . 'assets/css/compatibility/' . $theme_fix . '.css';
			
			if ( file_exists( $css_file ) ) {
				wp_enqueue_style(
					'widerrufsrecht-compat-' . $theme_fix,
					$css_url,
					array( 'widerrufsrecht-button' ),
					WIDERRUFSRECHT_BUTTON_VERSION
				);
			}
		}
		
		// Allgemeine Kompatibilitäts-Styles
		wp_add_inline_style( 'widerrufsrecht-button', $this->get_general_compatibility_css() );
	}

	/**
	 * Fügt Inline-CSS-Fixes hinzu
	 */
	public function add_inline_fixes(): void {
		echo '<style type="text/css" id="widerrufsrecht-theme-fixes">';
		echo $this->get_theme_specific_css();
		echo '</style>';
	}

	/**
	 * Generelle CSS-Fixes für alle Themes
	 */
	private function get_general_compatibility_css(): string {
		return '
		/* Verhindere Theme-Button-Styling */
		.widerrufsrecht-button,
		.widerrufsrecht-form .withdrawal-submit-btn {
			box-sizing: border-box !important;
			-webkit-appearance: none !important;
			-moz-appearance: none !important;
			appearance: none !important;
		}
		
		/* Überschreibe aggressive Theme-Styles */
		.widerrufsrecht-form input,
		.widerrufsrecht-form textarea,
		.widerrufsrecht-form select {
			max-width: none !important;
			width: 100% !important;
			border-radius: 6px !important;
			box-sizing: border-box !important;
		}
		
		/* Container-Fixes */
		.widerrufsrecht-form-container {
			clear: both !important;
			overflow: hidden !important;
		}
		
		/* Button-Reset */
		.widerrufsrecht-button {
			background: #e74c3c !important;
			color: white !important;
			text-decoration: none !important;
			border: none !important;
			outline: none !important;
			box-shadow: none !important;
			text-shadow: none !important;
			font-weight: 600 !important;
		}
		
		.widerrufsrecht-button:hover,
		.widerrufsrecht-button:focus {
			background: #c0392b !important;
			color: white !important;
			text-decoration: none !important;
		}
		';
	}

	/**
	 * Theme-spezifische CSS-Anpassungen
	 */
	private function get_theme_specific_css(): string {
		$css = '';
		
		foreach ( $this->theme_fixes as $theme_fix ) {
			switch ( $theme_fix ) {
				case 'astra':
					$css .= '
					.ast-container .widerrufsrecht-button {
						margin: 10px 0 !important;
					}
					.astra-theme .widerrufsrecht-form input[type="text"],
					.astra-theme .widerrufsrecht-form input[type="email"],
					.astra-theme .widerrufsrecht-form textarea {
						border-width: 2px !important;
					}
					';
					break;
					
				case 'divi':
					$css .= '
					.et_pb_module .widerrufsrecht-button {
						font-family: inherit !important;
						font-size: 16px !important;
					}
					#et-main-area .widerrufsrecht-form-container {
						background: transparent !important;
					}
					';
					break;
					
				case 'avada':
					$css .= '
					.fusion-body .widerrufsrecht-button {
						font-family: inherit !important;
					}
					.avada-theme .widerrufsrecht-form input,
					.avada-theme .widerrufsrecht-form textarea {
						background-color: #fff !important;
					}
					';
					break;
					
				case 'oceanwp':
					$css .= '
					.oceanwp-theme .widerrufsrecht-button {
						background-color: #e74c3c !important;
					}
					#main .widerrufsrecht-form-container {
						margin: 20px 0 !important;
					}
					';
					break;
					
				case 'storefront':
					$css .= '
					.storefront .widerrufsrecht-button {
						background-color: #e74c3c !important;
						border-color: #e74c3c !important;
					}
					.storefront .widerrufsrecht-form input.input-text {
						padding: 12px !important;
					}
					';
					break;
			}
		}
		
		return $css;
	}

	/**
	 * Anwendung theme-spezifischer Fixes
	 */
	private function apply_theme_specific_fixes(): void {
		foreach ( $this->theme_fixes as $theme_fix ) {
			switch ( $theme_fix ) {
				case 'divi':
					// Divi Builder Kompatibilität
					add_filter( 'widerrufsrecht_button_wrapper_class', array( $this, 'add_divi_classes' ) );
					break;
					
				case 'elementor':
					// Elementor Widget-Konflikte vermeiden
					add_action( 'elementor/frontend/after_enqueue_styles', array( $this, 'elementor_style_fixes' ) );
					break;
			}
		}
	}

	/**
	 * Divi-spezifische CSS-Klassen hinzufügen
	 */
	public function add_divi_classes( string $classes ): string {
		return $classes . ' et_pb_module et_pb_text';
	}

	/**
	 * Elementor-Stil-Fixes
	 */
	public function elementor_style_fixes(): void {
		wp_add_inline_style( 'widerrufsrecht-button', '
			.elementor-widget-container .widerrufsrecht-button {
				display: inline-block !important;
				margin: 10px 0 !important;
			}
		' );
	}

	/**
	 * Plugin-Kompatibilität prüfen
	 */
	public function check_plugin_compatibility(): array {
		$conflicts = array();
		
		// WooCommerce Extra Checkout Fields
		if ( is_plugin_active( 'woocommerce-extra-checkout-fields-for-brazil/woocommerce-extra-checkout-fields-for-brazil.php' ) ) {
			$conflicts[] = array(
				'plugin' => 'WooCommerce Extra Checkout Fields for Brazil',
				'issue' => 'Kann Formulare beeinträchtigen',
				'fix' => 'Verwende widerrufsrecht_bypass_checkout_fields Filter'
			);
		}
		
		// WooCommerce PDF Invoices & Packing Slips
		if ( is_plugin_active( 'woocommerce-pdf-invoices-packing-slips/woocommerce-pdf-invoices-packing-slips.php' ) ) {
			add_filter( 'wpo_wcpdf_process_template_order', array( $this, 'pdf_invoice_compatibility' ), 10, 3 );
		}
		
		// WPML Kompatibilität
		if ( is_plugin_active( 'sitepress-multilingual-cms/sitepress.php' ) ) {
			add_filter( 'widerrufsrecht_button_text', array( $this, 'wpml_translate_button_text' ), 10, 2 );
		}
		
		return $conflicts;
	}

	/**
	 * PDF-Rechnung Kompatibilität
	 */
	public function pdf_invoice_compatibility( $order, $type, $args ): object {
		// Entferne Widerruf-Button aus PDF-Dokumenten
		remove_action( 'woocommerce_order_details_after_order_table', array( $this, 'add_withdrawal_button' ) );
		return $order;
	}

	/**
	 * WPML Button-Text-Übersetzung
	 */
	public function wpml_translate_button_text( string $text, int $order_id ): string {
		if ( function_exists( 'icl_translate' ) ) {
			return icl_translate( 'widerrufsrecht-button', 'button_text', $text );
		}
		return $text;
	}

	/**
	 * Erstelle Kompatibilitäts-CSS-Dateien falls nicht vorhanden
	 */
	public static function create_compatibility_css_files(): void {
		$css_dir = WIDERRUFSRECHT_BUTTON_PATH . 'assets/css/compatibility/';
		
		if ( ! file_exists( $css_dir ) ) {
			wp_mkdir_p( $css_dir );
		}
		
		$theme_css_files = array(
			'astra.css' => '
/* Astra Theme Compatibility */
.ast-container .widerrufsrecht-button {
	margin: 10px 5px !important;
	display: inline-block !important;
}

.astra-theme .widerrufsrecht-form {
	background: #fff !important;
	padding: 20px !important;
	border: 1px solid #eee !important;
}
			',
			'divi.css' => '
/* Divi Theme Compatibility */
.et_pb_section .widerrufsrecht-button {
	font-family: inherit !important;
	line-height: 1.5 !important;
}

.et-db #et-main-area .widerrufsrecht-form-container {
	max-width: none !important;
}
			',
			'storefront.css' => '
/* Storefront Theme Compatibility */
.storefront .widerrufsrecht-button {
	background-color: #e74c3c !important;
	border: 2px solid #e74c3c !important;
}

.storefront .widerrufsrecht-form {
	border: 1px solid #d3ced2 !important;
	padding: 1.618em !important;
}
			'
		);
		
		foreach ( $theme_css_files as $filename => $content ) {
			$file_path = $css_dir . $filename;
			if ( ! file_exists( $file_path ) ) {
				file_put_contents( $file_path, $content );
			}
		}
	}

	/**
	 * Liefere Kompatibilitäts-Report für Admin-Dashboard
	 */
	public function get_compatibility_report(): array {
		return array(
			'current_theme' => $this->current_theme,
			'detected_fixes' => $this->theme_fixes,
			'plugin_conflicts' => $this->check_plugin_compatibility(),
			'css_overrides_active' => ! empty( $this->theme_fixes )
		);
	}

	/**
	 * Teste ob Widerruf-Button korrekt geladen wird
	 */
	public function test_button_loading(): array {
		$test_results = array();
		
		// CSS-Test
		$button_css_loaded = wp_style_is( 'widerrufsrecht-button', 'enqueued' );
		$test_results['css_loaded'] = $button_css_loaded;
		
		// JavaScript-Test  
		$button_js_loaded = wp_script_is( 'widerrufsrecht-button', 'enqueued' );
		$test_results['js_loaded'] = $button_js_loaded;
		
		// Theme-Override-Test
		$test_results['theme_overrides'] = count( $this->theme_fixes ) > 0;
		
		return $test_results;
	}
}