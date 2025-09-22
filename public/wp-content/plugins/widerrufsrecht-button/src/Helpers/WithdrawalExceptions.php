<?php
/**
 * Withdrawal Exceptions Handler (EU Directive 2023/2673 Articles 18-20)
 *
 * @package DKT\Widerrufsrecht\Helpers
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Helpers;

class WithdrawalExceptions {

	/**
	 * EU Directive withdrawal exception types
	 */
	const EXCEPTION_DIGITAL_CONTENT    = 'digital_content';
	const EXCEPTION_PERISHABLE_GOODS   = 'perishable_goods';
	const EXCEPTION_PERSONALIZED_GOODS = 'personalized_goods';
	const EXCEPTION_SEALED_GOODS       = 'sealed_goods';
	const EXCEPTION_SERVICES_PERFORMED = 'services_performed';
	const EXCEPTION_NEWSPAPERS         = 'newspapers';
	const EXCEPTION_CUSTOM_GOODS       = 'custom_goods';

	/**
	 * Check if an order has any withdrawal exceptions
	 *
	 * @param \WC_Order $order WooCommerce order.
	 * @return bool True if order has exceptions.
	 */
	public static function has_withdrawal_exceptions( \WC_Order $order ): bool {
		$exceptions = self::get_order_exceptions( $order );
		return ! empty( $exceptions );
	}

	/**
	 * Get all withdrawal exceptions for an order
	 *
	 * @param \WC_Order $order WooCommerce order.
	 * @return array Array of exception data.
	 */
	public static function get_order_exceptions( \WC_Order $order ): array {
		$exceptions = array();

		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}

			$product_exceptions = self::get_product_exceptions( $product );
			if ( ! empty( $product_exceptions ) ) {
				$exceptions[] = array(
					'product_name' => $product->get_name(),
					'product_id'   => $product->get_id(),
					'exceptions'   => $product_exceptions,
					'quantity'     => $item->get_quantity(),
				);
			}
		}

		return $exceptions;
	}

	/**
	 * Get withdrawal exceptions for a product
	 *
	 * @param \WC_Product $product WooCommerce product.
	 * @return array Array of exception types and reasons.
	 */
	public static function get_product_exceptions( \WC_Product $product ): array {
		$exceptions = array();

		// Check global settings first
		$global_exceptions = self::get_global_exceptions_for_product( $product );
		$exceptions        = array_merge( $exceptions, $global_exceptions );

		// Check manual exception setting
		$manual_exceptions = get_post_meta( $product->get_id(), '_withdrawal_exceptions', true );
		if ( ! empty( $manual_exceptions ) && is_array( $manual_exceptions ) ) {
			foreach ( $manual_exceptions as $exception_type ) {
				$exceptions[ $exception_type ] = self::get_exception_reason( $exception_type );
			}
		}

		// Auto-detect based on product type and properties (if no manual exceptions)
		if ( empty( $manual_exceptions ) ) {
			$auto_exceptions = self::detect_automatic_exceptions( $product );
			$exceptions      = array_merge( $exceptions, $auto_exceptions );
		}

		return $exceptions;
	}

	/**
	 * Automatically detect exceptions based on product properties
	 *
	 * @param \WC_Product $product WooCommerce product.
	 * @return array Detected exceptions.
	 */
	private static function detect_automatic_exceptions( \WC_Product $product ): array {
		$exceptions = array();

		// Digital/Virtual products
		if ( $product->is_virtual() || $product->is_downloadable() ) {
			$exceptions[ self::EXCEPTION_DIGITAL_CONTENT ] = self::get_exception_reason( self::EXCEPTION_DIGITAL_CONTENT );
		}

		// Check product categories for auto-detection
		$categories = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );

		if ( is_array( $categories ) ) {
			// Perishable goods categories
			$perishable_categories = array( 'food', 'fresh', 'perishable', 'lebensmittel', 'frisch' );
			if ( array_intersect( $categories, $perishable_categories ) ) {
				$exceptions[ self::EXCEPTION_PERISHABLE_GOODS ] = self::get_exception_reason( self::EXCEPTION_PERISHABLE_GOODS );
			}

			// Hygiene/sealed goods
			$sealed_categories = array( 'hygiene', 'health', 'cosmetics', 'underwear', 'hygiene-artikel' );
			if ( array_intersect( $categories, $sealed_categories ) ) {
				$exceptions[ self::EXCEPTION_SEALED_GOODS ] = self::get_exception_reason( self::EXCEPTION_SEALED_GOODS );
			}

			// Custom/personalized goods
			$custom_categories = array( 'custom', 'personalized', 'made-to-order', 'individuell', 'personalisiert' );
			if ( array_intersect( $categories, $custom_categories ) ) {
				$exceptions[ self::EXCEPTION_PERSONALIZED_GOODS ] = self::get_exception_reason( self::EXCEPTION_PERSONALIZED_GOODS );
			}
		}

		// Check product tags
		$tags = wp_get_post_terms( $product->get_id(), 'product_tag', array( 'fields' => 'slugs' ) );
		if ( is_array( $tags ) ) {
			if ( in_array( 'no-returns', $tags ) || in_array( 'kein-widerruf', $tags ) ) {
				$exceptions[ self::EXCEPTION_CUSTOM_GOODS ] = self::get_exception_reason( self::EXCEPTION_CUSTOM_GOODS );
			}
		}

		return $exceptions;
	}

	/**
	 * Get exception reason text
	 *
	 * @param string $exception_type Exception type constant.
	 * @return array Reason with title and description.
	 */
	public static function get_exception_reason( string $exception_type ): array {
		$is_german = strpos( get_locale(), 'de_' ) === 0;

		$reasons = array(
			self::EXCEPTION_DIGITAL_CONTENT    => array(
				'title'       => $is_german ? 'Digitale Inhalte' : 'Digital Content',
				'description' => $is_german
					? 'Das Widerrufsrecht erlischt bei digitalen Inhalten nach Beginn der Ausführung mit Ihrer ausdrücklichen Zustimmung.'
					: 'The right of withdrawal expires for digital content after the beginning of performance with your express consent.',
				'article'     => 'Art. 18 lit. a',
			),
			self::EXCEPTION_PERISHABLE_GOODS   => array(
				'title'       => $is_german ? 'Verderbliche Waren' : 'Perishable Goods',
				'description' => $is_german
					? 'Waren, die schnell verderben können oder deren Verfallsdatum schnell überschritten würde.'
					: 'Goods which are liable to deteriorate or expire rapidly.',
				'article'     => 'Art. 18 lit. b',
			),
			self::EXCEPTION_PERSONALIZED_GOODS => array(
				'title'       => $is_german ? 'Personalisierte Waren' : 'Personalized Goods',
				'description' => $is_german
					? 'Waren, die nach Kundenspezifikation angefertigt oder eindeutig auf persönliche Bedürfnisse zugeschnitten sind.'
					: 'Goods made to the consumer\'s specifications or clearly personalized.',
				'article'     => 'Art. 18 lit. c',
			),
			self::EXCEPTION_SEALED_GOODS       => array(
				'title'       => $is_german ? 'Versiegelte Waren' : 'Sealed Goods',
				'description' => $is_german
					? 'Waren, die aus Gründen des Gesundheitsschutzes oder der Hygiene nicht zur Rückgabe geeignet sind und nach der Lieferung entsiegelt wurden.'
					: 'Goods which are not suitable for return due to health protection or hygiene reasons and were unsealed after delivery.',
				'article'     => 'Art. 18 lit. d',
			),
			self::EXCEPTION_SERVICES_PERFORMED => array(
				'title'       => $is_german ? 'Vollständig erbrachte Dienstleistungen' : 'Fully Performed Services',
				'description' => $is_german
					? 'Dienstleistungen, die vollständig erbracht wurden und mit der Ausführung mit Ihrer ausdrücklichen vorherigen Zustimmung begonnen wurde.'
					: 'Services which have been fully performed and the performance of which began with your express prior consent.',
				'article'     => 'Art. 18 lit. e',
			),
			self::EXCEPTION_NEWSPAPERS         => array(
				'title'       => $is_german ? 'Zeitungen und Zeitschriften' : 'Newspapers and Magazines',
				'description' => $is_german
					? 'Zeitungen, Zeitschriften oder Illustrierte mit Ausnahme von Abonnement-Verträgen.'
					: 'Newspapers, periodicals or magazines, except for subscription contracts.',
				'article'     => 'Art. 18 lit. f',
			),
			self::EXCEPTION_CUSTOM_GOODS       => array(
				'title'       => $is_german ? 'Maßgeschneiderte Waren' : 'Custom-Made Goods',
				'description' => $is_german
					? 'Waren, die speziell nach Ihren Wünschen angefertigt wurden und nicht für den Weiterverkauf geeignet sind.'
					: 'Goods which were custom-made according to your wishes and are not suitable for resale.',
				'article'     => 'Art. 18 lit. c',
			),
		);

		return $reasons[ $exception_type ] ?? array(
			'title'       => $is_german ? 'Widerrufsausschluss' : 'Withdrawal Exception',
			'description' => $is_german ? 'Allgemeiner Widerrufsausschluss' : 'General withdrawal exception',
			'article'     => 'Art. 18',
		);
	}

	/**
	 * Get all available exception types
	 *
	 * @return array Exception types with labels.
	 */
	public static function get_available_exception_types(): array {
		$is_german = strpos( get_locale(), 'de_' ) === 0;

		return array(
			self::EXCEPTION_DIGITAL_CONTENT    => $is_german ? 'Digitale Inhalte' : 'Digital Content',
			self::EXCEPTION_PERISHABLE_GOODS   => $is_german ? 'Verderbliche Waren' : 'Perishable Goods',
			self::EXCEPTION_PERSONALIZED_GOODS => $is_german ? 'Personalisierte Waren' : 'Personalized Goods',
			self::EXCEPTION_SEALED_GOODS       => $is_german ? 'Versiegelte Waren (Hygiene)' : 'Sealed Goods (Hygiene)',
			self::EXCEPTION_SERVICES_PERFORMED => $is_german ? 'Vollständig erbrachte Dienstleistungen' : 'Fully Performed Services',
			self::EXCEPTION_NEWSPAPERS         => $is_german ? 'Zeitungen/Zeitschriften' : 'Newspapers/Magazines',
			self::EXCEPTION_CUSTOM_GOODS       => $is_german ? 'Maßgeschneiderte Waren' : 'Custom-Made Goods',
		);
	}

	/**
	 * Format exceptions for display
	 *
	 * @param array $exceptions Array of exceptions.
	 * @return string Formatted HTML.
	 */
	public static function format_exceptions_for_display( array $exceptions ): string {
		if ( empty( $exceptions ) ) {
			return '';
		}

		$is_german = strpos( get_locale(), 'de_' ) === 0;
		$title     = $is_german ? 'Widerrufsausschlüsse' : 'Withdrawal Exceptions';

		ob_start();
		?>
		<div class="withdrawal-exceptions">
			<h4><?php echo esc_html( $title ); ?></h4>
			<?php foreach ( $exceptions as $product_exception ) : ?>
				<div class="exception-product">
					<strong><?php echo esc_html( $product_exception['product_name'] ); ?></strong>
					<?php foreach ( $product_exception['exceptions'] as $type => $reason ) : ?>
						<div class="exception-item">
							<span class="exception-title"><?php echo esc_html( $reason['title'] ); ?></span>
							<span class="exception-article">(<?php echo esc_html( $reason['article'] ); ?>)</span>
							<p class="exception-description"><?php echo esc_html( $reason['description'] ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Get global withdrawal exceptions for a product
	 *
	 * @param \WC_Product $product WooCommerce product.
	 * @return array Array of global exceptions that apply to this product.
	 */
	public static function get_global_exceptions_for_product( \WC_Product $product ): array {
		$options    = get_option( 'widerrufsrecht_button_options', array() );
		$exceptions = array();

		// Check excluded categories
		$excluded_categories = $options['excluded_categories'] ?? array();
		if ( ! empty( $excluded_categories ) ) {
			$product_categories = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'ids' ) );
			if ( is_array( $product_categories ) && array_intersect( $product_categories, $excluded_categories ) ) {
				$exceptions[ self::EXCEPTION_CUSTOM_GOODS ] = array_merge(
					self::get_exception_reason( self::EXCEPTION_CUSTOM_GOODS ),
					array( 'source' => 'global_category' )
				);
			}
		}

		// Check excluded product types
		$excluded_types = $options['excluded_product_types'] ?? array();
		if ( ! empty( $excluded_types ) && in_array( $product->get_type(), $excluded_types ) ) {
			$exceptions[ self::EXCEPTION_CUSTOM_GOODS ] = array_merge(
				self::get_exception_reason( self::EXCEPTION_CUSTOM_GOODS ),
				array( 'source' => 'global_product_type' )
			);
		}

		// Check minimum price exception
		$min_price = $options['min_price_exception'] ?? 0;
		if ( $min_price > 0 && $product->get_price() < $min_price ) {
			$exceptions[ self::EXCEPTION_CUSTOM_GOODS ] = array_merge(
				self::get_exception_reason( self::EXCEPTION_CUSTOM_GOODS ),
				array( 'source' => 'global_min_price' )
			);
		}

		// Check excluded shipping classes
		$excluded_shipping = $options['excluded_shipping_classes'] ?? array();
		if ( ! empty( $excluded_shipping ) ) {
			$product_shipping_class = $product->get_shipping_class_id();
			if ( $product_shipping_class && in_array( $product_shipping_class, $excluded_shipping ) ) {
				$exceptions[ self::EXCEPTION_CUSTOM_GOODS ] = array_merge(
					self::get_exception_reason( self::EXCEPTION_CUSTOM_GOODS ),
					array( 'source' => 'global_shipping_class' )
				);
			}
		}

		return $exceptions;
	}
}