<?php
/**
 * Product Group Explanations for Withdrawal Rights
 *
 * @package DKT\Widerrufsrecht\Frontend
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Frontend;

class ProductGroupExplanations {

	public function init(): void {
		add_shortcode( 'withdrawal_product_groups', array( $this, 'render_explanations' ) );
	}

	public function render_explanations( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'show_title' => 'true',
				'style'      => 'compact',
			),
			$atts
		);

		ob_start();
		?>
		
		<div class="withdrawal-product-groups <?php echo esc_attr( 'style-' . $atts['style'] ); ?>">
			<?php if ( $atts['show_title'] === 'true' ) : ?>
				<h4><?php esc_html_e( 'Ausnahmen vom Widerrufsrecht', 'widerrufsrecht-button' ); ?></h4>
				<?php if ( $atts['style'] === 'detailed' ) : ?>
					<p class="explanation-intro">
						<?php esc_html_e( 'Gemäß Art. 16 der EU-Verbraucherrechterichtlinie 2011/83/EU besteht bei folgenden Produktgruppen kein Widerrufsrecht:', 'widerrufsrecht-button' ); ?>
					</p>
				<?php endif; ?>
			<?php endif; ?>

			<div class="product-groups-list">
				<?php foreach ( $this->get_product_groups() as $group ) : ?>
					<div class="product-group-item">
						<div class="group-header">
							<span class="group-icon"><?php echo esc_html( $group['icon'] ); ?></span>
							<span class="group-title"><?php echo esc_html( $group['title'] ); ?></span>
							<span class="eu-reference"><?php echo esc_html( $group['eu_reference'] ); ?></span>
						</div>
						
						<?php if ( $atts['style'] === 'detailed' ) : ?>
							<div class="group-description">
								<p><?php echo esc_html( $group['description'] ); ?></p>
								<?php if ( ! empty( $group['examples'] ) ) : ?>
									<div class="group-examples">
										<strong><?php esc_html_e( 'Beispiele:', 'widerrufsrecht-button' ); ?></strong>
										<ul>
											<?php foreach ( $group['examples'] as $example ) : ?>
												<li><?php echo esc_html( $example ); ?></li>
											<?php endforeach; ?>
										</ul>
									</div>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>

			<?php if ( $atts['style'] === 'detailed' ) : ?>
				<div class="legal-notice">
					<p>
						<strong><?php esc_html_e( 'Rechtsgrundlage:', 'widerrufsrecht-button' ); ?></strong>
						<?php esc_html_e( 'Richtlinie 2011/83/EU des Europäischen Parlaments und des Rates vom 25. Oktober 2011 über die Rechte der Verbraucher (Verbraucherrechte-Richtlinie)', 'widerrufsrecht-button' ); ?>
					</p>
				</div>
			<?php else : ?>
				<p class="legal-notice-compact">
					<?php esc_html_e( 'Gemäß Art. 16 EU-Verbraucherrechte-Richtlinie 2011/83/EU', 'widerrufsrecht-button' ); ?>
				</p>
			<?php endif; ?>
		</div>

		<style>
		/* Default styles for compact version */
		.withdrawal-product-groups {
			max-width: 100%;
			margin: 15px 0;
			font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
			font-size: 0.9em;
		}

		.withdrawal-product-groups h4 {
			color: #333;
			font-size: 1.1em;
			margin: 0 0 10px 0;
			text-align: left;
		}

		.withdrawal-product-groups.style-compact .product-groups-list {
			display: block;
			margin: 10px 0;
		}

		.withdrawal-product-groups.style-compact .product-group-item {
			background: transparent;
			border: none;
			border-bottom: 1px solid #e5e5e5;
			padding: 6px 0;
			font-size: 0.9em;
			margin: 0;
		}

		.withdrawal-product-groups.style-compact .group-header {
			display: flex;
			align-items: center;
			gap: 15px;
			margin: 0;
		}

		.withdrawal-product-groups.style-compact .group-icon {
			display: none;
		}

		.withdrawal-product-groups.style-compact .group-title {
			flex: 1;
			margin: 0;
			color: #333;
			font-size: 0.9em;
			font-weight: normal;
		}

		.withdrawal-product-groups.style-compact .eu-reference {
			background: transparent;
			color: #666;
			padding: 0;
			border-radius: 0;
			font-size: 0.85em;
			font-weight: normal;
			white-space: nowrap;
		}

		.withdrawal-product-groups.style-compact .legal-notice-compact {
			text-align: left;
			font-size: 0.8em;
			color: #666;
			margin: 10px 0 0 0;
			font-style: italic;
		}

		/* Detailed version styles */
		.withdrawal-product-groups.style-detailed {
			max-width: 1200px;
			margin: 20px auto;
		}

		.withdrawal-product-groups.style-detailed h4 {
			font-size: 1.5em;
			margin-bottom: 10px;
		}

		.explanation-intro {
			background: #f8f9ff;
			border-left: 4px solid #7C3AED;
			padding: 15px;
			margin: 20px 0;
			color: #2d3748;
			font-size: 1.1em;
		}

		.withdrawal-product-groups.style-detailed .product-groups-list {
			display: grid;
			gap: 15px;
			margin: 20px 0;
		}

		.withdrawal-product-groups.style-detailed .product-group-item {
			background: white;
			border: 1px solid #e2e8f0;
			border-radius: 8px;
			padding: 20px;
			box-shadow: 0 1px 3px rgba(0,0,0,0.1);
			transition: box-shadow 0.2s ease;
		}

		.withdrawal-product-groups.style-detailed .product-group-item:hover {
			box-shadow: 0 4px 6px rgba(0,0,0,0.1);
		}

		.withdrawal-product-groups.style-detailed .group-header {
			display: flex;
			align-items: center;
			margin-bottom: 10px;
			gap: 12px;
		}

		.withdrawal-product-groups.style-detailed .group-icon {
			font-size: 1.5em;
			width: 40px;
			text-align: center;
		}

		.withdrawal-product-groups.style-detailed .group-title {
			flex: 1;
			margin: 0;
			color: #2d3748;
			font-size: 1.1em;
			font-weight: 600;
		}

		.withdrawal-product-groups.style-detailed .eu-reference {
			background: #7C3AED;
			color: white;
			padding: 4px 8px;
			border-radius: 4px;
			font-size: 0.8em;
			font-weight: 500;
		}

		.group-description {
			color: #4a5568;
			line-height: 1.6;
		}

		.group-description p {
			margin: 0 0 10px 0;
		}

		.group-examples {
			margin-top: 15px;
		}

		.group-examples strong {
			color: #2d3748;
		}

		.group-examples ul {
			margin: 8px 0 0 20px;
			padding: 0;
		}

		.group-examples li {
			margin: 5px 0;
			color: #4a5568;
		}

		.legal-notice {
			background: #f7fafc;
			border: 1px solid #cbd5e0;
			border-radius: 6px;
			padding: 15px;
			margin-top: 30px;
			font-size: 0.9em;
			color: #4a5568;
		}

		.legal-notice p {
			margin: 0;
		}

		.legal-notice strong {
			color: #2d3748;
		}

		@media (max-width: 768px) {
			.withdrawal-product-groups.style-compact .product-groups-list {
				grid-template-columns: 1fr;
			}
			
			.withdrawal-product-groups.style-detailed .group-header {
				flex-wrap: wrap;
			}
			
			.withdrawal-product-groups.style-detailed .eu-reference {
				width: 100%;
				text-align: center;
				margin-top: 8px;
			}
		}
		</style>

		<?php
		return ob_get_clean();
	}

	private function get_product_groups(): array {
		return array(
			array(
				'icon'         => '🔧',
				'title'        => __( 'Maßanfertigungen und personalisierte Waren', 'widerrufsrecht-button' ),
				'description'  => __( 'Waren, die nach Kundenspezifikation angefertigt oder eindeutig auf persönliche Bedürfnisse zugeschnitten wurden.', 'widerrufsrecht-button' ),
				'eu_reference' => 'Art. 16 lit. c',
				'examples'     => array(
					__( 'Maßgeschneiderte Kleidung', 'widerrufsrecht-button' ),
					__( 'Personalisierte Schmuckstücke', 'widerrufsrecht-button' ),
					__( 'Individuell konfigurierte Möbel', 'widerrufsrecht-button' ),
				),
			),
			array(
				'icon'         => '⚡',
				'title'        => __( 'Verderbliche Waren', 'widerrufsrecht-button' ),
				'description'  => __( 'Waren, die schnell verderben können oder deren Verfallsdatum schnell überschritten würde.', 'widerrufsrecht-button' ),
				'eu_reference' => 'Art. 16 lit. d',
				'examples'     => array(
					__( 'Frische Lebensmittel', 'widerrufsrecht-button' ),
					__( 'Blumen und Pflanzen', 'widerrufsrecht-button' ),
					__( 'Medikamente mit kurzer Haltbarkeit', 'widerrufsrecht-button' ),
				),
			),
			array(
				'icon'         => '🧴',
				'title'        => __( 'Hygieneartikel', 'widerrufsrecht-button' ),
				'description'  => __( 'Waren, die aus Gesundheitsschutz- oder Hygienegründen nicht zur Rückgabe geeignet sind und nach der Lieferung entsiegelt wurden.', 'widerrufsrecht-button' ),
				'eu_reference' => 'Art. 16 lit. e',
				'examples'     => array(
					__( 'Kosmetika nach Öffnung', 'widerrufsrecht-button' ),
					__( 'Unterwäsche nach Anprobe', 'widerrufsrecht-button' ),
					__( 'Medizinische Hilfsmittel', 'widerrufsrecht-button' ),
				),
			),
			array(
				'icon'         => '💿',
				'title'        => __( 'Audio-, Video- und Softwareprodukte', 'widerrufsrecht-button' ),
				'description'  => __( 'Ton- oder Videoaufnahmen oder Computersoftware, die in einer versiegelten Packung geliefert wurden und nach der Lieferung entsiegelt wurden.', 'widerrufsrecht-button' ),
				'eu_reference' => 'Art. 16 lit. f',
				'examples'     => array(
					__( 'Geöffnete Software-DVDs', 'widerrufsrecht-button' ),
					__( 'Entsiegelte Musik-CDs', 'widerrufsrecht-button' ),
					__( 'Aktivierte Lizenzschlüssel', 'widerrufsrecht-button' ),
				),
			),
			array(
				'icon'         => '📱',
				'title'        => __( 'Digitale Inhalte', 'widerrufsrecht-button' ),
				'description'  => __( 'Digitale Inhalte, die nicht auf einem körperlichen Datenträger geliefert werden, wenn die Ausführung mit ausdrücklicher Zustimmung des Verbrauchers vor Ablauf der Widerrufsfrist begonnen hat.', 'widerrufsrecht-button' ),
				'eu_reference' => 'Art. 16 lit. m',
				'examples'     => array(
					__( 'Download-Software', 'widerrufsrecht-button' ),
					__( 'E-Books nach Download', 'widerrufsrecht-button' ),
					__( 'Streaming-Abonnements', 'widerrufsrecht-button' ),
				),
			),
			array(
				'icon'         => '🛠️',
				'title'        => __( 'Dienstleistungen', 'widerrufsrecht-button' ),
				'description'  => __( 'Dienstleistungsverträge, nach deren vollständiger Erbringung durch den Unternehmer, wenn die Ausführung mit ausdrücklicher Zustimmung des Verbrauchers begonnen hat.', 'widerrufsrecht-button' ),
				'eu_reference' => 'Art. 16 lit. a',
				'examples'     => array(
					__( 'Vollständig erbrachte Reparaturen', 'widerrufsrecht-button' ),
					__( 'Abgeschlossene Beratungsleistungen', 'widerrufsrecht-button' ),
					__( 'Durchgeführte Installationen', 'widerrufsrecht-button' ),
				),
			),
			array(
				'icon'         => '📦',
				'title'        => __( 'Gemischte Waren', 'widerrufsrecht-button' ),
				'description'  => __( 'Waren, die nach ihrer Beschaffenheit mit anderen Gütern untrennbar vermischt wurden.', 'widerrufsrecht-button' ),
				'eu_reference' => 'Art. 16 lit. d',
				'examples'     => array(
					__( 'Vermischte Flüssigkeiten', 'widerrufsrecht-button' ),
					__( 'Individuell zusammengestellte Mischungen', 'widerrufsrecht-button' ),
					__( 'Zusammengebaute Komponenten', 'widerrufsrecht-button' ),
				),
			),
			array(
				'icon'         => '📰',
				'title'        => __( 'Zeitungen und Zeitschriften', 'widerrufsrecht-button' ),
				'description'  => __( 'Zeitungen, Zeitschriften oder Illustrierte, außer bei Abonnementverträgen für die Lieferung solcher Publikationen.', 'widerrufsrecht-button' ),
				'eu_reference' => 'Art. 16 lit. g',
				'examples'     => array(
					__( 'Einzelne Tageszeitungen', 'widerrufsrecht-button' ),
					__( 'Magazine und Fachzeitschriften', 'widerrufsrecht-button' ),
					__( 'Wöchentliche Publikationen', 'widerrufsrecht-button' ),
				),
			),
			array(
				'icon'         => '🎰',
				'title'        => __( 'Gewinnspiele und Lotterien', 'widerrufsrecht-button' ),
				'description'  => __( 'Gewinnspiele oder Lotterien mit Geldgewinn.', 'widerrufsrecht-button' ),
				'eu_reference' => 'Art. 16 lit. k',
				'examples'     => array(
					__( 'Lotterielos-Käufe', 'widerrufsrecht-button' ),
					__( 'Online-Gewinnspiele', 'widerrufsrecht-button' ),
					__( 'Sportwetten', 'widerrufsrecht-button' ),
				),
			),
			array(
				'icon'         => '🏨',
				'title'        => __( 'Notwendige Reparaturen', 'widerrufsrecht-button' ),
				'description'  => __( 'Lieferung von Waren oder Erbringung von Dienstleistungen im Rahmen von Notfallreparaturen oder Instandhaltung, um die vom Verbraucher ausdrücklich gewünschten sofortigen Bedürfnisse zu befriedigen.', 'widerrufsrecht-button' ),
				'eu_reference' => 'Art. 16 lit. i',
				'examples'     => array(
					__( 'Notfall-Rohrreparaturen', 'widerrufsrecht-button' ),
					__( 'Sofort-Glasersatz', 'widerrufsrecht-button' ),
					__( 'Notfall-Elektrikerarbeiten', 'widerrufsrecht-button' ),
				),
			),
		);
	}
}