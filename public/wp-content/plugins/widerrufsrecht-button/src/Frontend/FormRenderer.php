<?php
/**
 * Full withdrawal form renderer with prefill and image uploads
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
		$this->enqueue_assets();
		
		// Check for success message
		if ( isset( $_GET['withdrawal_success'] ) && wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'withdrawal_success' ) ) {
			return $this->render_success_message();
		}

		$prefill_data = $this->get_prefill_data();
		$show_guest_verification = $this->should_show_guest_verification( $prefill_data );

		ob_start();
		?>
		<div class="wr-form-container">
			<div class="withdrawal-form-header">
				<h2><?php esc_html_e( 'Withdrawal Request', 'widerrufsrecht-button' ); ?></h2>
				<p><?php esc_html_e( 'Submit your withdrawal request with optional supporting documents.', 'widerrufsrecht-button' ); ?></p>
			</div>

			<form class="withdrawal-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<?php wp_nonce_field( 'widerruf_submit', 'widerruf_nonce' ); ?>
				<input type="hidden" name="action" value="widerruf_submit">

				<div class="form-messages" style="display: none;" role="alert"></div>

				<?php if ( $show_guest_verification ) : ?>
				<fieldset class="form-section guest-verification">
					<legend><?php esc_html_e( 'Order Verification', 'widerrufsrecht-button' ); ?></legend>
					<p class="form-description">
						<?php esc_html_e( 'Please enter your order details to verify your identity.', 'widerrufsrecht-button' ); ?>
					</p>
					
					<div class="wr-field">
						<label for="guest_order_id">
							<?php esc_html_e( 'Order Number', 'widerrufsrecht-button' ); ?>
							<span class="required">*</span>
						</label>
						<input type="number" id="guest_order_id" name="guest_order_id" class="wr-input" required 
							   value="<?php echo esc_attr( $prefill_data['order_id'] ?? '' ); ?>"
							   placeholder="<?php esc_attr_e( 'Enter order number', 'widerrufsrecht-button' ); ?>"
							   data-placeholder="<?php esc_attr_e( 'Enter order number', 'widerrufsrecht-button' ); ?>" />
					</div>
					<div class="wr-field">
						<label for="guest_billing_email">
							<?php esc_html_e( 'Billing Email', 'widerrufsrecht-button' ); ?>
							<span class="required">*</span>
						</label>
						<input type="email" id="guest_billing_email" name="guest_billing_email" class="wr-input" required 
							   placeholder="<?php esc_attr_e( 'Enter billing email', 'widerrufsrecht-button' ); ?>"
							   data-placeholder="<?php esc_attr_e( 'Enter billing email', 'widerrufsrecht-button' ); ?>" />
					</div>
				</fieldset>
				<?php endif; ?>

				<fieldset class="form-section contact-info">
					<legend><?php esc_html_e( 'Contact Information', 'widerrufsrecht-button' ); ?></legend>
					
					<div class="wr-field">
						<label for="customer_name">
							<?php esc_html_e( 'Full Name', 'widerrufsrecht-button' ); ?>
							<span class="required">*</span>
						</label>
						<input type="text" id="customer_name" name="customer_name" class="wr-input" required 
							   value="<?php echo esc_attr( $prefill_data['name'] ?? '' ); ?>"
							   placeholder="<?php esc_attr_e( 'Enter your full name', 'widerrufsrecht-button' ); ?>"
							   data-placeholder="<?php esc_attr_e( 'Enter your full name', 'widerrufsrecht-button' ); ?>" />
					</div>
					<div class="wr-field">
						<label for="customer_email">
							<?php esc_html_e( 'Email Address', 'widerrufsrecht-button' ); ?>
							<span class="required">*</span>
						</label>
						<input type="email" id="customer_email" name="customer_email" class="wr-input" required 
							   value="<?php echo esc_attr( $prefill_data['email'] ?? '' ); ?>"
							   placeholder="<?php esc_attr_e( 'Enter your email address', 'widerrufsrecht-button' ); ?>"
							   data-placeholder="<?php esc_attr_e( 'Enter your email address', 'widerrufsrecht-button' ); ?>" />
					</div>
				</fieldset>

				<?php if ( ! empty( $prefill_data['order_id'] ) && ! $show_guest_verification ) : ?>
				<input type="hidden" name="order_id" value="<?php echo esc_attr( $prefill_data['order_id'] ); ?>" />
				
				<fieldset class="form-section order-details">
					<legend><?php esc_html_e( 'Order Details', 'widerrufsrecht-button' ); ?></legend>
					<div class="order-summary">
						<p><strong><?php esc_html_e( 'Order Number:', 'widerrufsrecht-button' ); ?></strong> #<?php echo esc_html( $prefill_data['order_id'] ); ?></p>
						<?php if ( ! empty( $prefill_data['order_date'] ) ) : ?>
						<p><strong><?php esc_html_e( 'Order Date:', 'widerrufsrecht-button' ); ?></strong> <?php echo esc_html( $prefill_data['order_date'] ); ?></p>
						<?php endif; ?>
					</div>
				</fieldset>
				<?php endif; ?>

				<fieldset class="form-section withdrawal-reason">
					<legend><?php esc_html_e( 'Withdrawal Reason', 'widerrufsrecht-button' ); ?></legend>
					<div class="wr-field">
						<label for="withdrawal_reason">
							<?php esc_html_e( 'Reason (optional)', 'widerrufsrecht-button' ); ?>
						</label>
						<textarea id="withdrawal_reason" name="withdrawal_reason" class="wr-input" rows="4" 
								  placeholder="<?php esc_attr_e( 'Please describe your reason for withdrawal...', 'widerrufsrecht-button' ); ?>"
								  data-placeholder="<?php esc_attr_e( 'Please describe your reason for withdrawal...', 'widerrufsrecht-button' ); ?>"></textarea>
					</div>
				</fieldset>

				<fieldset class="form-section file-uploads">
					<legend><?php esc_html_e( 'Supporting Documents', 'widerrufsrecht-button' ); ?></legend>
					<p class="form-description">
						<?php printf( 
							esc_html__( 'Upload up to %d images (max %dMB each) to support your withdrawal request.', 'widerrufsrecht-button' ),
							(int) ( get_option( 'widerrufsrecht_button_options', array() )['max_files'] ?? 3 ),
							(int) ( get_option( 'widerrufsrecht_button_options', array() )['max_file_size_mb'] ?? 5 )
						); ?>
					</p>
					
					<div class="wr-field">
						<label for="wr_image_1" class="wr-upload-btn">
							<?php esc_html_e( 'Upload Image 1', 'widerrufsrecht-button' ); ?>
						</label>
						<input type="file" id="wr_image_1" name="withdrawal_files[]" accept="image/*" style="position: absolute; left: -9999px;" />
						<div class="wr-upload-preview" id="wr_preview_1"></div>
					</div>
					
					<div class="wr-field">
						<label for="wr_image_2" class="wr-upload-btn">
							<?php esc_html_e( 'Upload Image 2', 'widerrufsrecht-button' ); ?>
						</label>
						<input type="file" id="wr_image_2" name="withdrawal_files[]" accept="image/*" style="position: absolute; left: -9999px;" />
						<div class="wr-upload-preview" id="wr_preview_2"></div>
					</div>
					
					<div class="wr-field">
						<label for="wr_image_3" class="wr-upload-btn">
							<?php esc_html_e( 'Upload Image 3', 'widerrufsrecht-button' ); ?>
						</label>
						<input type="file" id="wr_image_3" name="withdrawal_files[]" accept="image/*" style="position: absolute; left: -9999px;" />
						<div class="wr-upload-preview" id="wr_preview_3"></div>
					</div>
					
					<div id="file-requirements" class="file-requirements">
						<?php
						$options = get_option( 'widerrufsrecht_button_options', array() );
						$allowed_mimes = $this->get_allowed_mimes( $options );
						$allowed_types = array_map( function( $mime ) {
							return strtoupper( str_replace( 'image/', '', $mime ) );
						}, $allowed_mimes );
						?>
						<small>
							<?php printf(
								esc_html__( 'Supported formats: %s. Maximum size: %dMB per file.', 'widerrufsrecht-button' ),
								implode( ', ', $allowed_types ),
								(int) ( $options['max_file_size_mb'] ?? 5 )
							); ?>
						</small>
					</div>
				</fieldset>

				<div class="form-submit">
					<button type="submit" class="submit-button">
						<?php esc_html_e( 'Submit Withdrawal Request', 'widerrufsrecht-button' ); ?>
					</button>
					<p class="submit-notice">
						<small><?php esc_html_e( 'You will receive a confirmation email after submitting your request.', 'widerrufsrecht-button' ); ?></small>
					</p>
				</div>
			</form>
		</div>
		<?php
		return ob_get_clean();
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
		// Verify nonce
		if ( ! wp_verify_nonce( $_POST['widerruf_nonce'] ?? '', 'widerruf_submit' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'widerrufsrecht-button' ), 400 );
		}

		// Rate limiting
		$ip = $this->get_client_ip();
		$rate_key = 'withdrawal_rate_' . md5( $ip );
		$submissions = get_transient( $rate_key ) ?: 0;

		if ( $submissions >= 3 ) {
			wp_die( esc_html__( 'Too many submissions. Please try again in 10 minutes.', 'widerrufsrecht-button' ), 429 );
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
		$data = array();

		// Basic fields
		$data['name'] = sanitize_text_field( $post_data['customer_name'] ?? '' );
		$data['email'] = sanitize_email( $post_data['customer_email'] ?? '' );
		$data['reason'] = sanitize_textarea_field( $post_data['withdrawal_reason'] ?? '' );
		$data['order_id'] = absint( $post_data['order_id'] ?? $post_data['guest_order_id'] ?? 0 );

		// Validation
		if ( empty( $data['name'] ) ) {
			throw new \InvalidArgumentException( __( 'Name is required.', 'widerrufsrecht-button' ) );
		}

		if ( ! is_email( $data['email'] ) ) {
			throw new \InvalidArgumentException( __( 'Valid email is required.', 'widerrufsrecht-button' ) );
		}

		// Guest verification if needed
		if ( ! empty( $post_data['guest_order_id'] ) && ! empty( $post_data['guest_billing_email'] ) ) {
			$guest_email = sanitize_email( $post_data['guest_billing_email'] );
			$order = wc_get_order( $data['order_id'] );
			
			if ( ! $order || $order->get_billing_email() !== $guest_email ) {
				throw new \InvalidArgumentException( __( 'Order verification failed.', 'widerrufsrecht-button' ) );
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
		$max_size = (int) ( $options['max_file_size_mb'] ?? 5 ) * 1024 * 1024;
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

			// Validate file size
			if ( $files['withdrawal_files']['size'][$key] > $max_size ) {
				throw new \InvalidArgumentException( __( 'File is too large.', 'widerrufsrecht-button' ) );
			}

			// Validate file type
			$file_type = wp_check_filetype( $name );
			if ( ! in_array( $file_type['type'], $allowed_mimes, true ) ) {
				throw new \InvalidArgumentException( __( 'Invalid file type.', 'widerrufsrecht-button' ) );
			}

			// Process upload
			$file_array = array(
				'name'     => $files['withdrawal_files']['name'][$key],
				'type'     => $files['withdrawal_files']['type'][$key],
				'tmp_name' => $files['withdrawal_files']['tmp_name'][$key],
				'error'    => $files['withdrawal_files']['error'][$key],
				'size'     => $files['withdrawal_files']['size'][$key],
			);

			$upload = wp_handle_upload( $file_array, array( 'test_form' => false ) );
			
			if ( isset( $upload['error'] ) ) {
				throw new \InvalidArgumentException( $upload['error'] );
			}

			$attachment_id = wp_insert_attachment(
				array(
					'guid'           => $upload['url'],
					'post_mime_type' => $upload['type'],
					'post_title'     => sanitize_file_name( $name ),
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
	 * Generate secure withdrawal URL
	 */
	public static function get_withdrawal_url( int $order_id ): string {
		$options = get_option( 'widerrufsrecht_button_options', array() );
		$page_id = $options['form_page_id'] ?? 0;
		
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

		// Fallback to current page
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