<?php
/**
 * Withdrawal Buttons for My Orders Section
 *
 * Adds withdrawal buttons to individual orders in WooCommerce My Account > Orders
 * with automatic order data pre-filling
 *
 * @package DKT\Widerrufsrecht\Frontend
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Frontend;

// Import classes with full namespace to avoid conflicts

class MyOrdersWithdrawalButtons {

	public function init(): void {
		// Add withdrawal button to order actions in My Orders
		add_filter( 'woocommerce_my_account_my_orders_actions', array( $this, 'add_withdrawal_action' ), 10, 2 );

		// Add styles for the withdrawal button
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );

		// Debug: Log initialization
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'MyOrdersWithdrawalButtons initialized' );
		}
	}

	/**
	 * Add withdrawal action to order actions
	 */
	public function add_withdrawal_action( array $actions, \WC_Order $order ): array {
		// Debug: Log that the filter is being called
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'add_withdrawal_action called for order ID: ' . $order->get_id() );
		}

		// Only show for eligible orders
		if ( ! $this->is_order_eligible_for_withdrawal( $order ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Order ID ' . $order->get_id() . ' not eligible for withdrawal' );
			}
			return $actions;
		}

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {

			error_log( 'Order ID ' . $order->get_id() . ' IS eligible for withdrawal, adding button' );

		}

		$withdrawal_url = GlobalWithdrawalManager::get_order_withdrawal_url( $order->get_id() );

		$actions['withdrawal'] = array(
			'url'   => $withdrawal_url,
			'name'  => __( 'Widerruf', 'widerrufsrecht-button' ),
			'class' => 'button withdrawal-button',
		);

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {

			error_log( 'Withdrawal action added: ' . print_r( $actions['withdrawal'], true ) );

		}

		return $actions;
	}

	/**
	 * Check if order is eligible for withdrawal
	 */
	private function is_order_eligible_for_withdrawal( \WC_Order $order ): bool {
		// PRIORITY 1: Check for withdrawal exceptions first
		if ( \DKT\Widerrufsrecht\Legal\WithdrawalExceptions::has_withdrawal_exceptions( $order ) ) {
			return false;
		}

		// Basic order status check
		$eligible_statuses = array( 'completed', 'processing', 'on-hold' );
		if ( ! in_array( $order->get_status(), $eligible_statuses, true ) ) {
			return false;
		}

		// Calculate withdrawal deadline using same logic as other components
		$deadline = $this->calculate_withdrawal_deadline( $order );
		$now      = new \DateTime();

		// Show button only if withdrawal period is still active
		return $now <= $deadline;
	}

	/**
	 * Calculate withdrawal deadline for an order
	 */
	private function calculate_withdrawal_deadline( \WC_Order $order ): \DateTime {
		$order_date = $order->get_date_created();

		// Get configured settings
		$options         = get_option( 'widerrufsrecht_button_options', array() );
		$withdrawal_days = intval( $options['withdrawal_days'] ?? 14 );

		// For physical products: Consider shipping buffer
		$has_physical_products = false;
		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( $product && ! $product->is_virtual() ) {
				$has_physical_products = true;
				break;
			}
		}

		if ( $has_physical_products ) {
			// Use configured additional shipping days from settings
			$shipping_days = intval( $options['shipping_buffer_days'] ?? 0 );
			$deadline      = clone $order_date;
			$deadline->modify( "+{$shipping_days} days" );
			$deadline->modify( "+{$withdrawal_days} days" );
		} else {
			// Digital products: From order date
			$deadline = clone $order_date;
			$deadline->modify( "+{$withdrawal_days} days" );
		}

		// Set to end of day (23:59:59)
		$deadline->setTime( 23, 59, 59 );

		return $deadline;
	}

	/**
	 * Enqueue styles for withdrawal buttons
	 */
	public function enqueue_styles(): void {
		if ( ! is_wc_endpoint_url( 'orders' ) && ! is_account_page() ) {
			return;
		}

		wp_add_inline_style( 'woocommerce-general', $this->get_button_styles() );
	}

	/**
	 * Get CSS styles for withdrawal buttons
	 */
	private function get_button_styles(): string {
		// Get plugin settings for button colors and dimensions
		$plugin_options     = get_option( 'widerrufsrecht_button_options', array() );
		$button_color       = sanitize_hex_color( $plugin_options['button_bg_color'] ?? '#6F42BF' );
		$button_hover_color = sanitize_hex_color( $plugin_options['button_hover_color'] ?? '#8E43AD' );
		$button_width       = absint( $plugin_options['button_width_px'] ?? 100 );
		$button_height      = absint( $plugin_options['button_height_px'] ?? 48 );

		return '
		.withdrawal-button {
			background-color: ' . esc_attr( $button_color ) . ' !important;
			color: white !important;
			border: none !important;
			padding: 0 16px !important;
			border-radius: 4px !important;
			text-decoration: none !important;
			font-size: 14px !important;
			transition: background-color 0.2s ease !important;
			min-width: ' . esc_attr( $button_width ) . 'px !important;
			height: ' . esc_attr( $button_height ) . 'px !important;
			line-height: ' . esc_attr( $button_height ) . 'px !important;
			display: inline-block !important;
		}
		
		.withdrawal-button:hover {
			background-color: ' . esc_attr( $button_hover_color ) . ' !important;
			color: white !important;
		}
		
		.woocommerce-MyAccount-orders .withdrawal-button {
			margin-left: 5px;
		}
		
		@media (max-width: 768px) {
			.withdrawal-button {
				margin: 2px 0;
				display: block;
				text-align: center;
			}
		}
		';
	}
}
