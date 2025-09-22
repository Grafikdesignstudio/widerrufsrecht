<?php
/**
 * Product Withdrawal Exclusion Meta Fields
 *
 * @package DKT\Widerrufsrecht\Admin
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Admin;

class ProductWithdrawalMeta {

	public function init(): void {
		// Add meta box to product edit screen
		add_action( 'add_meta_boxes', array( $this, 'add_withdrawal_meta_box' ) );

		// Save meta data with higher priority (runs before PremiumProductTypes)
		add_action( 'save_post', array( $this, 'save_withdrawal_meta' ), 5 );

		// Add column to products list
		add_filter( 'manage_product_posts_columns', array( $this, 'add_withdrawal_column' ) );
		add_action( 'manage_product_posts_custom_column', array( $this, 'display_withdrawal_column' ), 10, 2 );

		// Make column sortable
		add_filter( 'manage_edit-product_sortable_columns', array( $this, 'make_withdrawal_column_sortable' ) );
		add_action( 'pre_get_posts', array( $this, 'sort_by_withdrawal_status' ) );

		// Add bulk actions
		add_filter( 'bulk_actions-edit-product', array( $this, 'add_bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-product', array( $this, 'handle_bulk_actions' ), 10, 3 );

		// Add JavaScript for dynamic meta box visibility
		add_action( 'admin_footer-post.php', array( $this, 'add_meta_box_visibility_script' ) );
		add_action( 'admin_footer-post-new.php', array( $this, 'add_meta_box_visibility_script' ) );
	}

	public function add_withdrawal_meta_box(): void {
		// Only show for premium product types
		add_meta_box(
			'withdrawal-exclusion-meta',
			__( 'Widerrufsausschluss (Premium-Gruppe)', 'widerrufsrecht-button' ),
			array( $this, 'render_withdrawal_meta_box' ),
			'product',
			'side',
			'high'
		);
	}

	public function render_withdrawal_meta_box( $post ): void {
		$product_type = get_post_meta( $post->ID, '_product_type', true );

		// Only show for premium product types
		if ( ! $this->is_premium_product_type( $product_type ) ) {
			echo '<p>' . esc_html__( 'Diese Metabox wird nur bei Premium-Produktgruppen angezeigt.', 'widerrufsrecht-button' ) . '</p>';
			return;
		}

		// Get premium type data
		$premium_data      = $this->get_premium_type_data( $product_type );
		$premium_shortcode = $this->get_shortcode_for_premium_type( $product_type );

		// Get display settings (default to enabled)
		$show_on_product  = get_post_meta( $post->ID, '_withdrawal_show_on_product', true );
		$show_on_checkout = get_post_meta( $post->ID, '_withdrawal_show_on_checkout', true );

		// Default to checked if not set
		if ( $show_on_product === '' ) {
			$show_on_product = 'yes';
		}
		if ( $show_on_checkout === '' ) {
			$show_on_checkout = 'yes';
		}

		wp_nonce_field( 'withdrawal_display_settings', 'withdrawal_display_nonce' );

		?>
		<div class="withdrawal-exclusion-meta">
			<div class="premium-auto-exclusion-box" style="background: #e8f5e8; border-left: 4px solid #28a745; padding: 15px; margin: 10px 0; font-size: 12px;">
				<p style="margin: 0 0 10px 0;">
					<strong>✅ Automatischer Widerrufsausschluss aktiv</strong>
				</p>
				<p style="margin: 0 0 10px 0;">
					Dieses Produkt ist der Premium-Gruppe <strong>"<?php echo esc_html( $premium_data['label'] ?? $product_type ); ?>"</strong> zugeordnet und wird automatisch vom Widerruf ausgeschlossen.
				</p>
				<?php if ( $premium_data ) : ?>
					<p style="margin: 0 0 10px 0; color: #666;">
						<strong>Grund:</strong> <?php echo esc_html( $premium_data['description'] ); ?>
					</p>
					<p style="margin: 0 0 10px 0; color: #666;">
						<strong>Rechtsgrundlage:</strong> <?php echo esc_html( $premium_data['eu_article'] ); ?>
					</p>
				<?php endif; ?>
				<?php if ( $premium_shortcode ) : ?>
					<p style="margin: 0 0 5px 0;">
						<strong>Shortcode:</strong>
						<code style="background: #f8f9fa; padding: 3px 6px; border: 1px solid #ddd; font-family: monospace; font-size: 11px;">
							[<?php echo esc_html( $premium_shortcode ); ?>]
						</code>
					</p>
				<?php endif; ?>
			</div>
			
			<div class="withdrawal-display-settings" style="background: #fff; border: 1px solid #ddd; padding: 15px; margin: 15px 0; border-radius: 4px;">
				<p style="margin: 0 0 15px 0; font-weight: 600; color: #333;">
					<?php esc_html_e( 'Anzeigeoptionen für Widerrufshinweis:', 'widerrufsrecht-button' ); ?>
				</p>
				
				<p style="margin: 0 0 10px 0;">
					<label style="display: flex; align-items: center; cursor: pointer;">
						<input type="checkbox" 
								name="withdrawal_show_on_product" 
								id="withdrawal_show_on_product" 
								value="yes" 
								<?php checked( $show_on_product, 'yes' ); ?>
								style="margin-right: 8px;">
						<span><?php esc_html_e( 'Widerrufshinweis auf der Produktseite anzeigen', 'widerrufsrecht-button' ); ?></span>
					</label>
				</p>
				
				<p style="margin: 0 0 10px 0;">
					<label style="display: flex; align-items: center; cursor: pointer;">
						<input type="checkbox" 
								name="withdrawal_show_on_checkout" 
								id="withdrawal_show_on_checkout" 
								value="yes" 
								<?php checked( $show_on_checkout, 'yes' ); ?>
								style="margin-right: 8px;">
						<span><?php esc_html_e( 'Widerrufshinweis im Checkout anzeigen', 'widerrufsrecht-button' ); ?></span>
					</label>
				</p>
				
				<?php
				// Get current checkbox requirement setting
				$require_checkbox = get_post_meta( $post->ID, '_withdrawal_require_checkbox', true );

				// Default to 'yes' if not set
				if ( $require_checkbox === '' ) {
					$require_checkbox = 'yes';
				}

				// Check product type to determine if it's digital
				$product_type  = get_post_meta( $post->ID, '_product_type', true );
				$digital_types = [
					'widerruf_digitale_inhalte',
					'widerruf_versiegelte_medien',
				];
				$is_digital    = in_array( $product_type, $digital_types, true );

				// Fallback check for virtual/downloadable products
				if ( ! $is_digital ) {
					$product    = wc_get_product( $post->ID );
					$is_digital = $product && ( $product->is_downloadable() || $product->is_virtual() );
				}
				?>
				
				<p style="margin: 0 0 10px 0;">
					<label style="display: flex; align-items: center; cursor: pointer; <?php echo $is_digital ? 'opacity: 0.6;' : ''; ?>">
						<input type="checkbox" 
								name="withdrawal_require_checkbox" 
								id="withdrawal_require_checkbox" 
								value="yes" 
								<?php checked( $require_checkbox, 'yes' ); ?>
								<?php echo $is_digital ? 'disabled' : ''; ?>
								style="margin-right: 8px;">
						<span style="font-size: 11px; color: #333;">
							<?php esc_html_e( 'Verpflichtende Bestätigungscheckbox im Checkout anzeigen', 'widerrufsrecht-button' ); ?>
						</span>
					</label>
					<?php if ( $is_digital ) : ?>
						<input type="hidden" name="withdrawal_require_checkbox" value="yes">
					<?php endif; ?>
				</p>
				
				<?php if ( $is_digital ) : ?>
					<div class="dynamic-checkbox-notice warning-notice visible" style="background: #ffebee; border-left: 4px solid #dc3545; padding: 10px; margin: 10px 0 15px 0; border-radius: 2px; display: block;">
						<p style="margin: 0; color: #dc3545; font-weight: 600; font-size: 11px;">
							⚠️ <?php esc_html_e( 'PFLICHT BEI DIGITALEN DOWNLOADS:', 'widerrufsrecht-button' ); ?>
						</p>
						<p style="margin: 5px 0 0 0; color: #721c24; font-size: 11px; line-height: 1.5;">
							<?php esc_html_e( 'Bei digitalen Inhalten (Downloads/Streaming) ist die Bestätigungscheckbox gemäß § 356 Abs. 5 BGB verpflichtend und kann nicht deaktiviert werden. Der Verbraucher muss ausdrücklich zustimmen, dass mit der Ausführung vor Ablauf der Widerrufsfrist begonnen wird.', 'widerrufsrecht-button' ); ?>
						</p>
					</div>
				<?php else : ?>
					<div class="dynamic-checkbox-notice visible" style="margin: 10px 0; padding: 8px; background: #f0f6ff; border-left: 4px solid #0073aa; border-radius: 2px; font-size: 11px; color: #0073aa; display: block;">
						<strong><?php esc_html_e( 'Rechtlicher Hinweis:', 'widerrufsrecht-button' ); ?></strong>
						<?php esc_html_e( 'Die Bestätigungscheckbox ist laut aktueller Rechtsprechung freiwillig, außer bei digitalen Downloads. Sie können diese Option je nach Geschäftsmodell aktivieren oder deaktivieren.', 'widerrufsrecht-button' ); ?>
					</div>
				<?php endif; ?>
				
				<div class="warning-notice" style="background: #ffebee; border-left: 4px solid #dc3545; padding: 10px; margin-top: 15px; border-radius: 2px;">
					<p style="margin: 0; color: #dc3545; font-weight: 600; font-size: 11px;">
						⚠️ <?php esc_html_e( 'WICHTIGER HINWEIS:', 'widerrufsrecht-button' ); ?>
					</p>
					<p style="margin: 5px 0 0 0; color: #721c24; font-size: 11px; line-height: 1.5;">
						<?php esc_html_e( 'Das Deaktivieren der Hinweise entbindet Sie NICHT von Ihren gesetzlichen Informationspflichten! Bei Produkten ohne Widerrufsrecht müssen Verbraucher gemäß EU-Richtlinie 2011/83/EU VOR Vertragsabschluss darüber informiert werden. Das Ausblenden der Hinweise erfolgt auf eigene Verantwortung.', 'widerrufsrecht-button' ); ?>
					</p>
				</div>
			</div>
		</div>

		<style>
		/* Hide dynamic notices initially to prevent flashing */
		.dynamic-checkbox-notice {
			display: none !important;
		}
		.dynamic-checkbox-notice.visible {
			display: block !important;
		}
		
		.withdrawal-exclusion-meta .exclusion-preview {
			background: #f8f9fa;
			border: 1px solid #dee2e6;
			border-radius: 4px;
			padding: 10px;
			margin-top: 10px;
		}

		.withdrawal-exclusion-meta .exclusion-preview-content h4 {
			margin: 0 0 8px 0;
			color: #2c3e50;
			font-size: 13px;
		}

		.withdrawal-exclusion-meta .exclusion-preview-content p {
			margin: 0 0 8px 0;
			font-size: 12px;
			line-height: 1.4;
			color: #4a5568;
		}

		.withdrawal-exclusion-meta .legal-ref {
			background: #dc3545;
			color: white;
			padding: 2px 6px;
			border-radius: 3px;
			font-size: 10px;
			font-weight: 500;
		}
		</style>

		<script type="text/javascript">
		jQuery(document).ready(function($) {
			$('#withdrawal_excluded').change(function() {
				if ($(this).is(':checked')) {
					$('#exclusion-type-section').show();
				} else {
					$('#exclusion-type-section').hide();
				}
			});

			$('#withdrawal_exclusion_type').change(function() {
				var type = $(this).val();
				if (type === 'custom') {
					$('#custom-reason-section').show();
					$('#exclusion-preview').hide();
				} else if (type) {
					$('#custom-reason-section').hide();
					updatePreview(type);
				} else {
					$('#custom-reason-section').hide();
					$('#exclusion-preview').hide();
				}
			});

			function updatePreview(type) {
				var exclusionTypes = <?php echo json_encode( $this->get_exclusion_types() ); ?>;
				var data = exclusionTypes[type];
				if (data) {
					var html = '<div class="exclusion-preview-content">' +
						'<h4>' + data.title + '</h4>' +
						'<p>' + data.description + '</p>' +
						'<span class="legal-ref">' + data.legal_reference + '</span>' +
						'</div>';
					$('#exclusion-preview').html(html).show();
				} else {
					$('#exclusion-preview').hide();
				}
			}

			// Function to check if current product type is digital
			function isDigitalProductType(productType) {
				var digitalTypes = [
					'widerruf_digitale_inhalte',
					'widerruf_versiegelte_medien'
				];
				return digitalTypes.includes(productType);
			}

			// Function to update checkbox state based on product type
			function updateCheckboxState(productType) {
				var $checkbox = $('#withdrawal_require_checkbox');
				var $label = $checkbox.closest('label');
				var $paragraph = $checkbox.closest('p');
				var $hiddenInput = $paragraph.next('input[type="hidden"][name="withdrawal_require_checkbox"]');
				
				// First remove any dynamically added notice boxes (keep the main warning)
				$paragraph.nextAll('.dynamic-checkbox-notice').remove();
				
				if (isDigitalProductType(productType)) {
					// Digital product - disable checkbox and force to yes
					$checkbox.prop('disabled', true).prop('checked', true);
					$label.css('opacity', '0.6');
					
					// Add hidden input if not exists
					if ($hiddenInput.length === 0) {
						$('<input type="hidden" name="withdrawal_require_checkbox" value="yes">').insertAfter($paragraph);
					}
					
					// Add digital warning box
					var digitalWarningHtml = 
						'<div class="dynamic-checkbox-notice warning-notice visible" style="background: #ffebee; border-left: 4px solid #dc3545; padding: 10px; margin: 10px 0 15px 0; border-radius: 2px; display: block;">' +
							'<p style="margin: 0; color: #dc3545; font-weight: 600; font-size: 11px;">' +
								'⚠️ PFLICHT BEI DIGITALEN DOWNLOADS:' +
							'</p>' +
							'<p style="margin: 5px 0 0 0; color: #721c24; font-size: 11px; line-height: 1.5;">' +
								'Bei digitalen Inhalten (Downloads/Streaming) ist die Bestätigungscheckbox gemäß § 356 Abs. 5 BGB verpflichtend und kann nicht deaktiviert werden. Der Verbraucher muss ausdrücklich zustimmen, dass mit der Ausführung vor Ablauf der Widerrufsfrist begonnen wird.' +
							'</p>' +
						'</div>';
					
					// Insert before the main warning notice
					var $mainWarning = $paragraph.closest('.withdrawal-display-settings').next('.warning-notice');
					if ($mainWarning.length > 0) {
						$(digitalWarningHtml).insertBefore($mainWarning);
					} else {
						$paragraph.after(digitalWarningHtml);
					}
					
				} else {
					// Non-digital product - enable checkbox
					$checkbox.prop('disabled', false);
					$label.css('opacity', '1');
					
					// Remove hidden input
					if ($hiddenInput.length > 0) {
						$hiddenInput.remove();
					}
					
					// Add normal info box
					var normalInfoHtml = 
						'<div class="dynamic-checkbox-notice visible" style="margin: 10px 0; padding: 8px; background: #f0f6ff; border-left: 4px solid #0073aa; border-radius: 2px; font-size: 11px; color: #0073aa; display: block;">' +
							'<strong>Rechtlicher Hinweis:</strong> ' +
							'Die Bestätigungscheckbox ist laut aktueller Rechtsprechung freiwillig, außer bei digitalen Downloads. Sie können diese Option je nach Geschäftsmodell aktivieren oder deaktivieren.' +
						'</div>';
					
					// Insert before the main warning notice
					var $mainWarning = $paragraph.closest('.withdrawal-display-settings').next('.warning-notice');
					if ($mainWarning.length > 0) {
						$(normalInfoHtml).insertBefore($mainWarning);
					} else {
						$paragraph.after(normalInfoHtml);
					}
				}
			}

			// Listen for product type changes
			$(document).on('change', '#product-type', function() {
				var productType = $(this).val();
				updateCheckboxState(productType);
			});

			// Listen for premium product type dropdown changes
			$(document).on('change', 'select[name="_product_type"]', function() {
				var productType = $(this).val();
				updateCheckboxState(productType);
			});

			// Don't run initial check - let PHP handle initial state to avoid flicker
		});
		</script>
		<?php
	}

	public function save_withdrawal_meta( int $post_id ): void {
		// Skip autosaves
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Only for products
		if ( get_post_type( $post_id ) !== 'product' ) {
			return;
		}

		// Check nonce for display settings - only save if the form was actually submitted
		if ( isset( $_POST['withdrawal_display_nonce'] ) && wp_verify_nonce( $_POST['withdrawal_display_nonce'], 'withdrawal_display_settings' ) ) {
			// Save display settings based on checkbox state
			$show_on_product  = isset( $_POST['withdrawal_show_on_product'] ) ? 'yes' : 'no';
			$show_on_checkout = isset( $_POST['withdrawal_show_on_checkout'] ) ? 'yes' : 'no';

			update_post_meta( $post_id, '_withdrawal_show_on_product', $show_on_product );
			update_post_meta( $post_id, '_withdrawal_show_on_checkout', $show_on_checkout );

			// Save checkbox requirement setting
			// For digital downloads, always require checkbox regardless of setting
			$product    = wc_get_product( $post_id );
			$is_digital = $product && ( $product->is_downloadable() || $product->is_virtual() );

			if ( $is_digital ) {
				$require_checkbox = 'yes'; // Force yes for digital downloads
			} else {
				$require_checkbox = isset( $_POST['withdrawal_require_checkbox'] ) ? 'yes' : 'no';
			}

			update_post_meta( $post_id, '_withdrawal_require_checkbox', $require_checkbox );

			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {

				error_log( "ProductWithdrawalMeta: Display settings saved - product: $show_on_product, checkout: $show_on_checkout, checkbox: $require_checkbox for product $post_id" );

			}
		}

		// Premium product types are automatically excluded based on their type
		$product_type = get_post_meta( $post_id, '_product_type', true );

		if ( $this->is_premium_product_type( $product_type ) ) {
			// Auto-exclusion for premium types
			update_post_meta( $post_id, '_withdrawal_excluded', 'yes' );
			update_post_meta( $post_id, '_withdrawal_exclusion_type', $this->get_exclusion_type_for_premium_type( $product_type ) );

			// Set default display settings if they don't exist yet
			if ( get_post_meta( $post_id, '_withdrawal_show_on_product', true ) === '' ) {
				update_post_meta( $post_id, '_withdrawal_show_on_product', 'yes' );
			}
			if ( get_post_meta( $post_id, '_withdrawal_show_on_checkout', true ) === '' ) {
				update_post_meta( $post_id, '_withdrawal_show_on_checkout', 'yes' );
			}

			// Clean up old manual settings
			delete_post_meta( $post_id, '_withdrawal_custom_reason' );

			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {

				error_log( "ProductWithdrawalMeta: Auto-excluded premium product $post_id (type: $product_type)" );

			}
		} else {
			// Regular products are not excluded
			update_post_meta( $post_id, '_withdrawal_excluded', 'no' );
			delete_post_meta( $post_id, '_withdrawal_exclusion_type' );
			delete_post_meta( $post_id, '_withdrawal_custom_reason' );
			delete_post_meta( $post_id, '_withdrawal_show_on_product' );
			delete_post_meta( $post_id, '_withdrawal_show_on_checkout' );

			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {

				error_log( "ProductWithdrawalMeta: Regular product $post_id not excluded" );

			}
		}
	}

	public function add_withdrawal_column( array $columns ): array {
		$new_columns = array();

		foreach ( $columns as $key => $value ) {
			$new_columns[ $key ] = $value;

			// Add after price column
			if ( $key === 'price' ) {
				$new_columns['withdrawal_status'] = __( 'Widerrufsrecht', 'widerrufsrecht-button' );
			}
		}

		return $new_columns;
	}

	public function display_withdrawal_column( string $column, int $post_id ): void {
		if ( $column !== 'withdrawal_status' ) {
			return;
		}

		$excluded       = get_post_meta( $post_id, '_withdrawal_excluded', true );
		$exclusion_type = get_post_meta( $post_id, '_withdrawal_exclusion_type', true );

		if ( $excluded === 'yes' ) {
			$types     = $this->get_exclusion_types();
			$type_data = $types[ $exclusion_type ] ?? null;

			if ( $type_data ) {
				printf(
					'<span style="color: #dc3545; font-weight: bold;">❌ %s</span><br><small>%s</small>',
					esc_html__( 'Ausgeschlossen', 'widerrufsrecht-button' ),
					esc_html( $type_data['title'] )
				);
			} else {
				printf(
					'<span style="color: #dc3545; font-weight: bold;">❌ %s</span>',
					esc_html__( 'Ausgeschlossen', 'widerrufsrecht-button' )
				);
			}
		} else {
			printf(
				'<span style="color: #28a745; font-weight: bold;">✅ %s</span>',
				esc_html__( 'Widerruf möglich', 'widerrufsrecht-button' )
			);
		}
	}

	public function make_withdrawal_column_sortable( array $columns ): array {
		$columns['withdrawal_status'] = 'withdrawal_excluded';
		return $columns;
	}

	public function sort_by_withdrawal_status( \WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		$orderby = $query->get( 'orderby' );
		if ( $orderby === 'withdrawal_excluded' ) {
			$query->set( 'meta_key', '_withdrawal_excluded' );
			$query->set( 'orderby', 'meta_value' );
		}
	}

	public function add_bulk_actions( array $actions ): array {
		$actions['exclude_from_withdrawal'] = __( 'Vom Widerrufsrecht ausschließen', 'widerrufsrecht-button' );
		$actions['include_in_withdrawal']   = __( 'Widerrufsrecht aktivieren', 'widerrufsrecht-button' );
		return $actions;
	}

	public function handle_bulk_actions( string $redirect_to, string $doaction, array $post_ids ): string {
		if ( $doaction === 'exclude_from_withdrawal' ) {
			foreach ( $post_ids as $post_id ) {
				update_post_meta( $post_id, '_withdrawal_excluded', 'yes' );
				// Set default exclusion type if not set
				if ( ! get_post_meta( $post_id, '_withdrawal_exclusion_type', true ) ) {
					update_post_meta( $post_id, '_withdrawal_exclusion_type', 'custom' );
				}
			}

			$redirect_to = add_query_arg( 'bulk_excluded', count( $post_ids ), $redirect_to );
		}

		if ( $doaction === 'include_in_withdrawal' ) {
			foreach ( $post_ids as $post_id ) {
				update_post_meta( $post_id, '_withdrawal_excluded', 'no' );
				delete_post_meta( $post_id, '_withdrawal_exclusion_type' );
				delete_post_meta( $post_id, '_withdrawal_custom_reason' );
			}

			$redirect_to = add_query_arg( 'bulk_included', count( $post_ids ), $redirect_to );
		}

		return $redirect_to;
	}

	private function get_exclusion_types(): array {
		return array(
			'custom_products'      => array(
				'title'           => __( 'Maßanfertigungen', 'widerrufsrecht-button' ),
				'description'     => __( 'Waren, die nach Kundenspezifikation angefertigt oder eindeutig auf persönliche Bedürfnisse zugeschnitten sind, sind vom Widerruf ausgeschlossen.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. c RL 2011/83/EU',
			),
			'perishable_goods'     => array(
				'title'           => __( 'Verderbliche Waren', 'widerrufsrecht-button' ),
				'description'     => __( 'Produkte, die schnell verderben können oder deren Verfallsdatum schnell überschritten würde, können nicht widerrufen werden.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. d RL 2011/83/EU',
			),
			'hygiene_products'     => array(
				'title'           => __( 'Hygieneartikel', 'widerrufsrecht-button' ),
				'description'     => __( 'Versiegelte Waren, die aus Gründen des Gesundheitsschutzes oder der Hygiene nicht zur Rückgabe geeignet sind, wenn die Versiegelung entfernt wurde.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. e RL 2011/83/EU',
			),
			'audio_video_software' => array(
				'title'           => __( 'Audio-, Video- und Softwareprodukte', 'widerrufsrecht-button' ),
				'description'     => __( 'Versiegelte Audio- oder Videoaufzeichnungen sowie versiegelte Computersoftware, wenn die Versiegelung nach Lieferung entfernt wurde.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. i RL 2011/83/EU',
			),
			'digital_content'      => array(
				'title'           => __( 'Digitale Inhalte (Downloads/Streaming)', 'widerrufsrecht-button' ),
				'description'     => __( 'Digitale Inhalte, die nicht auf einem körperlichen Datenträger geliefert werden, wenn die Ausführung mit Zustimmung des Verbrauchers begonnen hat.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. m RL 2011/83/EU',
			),
			'services'             => array(
				'title'           => __( 'Dienstleistungen (vollständig erbracht)', 'widerrufsrecht-button' ),
				'description'     => __( 'Dienstleistungen, die vollständig erbracht wurden, wenn der Verbraucher vor Beginn ausdrücklich zugestimmt und bestätigt hat, dass sein Widerrufsrecht mit vollständiger Vertragserfüllung erlischt.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. a RL 2011/83/EU',
			),
			'press_products'       => array(
				'title'           => __( 'Presseprodukte', 'widerrufsrecht-button' ),
				'description'     => __( 'Zeitungen, Zeitschriften oder Illustrierte, mit Ausnahme von Abonnement-Verträgen.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. j RL 2011/83/EU',
			),
			'scheduled_services'   => array(
				'title'           => __( 'Termingebundene Leistungen', 'widerrufsrecht-button' ),
				'description'     => __( 'Dienstleistungen in den Bereichen Beherbergung, Beförderung von Waren, Autovermietung, Lieferung von Speisen und Getränken sowie Freizeitbetätigungen, wenn der Vertrag einen spezifischen Termin oder Zeitraum vorsieht.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. l RL 2011/83/EU',
			),
			'mixed_goods'          => array(
				'title'           => __( 'Untrennbar vermischte Waren', 'widerrufsrecht-button' ),
				'description'     => __( 'Waren, die nach der Lieferung aufgrund ihrer Beschaffenheit untrennbar mit anderen Gütern vermischt wurden.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. f RL 2011/83/EU',
			),
			'public_auctions'      => array(
				'title'           => __( 'Öffentliche Versteigerungen', 'widerrufsrecht-button' ),
				'description'     => __( 'Verträge, die im Rahmen öffentlicher Versteigerungen geschlossen werden.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. k RL 2011/83/EU',
			),
			'urgent_repairs'       => array(
				'title'           => __( 'Dringende Reparaturen/Wartungen', 'widerrufsrecht-button' ),
				'description'     => __( 'Verträge über dringende Reparatur- oder Instandhaltungsarbeiten, wenn der Verbraucher den Unternehmer ausdrücklich angefordert hat.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. h RL 2011/83/EU',
			),
		);
	}

	/**
	 * Get shortcode for premium product type
	 */
	private function get_shortcode_for_premium_type( string $product_type ): string {
		$shortcode_mapping = array(
			'widerruf_massanfertigungen'    => 'widerruf_massanfertigungen',
			'widerruf_verderbliche_waren'   => 'widerruf_verderbliche_waren',
			'widerruf_hygieneartikel'       => 'widerruf_hygieneartikel',
			'widerruf_versiegelte_medien'   => 'widerruf_versiegelte_medien',
			'widerruf_digitale_inhalte'     => 'widerruf_digitale_inhalte',
			'widerruf_dienstleistungen'     => 'widerruf_dienstleistungen',
			'widerruf_presseprodukte'       => 'widerruf_presseprodukte',
			'widerruf_termingebunden'       => 'widerruf_termingebunden',
			'widerruf_untrennbar_vermischt' => 'widerruf_vermischte_waren',
			'widerruf_versteigerungen'      => 'widerruf_versteigerungen',
			'widerruf_notdienste'           => 'widerruf_notdienste',
		);

		return $shortcode_mapping[ $product_type ] ?? '';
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
				'label'       => 'Maßanfertigungen',
				'description' => 'Nach Kundenspezifikation gefertigte oder eindeutig personalisierte Waren',
				'eu_article'  => 'Art. 16 Abs. 1 lit. c EU-Verbraucherrechte-RL',
			],
			'widerruf_verderbliche_waren'   => [
				'label'       => 'Verderbliche Waren',
				'description' => 'Waren, die schnell verderben können oder deren Verfallsdatum schnell überschritten würde',
				'eu_article'  => 'Art. 16 Abs. 1 lit. a EU-Verbraucherrechte-RL',
			],
			'widerruf_hygieneartikel'       => [
				'label'       => 'Hygieneartikel',
				'description' => 'Waren, die aus Gründen des Gesundheitsschutzes oder der Hygiene nicht zur Rückgabe geeignet sind',
				'eu_article'  => 'Art. 16 Abs. 1 lit. a EU-Verbraucherrechte-RL',
			],
			'widerruf_versiegelte_medien'   => [
				'label'       => 'Audio/Video/Software (versiegelt)',
				'description' => 'Versiegelte Ton- oder Videoaufnahmen oder Computersoftware, wenn sie nach Lieferung entsiegelt wurden',
				'eu_article'  => 'Art. 16 Abs. 1 lit. f EU-Verbraucherrechte-RL',
			],
			'widerruf_digitale_inhalte'     => [
				'label'       => 'Digitale Inhalte (Downloads/Streaming)',
				'description' => 'Digitale Inhalte, die nicht auf einem körperlichen Datenträger geliefert werden, wenn die Leistung begonnen hat',
				'eu_article'  => 'Art. 16 Abs. 1 lit. m EU-Verbraucherrechte-RL',
			],
			'widerruf_dienstleistungen'     => [
				'label'       => 'Dienstleistungen (vollständig erbracht)',
				'description' => 'Dienstleistungsverträge, wenn die Dienstleistung vollständig erbracht wurde und die Ausführung mit ausdrücklicher Zustimmung begonnen hat',
				'eu_article'  => 'Art. 16 Abs. 1 lit. a EU-Verbraucherrechte-RL',
			],
			'widerruf_presseprodukte'       => [
				'label'       => 'Presseprodukte',
				'description' => 'Zeitungen, Zeitschriften oder Illustrierte, außer bei Abonnement-Verträgen',
				'eu_article'  => 'Art. 16 Abs. 1 lit. j EU-Verbraucherrechte-RL',
			],
			'widerruf_termingebunden'       => [
				'label'       => 'Termingebundene Leistungen',
				'description' => 'Waren oder Dienstleistungen für spezifische Termine oder Zeiträume (Freizeit, Beförderung, Beherbergung)',
				'eu_article'  => 'Art. 16 Abs. 1 lit. h EU-Verbraucherrechte-RL',
			],
			'widerruf_untrennbar_vermischt' => [
				'label'       => 'Untrennbar vermischte Waren',
				'description' => 'Waren, die nach der Lieferung untrennbar mit anderen Gütern vermischt wurden',
				'eu_article'  => 'Art. 16 Abs. 1 lit. d EU-Verbraucherrechte-RL',
			],
			'widerruf_versteigerungen'      => [
				'label'       => 'Öffentliche Versteigerungen',
				'description' => 'Verträge, die im Rahmen einer öffentlichen Versteigerung geschlossen wurden',
				'eu_article'  => 'Art. 16 Abs. 1 lit. k EU-Verbraucherrechte-RL',
			],
			'widerruf_notdienste'           => [
				'label'       => 'Dringende Reparaturen/Wartungen',
				'description' => 'Dringende Reparatur- und Instandhaltungsarbeiten, die der Verbraucher ausdrücklich verlangt hat',
				'eu_article'  => 'Art. 16 Abs. 1 lit. i EU-Verbraucherrechte-RL',
			],
		];

		return $premium_types[ $product_type ] ?? null;
	}

	/**
	 * Get exclusion type for premium product type
	 */
	private function get_exclusion_type_for_premium_type( string $premium_type ): string {
		$mapping = [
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

		return $mapping[ $premium_type ] ?? 'custom';
	}

	/**
	 * Add JavaScript to control meta box visibility based on product type
	 */
	public function add_meta_box_visibility_script(): void {
		global $post;

		if ( ! $post || $post->post_type !== 'product' ) {
			return;
		}
		?>
		<script type="text/javascript">
		jQuery(document).ready(function($) {
			// Premium product types that should show the withdrawal meta box
			var premiumTypes = [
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
				'widerruf_notdienste'
			];

			function toggleWithdrawalMetaBox() {
				var productType = $('#product-type').val();
				var $metaBox = $('#withdrawal-exclusion-meta');
				
				if (premiumTypes.indexOf(productType) !== -1) {
					// Show meta box for premium types
					$metaBox.show();
				} else {
					// Hide meta box for regular types
					$metaBox.hide();
					// Clear withdrawal exclusion checkbox when hiding
					$('#withdrawal_excluded').prop('checked', false);
					$('#exclusion-type-section').hide();
				}
			}

			// Initial check on page load
			toggleWithdrawalMetaBox();

			// Monitor product type changes
			$('#product-type').on('change', function() {
				toggleWithdrawalMetaBox();
				console.log('Product type changed to: ' + $(this).val());
			});

			// Also monitor for changes triggered by the premium product type preservation script
			$(document).on('DOMNodeInserted', function(e) {
				if ($(e.target).is('#product-type') || $(e.target).find('#product-type').length) {
					setTimeout(toggleWithdrawalMetaBox, 100);
				}
			});
		});
		</script>
		<?php
	}
}