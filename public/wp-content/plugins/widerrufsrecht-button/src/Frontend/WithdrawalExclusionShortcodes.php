<?php
/**
 * Withdrawal Exclusion Shortcodes
 *
 * Provides individual shortcodes for each withdrawal exclusion type
 * to display custom notices anywhere on the site
 *
 * @package DKT\Widerrufsrecht\Frontend
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Frontend;

class WithdrawalExclusionShortcodes {

	/**
	 * Withdrawal exclusion types with their details
	 */
	private array $exclusion_types = [
		'custom_products'      => [
			'title'           => 'Maßanfertigungen',
			'description'     => 'Waren, die nach Kundenspezifikation angefertigt oder eindeutig auf persönliche Bedürfnisse zugeschnitten sind, sind vom Widerruf ausgeschlossen.',
			'legal_reference' => 'Art. 16 lit. c RL 2011/83/EU',
			'shortcode'       => 'widerruf_massanfertigungen',
		],
		'perishable_goods'     => [
			'title'           => 'Verderbliche Waren',
			'description'     => 'Produkte, die schnell verderben können oder deren Verfallsdatum schnell überschritten würde, können nicht widerrufen werden.',
			'legal_reference' => 'Art. 16 lit. d RL 2011/83/EU',
			'shortcode'       => 'widerruf_verderbliche_waren',
		],
		'hygiene_products'     => [
			'title'           => 'Hygieneartikel',
			'description'     => 'Versiegelte Waren, die aus Gründen des Gesundheitsschutzes oder der Hygiene nicht zur Rückgabe geeignet sind, wenn die Versiegelung entfernt wurde.',
			'legal_reference' => 'Art. 16 lit. e RL 2011/83/EU',
			'shortcode'       => 'widerruf_hygieneartikel',
		],
		'audio_video_software' => [
			'title'           => 'Audio-, Video- und Softwareprodukte',
			'description'     => 'Versiegelte Audio- oder Videoaufzeichnungen sowie versiegelte Computersoftware, wenn die Versiegelung nach Lieferung entfernt wurde.',
			'legal_reference' => 'Art. 16 lit. i RL 2011/83/EU',
			'shortcode'       => 'widerruf_versiegelte_medien',
		],
		'digital_content'      => [
			'title'           => 'Digitale Inhalte (Downloads/Streaming)',
			'description'     => 'Digitale Inhalte, die nicht auf einem körperlichen Datenträger geliefert werden, wenn die Ausführung mit Zustimmung des Verbrauchers begonnen hat.',
			'legal_reference' => 'Art. 16 lit. m RL 2011/83/EU',
			'shortcode'       => 'widerruf_digitale_inhalte',
		],
		'services'             => [
			'title'           => 'Dienstleistungen (vollständig erbracht)',
			'description'     => 'Dienstleistungen, die vollständig erbracht wurden, wenn der Verbraucher vor Beginn ausdrücklich zugestimmt und bestätigt hat, dass sein Widerrufsrecht mit vollständiger Vertragserfüllung erlischt.',
			'legal_reference' => 'Art. 16 lit. a RL 2011/83/EU',
			'shortcode'       => 'widerruf_dienstleistungen',
		],
		'press_products'       => [
			'title'           => 'Presseprodukte',
			'description'     => 'Zeitungen, Zeitschriften oder Illustrierte, mit Ausnahme von Abonnement-Verträgen.',
			'legal_reference' => 'Art. 16 lit. j RL 2011/83/EU',
			'shortcode'       => 'widerruf_presseprodukte',
		],
		'scheduled_services'   => [
			'title'           => 'Termingebundene Leistungen',
			'description'     => 'Dienstleistungen in den Bereichen Beherbergung, Beförderung von Waren, Autovermietung, Lieferung von Speisen und Getränken sowie Freizeitbetätigungen, wenn der Vertrag einen spezifischen Termin oder Zeitraum vorsieht.',
			'legal_reference' => 'Art. 16 lit. l RL 2011/83/EU',
			'shortcode'       => 'widerruf_termingebunden',
		],
		'mixed_goods'          => [
			'title'           => 'Untrennbar vermischte Waren',
			'description'     => 'Waren, die nach der Lieferung aufgrund ihrer Beschaffenheit untrennbar mit anderen Gütern vermischt wurden.',
			'legal_reference' => 'Art. 16 lit. f RL 2011/83/EU',
			'shortcode'       => 'widerruf_vermischte_waren',
		],
		'public_auctions'      => [
			'title'           => 'Öffentliche Versteigerungen',
			'description'     => 'Verträge, die im Rahmen öffentlicher Versteigerungen geschlossen werden.',
			'legal_reference' => 'Art. 16 lit. k RL 2011/83/EU',
			'shortcode'       => 'widerruf_versteigerungen',
		],
		'urgent_repairs'       => [
			'title'           => 'Dringende Reparaturen/Wartungen',
			'description'     => 'Verträge über dringende Reparatur- oder Instandhaltungsarbeiten, wenn der Verbraucher den Unternehmer ausdrücklich angefordert hat.',
			'legal_reference' => 'Art. 16 lit. h RL 2011/83/EU',
			'shortcode'       => 'widerruf_notdienste',
		],
	];

	public function init(): void {
		// Register all shortcodes
		foreach ( $this->exclusion_types as $type => $data ) {
			add_shortcode(
				$data['shortcode'],
				function ( $atts ) use ( $type, $data ) {
					return $this->render_exclusion_notice( $type, $data, $atts );
				}
			);
		}

		// Register a universal shortcode that accepts type parameter
		add_shortcode( 'widerruf_ausnahme', array( $this, 'render_universal_shortcode' ) );

		// Register shortcode for listing all available shortcodes (for documentation)
		add_shortcode( 'widerruf_shortcodes_liste', array( $this, 'render_shortcodes_list' ) );
	}

	/**
	 * Render exclusion notice for a specific type
	 */
	private function render_exclusion_notice( string $type, array $data, array $atts = [] ): string {
		// Extract attributes
		$atts = shortcode_atts(
			[
				'show_description' => 'yes',
				'show_legal'       => 'yes',
				'custom_text'      => '',
				'class'            => '',
			],
			$atts
		);

		ob_start();
		?>
		<div class="widerruf-exclusion-shortcode <?php echo esc_attr( $atts['class'] ); ?>" data-type="<?php echo esc_attr( $type ); ?>">
			<div class="widerruf-exclusion-content">
				<div class="widerruf-exclusion-header">
					<strong>⚠️ <?php esc_html_e( 'Kein Widerrufsrecht', 'widerrufsrecht-button' ); ?></strong>
					<span class="exclusion-type"><?php echo esc_html( $data['title'] ); ?></span>
					<?php if ( $atts['show_legal'] === 'yes' ) : ?>
						<span class="legal-badge"><?php echo esc_html( $data['legal_reference'] ); ?></span>
					<?php endif; ?>
				</div>
				
				<?php if ( $atts['show_description'] === 'yes' ) : ?>
					<p class="exclusion-description">
						<?php echo esc_html( $atts['custom_text'] ?: $data['description'] ); ?>
					</p>
				<?php endif; ?>
			</div>
		</div>

		<style>
		.widerruf-exclusion-shortcode {
			background: #ffebee;
			border: 1px solid #dc3545;
			border-radius: 0;
			padding: 8px 10px;
			margin: 8px 0;
			font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
			box-shadow: 0 1px 2px rgba(220, 53, 69, 0.1);
		}

		.widerruf-exclusion-header {
			display: flex;
			align-items: center;
			gap: 6px;
			margin-bottom: 3px;
			flex-wrap: wrap;
		}

		.widerruf-exclusion-header strong {
			color: #dc3545;
			font-size: 12px;
			font-weight: 700;
			margin-right: 6px;
		}

		.widerruf-exclusion-header .exclusion-type {
			color: #721c24;
			font-size: 11px;
			font-weight: 500;
			flex: 1;
		}

		.widerruf-exclusion-header .legal-badge {
			background: #dc3545;
			color: white;
			padding: 2px 4px;
			border-radius: 0;
			font-size: 9px;
			font-weight: 600;
			white-space: nowrap;
		}

		.widerruf-exclusion-shortcode .exclusion-description {
			color: #5d4e75;
			font-size: 10px;
			line-height: 1.4;
			margin: 0;
			padding-left: 0;
		}

		@media (max-width: 768px) {
			.widerruf-exclusion-shortcode {
				padding: 6px 8px;
				margin: 6px 0;
			}
			
			.widerruf-exclusion-header {
				gap: 4px;
				margin-bottom: 2px;
			}
			
			.widerruf-exclusion-header strong {
				font-size: 11px;
				display: block;
				width: 100%;
				margin-bottom: 2px;
			}
			
			.widerruf-exclusion-header .exclusion-type {
				font-size: 10px;
			}
			
			.widerruf-exclusion-header .legal-badge {
				font-size: 8px;
				padding: 2px 3px;
				width: 100%;
				text-align: center;
				margin-top: 3px;
			}
			
			.widerruf-exclusion-shortcode .exclusion-description {
				font-size: 9px;
				margin-top: 3px;
			}
		}
		</style>
		<?php

		return ob_get_clean();
	}

	/**
	 * Universal shortcode that accepts type parameter
	 */
	public function render_universal_shortcode( array $atts ): string {
		$atts = shortcode_atts(
			[
				'typ'              => '',
				'show_description' => 'yes',
				'show_legal'       => 'yes',
				'custom_text'      => '',
				'class'            => '',
			],
			$atts
		);

		if ( empty( $atts['typ'] ) ) {
			return '<p class="error">Bitte geben Sie einen Ausschlusstyp an (typ="...")</p>';
		}

		// Find the type by shortcode name or type key
		foreach ( $this->exclusion_types as $type => $data ) {
			if ( $type === $atts['typ'] || $data['shortcode'] === $atts['typ'] ) {
				return $this->render_exclusion_notice( $type, $data, $atts );
			}
		}

		return '<p class="error">Unbekannter Ausschlusstyp: ' . esc_html( $atts['typ'] ) . '</p>';
	}

	/**
	 * Render a list of all available shortcodes for documentation
	 */
	public function render_shortcodes_list( array $atts ): string {
		ob_start();
		?>
		<div class="widerruf-shortcodes-list">
			<h3>Verfügbare Widerrufsausnahme-Shortcodes</h3>
			<table class="shortcodes-table">
				<thead>
					<tr>
						<th>Shortcode</th>
						<th>Typ</th>
						<th>Rechtsgrundlage</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $this->exclusion_types as $type => $data ) : ?>
						<tr>
							<td><code>[<?php echo esc_html( $data['shortcode'] ); ?>]</code></td>
							<td><?php echo esc_html( $data['title'] ); ?></td>
							<td><?php echo esc_html( $data['legal_reference'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			
			<h4>Universal-Shortcode</h4>
			<p><code>[widerruf_ausnahme typ="TYPE"]</code></p>
			
			<h4>Optionale Parameter</h4>
			<ul>
				<li><code>show_description="no"</code> - Beschreibung ausblenden</li>
				<li><code>show_legal="no"</code> - Rechtsgrundlage ausblenden</li>
				<li><code>custom_text="..."</code> - Eigener Beschreibungstext</li>
				<li><code>class="..."</code> - Zusätzliche CSS-Klasse</li>
			</ul>
		</div>

		<style>
		.widerruf-shortcodes-list {
			padding: 20px;
			background: #f9f9f9;
			border: 1px solid #ddd;
			margin: 20px 0;
		}
		
		.shortcodes-table {
			width: 100%;
			border-collapse: collapse;
			margin: 15px 0;
		}
		
		.shortcodes-table th,
		.shortcodes-table td {
			padding: 8px 12px;
			text-align: left;
			border: 1px solid #ddd;
		}
		
		.shortcodes-table th {
			background: #f0f0f0;
			font-weight: 600;
		}
		
		.shortcodes-table code {
			background: #fff;
			padding: 2px 5px;
			border: 1px solid #ddd;
			font-family: monospace;
			font-size: 13px;
		}
		</style>
		<?php

		return ob_get_clean();
	}

	/**
	 * Get all exclusion types
	 */
	public function get_exclusion_types(): array {
		return $this->exclusion_types;
	}

	/**
	 * Check if product should show exclusion notice based on its type
	 */
	public function should_show_notice( int $product_id ): bool {
		// Check if the checkbox is checked (admin controls visibility)
		$excluded = get_post_meta( $product_id, '_withdrawal_excluded', true );

		// Only show notice if checkbox is checked
		return $excluded === 'yes';
	}

	/**
	 * Get exclusion data for a product
	 */
	public function get_product_exclusion_data( int $product_id ): ?array {
		// First check if notice should be shown
		if ( ! $this->should_show_notice( $product_id ) ) {
			return null;
		}

		// Get the product type
		$product_type = get_post_meta( $product_id, '_product_type', true );

		// Map product type to exclusion type
		$type_mapping = [
			'widerruf_massanfertigungen'    => 'custom_products',
			'widerruf_verderbliche_waren'   => 'perishable_goods',
			'widerruf_hygieneartikel'       => 'hygiene_products',
			'widerruf_versiegelte_medien'   => 'audio_video_software',
			'widerruf_digitale_inhalte'     => 'digital_content',
			'widerruf_dienstleistungen'     => 'services',
			'widerruf_presseprodukte'       => 'press_products',
			'widerruf_termingebunden'       => 'scheduled_services',
			'widerruf_untrennbar_vermischt' => 'mixed_goods',
			'widerruf_versteigerungen'      => 'public_auctions',
			'widerruf_notdienste'           => 'urgent_repairs',
		];

		// If it's a premium type, get its data
		if ( isset( $type_mapping[ $product_type ] ) ) {
			$exclusion_type = $type_mapping[ $product_type ];
			if ( isset( $this->exclusion_types[ $exclusion_type ] ) ) {
				return $this->exclusion_types[ $exclusion_type ];
			}
		}

		// Otherwise check for regular exclusion type
		$exclusion_type = get_post_meta( $product_id, '_withdrawal_exclusion_type', true );
		if ( $exclusion_type && isset( $this->exclusion_types[ $exclusion_type ] ) ) {
			return $this->exclusion_types[ $exclusion_type ];
		}

		// Check for custom exclusion
		if ( $exclusion_type === 'custom' ) {
			$custom_reason = get_post_meta( $product_id, '_withdrawal_custom_reason', true );
			if ( $custom_reason ) {
				return [
					'title'           => __( 'Gesetzliche Ausnahme', 'widerrufsrecht-button' ),
					'description'     => $custom_reason,
					'legal_reference' => __( 'Gemäß gesetzlichen Bestimmungen', 'widerrufsrecht-button' ),
					'shortcode'       => 'widerruf_custom',
				];
			}
		}

		return null;
	}
}
?>