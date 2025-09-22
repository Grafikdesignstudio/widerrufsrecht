<?php
/**
 * Webhook endpoints for license updates
 *
 * @package DKT\Widerrufsrecht\Api
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Api;

class Webhooks {

	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes(): void {
		register_rest_route(
			'widerruf/v1',
			'/webhook',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle_webhook' ),
				'permission_callback' => array( $this, 'verify_webhook_signature' ),
			)
		);
	}

	public function verify_webhook_signature( \WP_REST_Request $request ): bool {
		$signature = $request->get_header( 'X-Widerruf-Signature' );
		if ( empty( $signature ) ) {
			return false;
		}

		$options        = get_option( 'widerrufsrecht_button_options', array() );
		$webhook_secret = $options['webhook_secret'] ?? '';

		if ( empty( $webhook_secret ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Widerrufsrecht Webhook: No webhook secret configured' );
			}
			return false;
		}

		$body               = $request->get_body();
		$expected_signature = 'sha256=' . hash_hmac( 'sha256', $body, $webhook_secret );

		if ( ! hash_equals( $expected_signature, $signature ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Widerrufsrecht Webhook: Invalid signature' );
			}
			return false;
		}

		return true;
	}

	public function handle_webhook( \WP_REST_Request $request ): \WP_REST_Response {
		$data = $request->get_json_params();

		if ( ! is_array( $data ) ) {
			return new \WP_REST_Response(
				array( 'error' => 'Invalid JSON payload' ),
				400
			);
		}

		$event        = $data['event'] ?? '';
		$license_data = $data['license'] ?? array();

		if ( empty( $event ) || ! is_array( $license_data ) ) {
			return new \WP_REST_Response(
				array( 'error' => 'Missing event or license data' ),
				400
			);
		}

		// Process event asynchronously to return 200 quickly
		wp_schedule_single_event( time(), 'widerruf_process_webhook', array( $event, $license_data ) );

		// Return success immediately
		return new \WP_REST_Response( array( 'status' => 'received' ), 200 );
	}

	public function init_webhook_processor(): void {
		add_action( 'widerruf_process_webhook', array( $this, 'process_webhook_event' ), 10, 2 );
	}

	public function process_webhook_event( string $event, array $license_data ): void {
		$license_key = $license_data['license_key'] ?? '';
		$status      = $license_data['status'] ?? '';
		$expiry      = $license_data['expiry'] ?? '';

		if ( empty( $license_key ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Widerrufsrecht Webhook: No license key in webhook data' );
			}
			return;
		}

		// Find orders with this license key
		$orders = $this->find_orders_with_license( $license_key );

		if ( empty( $orders ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( "Widerrufsrecht Webhook: No orders found for license key {$license_key}" );
			}
			return;
		}

		switch ( $event ) {
			case 'license.updated':
				$this->handle_license_updated( $orders, $license_data );
				break;

			case 'license.revoked':
				$this->handle_license_revoked( $orders, $license_data );
				break;

			default:
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( "Widerrufsrecht Webhook: Unknown event type: {$event}" );
				}
		}
	}

	private function find_orders_with_license( string $license_key ): array {
		global $wpdb;

		// Search for order items with this license key
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT order_id, order_item_id 
				FROM {$wpdb->prefix}woocommerce_order_itemmeta 
				WHERE meta_key = '_wr_license_key' 
				AND meta_value = %s",
				$license_key
			)
		);

		$orders = array();
		foreach ( $results as $result ) {
			$order = wc_get_order( $result->order_id );
			if ( $order ) {
				$orders[] = array(
					'order'   => $order,
					'item_id' => (int) $result->order_item_id,
				);
			}
		}

		return $orders;
	}

	private function handle_license_updated( array $orders, array $license_data ): void {
		$expiry = $license_data['expiry'] ?? '';
		$status = $license_data['status'] ?? '';

		foreach ( $orders as $order_info ) {
			$order   = $order_info['order'];
			$item_id = $order_info['item_id'];

			// Update license expiry
			if ( ! empty( $expiry ) ) {
				wc_update_order_item_meta( $item_id, '_wr_license_expiry', $expiry );
			}

			// Update license status
			if ( ! empty( $status ) ) {
				wc_update_order_item_meta( $item_id, '_wr_license_status', $status );
			}

			// Add order note
			$note_parts = array();
			if ( ! empty( $expiry ) ) {
				$note_parts[] = sprintf( __( 'expiry updated to %s', 'widerrufsrecht-button' ), $expiry );
			}
			if ( ! empty( $status ) ) {
				$note_parts[] = sprintf( __( 'status updated to %s', 'widerrufsrecht-button' ), $status );
			}

			if ( ! empty( $note_parts ) ) {
				$order->add_order_note(
					sprintf(
						__( 'License updated via webhook: %s', 'widerrufsrecht-button' ),
						implode( ', ', $note_parts )
					)
				);
			}
		}
	}

	private function handle_license_revoked( array $orders, array $license_data ): void {
		$reason = $license_data['reason'] ?? 'unknown';

		foreach ( $orders as $order_info ) {
			$order   = $order_info['order'];
			$item_id = $order_info['item_id'];

			// Update license status
			wc_update_order_item_meta( $item_id, '_wr_license_status', 'revoked' );

			// Add order note
			$order->add_order_note(
				sprintf(
					__( 'License revoked via webhook (reason: %s)', 'widerrufsrecht-button' ),
					$reason
				)
			);
		}
	}
}
