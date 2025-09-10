<?php
/**
 * REST API routes
 *
 * @package DKT\Widerrufsrecht\Api
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Api;

use DKT\Widerrufsrecht\Emails\Acknowledgement;

class Routes {

	private const NAMESPACE = 'widerruf/v1';

	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/request',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle_request' ),
				'permission_callback' => array( $this, 'verify_nonce' ),
				'args'                => array(
					'name'     => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => function ( $value ) {
							return ! empty( $value );
						},
					),
					'email'    => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_email',
						'validate_callback' => function ( $value ) {
							return is_email( $value );
						},
					),
					'order_id' => array(
						'required'          => false,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'reason'   => array(
						'required'          => false,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_textarea_field',
					),
					'channel'  => array(
						'required'          => false,
						'type'              => 'string',
						'default'           => 'online_button',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Verify nonce for REST API requests
	 */
	public function verify_nonce( \WP_REST_Request $request ): bool {
		$nonce = $request->get_header( 'X-WP-Nonce' );
		return wp_verify_nonce( $nonce, 'widerruf_request' );
	}

	public function handle_request( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		$name     = $request->get_param( 'name' );
		$email    = $request->get_param( 'email' );
		$order_id = $request->get_param( 'order_id' ) ?? 0;
		$reason   = $request->get_param( 'reason' ) ?? '';
		$channel  = $request->get_param( 'channel' ) ?? 'online_button';

		if ( empty( $name ) ) {
			return new \WP_Error(
				'missing_name',
				__( 'Name is required.', 'widerrufsrecht-button' ),
				array( 'status' => 400 )
			);
		}

		if ( ! is_email( $email ) ) {
			return new \WP_Error(
				'invalid_email',
				__( 'Valid email is required.', 'widerrufsrecht-button' ),
				array( 'status' => 400 )
			);
		}

		$request_id = wp_generate_uuid4();
		$timestamp  = current_time( 'mysql' );

		// Send acknowledgement email to customer
		$acknowledgement = new Acknowledgement();
		$email_sent = $acknowledgement->send_acknowledgement( $email, (int) $order_id, $name, $email, $timestamp );

		$log_entry = array(
			'id'       => $request_id,
			'ts'       => $timestamp,
			'name'     => $name,
			'email'    => $email,
			'order_id' => (int) $order_id,
			'reason'   => $reason,
			'channel'  => $channel,
			'ip'       => $this->get_client_ip(),
			'sent_ok'  => $email_sent,
		);

		$log   = get_option( 'widerrufsrecht_button_log', array() );
		$log[] = $log_entry;

		if ( count( $log ) > 10000 ) {
			$log = array_slice( $log, -10000 );
		}

		update_option( 'widerrufsrecht_button_log', $log );

		$this->send_notification_email( $log_entry );

		return new \WP_REST_Response(
			array(
				'status'      => 'ok',
				'request_id'  => $request_id,
				'received_at' => $timestamp,
			),
			200
		);
	}

	private function get_client_ip(): string {
		if ( function_exists( 'wc_get_customer_ip_address' ) ) {
			return wc_get_customer_ip_address();
		}
		return $_SERVER['REMOTE_ADDR'] ?? '';
	}

	private function send_notification_email( array $log_entry ): void {
		$options = get_option( 'widerrufsrecht_button_options', array() );

		$from_name  = $options['email_from_name'] ?? get_option( 'blogname' );
		$from_email = $options['email_from_address'] ?? get_option( 'admin_email' );

		$to      = get_option( 'admin_email' );
		$subject = sprintf(
			__( 'New withdrawal request from %s', 'widerrufsrecht-button' ),
			$log_entry['name']
		);

		$message = sprintf(
			__( "New withdrawal request received:\n\nRequest ID: %1\$s\nName: %2\$s\nEmail: %3\$s\nOrder ID: %4\$s\nReason: %5\$s\nChannel: %6\$s\nIP: %7\$s\nTimestamp: %8\$s", 'widerrufsrecht-button' ),
			$log_entry['id'],
			$log_entry['name'],
			$log_entry['email'],
			$log_entry['order_id'] ?: 'N/A',
			$log_entry['reason'] ?: 'N/A',
			$log_entry['channel'],
			$log_entry['ip'],
			$log_entry['ts']
		);

		$headers = array(
			'From: ' . $from_name . ' <' . $from_email . '>',
			'Reply-To: ' . $log_entry['email'],
		);

		wp_mail( $to, $subject, $message, $headers );

		$customer_subject = __( 'Your withdrawal request has been received', 'widerrufsrecht-button' );
		$customer_message = sprintf(
			__( "Dear %1\$s,\n\nYour withdrawal request has been received and is being processed.\n\nRequest ID: %2\$s\n\nWe will contact you shortly with further information.\n\nBest regards", 'widerrufsrecht-button' ),
			$log_entry['name'],
			$log_entry['id']
		);

		wp_mail( $log_entry['email'], $customer_subject, $customer_message, array( 'From: ' . $from_name . ' <' . $from_email . '>' ) );
	}
}

