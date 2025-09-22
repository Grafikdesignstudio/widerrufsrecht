<?php
/**
 * EU Withdrawal Right Exceptions
 * Based on Article 16 of Consumer Rights Directive 2011/83/EU
 *
 * @package DKT\Widerrufsrecht\Legal
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Legal;

class WithdrawalExceptions {

	/**
	 * Check if order has any withdrawal exceptions
	 *
	 * @param \WC_Order $order WooCommerce order object.
	 * @return bool True if order has exceptions, false if withdrawal is allowed.
	 */
	public static function has_withdrawal_exceptions( \WC_Order $order ): bool {
		$exceptions = self::get_order_exceptions( $order );
		return ! empty( $exceptions );
	}

	/**
	 * Get all withdrawal exceptions for an order
	 *
	 * @param \WC_Order $order WooCommerce order object.
	 * @return array Array of exception reasons.
	 */
	public static function get_order_exceptions( \WC_Order $order ): array {
		$exceptions          = array();
		$options             = get_option( 'widerrufsrecht_button_options', array() );
		$excluded_categories = $options['excluded_categories'] ?? array();

		foreach ( $order->get_items() as $item_id => $item ) {
			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}

			$product_id = $product->get_id();

			// PRIORITY 1: Check product meta field for individual exclusion
			$is_excluded = get_post_meta( $product_id, '_withdrawal_excluded', true );
			if ( $is_excluded === 'yes' ) {
				$exclusion_type = get_post_meta( $product_id, '_withdrawal_exclusion_type', true ) ?: 'custom';
				$exceptions[]   = array(
					'type'           => 'product_meta_exception',
					'article'        => 'Art. 16 RL 2011/83/EU',
					'reason'         => __( 'Dieses Produkt ist vom Widerrufsrecht ausgeschlossen', 'widerrufsrecht-button' ),
					'product_name'   => $product->get_name(),
					'exclusion_type' => $exclusion_type,
				);
			}

			// PRIORITY 2: Check product categories for exclusion
			if ( ! empty( $excluded_categories ) ) {
				$product_categories = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
				if ( array_intersect( $product_categories, $excluded_categories ) ) {
					$exceptions[] = array(
						'type'         => 'category_exception',
						'article'      => 'Art. 16 RL 2011/83/EU',
						'reason'       => __( 'Produkt ist in einer ausgeschlossenen Kategorie', 'widerrufsrecht-button' ),
						'product_name' => $product->get_name(),
					);
				}
			}

			// Check if product is in the withdrawal exceptions category
			if ( \DKT\Widerrufsrecht\Plugin::is_product_in_exceptions_category( $product->get_id() ) ) {
				$exceptions[] = array(
					'type'         => 'category_exception',
					'article'      => 'Plugin Category',
					'reason'       => __( 'Produkt ist in der Kategorie "Widerrufsrecht-Ausnahmen" und daher vom Widerrufsrecht ausgeschlossen', 'widerrufsrecht-button' ),
					'product_name' => $product->get_name(),
				);
			}

			$product_exceptions = self::get_product_exceptions( $product, $item, $order );
			if ( ! empty( $product_exceptions ) ) {
				$exceptions = array_merge( $exceptions, $product_exceptions );
			}
		}

		// Remove duplicates based on type and reason
		$unique_exceptions = array();
		$seen              = array();

		foreach ( $exceptions as $exception ) {
			$key = $exception['type'] . '|' . $exception['reason'];
			if ( ! isset( $seen[ $key ] ) ) {
				$seen[ $key ]        = true;
				$unique_exceptions[] = $exception;
			}
		}

		return $unique_exceptions;
	}

	/**
	 * Get withdrawal exceptions for a specific product
	 *
	 * @param \WC_Product            $product Product object.
	 * @param \WC_Order_Item_Product $item Order item.
	 * @param \WC_Order              $order Order object.
	 * @return array Array of exception reasons.
	 */
	public static function get_product_exceptions( \WC_Product $product, \WC_Order_Item_Product $item, \WC_Order $order ): array {
		$exceptions = array();

		// Check Premium Product Types first - these are ALWAYS excluded from withdrawal rights
		$premium_exception = self::check_premium_product_type( $product );
		if ( $premium_exception ) {
			$exceptions[] = $premium_exception;
		}

		// Article 16(a) - Services fully performed with prior express consent
		if ( self::is_fully_performed_service( $product, $order ) ) {
			$exceptions[] = array(
				'type'         => 'fully_performed_service',
				'article'      => '16(a)',
				'reason'       => __( 'Dienstleistung vollständig erbracht mit ausdrücklicher Zustimmung', 'widerrufsrecht-button' ),
				'product_name' => $product->get_name(),
			);
		}

		// Article 16(b) - Custom-made or clearly personalized goods
		if ( self::is_custom_made_product( $product ) ) {
			$exceptions[] = array(
				'type'         => 'custom_made',
				'article'      => '16(b)',
				'reason'       => __( 'Nach Kundenspezifikation angefertigte oder eindeutig personalisierte Waren', 'widerrufsrecht-button' ),
				'product_name' => $product->get_name(),
			);
		}

		// Article 16(c) - Goods liable to deteriorate or expire rapidly
		if ( self::is_perishable_product( $product ) ) {
			$exceptions[] = array(
				'type'         => 'perishable',
				'article'      => '16(c)',
				'reason'       => __( 'Waren, die schnell verderben können oder deren Verfallsdatum schnell überschritten würde', 'widerrufsrecht-button' ),
				'product_name' => $product->get_name(),
			);
		}

		// Article 16(d) - Sealed goods unsuitable for return for health/hygiene reasons
		if ( self::is_sealed_hygiene_product( $product ) && self::is_product_unsealed( $product, $order ) ) {
			$exceptions[] = array(
				'type'         => 'sealed_hygiene_opened',
				'article'      => '16(d)',
				'reason'       => __( 'Versiegelte Waren, die aus Gründen des Gesundheitsschutzes oder der Hygiene nicht zur Rückgabe geeignet sind und deren Versiegelung nach der Lieferung entfernt wurde', 'widerrufsrecht-button' ),
				'product_name' => $product->get_name(),
			);
		}

		// Article 16(e) - Mixed goods after delivery
		if ( self::is_mixed_goods_product( $product ) ) {
			$exceptions[] = array(
				'type'         => 'mixed_goods',
				'article'      => '16(e)',
				'reason'       => __( 'Waren, die nach der Lieferung auf Grund ihrer Beschaffenheit untrennbar mit anderen Gütern vermischt wurden', 'widerrufsrecht-button' ),
				'product_name' => $product->get_name(),
			);
		}

		// Article 16(f) - Alcoholic beverages with price dependent on market fluctuations
		if ( self::is_price_fluctuation_alcohol( $product ) ) {
			$exceptions[] = array(
				'type'         => 'alcohol_price_fluctuation',
				'article'      => '16(f)',
				'reason'       => __( 'Alkoholische Getränke, deren Preis bei Vertragsabschluss vereinbart wurde, die aber frühestens 30 Tage nach Vertragsabschluss geliefert werden können und deren aktueller Wert von Schwankungen auf dem Markt abhängt', 'widerrufsrecht-button' ),
				'product_name' => $product->get_name(),
			);
		}

		// Article 16(g) - Sealed audio/video recordings or computer software if unsealed
		if ( self::is_sealed_media_product( $product ) && self::is_product_unsealed( $product, $order ) ) {
			$exceptions[] = array(
				'type'         => 'sealed_media_opened',
				'article'      => '16(g)',
				'reason'       => __( 'Versiegelte Audio- oder Videoaufnahmen oder versiegelte Computersoftware, deren Versiegelung nach der Lieferung entfernt wurde', 'widerrufsrecht-button' ),
				'product_name' => $product->get_name(),
			);
		}

		// Article 16(h) - Newspapers, periodicals or magazines
		if ( self::is_periodical_product( $product ) ) {
			$exceptions[] = array(
				'type'         => 'periodicals',
				'article'      => '16(h)',
				'reason'       => __( 'Zeitungen, Zeitschriften oder Illustrierte', 'widerrufsrecht-button' ),
				'product_name' => $product->get_name(),
			);
		}

		// Article 16(i) - Public auctions
		if ( self::is_auction_product( $product, $order ) ) {
			$exceptions[] = array(
				'type'         => 'public_auction',
				'article'      => '16(i)',
				'reason'       => __( 'Dienstleistungen im Rahmen einer öffentlichen Versteigerung', 'widerrufsrecht-button' ),
				'product_name' => $product->get_name(),
			);
		}

		// Article 16(j) - Accommodation, transport, car rental, catering, leisure activities
		if ( self::is_dated_service_product( $product ) ) {
			$exceptions[] = array(
				'type'         => 'dated_services',
				'article'      => '16(j)',
				'reason'       => __( 'Dienstleistungen in den Bereichen Beherbergung, Beförderung von Personen, Autovermietung, Lieferung von Speisen oder Getränken sowie Dienstleistungen im Zusammenhang mit Freizeitbetätigungen, wenn der Vertrag für die Erbringung zu einem bestimmten Zeitpunkt oder innerhalb eines bestimmten Zeitraums vorgesehen ist', 'widerrufsrecht-button' ),
				'product_name' => $product->get_name(),
			);
		}

		// Article 16(k) - Digital content with prior express consent
		if ( self::is_digital_content_with_consent( $product, $order ) ) {
			$exceptions[] = array(
				'type'         => 'digital_content_consent',
				'article'      => '16(k)',
				'reason'       => __( 'Digitale Inhalte, die nicht auf einem körperlichen Datenträger geliefert werden, sofern die Ausführung mit ausdrücklicher Zustimmung des Verbrauchers vor Ablauf der Widerrufsfrist begonnen hat und der Verbraucher bestätigt hat, dass er sein Widerrufsrecht verliert', 'widerrufsrecht-button' ),
				'product_name' => $product->get_name(),
			);
		}

		// Article 16(l) - Urgent repairs or maintenance
		if ( self::is_urgent_repair_service( $product, $order ) ) {
			$exceptions[] = array(
				'type'         => 'urgent_repairs',
				'article'      => '16(l)',
				'reason'       => __( 'Dringende Reparatur- oder Instandhaltungsarbeiten', 'widerrufsrecht-button' ),
				'product_name' => $product->get_name(),
			);
		}

		return $exceptions;
	}

	/**
	 * Check if product is a fully performed service
	 */
	private static function is_fully_performed_service( \WC_Product $product, \WC_Order $order ): bool {
		// Check product meta
		if ( $product->get_meta( '_withdrawal_exception_fully_performed_service' ) === 'yes' ) {
			return true;
		}

		// Check if service is marked as completed
		$service_status = $order->get_meta( '_service_completion_status_' . $product->get_id() );
		if ( $service_status === 'completed' ) {
			return true;
		}

		// Check product categories
		$categories         = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
		$service_categories = array( 'consulting', 'digital-services', 'online-services', 'completed-services' );

		return ! empty( array_intersect( $categories, $service_categories ) );
	}

	/**
	 * Check if product is custom made
	 */
	private static function is_custom_made_product( \WC_Product $product ): bool {
		// Check product meta
		if ( $product->get_meta( '_withdrawal_exception_custom_made' ) === 'yes' ) {
			return true;
		}

		// Check if product has custom options or personalization
		if ( $product->get_meta( '_has_personalization' ) === 'yes' ) {
			return true;
		}

		// Check product categories
		$categories        = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
		$custom_categories = array( 'custom-made', 'personalized', 'made-to-order', 'bespoke' );

		return ! empty( array_intersect( $categories, $custom_categories ) );
	}

	/**
	 * Check if product is perishable
	 */
	private static function is_perishable_product( \WC_Product $product ): bool {
		// Check product meta
		if ( $product->get_meta( '_withdrawal_exception_perishable' ) === 'yes' ) {
			return true;
		}

		// Check product categories
		$categories            = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
		$perishable_categories = array( 'food', 'fresh-food', 'dairy', 'meat', 'fish', 'flowers', 'plants' );

		return ! empty( array_intersect( $categories, $perishable_categories ) );
	}

	/**
	 * Check if product is sealed for hygiene reasons
	 */
	private static function is_sealed_hygiene_product( \WC_Product $product ): bool {
		// Check product meta
		if ( $product->get_meta( '_withdrawal_exception_sealed_hygiene' ) === 'yes' ) {
			return true;
		}

		// Check product categories
		$categories         = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
		$hygiene_categories = array( 'cosmetics', 'personal-care', 'hygiene', 'medical', 'underwear', 'intimate' );

		return ! empty( array_intersect( $categories, $hygiene_categories ) );
	}

	/**
	 * Check if sealed product has been unsealed
	 */
	private static function is_product_unsealed( \WC_Product $product, \WC_Order $order ): bool {
		// Check order meta for unsealed status
		$unsealed_status = $order->get_meta( '_product_unsealed_status_' . $product->get_id() );

		// Default to unsealed if not explicitly tracked
		return $unsealed_status !== 'sealed';
	}

	/**
	 * Check if product becomes mixed with other goods
	 */
	private static function is_mixed_goods_product( \WC_Product $product ): bool {
		// Check product meta
		if ( $product->get_meta( '_withdrawal_exception_mixed_goods' ) === 'yes' ) {
			return true;
		}

		// Check product categories
		$categories       = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
		$mixed_categories = array( 'liquids', 'powders', 'chemicals', 'paint', 'fuel' );

		return ! empty( array_intersect( $categories, $mixed_categories ) );
	}

	/**
	 * Check if product is alcohol with price fluctuation
	 */
	private static function is_price_fluctuation_alcohol( \WC_Product $product ): bool {
		// Check product meta
		if ( $product->get_meta( '_withdrawal_exception_alcohol_fluctuation' ) === 'yes' ) {
			return true;
		}

		// Check product categories
		$categories         = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
		$alcohol_categories = array( 'wine', 'spirits', 'alcohol', 'champagne', 'whiskey' );

		// Check if has price fluctuation and delivery > 30 days
		$has_price_fluctuation = $product->get_meta( '_has_price_fluctuation' ) === 'yes';
		$delivery_days         = absint( $product->get_meta( '_delivery_days' ) );

		return ! empty( array_intersect( $categories, $alcohol_categories ) ) &&
				$has_price_fluctuation &&
				$delivery_days >= 30;
	}

	/**
	 * Check if product is sealed media
	 */
	private static function is_sealed_media_product( \WC_Product $product ): bool {
		// Check product meta
		if ( $product->get_meta( '_withdrawal_exception_sealed_media' ) === 'yes' ) {
			return true;
		}

		// Check product categories
		$categories       = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
		$media_categories = array( 'audio', 'video', 'software', 'games', 'dvd', 'cd', 'blu-ray' );

		return ! empty( array_intersect( $categories, $media_categories ) );
	}

	/**
	 * Check if product is a periodical
	 */
	private static function is_periodical_product( \WC_Product $product ): bool {
		// Check product meta
		if ( $product->get_meta( '_withdrawal_exception_periodical' ) === 'yes' ) {
			return true;
		}

		// Check product categories
		$categories            = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
		$periodical_categories = array( 'newspapers', 'magazines', 'periodicals', 'journals' );

		return ! empty( array_intersect( $categories, $periodical_categories ) );
	}

	/**
	 * Check if product is from a public auction
	 */
	private static function is_auction_product( \WC_Product $product, \WC_Order $order ): bool {
		// Check product meta
		if ( $product->get_meta( '_withdrawal_exception_auction' ) === 'yes' ) {
			return true;
		}

		// Check order meta
		if ( $order->get_meta( '_is_auction_order' ) === 'yes' ) {
			return true;
		}

		// Check if WooCommerce Auctions plugin is active
		if ( function_exists( 'woocommerce_auctions' ) && $product->get_type() === 'auction' ) {
			return true;
		}

		return false;
	}

	/**
	 * Check if product is a dated service
	 */
	private static function is_dated_service_product( \WC_Product $product ): bool {
		// Check product meta
		if ( $product->get_meta( '_withdrawal_exception_dated_service' ) === 'yes' ) {
			return true;
		}

		// Check product categories
		$categories         = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
		$service_categories = array( 'accommodation', 'transport', 'car-rental', 'catering', 'events', 'leisure', 'bookings' );

		// Check if has specific date/time
		$has_booking_date = ! empty( $product->get_meta( '_booking_date' ) );

		return ! empty( array_intersect( $categories, $service_categories ) ) || $has_booking_date;
	}

	/**
	 * Check if digital content with express consent
	 */
	private static function is_digital_content_with_consent( \WC_Product $product, \WC_Order $order ): bool {
		// Must be digital content
		if ( ! $product->is_virtual() ) {
			return false;
		}

		// Check if consent was given
		$consent_given = $order->get_meta( '_digital_content_consent_' . $product->get_id() ) === 'yes';

		// Check if download/access has started
		$access_started = $order->get_meta( '_digital_access_started_' . $product->get_id() ) === 'yes';

		return $consent_given && $access_started;
	}

	/**
	 * Check if urgent repair service
	 */
	private static function is_urgent_repair_service( \WC_Product $product, \WC_Order $order ): bool {
		// Check product meta
		if ( $product->get_meta( '_withdrawal_exception_urgent_repair' ) === 'yes' ) {
			return true;
		}

		// Check order meta
		if ( $order->get_meta( '_is_urgent_repair' ) === 'yes' ) {
			return true;
		}

		// Check product categories
		$categories        = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
		$repair_categories = array( 'repairs', 'emergency-service', 'maintenance', 'urgent-repairs' );

		return ! empty( array_intersect( $categories, $repair_categories ) );
	}

	/**
	 * Check if product is a premium product type that is automatically excluded from withdrawal rights
	 * Premium product types are ALWAYS excluded regardless of checkbox settings
	 *
	 * @param \WC_Product $product Product object.
	 * @return array|null Exception data if premium type, null otherwise.
	 */
	private static function check_premium_product_type( \WC_Product $product ): ?array {
		// Get product type
		$product_type = $product->get_type();

		// Premium product types with AUTOMATIC exclusion - simplified logic
		$premium_types = array(
			'widerruf_massanfertigungen'    => array(
				'title'   => 'Maßanfertigungen',
				'article' => 'Art. 16 Abs. 1 lit. c EU-RL 2011/83',
				'reason'  => __( 'Nach Kundenspezifikation gefertigte oder eindeutig personalisierte Waren', 'widerrufsrecht-button' ),
			),
			'widerruf_verderbliche_waren'   => array(
				'title'   => 'Verderbliche Waren',
				'article' => 'Art. 16 Abs. 1 lit. a EU-RL 2011/83',
				'reason'  => __( 'Waren, die schnell verderben können oder deren Verfallsdatum schnell überschritten würde', 'widerrufsrecht-button' ),
			),
			'widerruf_hygieneartikel'       => array(
				'title'   => 'Hygieneartikel',
				'article' => 'Art. 16 Abs. 1 lit. a EU-RL 2011/83',
				'reason'  => __( 'Waren, die aus Gründen des Gesundheitsschutzes oder der Hygiene nicht zur Rückgabe geeignet sind', 'widerrufsrecht-button' ),
			),
			'widerruf_versiegelte_medien'   => array(
				'title'   => 'Audio/Video/Software (versiegelt)',
				'article' => 'Art. 16 Abs. 1 lit. f EU-RL 2011/83',
				'reason'  => __( 'Versiegelte Ton- oder Videoaufnahmen oder Computersoftware, wenn sie nach Lieferung entsiegelt wurden', 'widerrufsrecht-button' ),
			),
			'widerruf_digitale_inhalte'     => array(
				'title'   => 'Digitale Inhalte (Downloads/Streaming)',
				'article' => 'Art. 16 Abs. 1 lit. m EU-RL 2011/83',
				'reason'  => __( 'Digitale Inhalte, die nicht auf einem körperlichen Datenträger geliefert werden, wenn die Leistung begonnen hat', 'widerrufsrecht-button' ),
			),
			'widerruf_dienstleistungen'     => array(
				'title'   => 'Dienstleistungen (vollständig erbracht)',
				'article' => 'Art. 16 Abs. 1 lit. a EU-RL 2011/83',
				'reason'  => __( 'Dienstleistungsverträge, wenn die Dienstleistung vollständig erbracht wurde und die Ausführung mit ausdrücklicher Zustimmung begonnen hat', 'widerrufsrecht-button' ),
			),
			'widerruf_presseprodukte'       => array(
				'title'   => 'Presseprodukte',
				'article' => 'Art. 16 Abs. 1 lit. j EU-RL 2011/83',
				'reason'  => __( 'Zeitungen, Zeitschriften oder Illustrierte, außer bei Abonnement-Verträgen', 'widerrufsrecht-button' ),
			),
			'widerruf_termingebunden'       => array(
				'title'   => 'Termingebundene Leistungen',
				'article' => 'Art. 16 Abs. 1 lit. h EU-RL 2011/83',
				'reason'  => __( 'Waren oder Dienstleistungen für spezifische Termine oder Zeiträume (Freizeit, Beförderung, Beherbergung)', 'widerrufsrecht-button' ),
			),
			'widerruf_untrennbar_vermischt' => array(
				'title'   => 'Untrennbar vermischte Waren',
				'article' => 'Art. 16 Abs. 1 lit. d EU-RL 2011/83',
				'reason'  => __( 'Waren, die nach der Lieferung untrennbar mit anderen Gütern vermischt wurden', 'widerrufsrecht-button' ),
			),
			'widerruf_versteigerungen'      => array(
				'title'   => 'Öffentliche Versteigerungen',
				'article' => 'Art. 16 Abs. 1 lit. k EU-RL 2011/83',
				'reason'  => __( 'Verträge, die im Rahmen einer öffentlichen Versteigerung geschlossen wurden', 'widerrufsrecht-button' ),
			),
			'widerruf_notdienste'           => array(
				'title'   => 'Dringende Reparaturen/Wartungen',
				'article' => 'Art. 16 Abs. 1 lit. i EU-RL 2011/83',
				'reason'  => __( 'Dringende Reparatur- und Instandhaltungsarbeiten, die der Verbraucher ausdrücklich verlangt hat', 'widerrufsrecht-button' ),
			),
		);

		// Premium types are AUTOMATICALLY excluded - no additional checks needed
		if ( isset( $premium_types[ $product_type ] ) ) {
			$type_info = $premium_types[ $product_type ];

			return array(
				'type'         => 'premium_product_type_auto',
				'article'      => $type_info['article'],
				'reason'       => $type_info['reason'],
				'product_name' => $product->get_name(),
				'premium_type' => $product_type,
				'title'        => $type_info['title'],
			);
		}

		return null;
	}

	/**
	 * Get human-readable exception explanation
	 *
	 * @param array $exception Exception data.
	 * @return string Explanation text.
	 */
	public static function get_exception_explanation( array $exception ): string {
		$article = $exception['article'] ?? '';
		$reason  = $exception['reason'] ?? '';

		$explanation = sprintf(
			__( 'Für dieses Produkt besteht kein Widerrufsrecht nach Art. %1$s der EU-Verbraucherrechte-Richtlinie: %2$s', 'widerrufsrecht-button' ),
			$article,
			$reason
		);

		return $explanation;
	}

	/**
	 * Add withdrawal exceptions to product admin
	 */
	public static function add_product_admin_fields(): void {
		// Removed - withdrawal exceptions are now handled in the Widerruf product tab
		// add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'render_product_exception_fields' ) );
		// add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_product_exception_fields' ) );
	}

	/**
	 * Render withdrawal exception fields in product admin
	 */
	public static function render_product_exception_fields(): void {
		// Removed - withdrawal exceptions are now handled in the Widerruf product tab
		return;
	}

	/**
	 * Save withdrawal exception fields
	 *
	 * @param int $post_id Product ID.
	 */
	public static function save_product_exception_fields( int $post_id ): void {
		// Removed - withdrawal exceptions are now handled in the Widerruf product tab
		return;
	}
}
