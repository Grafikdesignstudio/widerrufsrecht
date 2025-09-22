<?php
/**
 * Checkout Withdrawal Exclusion Notice
 *
 * @package DKT\Widerrufsrecht\Frontend
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Frontend;

class CheckoutWithdrawalNotice {

	public function init(): void {
		// Simple and reliable approach: use wp_footer only on checkout
		add_action( 'wp_footer', array( $this, 'add_simple_checkout_notice' ) );

		// No validation needed - only showing informational notice
	}

	public function display_withdrawal_exclusion_notice(): void {
		if ( ! WC()->cart ) {
			return;
		}

		$excluded_items = $this->get_excluded_cart_items();

		if ( empty( $excluded_items ) ) {
			return;
		}

		?>
		<div id="withdrawal-exclusion-notice" class="withdrawal-exclusion-notice">
			<?php $this->render_exclusion_notices( $excluded_items ); ?>
		</div>

		<style>
		.withdrawal-exclusion-notice {
			background: #ffffff;
			border: 1px solid #e5e7eb;
			border-radius: 6px;
			padding: 24px;
			margin: 24px 0;
			font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
			box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
		}

		.withdrawal-exclusion-notice h4 {
			color: #111827;
			margin: 0 0 16px 0;
			font-size: 1.1em;
			font-weight: 600;
			display: flex;
			align-items: center;
			gap: 8px;
			letter-spacing: -0.025em;
		}

		.withdrawal-exclusion-item {
			background: #f9fafb;
			padding: 16px;
			margin: 12px 0;
			border-radius: 4px;
		}

		.exclusion-product-name {
			font-weight: 600;
			color: #111827;
			margin-bottom: 8px;
			font-size: 0.95em;
		}

		.exclusion-reason {
			color: #6b7280;
			font-size: 0.9em;
			line-height: 1.5;
			margin-bottom: 8px;
		}

		.exclusion-legal-reference {
			color: #6b7280;
			font-size: 0.85em;
			font-style: italic;
		}

		.exclusion-info-block,
		.legal-disclaimer {
			background: #ffffff;
			border: 1px solid #e5e7eb;
			border-radius: 4px;
			padding: 14px;
			margin-top: 16px;
			font-size: 0.875em;
			color: #6b7280;
			line-height: 1.5;
		}

		.legal-disclaimer strong {
			color: #374151;
			font-weight: 600;
		}
		</style>
		<?php
	}

	/**
	 * Inject notice into Block Checkout using render_block filter
	 */
	public function inject_notice_in_block_checkout( $block_content, $block ): string {
		if ( ! WC()->cart ) {
			return $block_content;
		}

		$excluded_items = $this->get_excluded_cart_items();

		if ( empty( $excluded_items ) ) {
			return $block_content;
		}

		// Generate the notice HTML
		$notice_html   = $this->get_withdrawal_notice_html( $excluded_items );
		$checkbox_html = $this->get_withdrawal_checkbox_html( $excluded_items );

		// Inject before the place order section
		$injection_point = '<div class="wc-block-checkout__actions">';
		if ( strpos( $block_content, $injection_point ) !== false ) {
			$block_content = str_replace(
				$injection_point,
				$notice_html . $checkbox_html . $injection_point,
				$block_content
			);
		}

		return $block_content;
	}

	/**
	 * Simple checkout notice that works reliably
	 */
	public function add_simple_checkout_notice(): void {
		if ( ! is_checkout() || ! WC()->cart ) {
			return;
		}

		$excluded_items = $this->get_excluded_cart_items();

		if ( empty( $excluded_items ) ) {
			return;
		}

		// Output the notices directly to prevent duplicates
		static $notices_added = false;
		if ( $notices_added ) {
			return;
		}
		$notices_added = true;

		$notice_html = $this->get_withdrawal_notice_html( $excluded_items );

		?>
		<script type="text/javascript">
		jQuery(document).ready(function($) {
			// Single injection - no duplicates
			if ($('#withdrawal-exclusion-notice-universal').length > 0) {
				return; // Already exists, exit
			}
			
			var noticeHtml = <?php echo json_encode( $notice_html ); ?>;
			
			// Try to inject before add note section for Block checkout
			if ($('.wc-block-checkout__add-note').length > 0) {
				$('.wc-block-checkout__add-note').before(noticeHtml);
				console.log('Withdrawal notice added to Block checkout');
			}
			// Fallback for classic checkout
			else if ($('#place_order').length > 0) {
				$('#place_order').before(noticeHtml);
				console.log('Withdrawal notice added to Classic checkout');
			}
		});
		</script>
		<?php
	}

	/**
	 * Get withdrawal notice HTML for universal injection (combined with checkbox)
	 */
	private function get_withdrawal_notice_html( array $excluded_items ): string {
		// Check if checkbox is needed
		$requires_checkbox = false;
		$checkbox_items    = [];

		foreach ( $excluded_items as $item ) {
			$product_id       = $item['product']->get_id();
			$require_checkbox = get_post_meta( $product_id, '_withdrawal_require_checkbox', true );

			// Default to 'yes' if not set (backward compatibility)
			if ( $require_checkbox === '' ) {
				$require_checkbox = 'yes';
			}

			// Always require checkbox for digital downloads
			$product    = $item['product'];
			$is_digital = $product->is_downloadable() || $product->is_virtual();

			if ( $is_digital || $require_checkbox === 'yes' ) {
				$requires_checkbox = true;
				$checkbox_items[]  = $item;
			}
		}

		ob_start();
		?>
		<div id="withdrawal-exclusion-notice-universal" class="withdrawal-exclusion-notice" style="background: #ffebee; border: 1px solid #dc3545; border-radius: 4px; padding: 12px; margin: 16px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; font-size: 13px;">
			<div style="display: flex; align-items: flex-start; gap: 8px; margin-bottom: 8px;">
				<span style="color: #dc3545; font-size: 16px;">⚠️</span>
				<div style="flex: 1;">
					<div style="font-weight: 600; color: #dc3545; margin-bottom: 4px;">
						<?php esc_html_e( 'Kein Widerrufsrecht für folgende Artikel:', 'widerrufsrecht-button' ); ?>
					</div>
					<div style="color: #495057; line-height: 1.3;">
						<?php
						$product_list = [];
						foreach ( $excluded_items as $item ) {
							$name = $item['product']->get_name();
							if ( $item['quantity'] > 1 ) {
								$name .= ' (' . $item['quantity'] . 'x)';
							}
							$product_list[] = $name . ' (' . $item['exclusion_info']['title'] . ')';
						}
						echo esc_html( implode( ', ', $product_list ) );
						?>
					</div>
				</div>
			</div>
			
			<?php if ( $requires_checkbox && ! empty( $checkbox_items ) ) : ?>
				<div style="background: #fff; border: 1px solid #dc3545; border-radius: 3px; padding: 10px; margin-top: 8px;">
					<label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer;">
						<input type="checkbox" 
								id="accept_withdrawal_exclusion_universal" 
								name="accept_withdrawal_exclusion" 
								value="1" 
								required 
								style="margin-top: 2px; accent-color: #dc3545;">
						<span style="color: #2c3e50; font-size: 12px; line-height: 1.4;">
							<strong><?php esc_html_e( 'Ich bestätige, dass ich über das fehlende Widerrufsrecht informiert wurde.', 'widerrufsrecht-button' ); ?></strong>
						</span>
					</label>
				</div>
			<?php endif; ?>
			
			<div style="font-size: 11px; color: #6c757d; margin-top: 6px; font-style: italic;">
				<?php esc_html_e( 'Rechtsgrundlage: EU-Verbraucherrechte-RL 2011/83/EU', 'widerrufsrecht-button' ); ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Get withdrawal checkbox HTML for universal injection
	 */
	private function get_withdrawal_checkbox_html( array $excluded_items ): string {
		// Check if we need the checkbox (only for category exclusions or meta exclusions)
		$category_exclusions = $this->get_category_excluded_items( $excluded_items );
		if ( empty( $category_exclusions ) ) {
			$category_exclusions = $excluded_items; // Use all excluded items
		}

		if ( empty( $category_exclusions ) ) {
			return '';
		}

		// Check if any product requires a checkbox
		$requires_checkbox = false;
		foreach ( $category_exclusions as $item ) {
			$product_id       = $item['product']->get_id();
			$require_checkbox = get_post_meta( $product_id, '_withdrawal_require_checkbox', true );

			// Default to 'yes' if not set (backward compatibility)
			if ( $require_checkbox === '' ) {
				$require_checkbox = 'yes';
			}

			// Always require checkbox for digital downloads
			$product    = $item['product'];
			$is_digital = $product->is_downloadable() || $product->is_virtual();

			if ( $is_digital || $require_checkbox === 'yes' ) {
				$requires_checkbox = true;
				break;
			}
		}

		// If no product requires a checkbox, don't show it
		if ( ! $requires_checkbox ) {
			return '';
		}

		ob_start();
		?>
		<div id="withdrawal-acceptance-checkbox-universal" class="withdrawal-acceptance-checkbox" style="background: #fff; border: 2px solid #dc3545; border-radius: 8px; padding: 20px; margin: 20px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; box-shadow: 0 2px 4px rgba(220, 53, 69, 0.1);">
			<div class="checkbox-wrapper">
				<label for="accept_withdrawal_exclusion_universal" class="checkbox-label" style="display: flex; align-items: flex-start; gap: 12px; cursor: pointer; margin-bottom: 15px;">
					<input type="checkbox" id="accept_withdrawal_exclusion_universal" name="accept_withdrawal_exclusion" value="1" required style="width: 20px; height: 20px; margin: 0; flex-shrink: 0; accent-color: #dc3545;" />
					<span class="checkbox-text" style="flex: 1; color: #2c3e50; font-size: 14px; line-height: 1.5;">
						<strong style="color: #dc3545;"><?php esc_html_e( 'Ich bestätige hiermit, dass ich über das fehlende Widerrufsrecht für die folgenden Artikel informiert wurde und diese Bedingung akzeptiere:', 'widerrufsrecht-button' ); ?></strong>
					</span>
				</label>
				
				<ul class="excluded-products-list" style="background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px; padding: 12px 16px; margin: 15px 0; list-style: none;">
					<?php foreach ( $category_exclusions as $item ) : ?>
						<li style="color: #495057; font-size: 13px; margin: 8px 0; padding: 4px 0; border-bottom: 1px solid #e9ecef;">
							<strong><?php echo esc_html( $item['product']->get_name() ); ?></strong>
							<?php if ( $item['quantity'] > 1 ) : ?>
								<span class="quantity" style="color: #6c757d; font-weight: normal;">(<?php echo esc_html( $item['quantity'] ); ?>x)</span>
							<?php endif; ?>
							- <em><?php echo esc_html( $item['exclusion_info']['title'] ); ?></em>
						</li>
					<?php endforeach; ?>
				</ul>
				
				<p class="legal-disclaimer" style="font-size: 12px; color: #6c757d; margin: 10px 0 0 0; font-style: italic;">
					<?php esc_html_e( 'Diese Bestätigung ist gemäß EU-Verbraucherrechte-Richtlinie 2011/83/EU erforderlich.', 'widerrufsrecht-button' ); ?>
				</p>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	private function get_excluded_cart_items(): array {
		$excluded_items = array();

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$product = $cart_item['data'];

			// Check if display is enabled for checkout
			$show_on_checkout = get_post_meta( $product->get_id(), '_withdrawal_show_on_checkout', true );
			// Default to yes if not set
			if ( $show_on_checkout === '' ) {
				$show_on_checkout = 'yes';
			}

			// Skip if display is disabled for this product in checkout
			if ( $show_on_checkout !== 'yes' ) {
				continue;
			}

			$exclusion_info = $this->get_product_exclusion_info( $product );

			if ( $exclusion_info ) {
				$excluded_items[] = array(
					'product'        => $product,
					'quantity'       => $cart_item['quantity'],
					'exclusion_info' => $exclusion_info,
				);
			}
		}

		return $excluded_items;
	}

	private function get_product_exclusion_info( $product ): ?array {
		$product_id   = $product->get_id();
		$product_type = $product->get_type();

		// NEW SIMPLIFIED LOGIC: PRIORITY 1 - Check if it's a premium product type (AUTOMATIC)
		if ( $this->is_premium_product_type( $product_type ) ) {
			$premium_data = $this->get_premium_type_data( $product_type );
			if ( $premium_data ) {
				return array(
					'title'           => $premium_data['title'],
					'description'     => $premium_data['description'],
					'legal_reference' => $premium_data['eu_article'],
					'type'            => 'premium_auto',
				);
			}
		}

		// PRIORITY 2: Check product meta for withdrawal exclusion checkbox setting (legacy)
		$excluded = get_post_meta( $product_id, '_withdrawal_excluded', true );
		if ( $excluded === 'yes' ) {
			$exclusion_type = get_post_meta( $product_id, '_withdrawal_exclusion_type', true ) ?: 'custom';
			return $this->get_exclusion_data( $exclusion_type );
		}

		// PRIORITY 3: Check if product is in withdrawal exceptions category
		$category_id = get_option( 'widerrufsrecht_exceptions_category_id' );
		if ( $category_id && has_term( $category_id, 'product_cat', $product_id ) ) {
			// Get the specific exclusion type from product meta or category
			$exclusion_type = get_post_meta( $product_id, '_withdrawal_exclusion_type', true );
			if ( ! $exclusion_type ) {
				$exclusion_type = 'custom'; // Default fallback
			}

			return $this->get_exclusion_data( $exclusion_type );
		}

		// PRIORITY 4: Check by product type and characteristics (old detection)
		return $this->detect_exclusion_by_product_type( $product );
	}

	private function detect_exclusion_by_product_type( $product ): ?array {
		$product_type = $product->get_type();

		// Digital products
		if ( $product->is_downloadable() || $product->is_virtual() ) {
			return $this->get_exclusion_data( 'digital_content' );
		}

		// Check product categories for automatic detection
		$categories = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );

		foreach ( $categories as $category_slug ) {
			switch ( $category_slug ) {
				case 'software':
				case 'downloads':
				case 'digital':
					return $this->get_exclusion_data( 'audio_video_software' );

				case 'books':
				case 'ebooks':
					return $this->get_exclusion_data( 'digital_content' );

				case 'food':
				case 'fresh':
				case 'perishable':
					return $this->get_exclusion_data( 'perishable_goods' );

				case 'hygiene':
				case 'personal-care':
				case 'cosmetics':
					return $this->get_exclusion_data( 'hygiene_products' );

				case 'custom':
				case 'personalized':
				case 'made-to-order':
					return $this->get_exclusion_data( 'custom_products' );

				case 'services':
				case 'booking':
				case 'appointments':
					return $this->get_exclusion_data( 'services' );

				case 'newspapers':
				case 'magazines':
				case 'press':
					return $this->get_exclusion_data( 'press_products' );
			}
		}

		return null;
	}

	private function get_exclusion_data( string $type ): array {
		$exclusions = array(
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
			'scheduled_services'   => array(
				'title'           => __( 'Termingebundene Leistungen', 'widerrufsrecht-button' ),
				'description'     => __( 'Dienstleistungen in den Bereichen Beherbergung, Beförderung von Waren, Autovermietung, Lieferung von Speisen und Getränken sowie Freizeitbetätigungen, wenn der Vertrag einen spezifischen Termin oder Zeitraum vorsieht.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. l RL 2011/83/EU',
				'icon'            => '📅',
			),
			'mixed_goods'          => array(
				'title'           => __( 'Untrennbar vermischte Waren', 'widerrufsrecht-button' ),
				'description'     => __( 'Waren, die nach der Lieferung aufgrund ihrer Beschaffenheit untrennbar mit anderen Gütern vermischt wurden.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. f RL 2011/83/EU',
				'icon'            => '📦',
			),
			'public_auctions'      => array(
				'title'           => __( 'Öffentliche Versteigerungen', 'widerrufsrecht-button' ),
				'description'     => __( 'Verträge, die im Rahmen öffentlicher Versteigerungen geschlossen werden.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. k RL 2011/83/EU',
				'icon'            => '🔨',
			),
			'urgent_repairs'       => array(
				'title'           => __( 'Dringende Reparaturen/Wartungen', 'widerrufsrecht-button' ),
				'description'     => __( 'Verträge über dringende Reparatur- oder Instandhaltungsarbeiten, wenn der Verbraucher den Unternehmer ausdrücklich angefordert hat.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 lit. h RL 2011/83/EU',
				'icon'            => '🔧',
			),
			'custom'               => array(
				'title'           => __( 'Gesetzliche Ausnahme', 'widerrufsrecht-button' ),
				'description'     => __( 'Dieses Produkt ist aufgrund gesetzlicher Bestimmungen vom Widerrufsrecht ausgeschlossen.', 'widerrufsrecht-button' ),
				'legal_reference' => 'Art. 16 RL 2011/83/EU',
				'icon'            => '⚠️',
			),
		);

		return $exclusions[ $type ] ?? $exclusions['custom'];
	}

	private function render_exclusion_notices( array $excluded_items ): void {
		?>
		<h4>
			⚠️ <?php esc_html_e( 'Wichtiger Hinweis zum Widerrufsrecht', 'widerrufsrecht-button' ); ?>
		</h4>

		<?php foreach ( $excluded_items as $item ) : ?>
			<div class="withdrawal-exclusion-item">
				<div class="exclusion-product-name">
					<?php echo esc_html( $item['exclusion_info']['icon'] ); ?>
					<?php echo esc_html( $item['product']->get_name() ); ?>
					<?php if ( $item['quantity'] > 1 ) : ?>
						<span class="quantity">(<?php echo esc_html( $item['quantity'] ); ?>x)</span>
					<?php endif; ?>
				</div>
				<div class="exclusion-reason">
					<strong><?php echo esc_html( $item['exclusion_info']['title'] ); ?>:</strong>
					<?php echo esc_html( $item['exclusion_info']['description'] ); ?>
					<span class="exclusion-legal-reference">(<?php echo esc_html( $item['exclusion_info']['legal_reference'] ); ?>)</span>
				</div>
			</div>
		<?php endforeach; ?>

		<div class="exclusion-info-block">
			<div style="margin-bottom: 8px;">
				<strong><?php esc_html_e( 'Rechtsgrundlage:', 'widerrufsrecht-button' ); ?></strong>
				<?php esc_html_e( 'EU-Verbraucherrechte-Richtlinie 2011/83/EU (idF 2023/2673)', 'widerrufsrecht-button' ); ?>
			</div>
			<div>
				<strong><?php esc_html_e( 'Hinweis:', 'widerrufsrecht-button' ); ?></strong>
				<?php esc_html_e( 'Mit dem Kauf bestätigen Sie, dass Sie über das fehlende Widerrufsrecht für die oben genannten Artikel informiert wurden.', 'widerrufsrecht-button' ); ?>
			</div>
		</div>
		<?php
	}

	public function add_cart_update_script(): void {
		if ( ! is_checkout() ) {
			return;
		}

		?>
		<script type="text/javascript">
		jQuery(document).ready(function($) {
			// Update withdrawal notice and checkbox when cart changes
			$(document.body).on('updated_checkout', function() {
				updateWithdrawalElements();
			});

			function updateWithdrawalElements() {
				$.ajax({
					url: '<?php echo admin_url( 'admin-ajax.php' ); ?>',
					type: 'POST',
					data: {
						action: 'get_withdrawal_notice'
					},
					success: function(response) {
						if (response.success) {
							// Update notice
							if (response.data.notice) {
								if ($('#withdrawal-exclusion-notice').length) {
									$('#withdrawal-exclusion-notice').html(response.data.notice);
								} else {
									$('.woocommerce-checkout-review-order-table').after('<div id="withdrawal-exclusion-notice" class="withdrawal-exclusion-notice">' + response.data.notice + '</div>');
								}
							} else {
								$('#withdrawal-exclusion-notice').remove();
							}
							
							// Update checkbox
							if (response.data.checkbox) {
								if ($('#withdrawal-acceptance-checkbox').length) {
									$('#withdrawal-acceptance-checkbox').replaceWith(response.data.checkbox);
								} else {
									$('#place_order').before(response.data.checkbox);
								}
							} else {
								$('#withdrawal-acceptance-checkbox').remove();
							}
						}
					}
				});
			}
		});
		</script>
		<?php
	}

	public function ajax_get_withdrawal_notice(): void {
		if ( ! WC()->cart ) {
			wp_send_json_error( 'Cart not available' );
			return;
		}

		$excluded_items = $this->get_excluded_cart_items();

		if ( empty( $excluded_items ) ) {
			wp_send_json_success(
				array(
					'notice'   => '',
					'checkbox' => '',
				)
			);
			return;
		}

		// Generate notice HTML
		ob_start();
		$this->render_exclusion_notices( $excluded_items );
		$notice_html = ob_get_clean();

		// Generate checkbox HTML
		$category_exclusions = $this->get_category_excluded_items( $excluded_items );
		$checkbox_html       = '';

		// If no category exclusions, use any excluded items
		if ( empty( $category_exclusions ) ) {
			$category_exclusions = $excluded_items;
		}

		if ( ! empty( $category_exclusions ) ) {
			ob_start();
			$this->render_withdrawal_acceptance_checkbox( $category_exclusions );
			$checkbox_html = ob_get_clean();
		}

		wp_send_json_success(
			array(
				'notice'   => $notice_html,
				'checkbox' => $checkbox_html,
			)
		);
	}

	public function add_withdrawal_acceptance_checkbox(): void {
		// Debug: Log when this method is called
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'Withdrawal checkbox method called' );
		}

		if ( ! WC()->cart ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'No WC cart available' );
			}
			return;
		}

		$excluded_items = $this->get_excluded_cart_items();
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'Excluded items found: ' . count( $excluded_items ) );
		}

		if ( empty( $excluded_items ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'No excluded items in cart' );
			}
			return;
		}

		// Check if we're dealing with products in the exclusion category OR meta exclusions
		$category_exclusions = $this->get_category_excluded_items( $excluded_items );
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'Category exclusions found: ' . count( $category_exclusions ) );
		}

		// If no category exclusions, check for any meta-excluded items
		if ( empty( $category_exclusions ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'No category exclusions found, checking meta exclusions' );
			}
			// For now, show checkbox for any excluded items
			$category_exclusions = $excluded_items;
		}

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {

			error_log( 'Rendering withdrawal acceptance checkbox' );

		}
		$this->render_withdrawal_acceptance_checkbox( $category_exclusions );
	}

	public function debug_checkout_hook(): void {
		echo '<div style="background: red; color: white; padding: 10px; margin: 10px 0;">DEBUG: Checkout Hook funktioniert!</div>';
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'DEBUG: Checkout hook called' );
		}
	}

	public function validate_withdrawal_acceptance(): void {
		if ( ! WC()->cart ) {
			return;
		}

		$excluded_items = $this->get_excluded_cart_items();

		if ( empty( $excluded_items ) ) {
			return;
		}

		// Check if we have category exclusions that require checkbox
		$category_exclusions = $this->get_category_excluded_items( $excluded_items );

		// If no category exclusions, use any excluded items
		if ( empty( $category_exclusions ) ) {
			$category_exclusions = $excluded_items;
		}

		if ( empty( $category_exclusions ) ) {
			return;
		}

		// Check if any product actually requires a checkbox
		$requires_checkbox = false;
		foreach ( $category_exclusions as $item ) {
			$product_id       = $item['product']->get_id();
			$require_checkbox = get_post_meta( $product_id, '_withdrawal_require_checkbox', true );

			// Default to 'yes' if not set (backward compatibility)
			if ( $require_checkbox === '' ) {
				$require_checkbox = 'yes';
			}

			// Always require checkbox for digital downloads
			$product    = $item['product'];
			$is_digital = $product->is_downloadable() || $product->is_virtual();

			if ( $is_digital || $require_checkbox === 'yes' ) {
				$requires_checkbox = true;
				break;
			}
		}

		// If no product requires a checkbox, skip validation
		if ( ! $requires_checkbox ) {
			return;
		}

		// Check if checkbox was checked (both old and new field names)
		$accepted = ( isset( $_POST['accept_withdrawal_exclusion'] ) && $_POST['accept_withdrawal_exclusion'] == '1' ) ||
					( isset( $_POST['accept_withdrawal_exclusion_universal'] ) && $_POST['accept_withdrawal_exclusion_universal'] == '1' );

		if ( ! $accepted ) {
			$product_names = array();
			foreach ( $category_exclusions as $item ) {
				$product_names[] = $item['product']->get_name();
			}

			$error_message = sprintf(
				__( 'Sie müssen bestätigen, dass Sie über das fehlende Widerrufsrecht für folgende Artikel informiert wurden: %s', 'widerrufsrecht-button' ),
				implode( ', ', $product_names )
			);

			wc_add_notice( $error_message, 'error' );
		}
	}

	private function get_category_excluded_items( array $excluded_items ): array {
		$category_exclusions    = array();
		$exceptions_category_id = get_option( 'widerrufsrecht_exceptions_category_id' );

		if ( ! $exceptions_category_id ) {
			return $category_exclusions;
		}

		foreach ( $excluded_items as $item ) {
			$product_id = $item['product']->get_id();

			// Check if product is in the withdrawal exceptions category
			if ( has_term( $exceptions_category_id, 'product_cat', $product_id ) ) {
				$category_exclusions[] = $item;
			}
		}

		return $category_exclusions;
	}

	private function render_withdrawal_acceptance_checkbox( array $category_exclusions ): void {
		?>
		<div id="withdrawal-acceptance-checkbox" class="withdrawal-acceptance-checkbox">
			<div class="checkbox-wrapper">
				<label for="accept_withdrawal_exclusion" class="checkbox-label">
					<input type="checkbox" id="accept_withdrawal_exclusion" name="accept_withdrawal_exclusion" value="1" required />
					<span class="checkmark"></span>
					<span class="checkbox-text">
						<strong><?php esc_html_e( 'Ich bestätige hiermit, dass ich über das fehlende Widerrufsrecht für die folgenden Artikel informiert wurde und diese Bedingung akzeptiere:', 'widerrufsrecht-button' ); ?></strong>
					</span>
				</label>
				
				<ul class="excluded-products-list">
					<?php foreach ( $category_exclusions as $item ) : ?>
						<li>
							<strong><?php echo esc_html( $item['product']->get_name() ); ?></strong>
							<?php if ( $item['quantity'] > 1 ) : ?>
								<span class="quantity">(<?php echo esc_html( $item['quantity'] ); ?>x)</span>
							<?php endif; ?>
							- <em><?php echo esc_html( $item['exclusion_info']['title'] ); ?></em>
						</li>
					<?php endforeach; ?>
				</ul>
				
				<p class="legal-disclaimer">
					<?php esc_html_e( 'Diese Bestätigung ist gemäß EU-Verbraucherrechte-Richtlinie 2011/83/EU erforderlich.', 'widerrufsrecht-button' ); ?>
				</p>
			</div>
		</div>

		<style>
		.withdrawal-acceptance-checkbox {
			background: #fff;
			border: 2px solid #dc3545;
			border-radius: 8px;
			padding: 20px;
			margin: 20px 0;
			font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
			box-shadow: 0 2px 4px rgba(220, 53, 69, 0.1);
		}

		.withdrawal-acceptance-checkbox .checkbox-wrapper {
			position: relative;
		}

		.withdrawal-acceptance-checkbox .checkbox-label {
			display: flex;
			align-items: flex-start;
			gap: 12px;
			cursor: pointer;
			margin-bottom: 15px;
		}

		.withdrawal-acceptance-checkbox input[type="checkbox"] {
			width: 20px;
			height: 20px;
			margin: 0;
			flex-shrink: 0;
			accent-color: #dc3545;
		}

		.withdrawal-acceptance-checkbox .checkbox-text {
			flex: 1;
			color: #2c3e50;
			font-size: 14px;
			line-height: 1.5;
		}

		.withdrawal-acceptance-checkbox .checkbox-text strong {
			color: #dc3545;
		}

		.withdrawal-acceptance-checkbox .excluded-products-list {
			background: #f8f9fa;
			border: 1px solid #dee2e6;
			border-radius: 4px;
			padding: 12px 16px;
			margin: 15px 0;
			list-style: none;
		}

		.withdrawal-acceptance-checkbox .excluded-products-list li {
			color: #495057;
			font-size: 13px;
			margin: 8px 0;
			padding: 4px 0;
			border-bottom: 1px solid #e9ecef;
		}

		.withdrawal-acceptance-checkbox .excluded-products-list li:last-child {
			border-bottom: none;
			margin-bottom: 0;
		}

		.withdrawal-acceptance-checkbox .excluded-products-list .quantity {
			color: #6c757d;
			font-weight: normal;
		}

		.withdrawal-acceptance-checkbox .legal-disclaimer {
			font-size: 12px;
			color: #6c757d;
			margin: 10px 0 0 0;
			font-style: italic;
		}

		/* Error styling when not checked */
		.withdrawal-acceptance-checkbox.error {
			border-color: #e74c3c;
			box-shadow: 0 0 0 2px rgba(231, 76, 60, 0.2);
		}

		.withdrawal-acceptance-checkbox .error-message {
			color: #e74c3c;
			font-size: 13px;
			font-weight: 600;
			margin-top: 10px;
			padding: 8px;
			background: #fdf2f2;
			border-radius: 4px;
			border: 1px solid #fca5a5;
		}

		@media (max-width: 768px) {
			.withdrawal-acceptance-checkbox {
				padding: 15px;
				margin: 15px 0;
			}
			
			.withdrawal-acceptance-checkbox .checkbox-label {
				gap: 10px;
			}
			
			.withdrawal-acceptance-checkbox .checkbox-text {
				font-size: 13px;
			}
		}
		</style>
		<?php
	}

	/**
	 * Validate withdrawal acceptance for Block checkout
	 */
	public function validate_withdrawal_acceptance_block( $order ): void {
		if ( ! WC()->cart ) {
			return;
		}

		$excluded_items = $this->get_excluded_cart_items();

		if ( empty( $excluded_items ) ) {
			return;
		}

		// Check if we have category exclusions that require checkbox
		$category_exclusions = $this->get_category_excluded_items( $excluded_items );

		// If no category exclusions, use any excluded items
		if ( empty( $category_exclusions ) ) {
			$category_exclusions = $excluded_items;
		}

		if ( empty( $category_exclusions ) ) {
			return;
		}

		// Check if checkbox was checked
		$accepted = isset( $_POST['accept_withdrawal_exclusion'] ) && $_POST['accept_withdrawal_exclusion'] == '1';

		if ( ! $accepted ) {
			$product_names = array();
			foreach ( $category_exclusions as $item ) {
				$product_names[] = $item['product']->get_name();
			}

			$error_message = sprintf(
				__( 'Sie müssen bestätigen, dass Sie über das fehlende Widerrufsrecht für folgende Artikel informiert wurden: %s', 'widerrufsrecht-button' ),
				implode( ', ', $product_names )
			);

			throw new \Exception( $error_message );
		}
	}

	/**
	 * Enqueue assets for Block checkout
	 */
	public function enqueue_block_checkout_assets(): void {
		if ( ! is_checkout() ) {
			return;
		}

		// Add jQuery if not already loaded
		wp_enqueue_script( 'jquery' );
	}

	/**
	 * Save withdrawal acceptance for Block checkout
	 */
	public function save_withdrawal_acceptance_block( $order ): void {
		if ( isset( $_POST['accept_withdrawal_exclusion'] ) ) {
			$order->update_meta_data( '_withdrawal_exclusion_accepted', 'yes' );
			$order->save();
		}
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