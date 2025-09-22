<?php
/**
 * EU Legal Withdrawal Form (Muster-Widerrufsformular)
 * Based on EU Consumer Rights Directive 2011/83/EU Annex I(B)
 *
 * @package DKT\Widerrufsrecht\Legal
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Legal;

class WithdrawalForm {

	/**
	 * Render the standardized EU withdrawal form
	 *
	 * @param array $order_data Pre-filled order data.
	 * @param array $trader_info Trader information.
	 * @return string HTML form.
	 */
	public static function render_form( array $order_data = array(), array $trader_info = array() ): string {
		// Use the unified template for consistency
		$original_get = $_GET;
		if ( ! empty( $order_data['order_id'] ) ) {
			$_GET['order_id'] = $order_data['order_id'];
		}

		ob_start();

		// Include the unified template
		if ( file_exists( WIDERRUFSRECHT_BUTTON_PATH . 'templates/withdrawal-form.php' ) ) {
			$_eu_legal_form = true;
			include WIDERRUFSRECHT_BUTTON_PATH . 'templates/withdrawal-form.php';
			unset( $_eu_legal_form );
		} else {
			// Fallback to legacy EU form
			echo self::render_legacy_eu_form( $order_data, $trader_info );
		}

		// Restore original $_GET
		$_GET = $original_get;

		return ob_get_clean();
	}

	private static function render_legacy_eu_form( array $order_data = array(), array $trader_info = array() ): string {
		$default_trader = array(
			'name'    => get_option( 'blogname', '' ),
			'address' => self::get_shop_address(),
			'email'   => get_option( 'admin_email', '' ),
		);

		$trader  = wp_parse_args( $trader_info, $default_trader );
		$form_id = 'eu-withdrawal-form-' . wp_generate_password( 8, false );

		ob_start();
		?>
		<div class="widerrufsrecht-form-container">
			<?php if ( ! empty( $order_data['order_id'] ) ) : ?>
				<div class="order-reference-box">
					<h3>📋 <?php esc_html_e( 'Order Reference', 'widerrufsrecht-button' ); ?></h3>
					<div class="order-details">
						<p><strong><?php esc_html_e( 'Order Number:', 'widerrufsrecht-button' ); ?></strong> #<?php echo esc_html( $order_data['order_id'] ); ?></p>
						<?php if ( ! empty( $order_data['order_date'] ) ) : ?>
						<p><strong><?php esc_html_e( 'Order Date:', 'widerrufsrecht-button' ); ?></strong> <?php echo esc_html( $order_data['order_date'] ); ?></p>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<form id="<?php echo esc_attr( $form_id ); ?>" class="widerrufsrecht-form withdrawal-form" method="post" enctype="multipart/form-data">
				<?php wp_nonce_field( 'widerruf_request', '_wpnonce' ); ?>
				<input type="hidden" name="action" value="process_eu_withdrawal_form">

				<div class="form-section">
					<h2>👤 <?php esc_html_e( 'Your Details', 'widerrufsrecht-button' ); ?></h2>
					
					<div class="form-row">
						<label for="consumer_name" class="required">
							<?php esc_html_e( 'Full Name', 'widerrufsrecht-button' ); ?> *
						</label>
						<input 
							type="text" 
							id="consumer_name" 
							name="consumer_name" 
							value="<?php echo esc_attr( $order_data['customer_name'] ?? '' ); ?>"
							required 
							maxlength="100"
						>
					</div>

					<div class="form-row">
						<label for="consumer_email" class="required">
							<?php esc_html_e( 'Email Address', 'widerrufsrecht-button' ); ?> *
						</label>
						<input 
							type="email" 
							id="consumer_email" 
							name="consumer_email" 
							value="<?php echo esc_attr( $order_data['customer_email'] ?? '' ); ?>"
							required
						>
					</div>
				</div>

				<div class="form-section">
					<h2>📝 <?php esc_html_e( 'Reason for Withdrawal (optional)', 'widerrufsrecht-button' ); ?></h2>
					
					<div class="form-row">
						<label for="withdrawal_reason">
							<?php esc_html_e( 'Reason for withdrawal', 'widerrufsrecht-button' ); ?>
						</label>
						<textarea 
							id="withdrawal_reason" 
							name="additional_info" 
							rows="4" 
							maxlength="1000"
						></textarea>
					</div>
				</div>

				<div class="form-section legal-confirmations">
					<h2>⚖️ <?php esc_html_e( 'Legal Confirmations', 'widerrufsrecht-button' ); ?></h2>
					
					<div class="confirmation-step">
						<label class="checkbox-label">
							<input 
								type="checkbox" 
								name="legal_information_confirmed" 
								value="confirmed" 
								required
								class="legal-checkbox"
							>
							<span class="checkbox-text">
								<?php esc_html_e( 'I have read and understood the legal information about the right of withdrawal. I am aware that I have the right to withdraw from this contract within 14 days without giving any reason.', 'widerrufsrecht-button' ); ?>
								*
							</span>
						</label>
					</div>

					<div class="confirmation-step">
						<label class="checkbox-label">
							<input 
								type="checkbox" 
								name="consequences_understood" 
								value="confirmed" 
								required
								class="legal-checkbox"
							>
							<span class="checkbox-text">
								<?php esc_html_e( 'I am aware of the consequences of withdrawal: I will receive a refund but must return the goods at my own expense. This decision is irreversible.', 'widerrufsrecht-button' ); ?>
								*
							</span>
						</label>
					</div>

					<div class="confirmation-step final-confirmation-step">
						<label class="checkbox-label critical">
							<input 
								type="checkbox" 
								name="final_confirmation" 
								value="confirmed" 
								required
								class="legal-checkbox final-checkbox"
							>
							<span class="checkbox-text">
								<?php esc_html_e( 'I hereby bindingly declare the withdrawal from the purchase contract. I am aware that this declaration is irrevocable.', 'widerrufsrecht-button' ); ?>
								*
							</span>
						</label>
					</div>
				</div>

				<div class="form-actions">
					<button type="submit" name="online_withdrawal_submit" class="withdrawal-submit-btn" disabled>
						📤 <?php esc_html_e( 'Submit withdrawal binding', 'widerrufsrecht-button' ); ?>
					</button>
				</div>
			</form>
		</div>
		
		<style>
		.widerrufsrecht-form-container {
			max-width: 1040px;
			margin: 0 auto;
			padding: 20px;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
		}
		.order-reference-box {
			background: #e3f2fd;
			border: 2px solid #2196f3;
			border-radius: 8px;
			padding: 20px;
			margin-bottom: 30px;
		}
		.widerrufsrecht-form {
			background: white;
			border: 1px solid #ddd;
			border-radius: 8px;
			padding: 0;
			overflow: hidden;
		}
		.form-section {
			padding: 25px;
			border-bottom: 1px solid #eee;
		}
		.form-section h2 {
			margin: 0 0 20px 0;
			color: #333;
			font-size: 20px;
			font-weight: 600;
		}
		.form-row {
			margin-bottom: 20px;
		}
		.form-row label {
			display: block;
			margin-bottom: 5px;
			font-weight: 600;
			color: #555;
		}
		.form-row input,
		.form-row textarea {
			width: 100%;
			padding: 12px;
			border: 2px solid #ddd;
			border-radius: 6px;
			font-size: 16px;
			box-sizing: border-box;
		}
		.legal-confirmations {
			background: #f8f9fa;
		}
		.confirmation-step {
			margin-bottom: 20px;
			padding: 15px;
			background: white;
			border-radius: 6px;
			border: 1px solid #dee2e6;
		}
		.checkbox-label {
			display: flex;
			align-items: flex-start;
			cursor: pointer;
			font-size: 14px;
			line-height: 1.5;
		}
		.checkbox-label input[type="checkbox"] {
			width: auto;
			margin-right: 10px;
			margin-top: 2px;
		}
		.form-actions {
			padding: 30px 25px;
			background: #f8f9fa;
			text-align: center;
		}
		.withdrawal-submit-btn {
			background: #6c757d;
			color: white;
			border: none;
			padding: 15px 40px;
			border-radius: 8px;
			font-size: 18px;
			font-weight: 600;
			cursor: not-allowed;
		}
		.withdrawal-submit-btn:not(:disabled) {
			background: #dc3545;
			cursor: pointer;
		}
		</style>

		<script>
		(function() {
			function updateSubmitButton() {
				const checkboxes = document.querySelectorAll('.legal-checkbox');
				const submitBtn = document.querySelector('.withdrawal-submit-btn');
				
				const allChecked = Array.from(checkboxes).every(cb => cb.checked);
				submitBtn.disabled = !allChecked;
			}
			
			document.addEventListener('change', function(e) {
				if (e.target.classList.contains('legal-checkbox')) {
					updateSubmitButton();
				}
			});
			
			document.addEventListener('DOMContentLoaded', updateSubmitButton);
		})();
		</script>
		<?php
		return ob_get_clean();
	}

	/**
	 * Get formatted shop address
	 *
	 * @return string Formatted address.
	 */
	private static function get_shop_address(): string {
		if ( ! function_exists( 'WC' ) ) {
			return '';
		}

		$address_parts = array_filter(
			array(
				get_option( 'woocommerce_store_address' ),
				get_option( 'woocommerce_store_address_2' ),
				get_option( 'woocommerce_store_postcode' ) . ' ' . get_option( 'woocommerce_store_city' ),
			)
		);

		return implode( ', ', $address_parts );
	}

	/**
	 * Process submitted withdrawal form
	 *
	 * @param array $form_data Submitted form data.
	 * @return array Processing result with success/error status.
	 */
	public static function process_form_submission( array $form_data ): array {
		// Validate nonce
		if ( ! wp_verify_nonce( $form_data['withdrawal_nonce'] ?? '', 'withdrawal_form_' . get_current_user_id() ) ) {
			return array(
				'success' => false,
				'message' => __( 'Sicherheitsüberprüfung fehlgeschlagen.', 'widerrufsrecht-button' ),
			);
		}

		// Validate required fields
		$required_fields = array(
			'withdrawal_declaration'  => __( 'Vertragsgegenstand', 'widerrufsrecht-button' ),
			'order_date'              => __( 'Bestell-/Erhaltdatum', 'widerrufsrecht-button' ),
			'consumer_name'           => __( 'Name des Verbrauchers', 'widerrufsrecht-button' ),
			'consumer_address'        => __( 'Anschrift des Verbrauchers', 'widerrufsrecht-button' ),
			'consumer_email'          => __( 'E-Mail-Adresse', 'widerrufsrecht-button' ),
			'data_processing_consent' => __( 'Datenschutz-Einwilligung', 'widerrufsrecht-button' ),
		);

		foreach ( $required_fields as $field => $label ) {
			if ( empty( $form_data[ $field ] ) ) {
				return array(
					'success' => false,
					'message' => sprintf( __( 'Das Feld "%s" ist erforderlich.', 'widerrufsrecht-button' ), $label ),
				);
			}
		}

		// Validate email
		if ( ! is_email( $form_data['consumer_email'] ) ) {
			return array(
				'success' => false,
				'message' => __( 'Bitte geben Sie eine gültige E-Mail-Adresse ein.', 'widerrufsrecht-button' ),
			);
		}

		// Save withdrawal request
		$withdrawal_data = array(
			'type'                   => 'eu_standard_form',
			'submission_date'        => current_time( 'mysql' ),
			'consumer_name'          => sanitize_text_field( $form_data['consumer_name'] ),
			'consumer_email'         => sanitize_email( $form_data['consumer_email'] ),
			'consumer_address'       => sanitize_textarea_field( $form_data['consumer_address'] ),
			'withdrawal_declaration' => sanitize_textarea_field( $form_data['withdrawal_declaration'] ),
			'order_date'             => sanitize_text_field( $form_data['order_date'] ),
			'declaration_date'       => sanitize_text_field( $form_data['declaration_date'] ),
			'additional_info'        => sanitize_textarea_field( $form_data['additional_info'] ?? '' ),
			'order_id'               => sanitize_text_field( $form_data['order_id'] ?? '' ),
			'ip_address'             => self::get_client_ip(),
			'user_agent'             => sanitize_text_field( $_SERVER['HTTP_USER_AGENT'] ?? '' ),
			'form_version'           => 'eu-2011-83',
			'status'                 => 'submitted',
		);

		// Store in database
		$log           = get_option( 'widerrufsrecht_button_log', array() );
		$withdrawal_id = 'WD-' . date( 'Ymd' ) . '-' . str_pad( (string) ( count( $log ) + 1 ), 4, '0', STR_PAD_LEFT );

		$log[ $withdrawal_id ] = $withdrawal_data;
		update_option( 'widerrufsrecht_button_log', $log );

		// Send confirmation email
		self::send_confirmation_email( $withdrawal_data, $withdrawal_id );

		return array(
			'success'       => true,
			'message'       => __( 'Ihr Widerruf wurde erfolgreich übermittelt.', 'widerrufsrecht-button' ),
			'withdrawal_id' => $withdrawal_id,
		);
	}

	/**
	 * Send confirmation email to consumer
	 *
	 * @param array  $withdrawal_data Withdrawal data.
	 * @param string $withdrawal_id   Withdrawal ID.
	 */
	private static function send_confirmation_email( array $withdrawal_data, string $withdrawal_id ): void {
		$to      = $withdrawal_data['consumer_email'];
		$subject = sprintf(
			__( 'Bestätigung Ihres Widerrufs - %s', 'widerrufsrecht-button' ),
			get_option( 'blogname' )
		);

		$message = sprintf(
			__(
				'Sehr geehrte/r %1$s,

wir bestätigen hiermit den Eingang Ihres Widerrufs vom %2$s.

Widerrufsnummer: %3$s
Betroffener Vertrag: %4$s
Bestell-/Erhaltdatum: %5$s

Wir werden Ihren Widerruf entsprechend den gesetzlichen Bestimmungen bearbeiten.

Mit freundlichen Grüßen
%6$s',
				'widerrufsrecht-button'
			),
			$withdrawal_data['consumer_name'],
			$withdrawal_data['declaration_date'],
			$withdrawal_id,
			$withdrawal_data['withdrawal_declaration'],
			$withdrawal_data['order_date'],
			get_option( 'blogname' )
		);

		wp_mail( $to, $subject, $message );
	}

	/**
	 * Get client IP address
	 *
	 * @return string Client IP address.
	 */
	private static function get_client_ip(): string {
		$headers = array( 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );

		foreach ( $headers as $header ) {
			if ( ! empty( $_SERVER[ $header ] ) && filter_var( $_SERVER[ $header ], FILTER_VALIDATE_IP ) ) {
				return sanitize_text_field( $_SERVER[ $header ] );
			}
		}

		return '';
	}
}