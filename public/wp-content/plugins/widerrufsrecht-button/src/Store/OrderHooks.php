<?php
/**
 * Order hooks for license creation and revocation
 *
 * @package DKT\Widerrufsrecht\Store
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Store;

use DKT\Widerrufsrecht\Emails\LicenseEmail;

class OrderHooks {

	private LicenseEmail $license_email;

	public function __construct() {
		$this->license_email = new LicenseEmail();
	}

	public function init(): void {
		// License creation hooks
		add_action( 'woocommerce_order_status_processing', array( $this, 'process_license_order' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'process_license_order' ) );

		// License revocation hooks
		add_action( 'woocommerce_order_status_refunded', array( $this, 'revoke_license_order' ) );
		add_action( 'woocommerce_order_status_cancelled', array( $this, 'revoke_license_order' ) );

		// Admin columns
		add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_license_column' ) );
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'render_license_column' ), 10, 2 );
	}

	public function process_license_order( int $order_id ): void {
		if ( ! current_user_can( 'manage_woocommerce' ) && ! wp_doing_cron() ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		foreach ( $order->get_items() as $item_id => $item ) {
			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}

			// Check if this is a license product
			if ( ! ProductMeta::is_license_product( $product->get_id() ) ) {
				continue;
			}

			// Skip if license already created
			if ( wc_get_order_item_meta( $item_id, '_wr_license_key', true ) ) {
				continue;
			}

			$this->create_license_for_item( $order, $item_id, $item, $product );
		}
	}

	private function create_license_for_item( \WC_Order $order, int $item_id, \WC_Order_Item_Product $item, \WC_Product $product ): void {
		$plan            = ProductMeta::get_license_plan( $product->get_id() );
		$duration_months = ProductMeta::get_license_duration( $product->get_id() );
		$auto_renew      = ProductMeta::is_auto_renew( $product->get_id() );

		if ( empty( $plan ) ) {
			$order->add_order_note(
				sprintf(
					__( 'Failed to create license for "%s": No plan configured.', 'widerrufsrecht-button' ),
					$product->get_name()
				)
			);
			return;
		}

		// Prepare API request
		$options       = get_option( 'widerrufsrecht_button_options', array() );
		$api_base_url  = $options['sales_api_base_url'] ?? 'https://api.widerrufsrecht.eu';
		$sales_api_key = $options['sales_api_key'] ?? '';

		if ( empty( $sales_api_key ) ) {
			$order->add_order_note(
				__( 'Failed to create license: No sales API key configured.', 'widerrufsrecht-button' )
			);
			return;
		}

		$license_data = array(
			'plan'                => $plan,
			'customer_email'      => $order->get_billing_email(),
			'duration_months'     => $duration_months,
			'order_id'            => $order->get_id(),
			'item_id'             => $item_id,
			'sku'                 => $product->get_sku(),
			'auto_renew'          => $auto_renew,
			'domain_count_policy' => 'exclude_dev',
		);

		$response = wp_remote_post(
			rtrim( $api_base_url, '/' ) . '/v1/licenses',
			array(
				'headers' => array(
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . $sales_api_key,
				),
				'body'    => wp_json_encode( $license_data ),
				'timeout' => 30,
			)
		);

		if ( is_wp_error( $response ) ) {
			$order->add_order_note(
				sprintf(
					__( 'Failed to create license for "%1$s": %2$s', 'widerrufsrecht-button' ),
					$product->get_name(),
					$response->get_error_message()
				)
			);
			return;
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$body        = wp_remote_retrieve_body( $response );
		$data        = json_decode( $body, true );

		if ( $status_code !== 201 || ! is_array( $data ) ) {
			$order->add_order_note(
				sprintf(
					__( 'Failed to create license for "%1$s": API error (Status: %2$d)', 'widerrufsrecht-button' ),
					$product->get_name(),
					$status_code
				)
			);
			return;
		}

		// Save license data to order item
		$license_key = $data['license_key'] ?? '';
		$expiry      = $data['expiry'] ?? '';
		$portal_url  = $data['portal_url'] ?? '';

		if ( empty( $license_key ) ) {
			$order->add_order_note(
				sprintf(
					__( 'Invalid license response for "%s": No license key returned.', 'widerrufsrecht-button' ),
					$product->get_name()
				)
			);
			return;
		}

		wc_update_order_item_meta( $item_id, '_wr_license_key', $license_key );
		wc_update_order_item_meta( $item_id, '_wr_license_expiry', $expiry );
		wc_update_order_item_meta( $item_id, '_wr_license_portal_url', $portal_url );
		wc_update_order_item_meta( $item_id, '_wr_license_status', 'active' );
		wc_update_order_item_meta( $item_id, '_wr_license_plan', $plan );

		// Add order note with masked license key
		$masked_key = $this->mask_license_key( $license_key );
		$order->add_order_note(
			sprintf(
				__( 'License created for "%1$s": %2$s (expires: %3$s)', 'widerrufsrecht-button' ),
				$product->get_name(),
				$masked_key,
				$expiry
			)
		);

		// Send license email
		$email_sent = $this->license_email->send_license_email(
			$order->get_billing_email(),
			$license_key,
			$expiry,
			$portal_url,
			$order->get_order_number(),
			$product->get_name()
		);

		if ( ! $email_sent ) {
			$order->add_order_note(
				sprintf(
					__( 'Warning: Failed to send license email for "%s"', 'widerrufsrecht-button' ),
					$product->get_name()
				)
			);
		}
	}

	public function revoke_license_order( int $order_id ): void {
		if ( ! current_user_can( 'manage_woocommerce' ) && ! wp_doing_cron() ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		foreach ( $order->get_items() as $item_id => $item ) {
			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}

			// Check if this is a license product with an active license
			if ( ! ProductMeta::is_license_product( $product->get_id() ) ) {
				continue;
			}

			$license_key    = wc_get_order_item_meta( $item_id, '_wr_license_key', true );
			$license_status = wc_get_order_item_meta( $item_id, '_wr_license_status', true );

			if ( empty( $license_key ) || $license_status === 'revoked' ) {
				continue;
			}

			$this->revoke_license_for_item( $order, $item_id, $item, $product, $license_key );
		}
	}

	private function revoke_license_for_item( \WC_Order $order, int $item_id, \WC_Order_Item_Product $item, \WC_Product $product, string $license_key ): void {
		$options       = get_option( 'widerrufsrecht_button_options', array() );
		$api_base_url  = $options['sales_api_base_url'] ?? 'https://api.widerrufsrecht.eu';
		$sales_api_key = $options['sales_api_key'] ?? '';

		if ( empty( $sales_api_key ) ) {
			$order->add_order_note(
				__( 'Failed to revoke license: No sales API key configured.', 'widerrufsrecht-button' )
			);
			return;
		}

		$revoke_data = array(
			'license_key' => $license_key,
			'reason'      => $order->get_status() === 'refunded' ? 'refund' : 'cancellation',
		);

		$response = wp_remote_post(
			rtrim( $api_base_url, '/' ) . '/v1/licenses/revoke',
			array(
				'headers' => array(
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . $sales_api_key,
				),
				'body'    => wp_json_encode( $revoke_data ),
				'timeout' => 30,
			)
		);

		if ( is_wp_error( $response ) ) {
			$order->add_order_note(
				sprintf(
					__( 'Failed to revoke license for "%1$s": %2$s', 'widerrufsrecht-button' ),
					$product->get_name(),
					$response->get_error_message()
				)
			);
			return;
		}

		$status_code = wp_remote_retrieve_response_code( $response );

		if ( $status_code !== 200 ) {
			$order->add_order_note(
				sprintf(
					__( 'Failed to revoke license for "%1$s": API error (Status: %2$d)', 'widerrufsrecht-button' ),
					$product->get_name(),
					$status_code
				)
			);
			return;
		}

		// Update license status
		wc_update_order_item_meta( $item_id, '_wr_license_status', 'revoked' );

		$masked_key = $this->mask_license_key( $license_key );
		$order->add_order_note(
			sprintf(
				__( 'License revoked for "%1$s": %2$s', 'widerrufsrecht-button' ),
				$product->get_name(),
				$masked_key
			)
		);
	}

	public function add_license_column( array $columns ): array {
		// Insert before "Order status" column
		$new_columns = array();
		foreach ( $columns as $key => $title ) {
			if ( $key === 'order_status' ) {
				$new_columns['license'] = __( 'License', 'widerrufsrecht-button' );
			}
			$new_columns[ $key ] = $title;
		}

		return $new_columns;
	}

	public function render_license_column( string $column_name, int $order_id ): void {
		if ( $column_name !== 'license' ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			echo '—';
			return;
		}

		$license_info = array();

		foreach ( $order->get_items() as $item_id => $item ) {
			$product = $item->get_product();
			if ( ! $product || ! ProductMeta::is_license_product( $product->get_id() ) ) {
				continue;
			}

			$license_key    = wc_get_order_item_meta( $item_id, '_wr_license_key', true );
			$license_status = wc_get_order_item_meta( $item_id, '_wr_license_status', true );
			$license_expiry = wc_get_order_item_meta( $item_id, '_wr_license_expiry', true );
			$portal_url     = wc_get_order_item_meta( $item_id, '_wr_license_portal_url', true );

			if ( empty( $license_key ) ) {
				$license_info[] = sprintf(
					'<span style="color: #999;">%s: %s</span>',
					esc_html( $product->get_name() ),
					__( 'No license', 'widerrufsrecht-button' )
				);
				continue;
			}

			$masked_key   = $this->mask_license_key( $license_key );
			$status_color = $license_status === 'active' ? '#46b450' : '#dc3232';
			$status_text  = $license_status === 'active' ? __( 'Active', 'widerrufsrecht-button' ) : __( 'Revoked', 'widerrufsrecht-button' );

			$info_parts = array(
				'<strong>' . esc_html( $masked_key ) . '</strong>',
				sprintf( '<span style="color: %s;">%s</span>', $status_color, $status_text ),
			);

			if ( ! empty( $license_expiry ) ) {
				$info_parts[] = '<small>' . esc_html( $license_expiry ) . '</small>';
			}

			if ( ! empty( $portal_url ) ) {
				$info_parts[] = sprintf(
					'<a href="%s" target="_blank" title="%s">🔗</a>',
					esc_url( $portal_url ),
					__( 'License Portal', 'widerrufsrecht-button' )
				);
			}

			$license_info[] = implode( '<br>', $info_parts );
		}

		if ( empty( $license_info ) ) {
			echo '—';
		} else {
			echo implode( '<hr style="margin: 5px 0;">', $license_info );
		}
	}

	private function mask_license_key( string $key ): string {
		if ( strlen( $key ) <= 6 ) {
			return $key;
		}

		return '••••••' . substr( $key, -6 );
	}
}
