<?php
/**
 * License validation
 *
 * @package DKT\Widerrufsrecht\License
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\License;

class Validator {

	private const LICENSE_API_URL = 'https://api.widerrufsrecht.eu/v1/validate';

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

		// Expected format: XXXX-XXXX-XXXX-XXXX (alphanumeric)
		$pattern = '/^[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/';
		return (bool) preg_match( $pattern, strtoupper( $key ) );
	}

	/**
	 * Get license status from remote API
	 *
	 * @param string $key License key to check.
	 * @param string $domain Domain to validate against.
	 * @return string Status: 'unknown', 'valid', or 'invalid'.
	 */
	public function get_status( string $key, string $domain ): string {
		if ( ! $this->is_key_format_valid( $key ) ) {
			return 'invalid';
		}

		// TODO: Implement HTTP call to https://api.widerrufsrecht.eu
		// This should:
		// 1. Make a POST request to self::LICENSE_API_URL
		// 2. Send license key and domain in the request body
		// 3. Parse the response and return appropriate status
		// 4. Cache the result for a reasonable time (e.g., 12 hours)
		// 5. Handle network errors gracefully by returning 'unknown'
		//
		// Example implementation outline:
		// $response = wp_remote_post( self::LICENSE_API_URL, [
		// 'body' => [
		// 'license_key' => $key,
		// 'domain' => $domain,
		// 'plugin_version' => WIDERRUFSRECHT_BUTTON_VERSION,
		// ],
		// 'timeout' => 10,
		// ] );
		//
		// if ( is_wp_error( $response ) ) {
		// return 'unknown';
		// }
		//
		// $body = wp_remote_retrieve_body( $response );
		// $data = json_decode( $body, true );
		//
		// if ( isset( $data['valid'] ) && $data['valid'] === true ) {
		// return 'valid';
		// }
		//
		// return 'invalid';

		return 'unknown';
	}

	/**
	 * Check if pro features are available
	 *
	 * @return bool
	 */
	public function is_pro(): bool {
		$options     = get_option( 'widerrufsrecht_button_options', array() );
		$license_key = $options['license_key'] ?? '';

		if ( empty( $license_key ) ) {
			return false;
		}

		$domain = wp_parse_url( home_url(), PHP_URL_HOST );
		$status = $this->get_status( $license_key, $domain );

		// TODO: Cache this result to avoid repeated API calls
		// Consider using WordPress transients:
		// $cache_key = 'widerrufsrecht_license_status_' . md5( $license_key . $domain );
		// $cached = get_transient( $cache_key );
		// if ( false !== $cached ) {
		// return $cached === 'valid';
		// }
		// set_transient( $cache_key, $status, 12 * HOUR_IN_SECONDS );

		return 'valid' === $status;
	}
}

