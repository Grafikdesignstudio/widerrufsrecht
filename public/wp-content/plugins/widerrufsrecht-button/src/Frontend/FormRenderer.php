<?php
/**
 * Full withdrawal form renderer
 *
 * @package DKT\Widerrufsrecht\Frontend
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Frontend;

class FormRenderer {

	private bool $assets_enqueued = false;

	public function init(): void {
		add_shortcode( 'withdrawal_form', array( $this, 'render_form_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		
		// Handle form submissions
		add_action( 'admin_post_widerruf_submit', array( $this, 'handle_form_submission' ) );
		add_action( 'admin_post_nopriv_widerruf_submit', array( $this, 'handle_form_submission' ) );
		
		// Handle AJAX submissions
		add_action( 'wp_ajax_widerruf_submit', array( $this, 'handle_ajax_submission' ) );
		add_action( 'wp_ajax_nopriv_widerruf_submit', array( $this, 'handle_ajax_submission' ) );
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
		
		wp_localize_script(
			'widerrufsrecht-form',
			'withdrawalFormData',
			array(
				'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
				'nonce'              => wp_create_nonce( 'widerruf_form_submit' ),
				'maxFiles'           => (int) ( $options['max_files'] ?? 5 ),
				'maxFileSizeMB'      => (int) ( $options['max_file_size_mb'] ?? 10 ),
				'allowedTypes'       => $this->get_allowed_mime_types( $options ),
				'maxFilesError'      => sprintf( __( 'Maximum %d files allowed.', 'widerrufsrecht-button' ), (int) ( $options['max_files'] ?? 5 ) ),
				'fileSizeError'      => __( 'File "%s" is too large. Maximum size allowed is %s MB.', 'widerrufsrecht-button' ),
				'fileTypeError'      => __( 'File "%s" type is not allowed.', 'widerrufsrecht-button' ),
				'removeFileText'     => __( 'Remove file', 'widerrufsrecht-button' ),
				'submittingText'     => __( 'Submitting...', 'widerrufsrecht-button' ),
				'validationError'    => __( 'Please fill in all required fields correctly.', 'widerrufsrecht-button' ),
				'genericError'       => __( 'An error occurred. Please try again.', 'widerrufsrecht-button' ),
				'successTitle'       => __( 'Success!', 'widerrufsrecht-button' ),
				'errorTitle'         => __( 'Error:', 'widerrufsrecht-button' ),
				'strings'            => array(
					'dragDropText'    => __( 'Drag and drop images here or click to select files', 'widerrufsrecht-button' ),
					'addImageText'    => __( 'Add Image', 'widerrufsrecht-button' ),
					'removeText'      => __( 'Remove', 'widerrufsrecht-button' ),
					'fileTooBig'      => sprintf( __( 'File is too large. Maximum size: %d MB', 'widerrufsrecht-button' ), (int) ( $options['max_file_size_mb'] ?? 5 ) ),
					'tooManyFiles'    => sprintf( __( 'Too many files. Maximum: %d files', 'widerrufsrecht-button' ), (int) ( $options['max_files'] ?? 3 ) ),
					'invalidFileType' => __( 'Invalid file type. Only images are allowed.', 'widerrufsrecht-button' ),
					'uploadError'     => __( 'Upload error occurred.', 'widerrufsrecht-button' ),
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

	/**
	 * Generate secure withdrawal form URL with order ID and nonce
	 */
	public function get_withdrawal_form_url( int $order_id = 0 ): string {
		$form_page = get_option( 'widerrufsrecht_form_page' );
		if ( ! $form_page ) {
			$form_page = home_url( '/' );
		}

		if ( $order_id > 0 ) {
			$nonce = wp_create_nonce( 'widerruf_request_' . $order_id );
			$url = add_query_arg(
				array(
					'order_id' => $order_id,
					'_wpnonce' => $nonce,
				),
				$form_page
			);
		} else {
			$url = $form_page;
		}

		return esc_url( $url );
	}

	public function render_form_shortcode( array $atts = array() ): string {
		$this->enqueue_assets();

		$atts = shortcode_atts(
			array(
				'show_title' => 'yes',
			),
			$atts,
			'withdrawal_form'
		);

		ob_start();

		// Check for success message
		if ( isset( $_GET['withdrawal_success'] ) && wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'withdrawal_success' ) ) {
			$this->render_success_message();
			return ob_get_clean();
		}

		$prefill_data = $this->get_prefill_data();
		$verification_required = $this->requires_guest_verification( $prefill_data );

		?>
		<div class="widerrufsrecht-form-wrapper">
			<?php if ( 'yes' === $atts['show_title'] ) : ?>
				<h2><?php esc_html_e( 'Withdrawal Request', 'widerrufsrecht-button' ); ?></h2>
			<?php endif; ?>

			<?php $this->render_form( $prefill_data, $verification_required ); ?>
		</div>
		<?php

		return ob_get_clean();
	}

	private function get_prefill_data(): array {
		$data = array(
			'order_id'      => 0,
			'name'          => '',
			'email'         => '',
			'verified'      => false,
			'readonly_order' => false,
		);

		// Check for URL parameters with nonce
		$order_id = absint( $_GET['order_id'] ?? 0 );
		$nonce = sanitize_text_field( $_GET['_wpnonce'] ?? '' );

		if ( $order_id && wp_verify_nonce( $nonce, 'widerruf_request_' . $order_id ) ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				$data['order_id'] = $order_id;
				$data['name'] = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
				$data['email'] = $order->get_billing_email();
				$data['verified'] = true;
				$data['readonly_order'] = true;
			}
		}

		// If logged in but no verified order, check if current user owns an order
		if ( ! $data['verified'] && is_user_logged_in() ) {
			$user = wp_get_current_user();
			$data['name'] = $user->first_name . ' ' . $user->last_name;
			$data['email'] = $user->user_email;
		}

		return $data;
	}

	private function requires_guest_verification( array $prefill_data ): bool {
		$options = get_option( 'widerrufsrecht_button_options', array() );
		$require_verification = ! empty( $options['require_guest_verification'] );

		return $require_verification && ! $prefill_data['verified'] && ! is_user_logged_in();
	}

	private function render_form( array $prefill_data, bool $verification_required ): void {
		$form_action = admin_url( 'admin-post.php' );
		$nonce = wp_create_nonce( 'widerruf_request' );

		?>
		<form id="widerrufsrecht-form" 
			  class="widerrufsrecht-form" 
			  method="post" 
			  action="<?php echo esc_url( $form_action ); ?>" 
			  enctype="multipart/form-data"
			  novalidate>

			<input type="hidden" name="action" value="widerruf_submit">
			<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( $nonce ); ?>">
			
			<?php if ( $prefill_data['readonly_order'] ) : ?>
				<input type="hidden" name="verified_order" value="<?php echo esc_attr( $prefill_data['order_id'] ); ?>">
			<?php endif; ?>

			<div class="form-errors" id="form-errors" role="alert" style="display: none;">
				<h3><?php esc_html_e( 'Please correct the following errors:', 'widerrufsrecht-button' ); ?></h3>
				<ul></ul>
			</div>

			<?php if ( $verification_required ) : ?>
				<fieldset class="verification-section">
					<legend><?php esc_html_e( 'Order Verification', 'widerrufsrecht-button' ); ?></legend>
					<p class="description">
						<?php esc_html_e( 'Please provide your order details to verify your identity.', 'widerrufsrecht-button' ); ?>
					</p>

					<div class="form-row">
						<label for="verify_order_id">
							<?php esc_html_e( 'Order Number', 'widerrufsrecht-button' ); ?> <span class="required">*</span>
						</label>
						<input type="text" 
							   id="verify_order_id" 
							   name="verify_order_id" 
							   required 
							   aria-describedby="verify_order_id_help">
						<p id="verify_order_id_help" class="help-text">
							<?php esc_html_e( 'Enter your order number without the # symbol.', 'widerrufsrecht-button' ); ?>
						</p>
					</div>

					<div class="form-row">
						<label for="verify_billing_email">
							<?php esc_html_e( 'Billing Email', 'widerrufsrecht-button' ); ?> <span class="required">*</span>
						</label>
						<input type="email" 
							   id="verify_billing_email" 
							   name="verify_billing_email" 
							   required 
							   aria-describedby="verify_billing_email_help">
						<p id="verify_billing_email_help" class="help-text">
							<?php esc_html_e( 'Enter the email address used for billing in your order.', 'widerrufsrecht-button' ); ?>
						</p>
					</div>
				</fieldset>
			<?php endif; ?>

			<fieldset class="contact-section">
				<legend><?php esc_html_e( 'Contact Information', 'widerrufsrecht-button' ); ?></legend>

				<div class="form-row">
					<label for="customer_name">
						<?php esc_html_e( 'Full Name', 'widerrufsrecht-button' ); ?> <span class="required">*</span>
					</label>
					<input type="text" 
						   id="customer_name" 
						   name="customer_name" 
						   value="<?php echo esc_attr( $prefill_data['name'] ); ?>" 
						   required>
				</div>

				<div class="form-row">
					<label for="customer_email">
						<?php esc_html_e( 'Email Address', 'widerrufsrecht-button' ); ?> <span class="required">*</span>
					</label>
					<input type="email" 
						   id="customer_email" 
						   name="customer_email" 
						   value="<?php echo esc_attr( $prefill_data['email'] ); ?>" 
						   required>
				</div>

				<?php if ( ! $verification_required && ! $prefill_data['readonly_order'] ) : ?>
					<div class="form-row">
						<label for="order_id">
							<?php esc_html_e( 'Order Number (optional)', 'widerrufsrecht-button' ); ?>
						</label>
						<input type="text" 
							   id="order_id" 
							   name="order_id" 
							   value="<?php echo esc_attr( $prefill_data['order_id'] ); ?>"
							   <?php echo $prefill_data['readonly_order'] ? 'readonly' : ''; ?>>
					</div>
				<?php endif; ?>
			</fieldset>

			<fieldset class="details-section">
				<legend><?php esc_html_e( 'Withdrawal Details', 'widerrufsrecht-button' ); ?></legend>

				<div class="form-row">
					<label for="reason">
						<?php esc_html_e( 'Reason for Withdrawal (optional)', 'widerrufsrecht-button' ); ?>
					</label>
					<textarea id="reason" 
							  name="reason" 
							  rows="4" 
							  aria-describedby="reason_help"></textarea>
					<p id="reason_help" class="help-text">
						<?php esc_html_e( 'Please provide any additional details about your withdrawal request.', 'widerrufsrecht-button' ); ?>
					</p>
				</div>

				<div class="form-row">
					<fieldset class="file-upload-section">
						<legend><?php esc_html_e( 'Supporting Documents (optional)', 'widerrufsrecht-button' ); ?></legend>
						<div id="file-upload-area" class="file-upload-area" role="button" tabindex="0" aria-describedby="file_upload_help">
							<div class="upload-prompt">
								<span class="upload-icon">📎</span>
								<p class="upload-text"><?php esc_html_e( 'Drag and drop images here or click to select files', 'widerrufsrecht-button' ); ?></p>
								<button type="button" class="upload-button"><?php esc_html_e( 'Add Images', 'widerrufsrecht-button' ); ?></button>
							</div>
						</div>
						<input type="file" 
							   id="file-input" 
							   name="attachments[]" 
							   multiple 
							   accept="<?php echo esc_attr( implode( ',', $this->get_allowed_mime_types() ) ); ?>"
							   style="display: none;">
						<div id="file-previews" class="file-previews"></div>
						<p id="file_upload_help" class="help-text">
							<?php
							$options = get_option( 'widerrufsrecht_button_options', array() );
							$max_files = (int) ( $options['max_files'] ?? 3 );
							$max_size = (int) ( $options['max_file_size_mb'] ?? 5 );
							printf(
								esc_html__( 'Maximum %1$d images, %2$d MB each. Allowed formats: JPG, PNG, WebP.', 'widerrufsrecht-button' ),
								$max_files,
								$max_size
							);
							?>
						</p>
					</fieldset>
				</div>
			</fieldset>

			<div class="form-actions">
				<button type="submit" class="submit-button" id="submit-button">
					<?php
					$options = get_option( 'widerrufsrecht_button_options', array() );
					echo esc_html( $options['button_label'] ?? __( 'Submit Withdrawal Request', 'widerrufsrecht-button' ) );
					?>
				</button>
				<div class="loading-indicator" id="loading-indicator" style="display: none;">
					<span class="spinner"></span>
					<?php esc_html_e( 'Processing your request...', 'widerrufsrecht-button' ); ?>
				</div>
			</div>
		</form>
		<?php
	}

	private function render_success_message(): void {
		$request_id = sanitize_text_field( $_GET['request_id'] ?? '' );
		$timestamp = sanitize_text_field( $_GET['timestamp'] ?? '' );
		
		?>
		<div class="widerrufsrecht-success">
			<div class="success-icon">✓</div>
			<h2><?php esc_html_e( 'Withdrawal Request Submitted Successfully', 'widerrufsrecht-button' ); ?></h2>
			<p><?php esc_html_e( 'Your withdrawal request has been received and will be processed according to our terms and conditions.', 'widerrufsrecht-button' ); ?></p>
			
			<?php if ( $request_id ) : ?>
				<div class="request-details">
					<p><strong><?php esc_html_e( 'Request ID:', 'widerrufsrecht-button' ); ?></strong> <?php echo esc_html( $request_id ); ?></p>
					<?php if ( $timestamp ) : ?>
						<p><strong><?php esc_html_e( 'Submitted at:', 'widerrufsrecht-button' ); ?></strong> <?php echo esc_html( $timestamp ); ?></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="next-steps">
				<h3><?php esc_html_e( 'What happens next?', 'widerrufsrecht-button' ); ?></h3>
				<ul>
					<li><?php esc_html_e( 'You will receive an acknowledgement email shortly.', 'widerrufsrecht-button' ); ?></li>
					<li><?php esc_html_e( 'We will review your request within 1-2 business days.', 'widerrufsrecht-button' ); ?></li>
					<li><?php esc_html_e( 'Further instructions will be sent to your email address.', 'widerrufsrecht-button' ); ?></li>
				</ul>
			</div>
		</div>
		<?php
	}

	public function handle_form_submission(): void {
		// Verify nonce
		if ( ! wp_verify_nonce( $_POST['_wpnonce'] ?? '', 'widerruf_request' ) ) {
			wp_die( esc_html__( 'Security verification failed.', 'widerrufsrecht-button' ) );
		}

		// Rate limiting
		if ( ! $this->check_rate_limit() ) {
			wp_die( esc_html__( 'Too many requests. Please try again later.', 'widerrufsrecht-button' ) );
		}

		// Process the form data
		$submission_data = $this->process_form_data( $_POST, $_FILES );
		
		if ( is_wp_error( $submission_data ) ) {
			wp_die( esc_html( $submission_data->get_error_message() ) );
		}

		// Create log entry
		$log_entry = $this->create_log_entry( $submission_data );

		// Send acknowledgement email if enabled
		$email_sent = $this->send_acknowledgement_email( $log_entry );
		$log_entry['sent_ok'] = $email_sent;

		// Save to log
		$this->save_to_log( $log_entry );

		// Redirect to success page
		$this->redirect_to_success( $log_entry );
	}

	private function get_allowed_mime_types( array $options = null ): array {
		if ( null === $options ) {
			$options = get_option( 'widerrufsrecht_button_options', array() );
		}
		
		$allowed = $options['allowed_mime'] ?? 'image/jpeg,image/png,image/webp';
		return array_map( 'trim', explode( ',', $allowed ) );
	}

	private function check_rate_limit(): bool {
		$ip = $this->get_client_ip();
		$key = 'widerrufsrecht_rate_limit_' . md5( $ip );
		$attempts = get_transient( $key );
		
		if ( false === $attempts ) {
			set_transient( $key, 1, 10 * MINUTE_IN_SECONDS );
			return true;
		}
		
		if ( $attempts >= 3 ) {
			return false;
		}
		
		set_transient( $key, $attempts + 1, 10 * MINUTE_IN_SECONDS );
		return true;
	}

	private function get_client_ip(): string {
		if ( function_exists( 'wc_get_customer_ip_address' ) ) {
			return wc_get_customer_ip_address();
		}
		return $_SERVER['REMOTE_ADDR'] ?? '';
	}

	private function process_form_data( array $post_data, array $files ): array|\WP_Error {
		$data = array();

		// Sanitize basic fields
		$data['name'] = sanitize_text_field( $post_data['customer_name'] ?? '' );
		$data['email'] = sanitize_email( $post_data['customer_email'] ?? '' );
		$data['reason'] = sanitize_textarea_field( $post_data['reason'] ?? '' );

		// Validate required fields
		if ( empty( $data['name'] ) || empty( $data['email'] ) ) {
			return new \WP_Error( 'missing_required', __( 'Name and email are required.', 'widerrufsrecht-button' ) );
		}

		if ( ! is_email( $data['email'] ) ) {
			return new \WP_Error( 'invalid_email', __( 'Please enter a valid email address.', 'widerrufsrecht-button' ) );
		}

		// Handle order verification
		$data['order_id'] = $this->verify_order_access( $post_data );

		// Process file uploads
		$data['attachment_ids'] = $this->process_file_uploads( $files );

		return $data;
	}

	private function verify_order_access( array $post_data ): int {
		// If verified order from URL
		if ( ! empty( $post_data['verified_order'] ) ) {
			return absint( $post_data['verified_order'] );
		}

		// Guest verification required
		if ( ! empty( $post_data['verify_order_id'] ) && ! empty( $post_data['verify_billing_email'] ) ) {
			$order_id = absint( $post_data['verify_order_id'] );
			$billing_email = sanitize_email( $post_data['verify_billing_email'] );
			
			$order = wc_get_order( $order_id );
			if ( $order && $order->get_billing_email() === $billing_email ) {
				return $order_id;
			}
		}

		// Optional order ID (no verification)
		if ( ! empty( $post_data['order_id'] ) ) {
			return absint( $post_data['order_id'] );
		}

		return 0;
	}

	private function process_file_uploads( array $files ): array {
		if ( empty( $files['attachments'] ) ) {
			return array();
		}

		$options = get_option( 'widerrufsrecht_button_options', array() );
		$max_files = (int) ( $options['max_files'] ?? 3 );
		$max_size = (int) ( $options['max_file_size_mb'] ?? 5 ) * 1024 * 1024; // Convert to bytes
		$allowed_types = $this->get_allowed_mime_types( $options );
		
		$attachment_ids = array();
		$upload_files = $files['attachments'];
		
		// Normalize file array structure
		if ( ! is_array( $upload_files['name'] ) ) {
			$upload_files = array(
				'name'     => array( $upload_files['name'] ),
				'type'     => array( $upload_files['type'] ),
				'tmp_name' => array( $upload_files['tmp_name'] ),
				'error'    => array( $upload_files['error'] ),
				'size'     => array( $upload_files['size'] ),
			);
		}

		$file_count = count( array_filter( $upload_files['name'] ) );
		if ( $file_count > $max_files ) {
			return array(); // Skip all files if too many
		}

		foreach ( $upload_files['name'] as $key => $name ) {
			if ( empty( $name ) || $upload_files['error'][ $key ] !== UPLOAD_ERR_OK ) {
				continue;
			}

			// Validate file size
			if ( $upload_files['size'][ $key ] > $max_size ) {
				continue;
			}

			// Validate file type
			$file_type = wp_check_filetype( $name );
			if ( ! in_array( $file_type['type'], $allowed_types, true ) ) {
				continue;
			}

			// Upload file
			$upload = wp_handle_upload(
				array(
					'name'     => $upload_files['name'][ $key ],
					'type'     => $upload_files['type'][ $key ],
					'tmp_name' => $upload_files['tmp_name'][ $key ],
					'error'    => $upload_files['error'][ $key ],
					'size'     => $upload_files['size'][ $key ],
				),
				array( 'test_form' => false )
			);

			if ( ! isset( $upload['error'] ) ) {
				$attachment_id = wp_insert_attachment(
					array(
						'post_mime_type' => $upload['type'],
						'post_title'     => sanitize_file_name( $name ),
						'post_content'   => '',
						'post_status'    => 'inherit',
					),
					$upload['file']
				);

				if ( $attachment_id ) {
					require_once ABSPATH . 'wp-admin/includes/image.php';
					wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $upload['file'] ) );
					$attachment_ids[] = $attachment_id;
				}
			}
		}

		return $attachment_ids;
	}

	private function create_log_entry( array $submission_data ): array {
		return array(
			'id'             => wp_generate_uuid4(),
			'ts'             => current_time( 'mysql' ),
			'name'           => $submission_data['name'],
			'email'          => $submission_data['email'],
			'order_id'       => $submission_data['order_id'],
			'reason'         => $submission_data['reason'],
			'channel'        => 'online_form',
			'ip'             => $this->get_client_ip(),
			'attachment_ids' => $submission_data['attachment_ids'],
			'sent_ok'        => false, // Will be updated after email attempt
		);
	}

	private function send_acknowledgement_email( array $log_entry ): bool {
		$acknowledgement = new \DKT\Widerrufsrecht\Emails\Acknowledgement();
		return $acknowledgement->send_acknowledgement( 
			$log_entry['email'], 
			$log_entry['order_id'], 
			$log_entry['name'], 
			$log_entry['email'], 
			$log_entry['ts'],
			$log_entry['attachment_ids']
		);
	}

	private function save_to_log( array $log_entry ): void {
		$log = get_option( 'widerrufsrecht_button_log', array() );
		$log[] = $log_entry;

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

	/**
	 * Handle AJAX form submission
	 */
	public function handle_ajax_submission(): void {
		// Verify nonce
		if ( ! check_ajax_referer( 'widerruf_form_submit', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'widerrufsrecht-button' ) ) );
		}

		// Rate limiting
		$ip = $this->get_client_ip();
		$rate_key = 'withdrawal_rate_' . md5( $ip );
		$attempts = get_transient( $rate_key ) ?: 0;

		if ( $attempts >= 5 ) {
			wp_send_json_error( array( 'message' => __( 'Too many requests. Please try again later.', 'widerrufsrecht-button' ) ) );
		}

		// Process the submission
		try {
			$submission_data = $this->validate_form_data( $_POST );
			$submission_data['attachment_ids'] = $this->process_file_uploads( $_FILES );

			$log_entry = $this->create_log_entry( $submission_data );
			$email_sent = $this->send_acknowledgement_email( $log_entry );
			
			$log_entry['sent_ok'] = $email_sent;
			$this->save_to_log( $log_entry );

			// Update rate limiting
			set_transient( $rate_key, $attempts + 1, HOUR_IN_SECONDS );

			wp_send_json_success( array(
				'message' => sprintf(
					__( 'Your withdrawal request has been submitted successfully. Request ID: %s', 'widerrufsrecht-button' ),
					$log_entry['id']
				),
				'request_id' => $log_entry['id'],
				'timestamp' => $log_entry['ts']
			) );

		} catch ( \Exception $e ) {
			// Log the error
			error_log( 'Withdrawal form submission error: ' . $e->getMessage() );
			
			wp_send_json_error( array( 
				'message' => __( 'An error occurred while processing your request. Please try again.', 'widerrufsrecht-button' )
			) );
		}
	}
}