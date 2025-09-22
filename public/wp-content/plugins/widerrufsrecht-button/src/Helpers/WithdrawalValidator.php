<?php
/**
 * Withdrawal deadline validator
 *
 * @package DKT\Widerrufsrecht\Helpers
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Helpers;

class WithdrawalValidator {

	/**
	 * Check if an order is still eligible for withdrawal
	 *
	 * @param \WC_Order $order WooCommerce order object.
	 * @return bool True if withdrawal is allowed, false otherwise.
	 */
	public static function is_withdrawal_allowed( \WC_Order $order ): bool {
		// Use new EU-compliant period calculation
		$deadline = \DKT\Widerrufsrecht\Legal\WithdrawalPeriods::calculate_withdrawal_deadline( $order );

		if ( ! $deadline ) {
			return false; // No withdrawal right (exceptions apply)
		}

		// Check if current time is before deadline
		return time() <= $deadline;
	}

	/**
	 * Get the withdrawal deadline for an order
	 *
	 * @param \WC_Order $order WooCommerce order object.
	 * @return int|null Timestamp of withdrawal deadline, null if order is invalid.
	 */
	public static function get_withdrawal_deadline( \WC_Order $order ): ?int {
		return \DKT\Widerrufsrecht\Legal\WithdrawalPeriods::calculate_withdrawal_deadline( $order );
	}

	/**
	 * Get the remaining days for withdrawal
	 *
	 * @param \WC_Order $order WooCommerce order object.
	 * @return int Number of remaining days. Negative if deadline passed.
	 */
	public static function get_remaining_days( \WC_Order $order ): int {
		$deadline = self::get_withdrawal_deadline( $order );
		if ( ! $deadline ) {
			return -1;
		}

		$remaining_seconds = $deadline - time();
		return (int) ceil( $remaining_seconds / DAY_IN_SECONDS );
	}

	/**
	 * Get formatted deadline date for display
	 *
	 * @param \WC_Order $order WooCommerce order object.
	 * @return string Formatted date string.
	 */
	public static function get_deadline_date_formatted( \WC_Order $order ): string {
		$deadline = self::get_withdrawal_deadline( $order );
		if ( ! $deadline ) {
			return '';
		}

		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		$date_format = $is_german ? 'd.m.Y' : get_option( 'date_format' );
		return wp_date( $date_format, $deadline );
	}

	/**
	 * Get return address data for templates
	 *
	 * @return array Return address data with placeholders.
	 */
	public static function get_return_address_data(): array {
		$options = get_option( 'widerrufsrecht_button_options', array() );

		$return_data = array(
			'return_name'     => $options['return_name'] ?? '',
			'return_company'  => $options['return_company'] ?? '',
			'return_street'   => $options['return_street'] ?? '',
			'return_postcode' => $options['return_postcode'] ?? '',
			'return_city'     => $options['return_city'] ?? '',
			'return_country'  => $options['return_country'] ?? 'DE',
		);

		// If no return address is configured, use shop address
		if ( empty( array_filter( $return_data, 'strlen' ) ) ) {
			$return_data = self::get_shop_address_data();
		} else {
			// Get country name from country code
			if ( function_exists( 'WC' ) ) {
				$countries                          = WC()->countries->get_countries();
				$return_data['return_country_name'] = $countries[ $return_data['return_country'] ] ?? $return_data['return_country'];
			} else {
				$return_data['return_country_name'] = $return_data['return_country'];
			}
		}

		// Create formatted address
		$address_parts = array_filter(
			[
				$return_data['return_company'],
				$return_data['return_name'],
				$return_data['return_street'],
				$return_data['return_postcode'] . ' ' . $return_data['return_city'],
				$return_data['return_country_name'],
			]
		);

		$return_data['return_address_formatted'] = implode( "\n", $address_parts );

		return $return_data;
	}

	/**
	 * Get shop address data as fallback
	 *
	 * @return array Shop address data.
	 */
	private static function get_shop_address_data(): array {
		if ( ! function_exists( 'WC' ) ) {
			return array();
		}

		$countries    = WC()->countries->get_countries();
		$base_country = WC()->countries->get_base_country();

		return array(
			'return_name'              => get_option( 'blogname' ),
			'return_company'           => get_option( 'woocommerce_store_address_2' ),
			'return_street'            => get_option( 'woocommerce_store_address' ),
			'return_postcode'          => get_option( 'woocommerce_store_postcode' ),
			'return_city'              => get_option( 'woocommerce_store_city' ),
			'return_country'           => $base_country,
			'return_country_name'      => $countries[ $base_country ] ?? $base_country,
			'return_address_formatted' => implode(
				"\n",
				array_filter(
					[
						get_option( 'blogname' ),
						get_option( 'woocommerce_store_address_2' ),
						get_option( 'woocommerce_store_address' ),
						get_option( 'woocommerce_store_postcode' ) . ' ' . get_option( 'woocommerce_store_city' ),
						$countries[ $base_country ] ?? $base_country,
					]
				)
			),
		);
	}
}
