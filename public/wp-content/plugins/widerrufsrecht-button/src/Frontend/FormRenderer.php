<?php
/**
 * Full withdrawal form renderer with prefill and image uploads
 *
 * @package DKT\Widerrufsrecht\Frontend
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Frontend;

use DKT\Widerrufsrecht\Helpers\HelpTextRenderer;
use DKT\Widerrufsrecht\Legal\WithdrawalDeadlineValidator;
use DKT\Widerrufsrecht\Legal\EUWithdrawalValidator;
use DKT\Widerrufsrecht\Security\SecurityValidator;

class FormRenderer {

	private bool $assets_enqueued = false;

	public function init(): void {
		add_shortcode( 'withdrawal_form', array( $this, 'render_form_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		
		// Handle form submissions
		add_action( 'admin_post_widerruf_submit', array( $this, 'handle_form_submission' ) );
		add_action( 'admin_post_nopriv_widerruf_submit', array( $this, 'handle_form_submission' ) );
		add_action( 'admin_post_submit_withdrawal', array( $this, 'handle_form_submission' ) );
		add_action( 'admin_post_nopriv_submit_withdrawal', array( $this, 'handle_form_submission' ) );
	}

	public function register_assets(): void {
		wp_register_style(
			'widerrufsrecht-form',
			WIDERRUFSRECHT_BUTTON_URL . 'assets/css/form.css',
			array(),
			WIDERRUFSRECHT_BUTTON_VERSION
		);

		wp_register_script(
			'widerrufsrecht-form',
			WIDERRUFSRECHT_BUTTON_URL . 'assets/js/withdrawal-form.js',
			array( 'jquery' ),
			WIDERRUFSRECHT_BUTTON_VERSION,
			true
		);

		$options = get_option( 'widerrufsrecht_button_options', array() );
		$locale = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		
		wp_localize_script(
			'widerrufsrecht-form',
			'withdrawalFormData',
			array(
				'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
				'maxFiles'           => (int) ( $options['max_files'] ?? 3 ),
				'maxFileSizeMB'      => (int) ( $options['max_file_size_mb'] ?? 5 ),
				'allowedMimes'       => $this->get_allowed_mimes( $options ),
				'errorMessages'      => array(
					'maxFiles'       => $is_german 
						? __( 'Maximal 3 Bilder erlaubt.', 'widerrufsrecht-button' )
						: __( 'Maximum 3 images allowed.', 'widerrufsrecht-button' ),
					'fileType'       => $is_german
						? __( 'Dateityp nicht erlaubt.', 'widerrufsrecht-button' )
						: __( 'Invalid file type.', 'widerrufsrecht-button' ),
					'fileSize'       => $is_german
						? __( 'Datei ist zu groß.', 'widerrufsrecht-button' )
						: __( 'File is too large.', 'widerrufsrecht-button' ),
					'uploadFailed'   => __( 'Upload failed. Please try again.', 'widerrufsrecht-button' ),
					'required'       => __( 'This field is required.', 'widerrufsrecht-button' ),
					'invalidEmail'   => __( 'Please enter a valid email address.', 'widerrufsrecht-button' ),
				),
				'strings'            => array(
					'addImage'       => __( 'Add Image', 'widerrufsrecht-button' ),
					'dragDrop'       => __( 'Drag and drop images here or click to select', 'widerrufsrecht-button' ),
					'removeImage'    => __( 'Remove image', 'widerrufsrecht-button' ),
					'submitting'     => __( 'Submitting...', 'widerrufsrecht-button' ),
				),
			)
		);
	}

	private function enqueue_assets(): void {
		if ( ! $this->assets_enqueued ) {
			wp_enqueue_style( 'widerrufsrecht-form' );
			wp_enqueue_script( 'widerrufsrecht-form' );
			$this->assets_enqueued = true;
		}
	}

	public function render_form_shortcode( array $atts = array() ): string {
		// Check for success message
		if ( isset( $_GET['withdrawal_success'] ) && wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'withdrawal_success' ) ) {
			return $this->render_success_message();
		}

		// Use the unified template instead of custom rendering
		$prefill_data = $this->get_prefill_data();
		$order_id = $prefill_data['order_id'] ?? 0;
		
		// Mock $_GET for template compatibility
		$original_get = $_GET;
		if ( $order_id ) {
			$_GET['order_id'] = $order_id;
		}
		
		ob_start();
		
		// Include the unified template
		if ( file_exists( WIDERRUFSRECHT_BUTTON_PATH . 'templates/withdrawal-form.php' ) ) {
			// Set template variables
			$_shortcode_mode = true;
			include WIDERRUFSRECHT_BUTTON_PATH . 'templates/withdrawal-form.php';
			unset( $_shortcode_mode );
		} else {
			// Fallback to legacy rendering
			$this->render_legacy_form( $prefill_data );
		}
		
		// Restore original $_GET
		$_GET = $original_get;
		
		return ob_get_clean();
	}

	private function render_legacy_form( array $prefill_data ): void {
		$this->enqueue_assets();
		$show_guest_verification = $this->should_show_guest_verification( $prefill_data );
		?>
		<div class="widerrufsrecht-form-container">
			<form class="widerrufsrecht-form withdrawal-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<?php wp_nonce_field( 'widerruf_submit', 'widerruf_nonce' ); ?>
				<input type="hidden" name="action" value="widerruf_submit">

				<div class="form-section">
					<h2>👤 <?php esc_html_e( 'Your Details', 'widerrufsrecht-button' ); ?></h2>
					
					<div class="form-row">
						<label for="consumer_name" class="required">
							<?php esc_html_e( 'Full Name', 'widerrufsrecht-button' ); ?> *
						</label>
						<input 
							type="text" 
							id="consumer_name" 
							name="customer_name" 
							value="<?php echo esc_attr( $prefill_data['name'] ?? '' ); ?>"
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
							name="customer_email" 
							value="<?php echo esc_attr( $prefill_data['email'] ?? '' ); ?>"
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
							name="withdrawal_reason" 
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
					<button type="submit" class="withdrawal-submit-btn" disabled>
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
	}

	private function get_prefill_data(): array {
		$data = array(
			'name' => '',
			'email' => '',
			'order_id' => '',
			'order_date' => '',
		);

		// Check for order_id and nonce in URL
		$order_id = absint( $_GET['order_id'] ?? 0 );
		$nonce = sanitize_text_field( $_GET['nonce'] ?? '' );

		if ( $order_id && wp_verify_nonce( $nonce, 'widerruf_request_' . $order_id ) ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				$data['name'] = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
				$data['email'] = $order->get_billing_email();
				$data['order_id'] = $order_id;
				$data['order_date'] = $order->get_date_created()->date_i18n( get_option( 'date_format' ) );
			}
		} elseif ( $order_id ) {
			// Order ID provided but no valid nonce - will show guest verification
			$data['order_id'] = $order_id;
		}

		return $data;
	}

	private function should_show_guest_verification( array $prefill_data ): bool {
		$options = get_option( 'widerrufsrecht_button_options', array() );
		$require_guest_verification = $options['require_guest_verification'] ?? true;

		// Show guest verification if:
		// 1. It's enabled in settings AND
		// 2. We have an order_id but no pre-filled name (no valid nonce)
		return $require_guest_verification && ! empty( $prefill_data['order_id'] ) && empty( $prefill_data['name'] );
	}

	public function handle_form_submission(): void {
		// Support both nonce formats (template and legacy)
		$nonce = $_POST['_wpnonce'] ?? $_POST['widerruf_nonce'] ?? '';
		$nonce_action = $_POST['_wpnonce'] ? 'widerruf_request' : 'widerruf_submit';
		
		// Verify nonce with security validator
		if ( ! SecurityValidator::verify_nonce_with_rate_limit( $nonce, $nonce_action ) ) {
			SecurityValidator::log_security_event( 'invalid_nonce', array( 'action' => 'withdrawal_form' ) );
			wp_die( esc_html__( 'Sicherheitsprüfung fehlgeschlagen.', 'widerrufsrecht-button' ), 400 );
		}

		// Honeypot validation (bot detection)
		if ( ! SecurityValidator::validate_honeypot( $_POST, 'website_url' ) ) {
			SecurityValidator::log_security_event( 'bot_detected', array( 'action' => 'withdrawal_form' ) );
			wp_die( esc_html__( 'Ungültige Anfrage.', 'widerrufsrecht-button' ), 400 );
		}

		try {
			$submission_data = $this->validate_and_sanitize_submission( $_POST );
			$attachment_ids = $this->process_file_uploads( $_FILES );

			// Create log entry
			$log_entry = array(
				'id'             => wp_generate_uuid4(),
				'ts'             => current_time( 'mysql' ),
				'name'           => $submission_data['name'],
				'email'          => $submission_data['email'],
				'order_id'       => $submission_data['order_id'],
				'reason'         => $submission_data['reason'],
				'channel'        => 'online_form',
				'ip'             => $ip,
				'attachment_ids' => $attachment_ids,
				'sent_ok'        => false,
			);

			// Send acknowledgement email
			$acknowledgement = new \DKT\Widerrufsrecht\Emails\Acknowledgement();
			$email_sent = $acknowledgement->send_acknowledgement(
				$submission_data['email'],
				$submission_data['order_id'],
				$submission_data['name'],
				$submission_data['email'],
				$log_entry['ts'],
				$attachment_ids
			);

			$log_entry['sent_ok'] = $email_sent;

			// Save to log
			$this->save_to_log( $log_entry );

			// Update rate limit
			set_transient( $rate_key, $submissions + 1, 10 * MINUTE_IN_SECONDS );

			// Redirect to success
			$this->redirect_to_success( $log_entry );

		} catch ( \Exception $e ) {
			error_log( 'Withdrawal form error: ' . $e->getMessage() );
			wp_die( esc_html__( 'An error occurred. Please try again.', 'widerrufsrecht-button' ), 500 );
		}
	}

	private function validate_and_sanitize_submission( array $post_data ): array {
		// Normalize field names for template compatibility
		$normalized_data = $post_data;
		if ( isset( $post_data['consumer_name'] ) ) {
			$normalized_data['customer_name'] = $post_data['consumer_name'];
		}
		if ( isset( $post_data['consumer_email'] ) ) {
			$normalized_data['customer_email'] = $post_data['consumer_email'];
		}
		
		// Define validation rules
		$rules = array(
			'customer_name' => array(
				'type' => 'text',
				'required' => true,
				'min_length' => 2,
				'max_length' => 100,
				'pattern' => '/^[a-zA-ZäöüÄÖÜß\s\-\.]+$/'
			),
			'customer_email' => array(
				'type' => 'email',
				'required' => true
			),
			'withdrawal_reason' => array(
				'type' => 'textarea',
				'required' => false,
				'max_length' => 1000
			),
			'order_id' => array(
				'type' => 'int',
				'required' => false,
				'min' => 1
			),
			'guest_order_id' => array(
				'type' => 'int',
				'required' => false,
				'min' => 1
			),
			'guest_billing_email' => array(
				'type' => 'email',
				'required' => false
			)
		);
		
		// Validate and sanitize with SecurityValidator
		$validation_result = SecurityValidator::validate_and_sanitize_input( $normalized_data, $rules );
		
		if ( ! $validation_result['valid'] ) {
			SecurityValidator::log_security_event( 'form_validation_failed', array( 
				'errors' => $validation_result['errors'],
				'form' => 'withdrawal'
			) );
			throw new \InvalidArgumentException( implode( ' ', $validation_result['errors'] ) );
		}
		
		$sanitized = $validation_result['data'];
		
		// Map to expected format
		$data = array(
			'name' => $sanitized['customer_name'],
			'email' => $sanitized['customer_email'],
			'reason' => $sanitized['withdrawal_reason'],
			'order_id' => $sanitized['order_id'] ?: $sanitized['guest_order_id']
		);

		// Guest verification if needed
		if ( ! empty( $sanitized['guest_order_id'] ) && ! empty( $sanitized['guest_billing_email'] ) ) {
			$order = wc_get_order( $data['order_id'] );
			
			if ( ! $order || $order->get_billing_email() !== $sanitized['guest_billing_email'] ) {
				SecurityValidator::log_security_event( 'guest_verification_failed', array( 
					'order_id' => $data['order_id'],
					'attempted_email' => $sanitized['guest_billing_email']
				) );
				throw new \InvalidArgumentException( __( 'Bestellverifizierung fehlgeschlagen.', 'widerrufsrecht-button' ) );
			}
		}

		return $data;
	}

	private function process_file_uploads( array $files ): array {
		$attachment_ids = array();
		
		if ( empty( $files['withdrawal_files'] ) || ! is_array( $files['withdrawal_files']['name'] ) ) {
			return $attachment_ids;
		}

		$options = get_option( 'widerrufsrecht_button_options', array() );
		$max_files = (int) ( $options['max_files'] ?? 3 );
		$max_size_mb = (int) ( $options['max_file_size_mb'] ?? 5 );
		$allowed_mimes = $this->get_allowed_mimes( $options );

		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$file_count = count( array_filter( $files['withdrawal_files']['name'] ) );
		if ( $file_count > $max_files ) {
			throw new \InvalidArgumentException( sprintf( 
				__( 'Maximum %d files allowed.', 'widerrufsrecht-button' ), 
				$max_files 
			) );
		}

		foreach ( $files['withdrawal_files']['name'] as $key => $name ) {
			if ( empty( $name ) || $files['withdrawal_files']['error'][$key] !== UPLOAD_ERR_OK ) {
				continue;
			}

			// Create file array for security validation
			$file_data = array(
				'name' => $files['withdrawal_files']['name'][$key],
				'type' => $files['withdrawal_files']['type'][$key],
				'tmp_name' => $files['withdrawal_files']['tmp_name'][$key],
				'error' => $files['withdrawal_files']['error'][$key],
				'size' => $files['withdrawal_files']['size'][$key]
			);
			
			// Use SecurityValidator for comprehensive file validation
			$validation_options = array(
				'max_size' => $max_size_mb * 1024 * 1024,
				'allowed_types' => $allowed_mimes,
				'allowed_extensions' => array( 'jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx' ),
				'max_width' => 3000,
				'max_height' => 3000
			);
			
			$file_validation = SecurityValidator::validate_file_upload( $file_data, $validation_options );
			
			if ( ! $file_validation['valid'] ) {
				SecurityValidator::log_security_event( 'file_upload_rejected', array(
					'filename' => $name,
					'error' => $file_validation['error']
				) );
				throw new \InvalidArgumentException( $file_validation['error'] );
			}

			// Process upload with secure filename
			$safe_filename = $file_validation['safe_filename'];
			$file_array = array(
				'name'     => $safe_filename,
				'type'     => $file_validation['mime_type'],
				'tmp_name' => $files['withdrawal_files']['tmp_name'][$key],
				'error'    => $files['withdrawal_files']['error'][$key],
				'size'     => $file_validation['size'],
			);

			$upload = wp_handle_upload( $file_array, array( 'test_form' => false ) );
			
			if ( isset( $upload['error'] ) ) {
				SecurityValidator::log_security_event( 'file_upload_failed', array(
					'filename' => $safe_filename,
					'error' => $upload['error']
				) );
				throw new \InvalidArgumentException( $upload['error'] );
			}

			$attachment_id = wp_insert_attachment(
				array(
					'guid'           => $upload['url'],
					'post_mime_type' => $file_validation['mime_type'],
					'post_title'     => sanitize_file_name( $safe_filename ),
					'post_content'   => '',
					'post_status'    => 'inherit',
				),
				$upload['file']
			);

			if ( $attachment_id ) {
				wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $upload['file'] ) );
				$attachment_ids[] = $attachment_id;
			}
		}

		return $attachment_ids;
	}

	private function save_to_log( array $log_entry ): void {
		$log = get_option( 'widerrufsrecht_button_log', array() );
		$log[] = $log_entry;

		// Keep only last 10,000 entries
		if ( count( $log ) > 10000 ) {
			$log = array_slice( $log, -10000 );
		}

		update_option( 'widerrufsrecht_button_log', $log );
	}

	private function redirect_to_success( array $log_entry ): void {
		$redirect_url = add_query_arg(
			array(
				'withdrawal_success' => '1',
				'request_id'         => $log_entry['id'],
				'timestamp'          => $log_entry['ts'],
				'_wpnonce'           => wp_create_nonce( 'withdrawal_success' ),
			),
			wp_get_referer() ?: home_url()
		);

		wp_redirect( $redirect_url );
		exit;
	}

	private function render_success_message(): string {
		$request_id = sanitize_text_field( $_GET['request_id'] ?? '' );
		$timestamp = sanitize_text_field( $_GET['timestamp'] ?? '' );

		ob_start();
		?>
		<div class="wr-form-container success">
			<div class="success-message">
				<div class="success-icon" aria-hidden="true">✓</div>
				<h2><?php esc_html_e( 'Withdrawal Request Submitted', 'widerrufsrecht-button' ); ?></h2>
				<p><?php esc_html_e( 'Your withdrawal request has been successfully submitted. You will receive a confirmation email shortly.', 'widerrufsrecht-button' ); ?></p>
				
				<?php if ( $request_id ) : ?>
				<div class="request-details">
					<p><strong><?php esc_html_e( 'Request ID:', 'widerrufsrecht-button' ); ?></strong> <code><?php echo esc_html( $request_id ); ?></code></p>
					<?php if ( $timestamp ) : ?>
					<p><strong><?php esc_html_e( 'Submitted:', 'widerrufsrecht-button' ); ?></strong> <?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $timestamp ) ) ); ?></p>
					<?php endif; ?>
				</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	private function get_allowed_mimes( array $options ): array {
		$default_mimes = array( 'image/jpeg', 'image/png', 'image/webp' );
		
		if ( isset( $options['allowed_mime'] ) && is_string( $options['allowed_mime'] ) ) {
			$mimes = array_map( 'trim', explode( ',', $options['allowed_mime'] ) );
			return array_filter( $mimes );
		}

		return $default_mimes;
	}

	private function get_client_ip(): string {
		if ( function_exists( 'wc_get_customer_ip_address' ) ) {
			return wc_get_customer_ip_address();
		}
		return $_SERVER['REMOTE_ADDR'] ?? '';
	}

	/**
	 * Generate secure withdrawal URL with multi-tier fallback system
	 */
	public static function get_withdrawal_url( int $order_id ): string {
		$options = get_option( 'widerrufsrecht_button_options', array() );
		$page_id = $options['form_page_id'] ?? 0;
		
		// Tier 1: Dedicated withdrawal form page (if configured and exists)
		if ( $page_id && get_post_status( $page_id ) === 'publish' ) {
			$nonce = wp_create_nonce( 'widerruf_request_' . $order_id );
			return add_query_arg(
				array(
					'order_id' => $order_id,
					'nonce'    => $nonce,
				),
				get_permalink( $page_id )
			);
		}

		// Tier 2: WooCommerce My Account withdrawal endpoint (primary fallback)
		$account_page_id = wc_get_page_id( 'myaccount' );
		if ( $account_page_id && get_post_status( $account_page_id ) === 'publish' ) {
			$base_url = get_permalink( $account_page_id );
			$withdrawal_url = trailingslashit( $base_url ) . 'withdrawal/';
			return add_query_arg(
				array(
					'order_id' => $order_id,
				),
				$withdrawal_url
			);
		}

		// Tier 3: WooCommerce endpoint function (secondary fallback)
		if ( function_exists( 'wc_get_account_endpoint_url' ) ) {
			return add_query_arg(
				array(
					'order_id' => $order_id,
				),
				wc_get_account_endpoint_url( 'withdrawal' )
			);
		}

		// Tier 4: Generic withdrawal URL (last resort - ensures functionality always works)
		$nonce = wp_create_nonce( 'widerruf_request_' . $order_id );
		return add_query_arg(
			array(
				'order_id' => $order_id,
				'nonce'    => $nonce,
			),
			home_url( '/widerruf/' )
		);
	}
}