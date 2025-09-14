<?php
/**
 * Online Withdrawal Functionality (EU Directive 2023/2673 Article 11a)
 *
 * @package DKT\Widerrufsrecht\Frontend
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Frontend;

use DKT\Widerrufsrecht\Helpers\WithdrawalValidator;
use DKT\Widerrufsrecht\Helpers\WithdrawalExceptions;
use DKT\Widerrufsrecht\Helpers\HelpTextRenderer;
use DKT\Widerrufsrecht\Emails\Acknowledgement;
use DKT\Widerrufsrecht\Pdf\PdfGenerator;

class OnlineWithdrawal {

	private Acknowledgement $acknowledgement;

	public function __construct() {
		$this->acknowledgement = new Acknowledgement();
	}

	public function init(): void {
		add_action( 'init', array( $this, 'handle_withdrawal_request' ) );
		add_action( 'init', array( $this, 'handle_pdf_download' ) );
		add_action( 'init', array( $this, 'add_withdrawal_endpoint' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_shortcode( 'online_withdrawal_form', array( $this, 'render_withdrawal_form' ) );
		
		// REMOVED: Duplicate withdrawal button - already handled by ButtonRenderer
		// add_action( 'woocommerce_my_account_my_orders_actions', array( $this, 'add_withdrawal_button_to_orders' ), 10, 2 );
		
		// Add withdrawal page to My Account menu
		add_filter( 'woocommerce_account_menu_items', array( $this, 'add_withdrawal_menu_item' ) );
		add_action( 'woocommerce_account_withdrawal_endpoint', array( $this, 'render_withdrawal_page' ) );
		add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
		add_filter( 'woocommerce_get_endpoint_url', array( $this, 'get_endpoint_url' ), 10, 4 );
	}

	public function enqueue_scripts(): void {
		wp_enqueue_script( 
			'online-withdrawal', 
			plugin_dir_url( dirname( __DIR__ ) ) . 'assets/js/online-withdrawal.js', 
			array( 'jquery' ), 
			'1.0.0', 
			true 
		);

		// Enqueue modern CSS
		wp_enqueue_style(
			'modern-withdrawal',
			plugin_dir_url( dirname( __DIR__ ) ) . 'assets/css/modern-withdrawal.css',
			array(),
			'1.0.0'
		);

		wp_localize_script( 'online-withdrawal', 'onlineWithdrawal', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'online_withdrawal_nonce' ),
			'confirmMessage' => $this->is_german_locale() ? 
				'Sind Sie sicher, dass Sie diesen Vertrag widerrufen möchten?' :
				__( 'Are you sure you want to withdraw from this contract?', 'widerrufsrecht-button' )
		));
	}

	public function handle_withdrawal_request(): void {
		if ( ! isset( $_POST['online_withdrawal_submit'] ) || ! wp_verify_nonce( $_POST['online_withdrawal_nonce'], 'online_withdrawal_action' ) ) {
			return;
		}

		$order_id = absint( $_POST['order_id'] ?? 0 );
		$customer_name = sanitize_text_field( $_POST['customer_name'] ?? '' );
		$customer_email = sanitize_email( $_POST['customer_email'] ?? '' );

		if ( ! $order_id || ! $customer_email ) {
			wp_die( $this->is_german_locale() ? 'Ungültige Daten' : __( 'Invalid data', 'widerrufsrecht-button' ) );
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			wp_die( $this->is_german_locale() ? 'Bestellung nicht gefunden' : __( 'Order not found', 'widerrufsrecht-button' ) );
		}

		// Check if withdrawal is still allowed
		if ( ! WithdrawalValidator::is_withdrawal_allowed( $order ) ) {
			wp_die( $this->is_german_locale() ? 'Widerrufsfrist abgelaufen' : __( 'Withdrawal period expired', 'widerrufsrecht-button' ) );
		}

		// Process withdrawal
		$this->process_withdrawal( $order, $customer_name, $customer_email );

		// Redirect with success message
		$redirect_url = add_query_arg( 'withdrawal_success', '1', wc_get_account_endpoint_url( 'withdrawal' ) );
		wp_redirect( $redirect_url );
		exit;
	}

	private function process_withdrawal( \WC_Order $order, string $customer_name, string $customer_email ): void {
		// Add order note
		$message = $this->is_german_locale() ? 
			'Online-Widerruf durch Kunden eingereicht' : 
			'Online withdrawal submitted by customer';
		$order->add_order_note( $message );

		// Update order status
		$order->update_status( 'cancelled', $message );

		// Send acknowledgement email
		$timestamp = current_time( 'mysql' );
		$this->acknowledgement->send_acknowledgement( 
			$customer_email, 
			$order->get_id(), 
			$customer_name, 
			$customer_email, 
			$timestamp 
		);
	}

	// REMOVED: This method was creating duplicate buttons
	// The withdrawal button is now handled exclusively by ButtonRenderer::add_myaccount_orders_action()
	/*
	public function add_withdrawal_button_to_orders( array $actions, \WC_Order $order ): array {
		// This functionality has been moved to ButtonRenderer class
		// to avoid duplicate buttons on the My Account orders page
		return $actions;
	}
	*/

	/**
	 * Handle PDF download requests
	 */
	public function handle_pdf_download(): void {
		if ( ! isset( $_GET['download_withdrawal_pdf'] ) || ! isset( $_GET['_wpnonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( $_GET['_wpnonce'], 'download_withdrawal_pdf' ) ) {
			wp_die( 'Security check failed.' );
		}

		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		$data = array();

		if ( $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order || ! current_user_can( 'view_order', $order_id ) ) {
				wp_die( 'Order not found or access denied.' );
			}

			// Prepare order data for PDF
			$data = array(
				'order_id' => $order->get_order_number(),
				'order_date' => $order->get_date_created() ? $order->get_date_created()->format( 'd.m.Y' ) : '',
				'customer_name' => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
				'customer_email' => $order->get_billing_email(),
				'customer_address' => implode( ', ', array_filter( array(
					$order->get_billing_address_1(),
					$order->get_billing_address_2(),
					$order->get_billing_postcode() . ' ' . $order->get_billing_city(),
					$order->get_billing_country()
				) ) ),
				'order_items' => array(),
			);

			// Add order items
			foreach ( $order->get_items() as $item ) {
				$product = $item->get_product();
				$product_name = $product ? $product->get_name() : $item->get_name();
				$data['order_items'][] = $item->get_quantity() . 'x ' . $product_name;
			}
		}

		// Generate and serve PDF
		try {
			// Ensure class is loaded
			if ( ! class_exists( 'DKT\Widerrufsrecht\Pdf\PdfGenerator' ) ) {
				require_once WIDERRUFSRECHT_BUTTON_PATH . 'src/Pdf/PdfGenerator.php';
			}
			
			$pdf_generator = new PdfGenerator();
			$filename = $order_id ? "widerrufsformular-bestellung-{$order_id}.pdf" : 'widerrufsformular.pdf';
			$pdf_generator->serve_pdf_download( $data, $filename );
		} catch ( \Exception $e ) {
			wp_die( 'PDF Generation Error: ' . $e->getMessage() );
		}
	}

	public function add_withdrawal_menu_item( array $items ): array {
		// Insert withdrawal item before logout
		$logout = $items['customer-logout'] ?? null;
		unset( $items['customer-logout'] );
		
		$items['withdrawal'] = $this->is_german_locale() ? 'Widerruf' : __( 'Withdrawal', 'widerrufsrecht-button' );
		
		if ( $logout ) {
			$items['customer-logout'] = $logout;
		}

		return $items;
	}


	public function render_withdrawal_page(): void {
		if ( isset( $_GET['withdrawal_success'] ) ) {
			$this->render_success_message();
			return;
		}

		// Use the unified template instead of custom rendering
		$order_id = absint( $_GET['order_id'] ?? 0 );
		
		// Include the unified template
		if ( file_exists( WIDERRUFSRECHT_BUTTON_PATH . 'templates/withdrawal-form.php' ) ) {
			$_my_account_page = true;
			include WIDERRUFSRECHT_BUTTON_PATH . 'templates/withdrawal-form.php';
			unset( $_my_account_page );
		} else {
			// Fallback to legacy rendering
			if ( $order_id ) {
				$order = wc_get_order( $order_id );
				if ( $order && $order->get_customer_id() === get_current_user_id() ) {
					$this->render_withdrawal_form_for_order( $order );
					return;
				}
			}
			$this->render_general_withdrawal_form();
		}
	}

	public function render_withdrawal_form( array $atts = array() ): string {
		$atts = shortcode_atts( array(
			'order_id' => 0,
		), $atts );

		ob_start();
		
		if ( $atts['order_id'] ) {
			$order = wc_get_order( absint( $atts['order_id'] ) );
			if ( $order ) {
				$this->render_withdrawal_form_for_order( $order );
			}
		} else {
			$this->render_general_withdrawal_form();
		}

		return ob_get_clean();
	}

	private function render_withdrawal_form_for_order( \WC_Order $order ): void {
		// Check for withdrawal exceptions first
		if ( WithdrawalExceptions::has_withdrawal_exceptions( $order ) ) {
			$this->render_exceptions_message( $order );
			return;
		}
		
		if ( ! WithdrawalValidator::is_withdrawal_allowed( $order ) ) {
			$this->render_expired_message();
			return;
		}

		$remaining_days = WithdrawalValidator::get_remaining_days( $order );
		$deadline_timestamp = WithdrawalValidator::get_withdrawal_deadline( $order );
		$return_address_data = WithdrawalValidator::get_return_address_data();
		$options = get_option( 'widerrufsrecht_button_options', array() );
		$is_german = $this->is_german_locale();
		?>
		
		<div class="widerrufsrecht-form-container">
			<div class="order-reference-box">
				<h3><?php echo $is_german ? '📋 Bestellreferenz' : '📋 Order Reference'; ?></h3>
				<div class="order-details">
					<p><strong><?php echo $is_german ? 'Bestellnummer:' : 'Order Number:'; ?></strong> #<?php echo esc_html( $order->get_order_number() ); ?></p>
					<p><strong><?php echo $is_german ? 'Bestelldatum:' : 'Order Date:'; ?></strong> <?php echo esc_html( $order->get_date_created()->date( 'd.m.Y' ) ); ?></p>
					<p><strong><?php echo $is_german ? 'Bestellwert:' : 'Order Total:'; ?></strong> <?php echo $order->get_formatted_order_total(); ?></p>
				</div>
			</div>

			<form class="widerrufsrecht-form withdrawal-form" method="post" enctype="multipart/form-data">
				<?php wp_nonce_field( 'online_withdrawal_action', 'online_withdrawal_nonce' ); ?>
				<input type="hidden" name="order_id" value="<?php echo esc_attr( $order->get_id() ); ?>">
				<input type="hidden" name="action" value="online_withdrawal_submit">

				<div class="form-section">
					<h2><?php echo $is_german ? '👤 Ihre Daten' : '👤 Your Details'; ?></h2>
					
					<div class="form-row">
						<label for="consumer_name" class="required">
							<?php echo $is_german ? 'Vollständiger Name' : 'Full Name'; ?> *
						</label>
						<input 
							type="text" 
							id="consumer_name" 
							name="customer_name" 
							value="<?php echo esc_attr( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ); ?>"
							required 
							maxlength="100"
						>
						<small class="field-help">
							<?php echo $is_german ? 'Geben Sie Ihren vollständigen Namen wie in der Bestellung an' : 'Enter your full name as in the order'; ?>
						</small>
					</div>

					<div class="form-row">
						<label for="consumer_email" class="required">
							<?php echo $is_german ? 'E-Mail-Adresse' : 'Email Address'; ?> *
						</label>
						<input 
							type="email" 
							id="consumer_email" 
							name="customer_email" 
							value="<?php echo esc_attr( $order->get_billing_email() ); ?>"
							required
						>
						<small class="field-help">
							<?php echo $is_german ? 'Muss mit der E-Mail-Adresse der Bestellung übereinstimmen' : 'Must match the email address of the order'; ?>
						</small>
					</div>
				</div>

				<div class="form-section">
					<h2><?php echo $is_german ? '📝 Widerrufsgrund (optional)' : '📝 Reason for Withdrawal (optional)'; ?></h2>
					
					<div class="form-row">
						<label for="withdrawal_reason">
							<?php echo $is_german ? 'Grund für den Widerruf' : 'Reason for withdrawal'; ?>
						</label>
						<textarea 
							id="withdrawal_reason" 
							name="withdrawal_reason" 
							rows="4" 
							maxlength="1000"
							placeholder="<?php echo esc_attr( $is_german ? 'Optional: Teilen Sie uns mit, warum Sie widerrufen möchten' : 'Optional: Tell us why you want to withdraw' ); ?>"
						></textarea>
						<small class="field-help">
							<?php echo $is_german ? 'Die Angabe eines Grundes ist freiwillig und beeinflusst Ihr Widerrufsrecht nicht' : 'Providing a reason is voluntary and does not affect your right of withdrawal'; ?>
						</small>
					</div>
				</div>

				<?php 
				// File upload wenn aktiviert
				if ( ! empty( $options['max_files'] ) && $options['max_files'] > 0 ): 
				?>
				<div class="form-section">
					<h2><?php echo $is_german ? '📎 Anhänge (optional)' : '📎 Attachments (optional)'; ?></h2>
					
					<div class="form-row">
						<label for="withdrawal_files">
							<?php echo $is_german ? 'Dateien anhängen' : 'Attach files'; ?>
						</label>
						<input 
							type="file" 
							id="withdrawal_files" 
							name="withdrawal_files[]" 
							multiple
							accept=".jpg,.jpeg,.png,.pdf,.doc,.docx"
						>
						<small class="field-help">
							<?php 
							printf(
								$is_german ? 
								'Maximal %d Dateien, je maximal %d MB. Erlaubte Formate: JPG, PNG, PDF, DOC' :
								'Maximum %d files, each maximum %d MB. Allowed formats: JPG, PNG, PDF, DOC',
								intval( $options['max_files'] ),
								intval( $options['max_file_size_mb'] )
							); 
							?>
						</small>
					</div>
				</div>
				<?php endif; ?>

				<div class="form-section legal-confirmations">
					<h2><?php echo $is_german ? '⚖️ Rechtliche Bestätigungen' : '⚖️ Legal Confirmations'; ?></h2>
					
					<div class="confirmation-step">
						<label class="checkbox-label">
							<input 
								type="checkbox" 
								name="legal_information_confirmed" 
								value="confirmed" 
								required
								class="legal-checkbox"
							>
							<span class="checkmark"></span>
							<span class="checkbox-text">
								<?php echo $is_german ? 
									'Ich habe die rechtlichen Informationen zum Widerrufsrecht gelesen und verstanden. Mir ist bewusst, dass ich das Recht habe, binnen 14 Tagen ohne Angabe von Gründen diesen Vertrag zu widerrufen.' :
									'I have read and understood the legal information about the right of withdrawal. I am aware that I have the right to withdraw from this contract within 14 days without giving any reason.'; ?>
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
							<span class="checkmark"></span>
							<span class="checkbox-text">
								<?php echo $is_german ? 
									'Mir sind die Folgen des Widerrufs bewusst: Ich erhalte eine Rückerstattung, muss aber die Ware auf eigene Kosten zurücksenden. Diese Entscheidung ist unumkehrbar.' :
									'I am aware of the consequences of withdrawal: I will receive a refund but must return the goods at my own expense. This decision is irreversible.'; ?>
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
							<span class="checkmark"></span>
							<span class="checkbox-text">
								<?php echo $is_german ? 
									'Hiermit erkläre ich verbindlich den Widerruf vom Kaufvertrag. Mir ist bewusst, dass diese Erklärung unwiderruflich ist.' :
									'I hereby bindingly declare the withdrawal from the purchase contract. I am aware that this declaration is irrevocable.'; ?>
								*
							</span>
						</label>
					</div>
				</div>

				<div class="form-actions">
					<button type="submit" name="online_withdrawal_submit" class="withdrawal-submit-btn" disabled>
						<?php echo $is_german ? '📤 Widerruf verbindlich einreichen' : '📤 Submit withdrawal binding'; ?>
					</button>
					
					<div class="form-help">
						<p class="required-note">* <?php echo $is_german ? 'Pflichtfelder' : 'Required fields'; ?></p>
						<p class="security-note">
							🔒 <?php echo $is_german ? 
								'Ihre Daten werden verschlüsselt übertragen und gemäß DSGVO verarbeitet' :
								'Your data is transmitted encrypted and processed according to GDPR'; ?>
						</p>
					</div>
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

		.order-reference-box h3 {
			margin: 0 0 15px 0;
			color: #1976d2;
			font-size: 18px;
		}

		.order-details p {
			margin: 5px 0;
			font-size: 14px;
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

		.form-section:last-child {
			border-bottom: none;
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

		.form-row label.required::after {
			content: " *";
			color: #dc3545;
		}

		.form-row input,
		.form-row textarea {
			width: 100%;
			padding: 12px;
			border: 2px solid #ddd;
			border-radius: 6px;
			font-size: 16px;
			transition: border-color 0.3s ease;
			box-sizing: border-box;
		}

		.form-row input:focus,
		.form-row textarea:focus {
			outline: none;
			border-color: #007cba;
			box-shadow: 0 0 0 3px rgba(0, 124, 186, 0.1);
		}

		.field-help {
			display: block;
			margin-top: 5px;
			font-size: 12px;
			color: #666;
			line-height: 1.4;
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

		.final-confirmation-step {
			background: #fff5f5;
			border-color: #fecaca;
		}

		.checkbox-label {
			display: flex;
			align-items: flex-start;
			cursor: pointer;
			font-size: 14px;
			line-height: 1.5;
		}

		.checkbox-label.critical .checkbox-text {
			color: #dc3545;
			font-weight: 600;
		}

		.checkbox-label input[type="checkbox"] {
			width: auto;
			margin-right: 10px;
			margin-top: 2px;
			transform: scale(1.2);
		}

		.checkbox-text {
			flex: 1;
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
			transition: all 0.3s ease;
			margin-bottom: 20px;
		}

		.withdrawal-submit-btn:not(:disabled) {
			background: #dc3545;
			cursor: pointer;
		}

		.withdrawal-submit-btn:not(:disabled):hover {
			background: #c82333;
			transform: translateY(-2px);
		}

		.form-help {
			font-size: 12px;
			color: #666;
		}

		.required-note {
			margin: 0 0 5px 0;
		}

		.security-note {
			margin: 0;
			font-style: italic;
		}

		@media (max-width: 768px) {
			.widerrufsrecht-form-container {
				padding: 15px;
			}
			
			.form-section {
				padding: 20px;
			}
			
			.withdrawal-submit-btn {
				width: 100%;
				padding: 18px 20px;
				font-size: 16px;
			}
		}
		</style>

		<script>
		(function() {
			'use strict';
			
			// Button nur aktivieren wenn alle Checkboxen gecheckt sind
			function updateSubmitButton() {
				const checkboxes = document.querySelectorAll('.legal-checkbox');
				const submitBtn = document.querySelector('.withdrawal-submit-btn');
				
				const allChecked = Array.from(checkboxes).every(cb => cb.checked);
				
				if (allChecked) {
					submitBtn.disabled = false;
					submitBtn.textContent = submitBtn.textContent.replace('📤', '✅');
				} else {
					submitBtn.disabled = true;
					submitBtn.textContent = submitBtn.textContent.replace('✅', '📤');
				}
			}
			
			// Event listener für Checkboxen
			document.addEventListener('change', function(e) {
				if (e.target.classList.contains('legal-checkbox')) {
					updateSubmitButton();
				}
			});
			
			// Initiale Prüfung
			document.addEventListener('DOMContentLoaded', updateSubmitButton);
		})();
		</script>
		<?php
	}

	private function render_general_withdrawal_form(): void {
		?>
		<div class="online-withdrawal-form">
			<h3><?php echo $this->is_german_locale() ? 'Vertrag widerrufen' : esc_html__( 'Withdraw Contract', 'widerrufsrecht-button' ); ?></h3>
			
			<?php
			// PDF Download Button (General form)
			$pdf_download_url = add_query_arg( array(
				'download_withdrawal_pdf' => '1',
				'_wpnonce' => wp_create_nonce( 'download_withdrawal_pdf' )
			), home_url() );
			?>
			<div style="margin: 20px 0; text-align: center; background: #f0f8ff; padding: 15px; border-radius: 8px; border: 2px dashed #2196F3;">
				<p style="margin: 0 0 10px 0; font-weight: 600; color: #1565C0;">
					📄 <?php echo $this->is_german_locale() ? 'Leeres Widerrufsformular als PDF herunterladen' : 'Download Blank Withdrawal Form as PDF'; ?>
				</p>
				<a href="<?php echo esc_url( $pdf_download_url ); ?>" 
				   class="button" 
				   style="background: #2196F3; color: white; text-decoration: none; padding: 10px 20px; border-radius: 5px; display: inline-block;"
				   target="_blank">
					<?php echo $this->is_german_locale() ? '📥 Leeres PDF herunterladen' : '📥 Download Blank PDF'; ?>
				</a>
				<p style="margin: 10px 0 0 0; font-size: 12px; color: #666;">
					<?php echo $this->is_german_locale() ? 
						'Formular zum Ausdrucken, Ausfüllen und Unterschreiben.' : 
						'Form to print, fill out and sign.'; ?>
				</p>
			</div>
			
			<?php
			// Add help texts (EU Directive 2023/2673 Article 16d)  
			echo HelpTextRenderer::render_all_help_texts( true );
			?>
			
			<p><?php echo $this->is_german_locale() ? 
				'Wählen Sie aus Ihren Bestellungen diejenige aus, die Sie widerrufen möchten:' :
				esc_html__( 'Select from your orders the one you want to withdraw:', 'widerrufsrecht-button' ); ?></p>

			<?php
			$customer_orders = wc_get_orders( array(
				'customer' => get_current_user_id(),
				'status' => array( 'processing', 'completed', 'on-hold' ),
				'limit' => 10,
			) );

			if ( empty( $customer_orders ) ): ?>
				<p><?php echo $this->is_german_locale() ? 
					'Sie haben keine Bestellungen, die widerrufen werden können.' :
					esc_html__( 'You have no orders that can be withdrawn.', 'widerrufsrecht-button' ); ?></p>
			<?php else: ?>
				<table class="shop_table shop_table_responsive">
					<thead>
						<tr>
							<th><?php echo $this->is_german_locale() ? 'Bestellung' : esc_html__( 'Order', 'widerrufsrecht-button' ); ?></th>
							<th><?php echo $this->is_german_locale() ? 'Datum' : esc_html__( 'Date', 'widerrufsrecht-button' ); ?></th>
							<th><?php echo $this->is_german_locale() ? 'Status' : esc_html__( 'Status', 'widerrufsrecht-button' ); ?></th>
							<th><?php echo $this->is_german_locale() ? 'Verbleibende Zeit' : esc_html__( 'Time Remaining', 'widerrufsrecht-button' ); ?></th>
							<th><?php echo $this->is_german_locale() ? 'Aktion' : esc_html__( 'Action', 'widerrufsrecht-button' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $customer_orders as $order ): 
							if ( ! WithdrawalValidator::is_withdrawal_allowed( $order ) ) continue;
							$remaining_days = WithdrawalValidator::get_remaining_days( $order );
							?>
							<tr>
								<td>#<?php echo esc_html( $order->get_order_number() ); ?></td>
								<td><?php echo esc_html( $order->get_date_created()->date( 'd.m.Y' ) ); ?></td>
								<td><?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></td>
								<td><?php printf( 
									$this->is_german_locale() ? '%d Tage' : _n( '%d day', '%d days', $remaining_days, 'widerrufsrecht-button' ), 
									$remaining_days 
								); ?></td>
								<td>
									<a href="<?php echo esc_url( add_query_arg( 'order_id', $order->get_id() ) ); ?>" class="button">
										<?php echo $this->is_german_locale() ? 'Widerrufen' : esc_html__( 'Withdraw', 'widerrufsrecht-button' ); ?>
									</a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	private function render_success_message(): void {
		?>
		<div class="woocommerce-message">
			<p><?php echo $this->is_german_locale() ? 
				'Ihr Widerruf wurde erfolgreich eingereicht. Sie erhalten in Kürze eine Bestätigungs-E-Mail.' :
				esc_html__( 'Your withdrawal has been successfully submitted. You will receive a confirmation email shortly.', 'widerrufsrecht-button' ); ?></p>
		</div>
		<?php
	}

	private function render_expired_message(): void {
		?>
		<div class="woocommerce-error">
			<p><?php echo $this->is_german_locale() ? 
				'Die Widerrufsfrist für diese Bestellung ist abgelaufen.' :
				esc_html__( 'The withdrawal period for this order has expired.', 'widerrufsrecht-button' ); ?></p>
		</div>
		<?php
	}

	private function render_exceptions_message( \WC_Order $order ): void {
		$exceptions = WithdrawalExceptions::get_order_exceptions( $order );
		if ( empty( $exceptions ) ) {
			return;
		}

		$is_german = $this->is_german_locale();
		?>
		<div class="withdrawal-exceptions-notice">
			<h4><?php echo $is_german ? 'Widerrufsausschluss' : esc_html__( 'Withdrawal Exception', 'widerrufsrecht-button' ); ?></h4>
			<p><strong><?php echo $is_german 
				? 'Für diese Bestellung ist kein Widerruf möglich aufgrund folgender Ausnahmen:'
				: esc_html__( 'Withdrawal is not possible for this order due to the following exceptions:', 'widerrufsrecht-button' ); ?></strong></p>
			
			<?php echo WithdrawalExceptions::format_exceptions_for_display( $exceptions ); ?>
			
			<p class="exceptions-footer">
				<small><?php echo $is_german
					? 'Diese Ausschlüsse entsprechen den EU-Richtlinien 2023/2673 Artikel 18-20.'
					: esc_html__( 'These exclusions comply with EU Directive 2023/2673 Articles 18-20.', 'widerrufsrecht-button' ); ?></small>
			</p>
		</div>
		<?php
	}

	private function is_german_locale(): bool {
		return strpos( get_locale(), 'de_' ) === 0;
	}

	/**
	 * Add withdrawal endpoint to WooCommerce
	 */
	public function add_withdrawal_endpoint(): void {
		// Ensure the endpoint is properly registered
		add_rewrite_endpoint( 'withdrawal', EP_ROOT | EP_PAGES );
		
		// Flush rewrite rules if needed
		if ( get_option( 'widerrufsrecht_button_flush_rewrite_rules' ) ) {
			flush_rewrite_rules();
			delete_option( 'widerrufsrecht_button_flush_rewrite_rules' );
		}
	}

	/**
	 * Add query vars for withdrawal endpoint
	 */
	public function add_query_vars( $vars ) {
		$vars[] = 'withdrawal';
		return $vars;
	}

	/**
	 * Get endpoint URL for withdrawal
	 */
	public function get_endpoint_url( $url, $endpoint, $value, $permalink ) {
		if ( $endpoint === 'withdrawal' ) {
			// Handle the withdrawal endpoint URL generation
			return $url;
		}
		return $url;
	}
}