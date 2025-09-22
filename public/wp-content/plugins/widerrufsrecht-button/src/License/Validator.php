<?php
/**
 * License validation
 *
 * @package DKT\Widerrufsrecht\License
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\License;

class Validator {

	/**
	 * Check if license key format is valid
	 *
	 * @param string $key License key to validate.
	 * @return bool
	 */
	public function is_key_format_valid( string $key ): bool {
		if ( empty( $key ) ) {
			return false;
		}

		// Expected format: XXXX-XXXX-XXXX-XXXX (A-Z and 0-9 only)
		$pattern = '/^[A-Z0-9]{4}(?:-[A-Z0-9]{4}){3}$/';
		return (bool) preg_match( $pattern, strtoupper( $key ) );
	}

	/**
	 * Get license status from remote API
	 *
	 * @param string $key License key to check.
	 * @param string $domain Domain to validate against.
	 * @return array Status information with keys: status, plan, expiry, domains_used, domains_allowed
	 */
	public function get_status( string $key, string $domain = '' ): array {
		if ( ! $this->is_key_format_valid( $key ) ) {
			return array(
				'status'  => 'invalid',
				'message' => __( 'Invalid license key format.', 'widerrufsrecht-button' ),
			);
		}

		// Use current domain if not specified
		if ( empty( $domain ) ) {
			$domain = DomainUtil::normalize_host( home_url() );
		}

		// Normalize the domain
		$domain = DomainUtil::normalize_host( $domain );

		// Check cache first
		$cache_key = 'wr_license_' . md5( $key . $domain );
		$cached    = get_transient( $cache_key );
		if ( false !== $cached ) {
			return $cached;
		}

		// Get settings
		$options             = get_option( 'widerrufsrecht_button_options', array() );
		$api_base_url        = $options['api_base_url'] ?? 'https://api.widerrufsrecht.eu';
		$client_api_key      = $options['client_api_key'] ?? '';
		$exclude_dev_domains = $options['exclude_dev_domains'] ?? true;

		// Determine if this is a dev domain and should be excluded from counting
		$count_dev = ! ( $exclude_dev_domains && DomainUtil::is_dev_domain( $domain ) );

		$response = wp_remote_post(
			rtrim( $api_base_url, '/' ) . '/v1/validate',
			array(
				'headers' => array(
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . $client_api_key,
				),
				'body'    => wp_json_encode(
					array(
						'key'       => $key,
						'domain'    => $domain,
						'count_dev' => $count_dev,
					)
				),
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) ) {
			$result = array(
				'status'  => 'unknown',
				'message' => sprintf(
					__( 'Connection error: %s', 'widerrufsrecht-button' ),
					$response->get_error_message()
				),
			);
			set_transient( $cache_key, $result, 5 * MINUTE_IN_SECONDS ); // Short cache for errors
			return $result;
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$body        = wp_remote_retrieve_body( $response );
		$data        = json_decode( $body, true );

		if ( $status_code !== 200 || ! is_array( $data ) ) {
			$result = array(
				'status'  => 'invalid',
				'message' => $data['message'] ?? __( 'Invalid response from license server.', 'widerrufsrecht-button' ),
			);
			set_transient( $cache_key, $result, HOUR_IN_SECONDS );
			return $result;
		}

		// Cache successful response for 12 hours
		set_transient( $cache_key, $data, 12 * HOUR_IN_SECONDS );

		return $data;
	}

	/**
	 * Activate domain for license
	 *
	 * @param string $key License key.
	 * @param string $domain Domain to activate.
	 * @return array Result with success/error information
	 */
	public function activate_domain( string $key, string $domain = '' ): array {
		if ( ! $this->is_key_format_valid( $key ) ) {
			return array(
				'success' => false,
				'message' => __( 'Invalid license key format.', 'widerrufsrecht-button' ),
			);
		}

		// Use current domain if not specified
		if ( empty( $domain ) ) {
			$domain = DomainUtil::normalize_host( home_url() );
		}

		// Normalize the domain
		$domain = DomainUtil::normalize_host( $domain );

		// Check if we should ignore dev domains
		$options             = get_option( 'widerrufsrecht_button_options', array() );
		$exclude_dev_domains = $options['exclude_dev_domains'] ?? true;

		if ( $exclude_dev_domains && DomainUtil::is_dev_domain( $domain ) ) {
			return array(
				'success' => true,
				'message' => __( 'Development domain - activation not required.', 'widerrufsrecht-button' ),
			);
		}

		$api_base_url   = $options['api_base_url'] ?? 'https://api.widerrufsrecht.eu';
		$client_api_key = $options['client_api_key'] ?? '';

		$response = wp_remote_post(
			rtrim( $api_base_url, '/' ) . '/v1/activate',
			array(
				'headers' => array(
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . $client_api_key,
				),
				'body'    => wp_json_encode(
					array(
						'key'    => $key,
						'domain' => $domain,
					)
				),
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => sprintf(
					__( 'Connection error: %s', 'widerrufsrecht-button' ),
					$response->get_error_message()
				),
			);
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$body        = wp_remote_retrieve_body( $response );
		$data        = json_decode( $body, true );

		if ( $status_code !== 200 ) {
			return array(
				'success' => false,
				'message' => $data['message'] ?? __( 'Failed to activate domain.', 'widerrufsrecht-button' ),
			);
		}

		// Clear cache after successful activation
		$cache_key = 'wr_license_' . md5( $key . $domain );
		delete_transient( $cache_key );

		return array(
			'success' => true,
			'message' => $data['message'] ?? __( 'Domain activated successfully.', 'widerrufsrecht-button' ),
		);
	}

	/**
	 * Get license plan type
	 *
	 * @param string $key License key.
	 * @return string Plan type: single, five, unlimited, developer
	 */
	public function get_plan( string $key ): string {
		$status = $this->get_status( $key );
		return $status['plan'] ?? '';
	}

	/**
	 * Get license expiry date
	 *
	 * @param string $key License key.
	 * @return string Expiry date or empty string
	 */
	public function get_expiry( string $key ): string {
		$status = $this->get_status( $key );
		return $status['expiry'] ?? '';
	}

	/**
	 * Check if pro features are available
	 *
	 * @return bool
	 */
	public function is_pro(): bool {
		$options     = get_option( 'widerrufsrecht_button_options', array() );
		$license_key = $options['client_api_key'] ?? '';

		if ( empty( $license_key ) ) {
			return false;
		}

		$status = $this->get_status( $license_key );
		return isset( $status['status'] ) && $status['status'] === 'active';
	}
}
