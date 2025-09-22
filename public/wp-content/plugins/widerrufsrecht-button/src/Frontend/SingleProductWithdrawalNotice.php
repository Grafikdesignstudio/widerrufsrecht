<?php
/**
 * Single Product Withdrawal Exclusion Notice
 *
 * @package DKT\Widerrufsrecht\Frontend
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Frontend;

class SingleProductWithdrawalNotice {

	public function init(): void {
		// Add notice before add to cart button (priority 25 is just before add to cart at 30)
		add_action( 'woocommerce_single_product_summary', array( $this, 'display_withdrawal_notice_before_cart' ), 25 );

		// Add to product tabs for detailed information
		add_filter( 'woocommerce_product_tabs', array( $this, 'add_withdrawal_info_tab' ) );
	}

	public function display_withdrawal_notice_before_cart(): void {
		global $product;

		if ( ! $product ) {
			return;
		}

		// Check if display is enabled for product page
		$show_on_product = get_post_meta( $product->get_id(), '_withdrawal_show_on_product', true );
		// Default to yes if not set
		if ( $show_on_product === '' ) {
			$show_on_product = 'yes';
		}

		// Don't display if disabled
		if ( $show_on_product !== 'yes' ) {
			return;
		}

		$exclusion_info = $this->get_product_exclusion_info( $product );

		// Only show notice if product is excluded from withdrawal
		if ( ! $exclusion_info ) {
			return;
		}

		?>
		<div class="withdrawal-exclusion-notice before-cart">
			<div class="notice-content-compact">
				<div class="notice-main">
					<div class="notice-text">
						<strong>⚠️ <?php esc_html_e( 'Kein Widerrufsrecht', 'widerrufsrecht-button' ); ?></strong>
						<span class="exclusion-type"><?php echo esc_html( $exclusion_info['title'] ); ?></span>
					</div>
					<span class="legal-badge"><?php echo esc_html( $exclusion_info['legal_reference'] ); ?></span>
				</div>
				
				<p class="exclusion-description">
					<?php echo esc_html( $exclusion_info['description'] ); ?>
				</p>
			</div>
		</div>

		<style>
		.withdrawal-exclusion-notice.before-cart {
			background: #ffebee;
			border: 1px solid #dc3545;
			border-radius: 0;
			padding: 8px 10px;
			margin: 8px 0;
			font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
			box-shadow: 0 1px 2px rgba(220, 53, 69, 0.1);
		}

		.withdrawal-exclusion-notice.before-cart .notice-main {
			display: flex;
			align-items: center;
			gap: 6px;
			margin-bottom: 3px;
		}

		.withdrawal-exclusion-notice.before-cart .notice-text {
			flex: 1;
			min-width: 0;
		}

		.withdrawal-exclusion-notice.before-cart .notice-text strong {
			display: inline;
			color: #dc3545;
			font-size: 12px;
			font-weight: 700;
			margin-right: 6px;
		}

		.withdrawal-exclusion-notice.before-cart .exclusion-type {
			color: #721c24;
			font-size: 11px;
			font-weight: 500;
		}

		.withdrawal-exclusion-notice.before-cart .legal-badge {
			background: #dc3545;
			color: white;
			padding: 2px 4px;
			border-radius: 0;
			font-size: 9px;
			font-weight: 600;
			white-space: nowrap;
			flex-shrink: 0;
		}

		.withdrawal-exclusion-notice.before-cart .exclusion-description {
			color: #5d4e75;
			font-size: 10px;
			line-height: 1.4;
			margin: 0;
			padding-left: 0;
		}

		/* Make notice more prominent on mobile */
		@media (max-width: 768px) {
			.withdrawal-exclusion-notice.before-cart {
				padding: 6px 8px;
				margin: 6px 0;
			}
			
			.withdrawal-exclusion-notice.before-cart .notice-main {
				flex-wrap: wrap;
				gap: 4px;
				margin-bottom: 2px;
			}
			
			.withdrawal-exclusion-notice.before-cart .notice-text strong {
				font-size: 11px;
				display: block;
				margin-bottom: 2px;
			}
			
			.withdrawal-exclusion-notice.before-cart .exclusion-type {
				font-size: 10px;
			}
			
			.withdrawal-exclusion-notice.before-cart .legal-badge {
				order: 3;
				width: 100%;
				text-align: center;
				margin-top: 3px;
				font-size: 8px;
				padding: 2px 3px;
			}
			
			.withdrawal-exclusion-notice.before-cart .exclusion-description {
				padding-left: 0;
				margin-top: 3px;
				font-size: 9px;
			}
		}
		</style>
		<?php
	}


	public function add_withdrawal_info_tab( array $tabs ): array {
		global $product;

		if ( ! $product ) {
			return $tabs;
		}

		$exclusion_info = $this->get_product_exclusion_info( $product );

		$tabs['withdrawal_info'] = array(
			'title'    => __( 'Widerrufsrecht', 'widerrufsrecht-button' ),
			'priority' => 25,
			'callback' => array( $this, 'withdrawal_info_tab_content' ),
		);

		return $tabs;
	}

	public function withdrawal_info_tab_content(): void {
		global $product;

		if ( ! $product ) {
			return;
		}

		$exclusion_info = $this->get_product_exclusion_info( $product );

		?>
		<div class="withdrawal-info-tab-content">
			<?php if ( $exclusion_info ) : ?>
				<h3><?php esc_html_e( 'Ausschluss vom Widerrufsrecht', 'widerrufsrecht-button' ); ?></h3>
				
				<div class="exclusion-details">
					<h4><?php echo esc_html( $exclusion_info['icon'] ); ?> <?php echo esc_html( $exclusion_info['title'] ); ?></h4>
					<p><?php echo esc_html( $exclusion_info['description'] ); ?></p>
					
					<div class="legal-basis">
						<h5><?php esc_html_e( 'Rechtliche Grundlage:', 'widerrufsrecht-button' ); ?></h5>
						<p>
							<strong><?php echo esc_html( $exclusion_info['legal_reference'] ); ?></strong><br>
							<?php esc_html_e( 'EU-Verbraucherrechte-Richtlinie 2011/83/EU (idF 2023/2673)', 'widerrufsrecht-button' ); ?>
						</p>
					</div>
				</div>
				
			<?php else : ?>
				<h3><?php esc_html_e( 'Ihr Widerrufsrecht', 'widerrufsrecht-button' ); ?></h3>
				
				<div class="withdrawal-rights">
					<p>
						<?php esc_html_e( 'Sie haben das Recht, binnen vierzehn Tagen ohne Angabe von Gründen diesen Vertrag zu widerrufen. Die Widerrufsfrist beträgt vierzehn Tage ab dem Tag der Lieferung der Waren.', 'widerrufsrecht-button' ); ?>
					</p>
					
					<p>
						<?php esc_html_e( 'Um Ihr Widerrufsrecht auszuüben, müssen Sie uns mittels einer eindeutigen Erklärung über Ihren Entschluss, diesen Vertrag zu widerrufen, informieren.', 'widerrufsrecht-button' ); ?>
					</p>

					<?php
					// Get withdrawal form page link
					$options      = get_option( 'widerrufsrecht_button_options', array() );
					$form_page_id = $options['form_page_id'] ?? 0;
					if ( $form_page_id && get_post_status( $form_page_id ) === 'publish' ) :
						$form_page_url = get_permalink( $form_page_id );
						?>
						<p>
							<a href="<?php echo esc_url( $form_page_url ); ?>" class="button withdrawal-form-link" target="_blank">
								<?php esc_html_e( 'Zum Widerrufsformular', 'widerrufsrecht-button' ); ?>
							</a>
						</p>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>

		<style>
		.withdrawal-info-tab-content {
			padding: 20px 0;
		}

		.withdrawal-info-tab-content h3 {
			color: #2c3e50;
			margin-bottom: 15px;
		}

		.withdrawal-info-tab-content h4 {
			color: #dc3545;
			margin: 15px 0 10px 0;
		}

		.withdrawal-info-tab-content h5 {
			color: #2c3e50;
			margin: 15px 0 5px 0;
			font-size: 14px;
		}

		.withdrawal-info-tab-content p {
			line-height: 1.6;
			margin-bottom: 15px;
		}

		.legal-basis {
			background: #f8f9fa;
			border: 1px solid #dee2e6;
			border-radius: 6px;
			padding: 15px;
			margin-top: 20px;
		}

		.withdrawal-form-link {
			background: #7C3AED !important;
			border-color: #7C3AED !important;
		}

		.withdrawal-form-link:hover {
			background: #5B21B6 !important;
			border-color: #5B21B6 !important;
		}
		</style>
		<?php
	}

	private function get_product_exclusion_info( $product ): ?array {
		$product_id   = $product->get_id();
		$product_type = $product->get_type();

		// NEW SIMPLIFIED LOGIC: Check if it's a premium product type first
		if ( $this->is_premium_product_type( $product_type ) ) {
			$premium_data = $this->get_premium_type_data( $product_type );
			if ( $premium_data ) {
				return array(
					'title'           => $premium_data['title'],
					'description'     => $premium_data['description'],
					'legal_reference' => $premium_data['eu_article'],
					'icon'            => '🚫',
				);
			}
		}

		// Fallback: Check product meta for withdrawal exclusion (old logic)
		$excluded = get_post_meta( $product_id, '_withdrawal_excluded', true );
		if ( $excluded !== 'yes' ) {
			return null;
		}

		$exclusion_type = get_post_meta( $product_id, '_withdrawal_exclusion_type', true );
		$custom_reason  = get_post_meta( $product_id, '_withdrawal_custom_reason', true );

		if ( $exclusion_type === 'custom' && $custom_reason ) {
			return array(
				'title'           => __( 'Gesetzliche Ausnahme', 'widerrufsrecht-button' ),
				'description'     => $custom_reason,
				'legal_reference' => 'Art. 16 RL 2011/83/EU',
				'icon'            => '⚠️',
			);
		}

		// Use the same logic as CheckoutWithdrawalNotice
		$exclusions = $this->get_exclusion_types();
		return $exclusions[ $exclusion_type ] ?? $exclusions['custom'];
	}

	private function get_exclusion_types(): array {
		return array(
			'custom_products'      => array(
				'title'           => __( 'Maßanfertigungen', 'widerrufsrecht-button' ),
				'description'     => __( 'Waren, die nach Kundenspezifikation angefertigt oder eindeutig auf persönliche Bedürfnisse zugeschnitten sind, sind vom Widerruf ausgeschlossen.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. c RL 2011/83/EU',
				'icon'            => '🔧',
			),
			'perishable_goods'     => array(
				'title'           => __( 'Verderbliche Waren', 'widerrufsrecht-button' ),
				'description'     => __( 'Produkte, die schnell verderben können oder deren Verfallsdatum schnell überschritten würde, können nicht widerrufen werden.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. d RL 2011/83/EU',
				'icon'            => '⚡',
			),
			'hygiene_products'     => array(
				'title'           => __( 'Hygieneartikel', 'widerrufsrecht-button' ),
				'description'     => __( 'Versiegelte Waren, die aus Gründen des Gesundheitsschutzes oder der Hygiene nicht zur Rückgabe geeignet sind, wenn die Versiegelung entfernt wurde.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. e RL 2011/83/EU',
				'icon'            => '🧴',
			),
			'audio_video_software' => array(
				'title'           => __( 'Audio-, Video- und Softwareprodukte', 'widerrufsrecht-button' ),
				'description'     => __( 'Versiegelte Audio- oder Videoaufzeichnungen sowie versiegelte Computersoftware, wenn die Versiegelung nach Lieferung entfernt wurde.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. i RL 2011/83/EU',
				'icon'            => '💿',
			),
			'digital_content'      => array(
				'title'           => __( 'Digitale Inhalte (Downloads/Streaming)', 'widerrufsrecht-button' ),
				'description'     => __( 'Digitale Inhalte, die nicht auf einem körperlichen Datenträger geliefert werden, wenn die Ausführung mit Zustimmung des Verbrauchers begonnen hat.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. m RL 2011/83/EU',
				'icon'            => '📱',
			),
			'services'             => array(
				'title'           => __( 'Dienstleistungen (vollständig erbracht)', 'widerrufsrecht-button' ),
				'description'     => __( 'Dienstleistungen, die vollständig erbracht wurden, wenn der Verbraucher vor Beginn ausdrücklich zugestimmt und bestätigt hat, dass sein Widerrufsrecht mit vollständiger Vertragserfüllung erlischt.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. a RL 2011/83/EU',
				'icon'            => '🛠️',
			),
			'press_products'       => array(
				'title'           => __( 'Presseprodukte', 'widerrufsrecht-button' ),
				'description'     => __( 'Zeitungen, Zeitschriften oder Illustrierte, mit Ausnahme von Abonnement-Verträgen.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. j RL 2011/83/EU',
				'icon'            => '📰',
			),
			'custom'               => array(
				'title'           => __( 'Gesetzliche Ausnahme', 'widerrufsrecht-button' ),
				'description'     => __( 'Dieses Produkt ist aufgrund gesetzlicher Bestimmungen vom Widerrufsrecht ausgeschlossen.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 RL 2011/83/EU',
				'icon'            => '⚠️',
			),
		);
	}

	/**
	 * Check if product type is a premium product type
	 */
	private function is_premium_product_type( string $product_type ): bool {
		$premium_types = [
			'widerruf_massanfertigungen',
			'widerruf_verderbliche_waren',
			'widerruf_hygieneartikel',
			'widerruf_versiegelte_medien',
			'widerruf_digitale_inhalte',
			'widerruf_dienstleistungen',
			'widerruf_presseprodukte',
			'widerruf_termingebunden',
			'widerruf_untrennbar_vermischt',
			'widerruf_versteigerungen',
			'widerruf_notdienste',
		];

		return in_array( $product_type, $premium_types, true );
	}

	/**
	 * Get premium type data
	 */
	private function get_premium_type_data( string $product_type ): ?array {
		$premium_types = [
			'widerruf_massanfertigungen'    => [
				'title'       => 'Maßanfertigungen',
				'description' => 'Nach Kundenspezifikation gefertigte oder eindeutig personalisierte Waren',
				'eu_article'  => 'Art. 16 Abs. 1 lit. c EU-Verbraucherrechte-RL',
			],
			'widerruf_verderbliche_waren'   => [
				'title'       => 'Verderbliche Waren',
				'description' => 'Waren, die schnell verderben können oder deren Verfallsdatum schnell überschritten würde',
				'eu_article'  => 'Art. 16 Abs. 1 lit. a EU-Verbraucherrechte-RL',
			],
			'widerruf_hygieneartikel'       => [
				'title'       => 'Hygieneartikel',
				'description' => 'Waren, die aus Gründen des Gesundheitsschutzes oder der Hygiene nicht zur Rückgabe geeignet sind',
				'eu_article'  => 'Art. 16 Abs. 1 lit. a EU-Verbraucherrechte-RL',
			],
			'widerruf_versiegelte_medien'   => [
				'title'       => 'Audio/Video/Software (versiegelt)',
				'description' => 'Versiegelte Ton- oder Videoaufnahmen oder Computersoftware, wenn sie nach Lieferung entsiegelt wurden',
				'eu_article'  => 'Art. 16 Abs. 1 lit. f EU-Verbraucherrechte-RL',
			],
			'widerruf_digitale_inhalte'     => [
				'title'       => 'Digitale Inhalte (Downloads/Streaming)',
				'description' => 'Digitale Inhalte, die nicht auf einem körperlichen Datenträger geliefert werden, wenn die Leistung begonnen hat',
				'eu_article'  => 'Art. 16 Abs. 1 lit. m EU-Verbraucherrechte-RL',
			],
			'widerruf_dienstleistungen'     => [
				'title'       => 'Dienstleistungen (vollständig erbracht)',
				'description' => 'Dienstleistungsverträge, wenn die Dienstleistung vollständig erbracht wurde und die Ausführung mit ausdrücklicher Zustimmung begonnen hat',
				'eu_article'  => 'Art. 16 Abs. 1 lit. a EU-Verbraucherrechte-RL',
			],
			'widerruf_presseprodukte'       => [
				'title'       => 'Presseprodukte',
				'description' => 'Zeitungen, Zeitschriften oder Illustrierte, außer bei Abonnement-Verträgen',
				'eu_article'  => 'Art. 16 Abs. 1 lit. j EU-Verbraucherrechte-RL',
			],
			'widerruf_termingebunden'       => [
				'title'       => 'Termingebundene Leistungen',
				'description' => 'Waren oder Dienstleistungen für spezifische Termine oder Zeiträume (Freizeit, Beförderung, Beherbergung)',
				'eu_article'  => 'Art. 16 Abs. 1 lit. h EU-Verbraucherrechte-RL',
			],
			'widerruf_untrennbar_vermischt' => [
				'title'       => 'Untrennbar vermischte Waren',
				'description' => 'Waren, die nach der Lieferung untrennbar mit anderen Gütern vermischt wurden',
				'eu_article'  => 'Art. 16 Abs. 1 lit. d EU-Verbraucherrechte-RL',
			],
			'widerruf_versteigerungen'      => [
				'title'       => 'Öffentliche Versteigerungen',
				'description' => 'Verträge, die im Rahmen einer öffentlichen Versteigerung geschlossen wurden',
				'eu_article'  => 'Art. 16 Abs. 1 lit. k EU-Verbraucherrechte-RL',
			],
			'widerruf_notdienste'           => [
				'title'       => 'Dringende Reparaturen/Wartungen',
				'description' => 'Dringende Reparatur- und Instandhaltungsarbeiten, die der Verbraucher ausdrücklich verlangt hat',
				'eu_article'  => 'Art. 16 Abs. 1 lit. i EU-Verbraucherrechte-RL',
			],
		];

		return $premium_types[ $product_type ] ?? null;
	}
}