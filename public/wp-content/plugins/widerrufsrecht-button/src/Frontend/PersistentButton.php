<?php
/**
 * Persistent Button functionality for withdrawal rights
 *
 * @package DKT\Widerrufsrecht\Frontend
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Frontend;

class PersistentButton {

	const OPTION_NAME = 'widerrufsrecht_button_options';

	public function __construct() {
		add_action( 'wp_footer', array( $this, 'render_persistent_button' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Enqueue styles and scripts for the persistent button
	 */
	public function enqueue_assets(): void {
		if ( ! $this->is_enabled() ) {
			return;
		}

		// Enqueue styles
		wp_register_style( 'wr-persistent-button', false );
		wp_enqueue_style( 'wr-persistent-button' );
		
		$custom_css = $this->get_button_css();
		wp_add_inline_style( 'wr-persistent-button', $custom_css );

		// Enqueue confirmation modal JavaScript
		wp_enqueue_script(
			'widerrufsrecht-confirmation-modal',
			WIDERRUFSRECHT_BUTTON_URL . 'assets/js/confirmation-modal.js',
			array( 'jquery' ),
			WIDERRUFSRECHT_BUTTON_VERSION,
			true
		);

		// Localize script with necessary data
		$options = get_option( self::OPTION_NAME, array() );
		$form_page_id = $options['form_page_id'] ?? 0;
		$form_url = $form_page_id ? get_permalink( $form_page_id ) : home_url( '/widerruf/' );
		
		wp_localize_script(
			'widerrufsrecht-confirmation-modal',
			'widerrufsrechtData',
			array(
				'apiUrl'              => rest_url( 'widerruf/v1/request' ),
				'nonce'               => wp_create_nonce( 'widerruf_request' ),
				'formUrl'             => $form_url,
				'confirmHeadline'     => $options['confirm_headline'] ?? __( 'Widerruf bestätigen', 'widerrufsrecht-button' ),
				'confirmBody'         => $options['confirm_body'] ?? __( 'Sind Sie sicher, dass Sie diesen Vertrag widerrufen möchten?', 'widerrufsrecht-button' ),
			)
		);
	}

	/**
	 * Render the persistent withdrawal button
	 */
	public function render_persistent_button(): void {
		if ( ! $this->is_enabled() ) {
			return;
		}

		$options = get_option( self::OPTION_NAME, array() );
		$position = $options['persistent_button_position'] ?? 'bottom-right';
		// Use button_label from options as default for persistent button
		$button_label = $options['button_label'] ?? 'Vertrag widerrufen';
		$text = $options['persistent_button_text'] ?? $button_label;
		$distance = $options['persistent_button_distance'] ?? 20;

		$position_class = 'wr-persistent-' . $position;
		?>
		<div id="wr-persistent-button" class="wr-persistent-button <?php echo esc_attr( $position_class ); ?>">
			<button type="button" class="wr-persistent-btn" id="wr-persistent-withdrawal-btn">
				<?php echo esc_html( $text ); ?>
			</button>
		</div>
		
		<script type="text/javascript">
		document.addEventListener('DOMContentLoaded', function() {
			var persistentBtn = document.getElementById('wr-persistent-withdrawal-btn');
			if (persistentBtn) {
				persistentBtn.addEventListener('click', function() {
					// Try to find existing withdrawal button and trigger its functionality
					var existingBtn = document.querySelector('.widerruf-button, .withdrawal-button, [data-widerruf="true"]');
					if (existingBtn) {
						existingBtn.click();
					} else {
						// Fallback: redirect to withdrawal page or show modal
						<?php
						$form_page_id = $options['form_page_id'] ?? 0;
						if ( $form_page_id ) {
							$form_page_url = get_permalink( $form_page_id );
							echo "window.location.href = '" . esc_js( $form_page_url ) . "';";
						} else {
							// Fallback: redirect to default withdrawal endpoint or create modal
							$withdrawal_url = wc_get_account_endpoint_url( 'withdrawal' );
							if ( $withdrawal_url ) {
								echo "window.location.href = '" . esc_js( $withdrawal_url ) . "';";
							} else {
								// Ultimate fallback: redirect to my-account with withdrawal endpoint
								$my_account_url = wc_get_page_permalink( 'myaccount' );
								echo "window.location.href = '" . esc_js( $my_account_url . 'withdrawal/' ) . "';";
							}
						}
						?>
					}
				});
			}
		});
		</script>
		<?php
	}

	/**
	 * Generate CSS for the persistent button based on settings
	 */
	private function get_button_css(): string {
		$options = get_option( self::OPTION_NAME, array() );
		$bg_color = $options['button_bg_color'] ?? '#6F42BF';
		$hover_color = $options['button_hover_color'] ?? '#8E43AD';
		$distance = $options['persistent_button_distance'] ?? 20;
		
		// Use same styling as main buttons
		$border_radius = $options['button_border_radius'] ?? 3;
		$font_size = $options['button_font_size'] ?? 16;
		$padding_vertical = $options['button_padding_vertical'] ?? 12;
		$padding_horizontal = $options['button_padding_horizontal'] ?? 24;
		
		// Calculate mobile responsive values
		$mobile_padding_vertical = max(8, $padding_vertical - 2);
		$mobile_padding_horizontal = max(16, $padding_horizontal - 4);
		$mobile_font_size = max(12, $font_size - 2);
		
		return "
		.wr-persistent-button {
			position: fixed !important;
			z-index: 2147483647 !important;
			font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
			display: block !important;
			visibility: visible !important;
			opacity: 1 !important;
			pointer-events: auto !important;
		}
		
		.wr-persistent-top-left {
			top: {$distance}px;
			left: {$distance}px;
		}
		
		.wr-persistent-top-center {
			top: {$distance}px;
			left: 50%;
			transform: translateX(-50%);
		}
		
		.wr-persistent-top-right {
			top: {$distance}px;
			right: {$distance}px;
		}
		
		.wr-persistent-bottom-left {
			bottom: {$distance}px;
			left: {$distance}px;
		}
		
		.wr-persistent-bottom-center {
			bottom: {$distance}px;
			left: 50%;
			transform: translateX(-50%);
		}
		
		.wr-persistent-bottom-right {
			bottom: {$distance}px;
			right: {$distance}px;
		}
		
		.wr-persistent-btn {
			background: {$bg_color} !important;
			color: white !important;
			border: none !important;
			padding: {$padding_vertical}px {$padding_horizontal}px !important;
			border-radius: {$border_radius}px !important;
			font-weight: 600 !important;
			font-size: {$font_size}px !important;
			cursor: pointer !important;
			box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15) !important;
			transition: all 0.3s ease !important;
			text-transform: none !important;
			line-height: 1.2 !important;
			display: block !important;
			visibility: visible !important;
			opacity: 1 !important;
			width: auto !important;
			height: auto !important;
			position: relative !important;
			margin: 0 !important;
		}
		
		.wr-persistent-btn:hover {
			background: {$hover_color} !important;
			box-shadow: 0 6px 20px rgba(0, 0, 0, 0.25) !important;
			transform: translateY(-2px) !important;
		}
		
		.wr-persistent-btn:active {
			transform: translateY(0) !important;
			box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2) !important;
		}
		
		@media (max-width: 768px) {
			.wr-persistent-btn {
				padding: {$mobile_padding_vertical}px {$mobile_padding_horizontal}px !important;
				font-size: {$mobile_font_size}px !important;
			}
		}
		";
	}

	/**
	 * Check if persistent button is enabled
	 */
	private function is_enabled(): bool {
		$options = get_option( self::OPTION_NAME, array() );
		return ! empty( $options['persistent_button_enabled'] );
	}
}