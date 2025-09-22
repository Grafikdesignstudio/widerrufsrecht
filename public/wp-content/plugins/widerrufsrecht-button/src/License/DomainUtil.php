<?php
/**
 * Domain utility functions for license validation
 *
 * @package DKT\Widerrufsrecht\License
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\License;

class DomainUtil {

	/**
	 * Normalize a host by extracting hostname and removing www prefix and port
	 */
	public static function normalize_host( string $url_or_host ): string {
		// If it looks like a URL, parse it
		if ( strpos( $url_or_host, '://' ) !== false ) {
			$parsed = parse_url( $url_or_host );
			$host   = $parsed['host'] ?? '';
		} else {
			$host = $url_or_host;
		}

		// Remove port if present
		$host = explode( ':', $host )[0];

		// Remove www prefix
		if ( strpos( $host, 'www.' ) === 0 ) {
			$host = substr( $host, 4 );
		}

		return strtolower( trim( $host ) );
	}

	/**
	 * Check if a domain is considered a development domain
	 */
	public static function is_dev_domain( string $host ): bool {
		$host = self::normalize_host( $host );

		// Empty or invalid host
		if ( empty( $host ) ) {
			return true;
		}

		// Localhost variations
		if ( in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true ) ) {
			return true;
		}

		// IP addresses (consider as dev for now)
		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			return true;
		}

		// Development TLDs
		$dev_tlds = array( '.local', '.test', '.invalid', '.internal', '.dev' );
		foreach ( $dev_tlds as $tld ) {
			if ( substr( $host, -strlen( $tld ) ) === $tld ) {
				return true;
			}
		}

		// Development subdomains
		$dev_patterns = array( '.staging.', '.dev.' );
		foreach ( $dev_patterns as $pattern ) {
			if ( strpos( $host, $pattern ) !== false ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Get list of development domain patterns for display
	 */
	public static function get_dev_domain_patterns(): array {
		return array(
			'localhost',
			'127.0.0.1',
			'*.local',
			'*.test',
			'*.invalid',
			'*.internal',
			'*.dev',
			'*.staging.*',
			'*.dev.*',
		);
	}

	/**
	 * Validate that a host is a valid domain format
	 */
	public static function is_valid_host( string $host ): bool {
		$host = self::normalize_host( $host );

		if ( empty( $host ) ) {
			return false;
		}

		// Allow IP addresses
		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			return true;
		}

		// Basic domain validation
		return (bool) filter_var( $host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME );
	}
}
