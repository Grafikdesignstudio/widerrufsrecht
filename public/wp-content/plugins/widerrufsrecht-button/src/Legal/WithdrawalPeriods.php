<?php
/**
 * EU Withdrawal Period Calculation
 * Based on Article 9-12 of Consumer Rights Directive 2011/83/EU
 *
 * @package DKT\Widerrufsrecht\Legal
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Legal;

class WithdrawalPeriods {

	/**
	 * Calculate correct withdrawal deadline based on product type
	 *
	 * @param \WC_Order $order WooCommerce order object.
	 * @return int|null Withdrawal deadline timestamp, null if no deadline.
	 */
	public static function calculate_withdrawal_deadline( \WC_Order $order ): ?int {
		// Check for exceptions first
		if ( WithdrawalExceptions::has_withdrawal_exceptions( $order ) ) {
			return null;
		}

		$deadline_type = self::determine_deadline_type( $order );

		switch ( $deadline_type ) {
			case 'goods_single':
				return self::calculate_goods_deadline( $order );

			case 'goods_multiple':
				return self::calculate_multiple_goods_deadline( $order );

			case 'goods_installments':
				return self::calculate_installment_goods_deadline( $order );

			case 'services':
				return self::calculate_services_deadline( $order );

			case 'digital_content':
				return self::calculate_digital_content_deadline( $order );

			case 'mixed':
				return self::calculate_mixed_contract_deadline( $order );

			default:
				return self::calculate_default_deadline( $order );
		}
	}

	/**
	 * Determine the type of deadline calculation needed
	 *
	 * @param \WC_Order $order Order object.
	 * @return string Deadline type.
	 */
	private static function determine_deadline_type( \WC_Order $order ): string {
		$has_physical_goods      = false;
		$has_digital_content     = false;
		$has_services            = false;
		$has_multiple_deliveries = false;
		$has_installments        = false;

		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}

			if ( $product->is_virtual() ) {
				if ( self::is_digital_content( $product ) ) {
					$has_digital_content = true;
				} else {
					$has_services = true;
				}
			} else {
				$has_physical_goods = true;
			}

			// Check for multiple deliveries
			if ( $product->get_meta( '_has_multiple_deliveries' ) === 'yes' ) {
				$has_multiple_deliveries = true;
			}

			// Check for installment deliveries
			if ( $product->get_meta( '_has_installment_deliveries' ) === 'yes' ) {
				$has_installments = true;
			}
		}

		// Determine contract type
		$total_types = ( $has_physical_goods ? 1 : 0 ) +
						( $has_digital_content ? 1 : 0 ) +
						( $has_services ? 1 : 0 );

		if ( $total_types > 1 ) {
			return 'mixed';
		}

		if ( $has_physical_goods ) {
			if ( $has_installments ) {
				return 'goods_installments';
			} elseif ( $has_multiple_deliveries || count( $order->get_items() ) > 1 ) {
				return 'goods_multiple';
			} else {
				return 'goods_single';
			}
		}

		if ( $has_digital_content ) {
			return 'digital_content';
		}

		if ( $has_services ) {
			return 'services';
		}

		return 'default';
	}

	/**
	 * Calculate deadline for single goods delivery (Article 9(2)(b))
	 * Configured days from the day of receipt of goods
	 */
	private static function calculate_goods_deadline( \WC_Order $order ): int {
		$delivery_date   = self::get_goods_delivery_date( $order );
		$options         = get_option( 'widerrufsrecht_button_options', array() );
		$withdrawal_days = intval( $options['withdrawal_days'] ?? 14 );
		return self::set_deadline_to_end_of_day( $delivery_date + ( $withdrawal_days * DAY_IN_SECONDS ) );
	}

	/**
	 * Calculate deadline for multiple goods in single order (Article 9(2)(c))
	 * Configured days from the day of receipt of the last good
	 */
	private static function calculate_multiple_goods_deadline( \WC_Order $order ): int {
		$last_delivery_date = self::get_last_goods_delivery_date( $order );
		$options            = get_option( 'widerrufsrecht_button_options', array() );
		$withdrawal_days    = intval( $options['withdrawal_days'] ?? 14 );
		return self::set_deadline_to_end_of_day( $last_delivery_date + ( $withdrawal_days * DAY_IN_SECONDS ) );
	}

	/**
	 * Calculate deadline for installment/recurring deliveries (Article 9(2)(d))
	 * Configured days from the day of receipt of the first installment
	 */
	private static function calculate_installment_goods_deadline( \WC_Order $order ): int {
		$first_delivery_date = self::get_first_installment_delivery_date( $order );
		$options             = get_option( 'widerrufsrecht_button_options', array() );
		$withdrawal_days     = intval( $options['withdrawal_days'] ?? 14 );
		return self::set_deadline_to_end_of_day( $first_delivery_date + ( $withdrawal_days * DAY_IN_SECONDS ) );
	}

	/**
	 * Calculate deadline for services (Article 9(2)(a))
	 * Configured days from the day of contract conclusion
	 */
	private static function calculate_services_deadline( \WC_Order $order ): int {
		$contract_date   = $order->get_date_created()->getTimestamp();
		$options         = get_option( 'widerrufsrecht_button_options', array() );
		$withdrawal_days = intval( $options['withdrawal_days'] ?? 14 );
		return self::set_deadline_to_end_of_day( $contract_date + ( $withdrawal_days * DAY_IN_SECONDS ) );
	}

	/**
	 * Calculate deadline for digital content (Article 9(2)(a))
	 * Configured days from contract conclusion if no delivery date,
	 * or from when performance began with consent
	 */
	private static function calculate_digital_content_deadline( \WC_Order $order ): int {
		$options         = get_option( 'widerrufsrecht_button_options', array() );
		$withdrawal_days = intval( $options['withdrawal_days'] ?? 14 );

		// Check if performance has begun with express consent
		$performance_start = self::get_digital_content_performance_start( $order );

		if ( $performance_start ) {
			return self::set_deadline_to_end_of_day( $performance_start + ( $withdrawal_days * DAY_IN_SECONDS ) );
		}

		// Default to contract conclusion
		$contract_date = $order->get_date_created()->getTimestamp();
		return self::set_deadline_to_end_of_day( $contract_date + ( $withdrawal_days * DAY_IN_SECONDS ) );
	}

	/**
	 * Calculate deadline for mixed contracts
	 * Use the latest applicable deadline
	 */
	private static function calculate_mixed_contract_deadline( \WC_Order $order ): int {
		$deadlines = array();

		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}

			if ( $product->is_virtual() ) {
				if ( self::is_digital_content( $product ) ) {
					$deadlines[] = self::calculate_digital_content_deadline( $order );
				} else {
					$deadlines[] = self::calculate_services_deadline( $order );
				}
			} else {
				$deadlines[] = self::calculate_goods_deadline( $order );
			}
		}

		// Return the latest deadline to ensure full compliance
		return max( $deadlines );
	}

	/**
	 * Calculate default deadline (fallback)
	 */
	private static function calculate_default_deadline( \WC_Order $order ): int {
		$contract_date   = $order->get_date_created()->getTimestamp();
		$options         = get_option( 'widerrufsrecht_button_options', array() );
		$withdrawal_days = intval( $options['withdrawal_days'] ?? 14 );
		return self::set_deadline_to_end_of_day( $contract_date + ( $withdrawal_days * DAY_IN_SECONDS ) );
	}

	/**
	 * Get goods delivery date from order
	 */
	private static function get_goods_delivery_date( \WC_Order $order ): int {
		// Check for recorded delivery date
		$delivery_date = $order->get_meta( '_delivery_date' );
		if ( $delivery_date ) {
			return strtotime( $delivery_date );
		}

		// Check shipping date + estimated delivery time
		$shipping_date = $order->get_meta( '_shipping_date' );
		if ( $shipping_date ) {
			$estimated_delivery_days = self::get_estimated_delivery_days( $order );
			return strtotime( $shipping_date ) + ( $estimated_delivery_days * DAY_IN_SECONDS );
		}

		// Fallback: Order completion date + estimated delivery
		$completed_date = $order->get_date_completed();
		if ( $completed_date ) {
			$estimated_delivery_days = self::get_estimated_delivery_days( $order );
			return $completed_date->getTimestamp() + ( $estimated_delivery_days * DAY_IN_SECONDS );
		}

		// Ultimate fallback: Order date + configured additional shipping days
		$options                  = get_option( 'widerrufsrecht_button_options', array() );
		$additional_shipping_days = intval( $options['shipping_buffer_days'] ?? 0 );

		return $order->get_date_created()->getTimestamp() + ( $additional_shipping_days * DAY_IN_SECONDS );
	}

	/**
	 * Get last delivery date for multiple goods
	 */
	private static function get_last_goods_delivery_date( \WC_Order $order ): int {
		$delivery_dates = array();

		foreach ( $order->get_items() as $item_id => $item ) {
			$item_delivery_date = $order->get_meta( "_item_delivery_date_{$item_id}" );
			if ( $item_delivery_date ) {
				$delivery_dates[] = strtotime( $item_delivery_date );
			}
		}

		if ( ! empty( $delivery_dates ) ) {
			return max( $delivery_dates );
		}

		// Fallback to general goods delivery date
		return self::get_goods_delivery_date( $order );
	}

	/**
	 * Get first installment delivery date
	 */
	private static function get_first_installment_delivery_date( \WC_Order $order ): int {
		$first_installment_date = $order->get_meta( '_first_installment_delivery_date' );
		if ( $first_installment_date ) {
			return strtotime( $first_installment_date );
		}

		// Fallback to general goods delivery date
		return self::get_goods_delivery_date( $order );
	}

	/**
	 * Get digital content performance start date
	 */
	private static function get_digital_content_performance_start( \WC_Order $order ): ?int {
		$performance_start = $order->get_meta( '_digital_performance_start_date' );
		if ( $performance_start ) {
			return strtotime( $performance_start );
		}

		// Check individual items
		foreach ( $order->get_items() as $item_id => $item ) {
			$item_start = $order->get_meta( "_digital_performance_start_{$item_id}" );
			if ( $item_start ) {
				return strtotime( $item_start );
			}
		}

		return null;
	}

	/**
	 * Get estimated delivery days using backend settings
	 */
	private static function get_estimated_delivery_days( \WC_Order $order ): int {
		// Get configured additional shipping days from settings
		$options                  = get_option( 'widerrufsrecht_button_options', array() );
		$additional_shipping_days = intval( $options['shipping_buffer_days'] ?? 0 );

		// Check shipping method for special cases
		$shipping_methods = $order->get_shipping_methods();
		foreach ( $shipping_methods as $shipping_method ) {
			$method_id = $shipping_method->get_method_id();

			switch ( $method_id ) {
				case 'local_pickup':
					return 0; // Immediate pickup
				case 'express':
					return max( 1, $additional_shipping_days ); // Express, but respect minimum from settings
				default:
					return $additional_shipping_days; // Use configured value for all other methods
			}
		}

		// Default to configured value
		return $additional_shipping_days;
	}

	/**
	 * Check if product is digital content (vs service)
	 */
	private static function is_digital_content( \WC_Product $product ): bool {
		// Check product meta
		if ( $product->get_meta( '_is_digital_content' ) === 'yes' ) {
			return true;
		}

		// Check downloadable products
		if ( $product->is_downloadable() ) {
			return true;
		}

		// Check product categories
		$categories         = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
		$digital_categories = array( 'digital-downloads', 'ebooks', 'software', 'music', 'videos', 'games' );

		return ! empty( array_intersect( $categories, $digital_categories ) );
	}

	/**
	 * Get withdrawal period information for display
	 *
	 * @param \WC_Order $order Order object.
	 * @return array Period information.
	 */
	public static function get_period_information( \WC_Order $order ): array {
		$deadline = self::calculate_withdrawal_deadline( $order );

		if ( ! $deadline ) {
			return array(
				'has_withdrawal_right' => false,
				'reason'               => __( 'Ausnahme vom Widerrufsrecht', 'widerrufsrecht-button' ),
			);
		}

		$deadline_type     = self::determine_deadline_type( $order );
		$remaining_seconds = $deadline - time();
		$remaining_days    = max( 0, (int) ceil( $remaining_seconds / DAY_IN_SECONDS ) );

		$type_descriptions = array(
			'goods_single'       => __( 'Frist beginnt ab Warenerhalt', 'widerrufsrecht-button' ),
			'goods_multiple'     => __( 'Frist beginnt ab Erhalt der letzten Ware', 'widerrufsrecht-button' ),
			'goods_installments' => __( 'Frist beginnt ab Erhalt der ersten Teillieferung', 'widerrufsrecht-button' ),
			'services'           => __( 'Frist beginnt ab Vertragsabschluss', 'widerrufsrecht-button' ),
			'digital_content'    => __( 'Frist beginnt ab Vertragsabschluss oder Beginn der Ausführung', 'widerrufsrecht-button' ),
			'mixed'              => __( 'Frist richtet sich nach Art der Leistung', 'widerrufsrecht-button' ),
		);

		return array(
			'has_withdrawal_right' => $remaining_seconds > 0,
			'deadline_timestamp'   => $deadline,
			'deadline_formatted'   => wp_date( 'd.m.Y', $deadline ),
			'remaining_days'       => $remaining_days,
			'deadline_type'        => $deadline_type,
			'type_description'     => $type_descriptions[ $deadline_type ] ?? '',
			'is_expired'           => $remaining_seconds <= 0,
		);
	}

	/**
	 * Add delivery tracking fields to order admin
	 */
	public static function add_order_admin_fields(): void {
		add_action( 'woocommerce_admin_order_data_after_order_details', array( __CLASS__, 'render_delivery_tracking_fields' ) );
		add_action( 'woocommerce_process_shop_order_meta', array( __CLASS__, 'save_delivery_tracking_fields' ) );
	}

	/**
	 * Render delivery tracking fields in order admin
	 */
	public static function render_delivery_tracking_fields( \WC_Order $order ): void {
		?>
		<div class="order_data_column" style="clear:both;">
			<h3><?php esc_html_e( 'Widerrufsfristen-Tracking', 'widerrufsrecht-button' ); ?></h3>
			
			<p class="form-field form-field-wide">
				<label for="_delivery_date"><?php esc_html_e( 'Warenlieferung (tatsächlich):', 'widerrufsrecht-button' ); ?></label>
				<input type="date" id="_delivery_date" name="_delivery_date" value="<?php echo esc_attr( $order->get_meta( '_delivery_date' ) ); ?>" />
			</p>
			
			<p class="form-field form-field-wide">
				<label for="_shipping_date"><?php esc_html_e( 'Versanddatum:', 'widerrufsrecht-button' ); ?></label>
				<input type="date" id="_shipping_date" name="_shipping_date" value="<?php echo esc_attr( $order->get_meta( '_shipping_date' ) ); ?>" />
			</p>
			
			<p class="form-field form-field-wide">
				<label for="_digital_performance_start_date"><?php esc_html_e( 'Beginn digitale Leistungserbringung:', 'widerrufsrecht-button' ); ?></label>
				<input type="datetime-local" id="_digital_performance_start_date" name="_digital_performance_start_date" 
						value="<?php echo esc_attr( $order->get_meta( '_digital_performance_start_date' ) ); ?>" />
			</p>
			
			<?php
			$period_info = self::get_period_information( $order );
			if ( $period_info['has_withdrawal_right'] || isset( $period_info['deadline_formatted'] ) ) :
				?>
			<p class="form-field form-field-wide">
				<strong><?php esc_html_e( 'Berechnete Widerrufsfrist:', 'widerrufsrecht-button' ); ?></strong><br>
				<?php if ( $period_info['has_withdrawal_right'] ) : ?>
					<?php
					printf(
						esc_html__( 'Bis %1$s (%2$d Tage verbleibend)', 'widerrufsrecht-button' ),
						esc_html( $period_info['deadline_formatted'] ),
						esc_html( $period_info['remaining_days'] )
					);
					?>
				<?php else : ?>
					<span style="color: #d63638;">
						<?php
						echo isset( $period_info['deadline_formatted'] ) ?
							sprintf( esc_html__( 'Abgelaufen seit %s', 'widerrufsrecht-button' ), esc_html( $period_info['deadline_formatted'] ) ) :
							esc_html( $period_info['reason'] ?? __( 'Kein Widerrufsrecht', 'widerrufsrecht-button' ) );
						?>
					</span>
				<?php endif; ?>
				<br><small><?php echo esc_html( $period_info['type_description'] ?? '' ); ?></small>
			</p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Save delivery tracking fields
	 */
	public static function save_delivery_tracking_fields( int $order_id ): void {
		$fields = array( '_delivery_date', '_shipping_date', '_digital_performance_start_date' );

		foreach ( $fields as $field ) {
			if ( isset( $_POST[ $field ] ) ) {
				update_post_meta( $order_id, $field, sanitize_text_field( $_POST[ $field ] ) );
			}
		}
	}

	/**
	 * Set deadline to end of day (23:59:59) for consistency
	 */
	private static function set_deadline_to_end_of_day( int $timestamp ): int {
		$datetime = new \DateTime();
		$datetime->setTimestamp( $timestamp );
		$datetime->setTime( 23, 59, 59 );
		return $datetime->getTimestamp();
	}
}