<?php
/**
 * Handles global button styles
 *
 * @package DKT\Widerrufsrecht\Frontend
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Frontend;

class Styles {

	public function init(): void {
		add_action( 'wp_head', array( $this, 'output_styles' ), 1 );
		add_action( 'woocommerce_email_styles', array( $this, 'output_email_styles' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_pre_contractual_styles' ) );
	}

	public function output_styles(): void {
		// Prevent output if headers already sent
		if ( headers_sent() ) {
			return;
		}

		$options = get_option( 'widerrufsrecht_button_options', array() );

		// Force reload options if empty
		if ( empty( $options['button_bg_color'] ) || empty( $options['button_hover_color'] ) ) {
			// Get fresh from database
			$options = get_option( 'widerrufsrecht_button_options', array() );
		}

		$width       = absint( $options['button_width_px'] ?? 220 );
		$height      = absint( $options['button_height_px'] ?? 48 );
		$bg_color    = sanitize_hex_color( $options['button_bg_color'] ?? '#6F42BF' );
		$hover_color = sanitize_hex_color( $options['button_hover_color'] ?? '#8E43AD' );

		// Ensure we have valid colors
		if ( empty( $bg_color ) ) {
			$bg_color = '#6F42BF';
		}
		if ( empty( $hover_color ) ) {
			$hover_color = '#8E43AD';
		}

		?>
		<style id="widerruf-button-styles">
			.widerruf-btn {
				width: <?php echo esc_attr( $width ); ?>px !important;
				height: <?php echo esc_attr( $height ); ?>px !important;
				line-height: <?php echo esc_attr( $height - 24 ); ?>px !important;
				max-width: 100%;
				background-color: <?php echo esc_attr( $bg_color ); ?> !important;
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
				background-color: <?php echo esc_attr( $hover_color ); ?> !important;
				color: white !important;
				text-decoration: none !important;
			}
			
			.widerruf-btn:focus {
				outline: 2px solid <?php echo esc_attr( $bg_color ); ?> !important;
				outline-offset: 2px !important;
			}
			
			/* WooCommerce My Account Orders withdrawal action button */
			.woocommerce-orders-table .order-actions .button[href*="withdrawal_action"],
			.woocommerce-MyAccount-content .order-actions .button[href*="withdrawal_action"],
			.woocommerce-orders-table .order-actions .button[href*="widerruf"],
			.woocommerce-MyAccount-content .order-actions .button[href*="widerruf"],
			.wc-block-order-confirmation__actions .button[href*="withdrawal_action"],
			.order-actions .withdrawal a,
			.woocommerce-orders-table .order-actions .wc-action-button-withdrawal,
			.woocommerce-MyAccount-content .order-actions .wc-action-button-withdrawal,
			.widerruf-order-action-btn {
				width: <?php echo esc_attr( $width ); ?>px !important;
				height: <?php echo esc_attr( $height ); ?>px !important;
				line-height: <?php echo esc_attr( $height - 24 ); ?>px !important;
				max-width: 100%;
				background-color: <?php echo esc_attr( $bg_color ); ?> !important;
				border: none !important;
				color: white !important;
				padding: 12px 24px !important;
				font-size: 16px !important;
				font-weight: 600 !important;
				border-radius: 4px !important;
				text-align: center !important;
				text-decoration: none !important;
				transition: background-color 0.3s ease !important;
				box-sizing: border-box !important;
			}
			
			.woocommerce-orders-table .order-actions .button[href*="withdrawal_action"]:hover,
			.woocommerce-MyAccount-content .order-actions .button[href*="withdrawal_action"]:hover,
			.woocommerce-orders-table .order-actions .button[href*="widerruf"]:hover,
			.woocommerce-MyAccount-content .order-actions .button[href*="widerruf"]:hover,
			.wc-block-order-confirmation__actions .button[href*="withdrawal_action"]:hover,
			.order-actions .withdrawal a:hover,
			.woocommerce-orders-table .order-actions .wc-action-button-withdrawal:hover,
			.woocommerce-MyAccount-content .order-actions .wc-action-button-withdrawal:hover,
			.widerruf-order-action-btn:hover {
				background-color: <?php echo esc_attr( $hover_color ); ?> !important;
				color: white !important;
				text-decoration: none !important;
			}
		</style>
		<script>
		(function() {
			document.addEventListener('DOMContentLoaded', function() {
				// Find all order action buttons that contain "Widerruf" text
				const orderActionButtons = document.querySelectorAll('.woocommerce-orders-table .order-actions a, .woocommerce-MyAccount-content .order-actions a');
				orderActionButtons.forEach(function(button) {
					const buttonText = button.textContent.trim().toLowerCase();
					if (buttonText.includes('widerruf') || buttonText.includes('withdraw')) {
						button.classList.add('widerruf-order-action-btn');
					}
				});
			});
		})();
		</script>
		<?php
	}

	public function output_email_styles( $css ): string {
		$options = get_option( 'widerrufsrecht_button_options', array() );

		$width       = absint( $options['button_width_px'] ?? 220 );
		$height      = absint( $options['button_height_px'] ?? 48 );
		$bg_color    = sanitize_hex_color( $options['button_bg_color'] ?? '#DC3545' );
		$hover_color = sanitize_hex_color( $options['button_hover_color'] ?? '#B02A35' );

		// Update old blue defaults to new red defaults
		if ( $bg_color === '#0A7CFF' ) {
			$bg_color = '#DC3545';
		}
		if ( $hover_color === '#085FCC' ) {
			$hover_color = '#B02A35';
		}

		$css .= '
			.widerruf-btn {
				width: ' . $width . 'px !important;
				height: ' . $height . 'px !important;
				line-height: ' . ( $height - 24 ) . 'px !important;
				max-width: 100%;
				background-color: ' . $bg_color . ' !important;
				border: none !important;
				color: white !important;
				padding: 12px 24px !important;
				font-size: 16px !important;
				font-weight: 600 !important;
				border-radius: 4px !important;
				text-align: center !important;
				text-decoration: none !important;
				display: inline-block !important;
			}
			.widerruf-btn:hover {
				background-color: ' . $hover_color . ' !important;
				color: white !important;
			}
		';

		return $css;
	}

	/**
	 * Enqueue pre-contractual information styles
	 */
	public function enqueue_pre_contractual_styles(): void {
		$options = get_option( 'widerrufsrecht_button_options', array() );

		// Only enqueue on product pages or when pre-contractual info is enabled
		if ( empty( $options['enable_pre_contractual_info'] ) ) {
			return;
		}

		if ( is_product() || is_shop() || is_product_category() || is_product_tag() ) {
			wp_enqueue_style(
				'widerruf-pre-contractual-info',
				WIDERRUFSRECHT_BUTTON_URL . 'assets/css/pre-contractual-info.css',
				array(),
				WIDERRUFSRECHT_BUTTON_VERSION
			);
		}
	}
}