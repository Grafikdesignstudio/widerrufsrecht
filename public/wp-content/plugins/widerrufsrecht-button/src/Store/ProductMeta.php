<?php
/**
 * Product meta fields for license configuration
 *
 * @package DKT\Widerrufsrecht\Store
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Store;

use DKT\Widerrufsrecht\Helpers\WithdrawalExceptions;

class ProductMeta {

	public function init(): void {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_license_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_license_panel' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_withdrawal_panel' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_license_meta' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_withdrawal_meta' ) );
	}

	public function add_license_tab( array $tabs ): array {
		$tabs['license'] = array(
			'label'    => 'Lizenz',
			'target'   => 'license_product_data',
			'class'    => array( 'show_if_simple' ),
			'priority' => 75,
		);

		$tabs['withdrawal'] = array(
			'label'    => 'Widerruf',
			'target'   => 'withdrawal_product_data',
			'class'    => array(),
			'priority' => 76,
		);

		return $tabs;
	}

	public function render_license_panel(): void {
		global $post;

		if ( ! $post ) {
			return;
		}

		$is_license_product = get_post_meta( $post->ID, '_wr_is_license_product', true );
		$license_plan       = get_post_meta( $post->ID, '_wr_license_plan', true );
		$duration_months    = get_post_meta( $post->ID, '_wr_license_duration_months', true );
		$auto_renew         = get_post_meta( $post->ID, '_wr_auto_renew', true );

		// Set defaults
		if ( empty( $duration_months ) ) {
			$duration_months = 12;
		}
		if ( empty( $auto_renew ) ) {
			$auto_renew = 'yes';
		}
		?>
		<div id="license_product_data" class="panel woocommerce_options_panel">
			<div class="options_group">
				<?php
				woocommerce_wp_checkbox(
					array(
						'id'          => '_wr_is_license_product',
						'label'       => 'Lizenz-Produkt',
						'description' => 'Aktivieren Sie diese Option, wenn dieses Produkt eine Lizenz für das Widerrufsrecht Button Plugin gewährt.',
						'value'       => $is_license_product,
					)
				);

				woocommerce_wp_select(
					array(
						'id'          => '_wr_license_plan',
						'label'       => 'Lizenz-Plan',
						'description' => 'Wählen Sie den Lizenz-Plan aus, den dieses Produkt bereitstellt.',
						'value'       => $license_plan,
						'options'     => array(
							''          => 'Plan auswählen...',
							'single'    => 'Starter (1 Domain)',
							'five'      => 'Business (5 Domains)',
							'unlimited' => 'Unbegrenzte Domains',
							'developer' => 'Developer Unlimited (intern)',
						),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => '_wr_license_duration_months',
						'label'             => 'Lizenz-Laufzeit (Monate)',
						'description'       => 'Anzahl der Monate, für die die Lizenz gültig ist.',
						'type'              => 'number',
						'value'             => $duration_months,
						'custom_attributes' => array(
							'min'  => 1,
							'step' => 1,
						),
					)
				);

				woocommerce_wp_checkbox(
					array(
						'id'          => '_wr_auto_renew',
						'label'       => 'Automatische Verlängerung',
						'description' => 'Automatische Verlängerung der Lizenz aktivieren.',
						'value'       => $auto_renew,
					)
				);
				?>
			</div>
		</div>
		<?php
	}

	public function save_license_meta( int $post_id ): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$is_license_product = isset( $_POST['_wr_is_license_product'] ) ? 'yes' : 'no';
		update_post_meta( $post_id, '_wr_is_license_product', $is_license_product );

		if ( isset( $_POST['_wr_license_plan'] ) ) {
			$license_plan = sanitize_text_field( $_POST['_wr_license_plan'] );
			if ( in_array( $license_plan, array( 'single', 'five', 'unlimited', 'developer' ), true ) ) {
				update_post_meta( $post_id, '_wr_license_plan', $license_plan );
			}
		}

		if ( isset( $_POST['_wr_license_duration_months'] ) ) {
			$duration_months = absint( $_POST['_wr_license_duration_months'] );
			if ( $duration_months > 0 ) {
				update_post_meta( $post_id, '_wr_license_duration_months', $duration_months );
			}
		}

		$auto_renew = isset( $_POST['_wr_auto_renew'] ) ? 'yes' : 'no';
		update_post_meta( $post_id, '_wr_auto_renew', $auto_renew );
	}

	public static function is_license_product( int $product_id ): bool {
		return get_post_meta( $product_id, '_wr_is_license_product', true ) === 'yes';
	}

	public static function get_license_plan( int $product_id ): string {
		return get_post_meta( $product_id, '_wr_license_plan', true ) ?: '';
	}

	public static function get_license_duration( int $product_id ): int {
		$duration = get_post_meta( $product_id, '_wr_license_duration_months', true );
		return $duration ? absint( $duration ) : 12;
	}

	public static function is_auto_renew( int $product_id ): bool {
		return get_post_meta( $product_id, '_wr_auto_renew', true ) !== 'no';
	}

	public function render_withdrawal_panel(): void {
		global $post;

		if ( ! $post ) {
			return;
		}

		$withdrawal_exceptions = get_post_meta( $post->ID, '_withdrawal_exceptions', true );
		if ( ! is_array( $withdrawal_exceptions ) ) {
			$withdrawal_exceptions = array();
		}

		// Comprehensive list of EU withdrawal exceptions
		$eu_exceptions = array(
			'custom_made'       => array(
				'label'    => 'Nach Kundenspezifikation angefertigte Waren (Maßanfertigungen)',
				'article'  => 'Art. 16 lit. b / Art. 18 lit. c',
				'examples' => 'Sofa nach Maß, T-Shirt mit individuellem Aufdruck',
			),
			'perishable'        => array(
				'label'    => 'Schnell verderbliche Waren',
				'article'  => 'Art. 16 lit. c / Art. 18 lit. b',
				'examples' => 'Frisches Obst, Fleisch, Milchprodukte',
			),
			'sealed_hygiene'    => array(
				'label'    => 'Versiegelte Hygieneartikel',
				'article'  => 'Art. 16 lit. d / Art. 18 lit. d',
				'examples' => 'Zahnbürste, Unterwäsche, Kosmetik (wenn entsiegelt)',
			),
			'sealed_media'      => array(
				'label'    => 'Versiegelte Audio-/Video-/Software',
				'article'  => 'Art. 16 lit. g',
				'examples' => 'DVD, Blu-Ray, Computersoftware (wenn entsiegelt)',
			),
			'digital_content'   => array(
				'label'    => 'Digitale Inhalte (sofortige Ausführung)',
				'article'  => 'Art. 18 lit. a',
				'examples' => 'E-Book, Download-Software, Streaming-Dienste',
			),
			'completed_service' => array(
				'label'    => 'Vollständig erbrachte Dienstleistungen',
				'article'  => 'Art. 16 lit. a / Art. 18 lit. e',
				'examples' => 'Handwerkerleistung, Online-Coaching, Reparaturservice',
			),
			'newspapers'        => array(
				'label'    => 'Zeitungen / Zeitschriften',
				'article'  => 'Art. 16 lit. h / Art. 18 lit. f',
				'examples' => 'Tageszeitung, Wochenmagazin',
			),
			'time_bound'        => array(
				'label'    => 'Termingebundene Dienstleistungen',
				'article'  => 'Art. 16 lit. j',
				'examples' => 'Konzertticket, Flugreise, Hotelbuchung',
			),
			'mixed_goods'       => array(
				'label'    => 'Nach Lieferung untrennbar vermischte Waren',
				'article'  => 'Art. 16 lit. e',
				'examples' => 'Heizöl im Tank, Dünger mit Erde vermischt',
			),
			'public_auction'    => array(
				'label'    => 'Öffentliche Versteigerungen',
				'article'  => 'Art. 16 lit. i',
				'examples' => 'Auktion vor Ort, Gerichtsvollzieher-Versteigerung',
			),
			'urgent_repair'     => array(
				'label'    => 'Dringende Reparaturen / Wartungen',
				'article'  => 'Art. 16 lit. l',
				'examples' => 'Sanitär-Notdienst, Schlüsselnotdienst',
			),
		);
		?>
		<div id="withdrawal_product_data" class="panel woocommerce_options_panel">
			<style>
				/* Modern Card Design matching Plugin Backend */
				#withdrawal_product_data {
					background: #f8f9fa;
					padding: 0;
				}
				
				#withdrawal_product_data .wr-card {
					background: #fff;
					border: 1px solid #e0e0e0;
					border-radius: 8px;
					margin: 20px;
					overflow: hidden;
					box-shadow: 0 1px 3px rgba(0,0,0,0.05);
					width: calc(100% - 40px);
					max-width: none;
				}
				
				#withdrawal_product_data .wr-card-header {
					padding: 20px 24px;
					border-bottom: 1px solid #e0e0e0;
					background: linear-gradient(to bottom, #ffffff, #f9f9fb);
				}
				
				#withdrawal_product_data .wr-card-header h3 {
					font-size: 18px;
					font-weight: 600;
					color: #1d2327;
					margin: 0 0 8px 0;
					display: flex;
					align-items: center;
					gap: 10px;
				}
				
				#withdrawal_product_data .wr-card-header p {
					color: #646970;
					font-size: 14px;
					margin: 0;
					line-height: 1.5;
				}
				
				#withdrawal_product_data .wr-card-body {
					padding: 24px;
				}
				
				/* Exception Items - Improved Grid Layout */
				#withdrawal_product_data .exception-items {
					display: flex;
					flex-direction: column;
					gap: 16px;
				}
				
				#withdrawal_product_data .exception-item {
					background: #fff;
					border: 1px solid #dcdcde;
					border-radius: 8px;
					padding: 20px;
					transition: all 0.2s ease;
					cursor: pointer;
					display: grid;
					grid-template-columns: 24px 1fr;
					gap: 16px;
					align-items: start;
					width: 100%;
				}
				
				#withdrawal_product_data .exception-item:hover {
					border-color: #6F42BF;
					box-shadow: 0 2px 8px rgba(111, 66, 191, 0.15);
					background: #fafbff;
				}
				
				#withdrawal_product_data .exception-item.checked {
					background: #f0f6ff;
					border-color: #6F42BF;
					border-width: 2px;
					padding: 19px;
				}
				
				#withdrawal_product_data .exception-checkbox {
					width: 24px;
					height: 24px;
					margin: 0;
					flex-shrink: 0;
					cursor: pointer;
					margin-top: 2px;
				}
				
				#withdrawal_product_data .exception-content {
					display: flex;
					flex-direction: column;
					gap: 12px;
					width: 100%;
					min-width: 0; /* Allow text to wrap */
				}
				
				#withdrawal_product_data .exception-label {
					font-weight: 600;
					color: #1d2327;
					font-size: 15px;
					line-height: 1.5;
					margin: 0;
					width: 100%;
					word-wrap: break-word;
					overflow-wrap: break-word;
					hyphens: auto;
				}
				
				#withdrawal_product_data .exception-meta {
					display: grid;
					grid-template-columns: auto 1fr;
					gap: 16px;
					align-items: start;
					width: 100%;
				}
				
				#withdrawal_product_data .article-reference {
					display: inline-flex;
					align-items: center;
					gap: 6px;
					color: #6F42BF;
					font-size: 13px;
					font-weight: 500;
					padding: 4px 10px;
					background: #f0f6ff;
					border-radius: 4px;
					white-space: nowrap;
				}
				
				#withdrawal_product_data .examples {
					color: #646970;
					font-size: 13px;
					line-height: 1.5;
					width: 100%;
					word-wrap: break-word;
					overflow-wrap: break-word;
				}
				
				#withdrawal_product_data .examples strong {
					color: #50575e;
					font-weight: 600;
				}
				
				/* Info Box */
				#withdrawal_product_data .wr-info-box {
					background: linear-gradient(135deg, #f0f6ff 0%, #e8f1ff 100%);
					border: 1px solid #c3d9ff;
					border-radius: 8px;
					padding: 16px 20px;
					margin-top: 24px;
				}
				
				#withdrawal_product_data .wr-info-box h4 {
					margin: 0 0 12px 0;
					color: #2c3338;
					font-size: 14px;
					font-weight: 600;
					display: flex;
					align-items: center;
					gap: 8px;
				}
				
				#withdrawal_product_data .wr-info-box ul {
					margin: 0;
					padding-left: 24px;
					color: #50575e;
					font-size: 13px;
				}
				
				#withdrawal_product_data .wr-info-box li {
					margin: 6px 0;
					line-height: 1.5;
				}
				
				/* Responsive Design */
				@media (max-width: 1400px) {
					#withdrawal_product_data .exception-meta {
						grid-template-columns: 1fr;
						gap: 10px;
					}
					
					#withdrawal_product_data .article-reference {
						width: fit-content;
					}
				}
				
				@media (max-width: 768px) {
					#withdrawal_product_data .wr-card {
						margin: 10px;
						border-radius: 6px;
					}
					
					#withdrawal_product_data .wr-card-header,
					#withdrawal_product_data .wr-card-body {
						padding: 16px;
					}
					
					#withdrawal_product_data .exception-items {
						gap: 12px;
					}
					
					#withdrawal_product_data .exception-item {
						padding: 16px;
						grid-template-columns: 20px 1fr;
						gap: 12px;
					}
					
					#withdrawal_product_data .exception-item.checked {
						padding: 15px;
					}
					
					#withdrawal_product_data .exception-checkbox {
						width: 20px;
						height: 20px;
					}
					
					#withdrawal_product_data .exception-label {
						font-size: 14px;
					}
					
					#withdrawal_product_data .article-reference {
						font-size: 12px;
						padding: 3px 8px;
					}
					
					#withdrawal_product_data .examples {
						font-size: 12px;
					}
				}
				
				@media (max-width: 480px) {
					#withdrawal_product_data .exception-item {
						padding: 14px;
					}
					
					#withdrawal_product_data .exception-content {
						gap: 10px;
					}
					
					#withdrawal_product_data .exception-meta {
						gap: 8px;
					}
				}
				
				/* Checkbox Styling */
				#withdrawal_product_data input[type="checkbox"] {
					-webkit-appearance: none;
					appearance: none;
					background: #fff;
					border: 2px solid #8c8f94;
					border-radius: 4px;
					cursor: pointer;
					position: relative;
					transition: all 0.2s ease;
				}
				
				#withdrawal_product_data input[type="checkbox"]:hover {
					border-color: #6F42BF;
				}
				
				#withdrawal_product_data input[type="checkbox"]:checked {
					background: #6F42BF;
					border-color: #6F42BF;
				}
				
				#withdrawal_product_data input[type="checkbox"]:checked::after {
					content: '✓';
					position: absolute;
					top: 50%;
					left: 50%;
					transform: translate(-50%, -50%);
					color: white;
					font-size: 14px;
					font-weight: bold;
				}
			</style>
			
			<div class="wr-card">
				<div class="wr-card-header">
					<h3>
						Widerrufsausnahmen nach EU-Recht
					</h3>
					<p>
						Konfigurieren Sie Ausnahmen vom Widerrufsrecht gemäß EU-Richtlinie 2011/83/EU i.d.F. 2023/2673.
						Diese Einstellungen werden automatisch in der Widerrufsbelehrung berücksichtigt.
					</p>
				</div>
				
				<div class="wr-card-body">
					<div class="exception-items">
						<?php foreach ( $eu_exceptions as $type => $exception ) : ?>
						<div class="exception-item <?php echo in_array( $type, $withdrawal_exceptions ) ? 'checked' : ''; ?>" data-type="<?php echo esc_attr( $type ); ?>">
							<input type="checkbox" 
									class="exception-checkbox"
									name="_withdrawal_exceptions[]" 
									value="<?php echo esc_attr( $type ); ?>"
									id="exception_<?php echo esc_attr( $type ); ?>"
									<?php checked( in_array( $type, $withdrawal_exceptions ) ); ?> />
							<div class="exception-content">
								<label for="exception_<?php echo esc_attr( $type ); ?>" class="exception-label">
									<?php echo esc_html( $exception['label'] ); ?>
								</label>
								<div class="exception-meta">
									<span class="article-reference">
										📋 <?php echo esc_html( $exception['article'] ); ?>
									</span>
									<span class="examples">
										<strong>Beispiele:</strong> <?php echo esc_html( $exception['examples'] ); ?>
									</span>
								</div>
							</div>
						</div>
						<?php endforeach; ?>
					</div>
					
					<p style="margin: 20px 0 0 0; padding: 16px 20px; background: linear-gradient(135deg, #f0f6ff 0%, #e8f1ff 100%); border: 1px solid #c3d9ff; border-radius: 8px; width: calc(100% - 40px); line-height: 1.6; color: #2c3338; font-size: 14px;">
						<strong>Hinweis:</strong> Einige Ausnahmen vom Widerrufsrecht sind in mehreren EU-Richtlinien geregelt (z. B. Art. 16 VRRL 2011/83/EU und Art. 18–20 Richtlinie 2023/2673). Diese Überschneidung hat keine praktische Auswirkung auf die Einstellung im Shop – die Auswahl der passenden Ausnahme genügt für die rechtssichere Darstellung.
					</p>
				</div>
			</div>
			
			<script>
			jQuery(document).ready(function($) {
				// Click on exception item to toggle checkbox
				$('#withdrawal_product_data .exception-item').on('click', function(e) {
					if (!$(e.target).is('input[type="checkbox"]')) {
						var checkbox = $(this).find('.exception-checkbox');
						checkbox.prop('checked', !checkbox.prop('checked'));
						$(this).toggleClass('checked');
					}
				});
				
				// Update checked state on checkbox change
				$('#withdrawal_product_data .exception-checkbox').on('change', function() {
					$(this).closest('.exception-item').toggleClass('checked', this.checked);
				});
			});
			</script>
		</div>
		<?php
	}

	public function save_withdrawal_meta( int $post_id ): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$withdrawal_exceptions = array();

		// Define all valid exception types
		$valid_exception_types = array(
			'custom_made',
			'perishable',
			'sealed_hygiene',
			'sealed_media',
			'digital_content',
			'completed_service',
			'newspapers',
			'time_bound',
			'mixed_goods',
			'public_auction',
			'urgent_repair',
		);

		if ( isset( $_POST['_withdrawal_exceptions'] ) && is_array( $_POST['_withdrawal_exceptions'] ) ) {
			foreach ( $_POST['_withdrawal_exceptions'] as $exception ) {
				$exception = sanitize_text_field( $exception );
				if ( in_array( $exception, $valid_exception_types, true ) ) {
					$withdrawal_exceptions[] = $exception;
				}
			}
		}

		update_post_meta( $post_id, '_withdrawal_exceptions', $withdrawal_exceptions );
	}

	public static function get_withdrawal_exceptions( int $product_id ): array {
		return get_post_meta( $product_id, '_withdrawal_exceptions', true ) ?: array();
	}
}