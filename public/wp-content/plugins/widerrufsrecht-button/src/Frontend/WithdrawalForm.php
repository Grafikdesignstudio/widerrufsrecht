<?php
/**
 * Widerrufsformular
 *
 * @package DKT\Widerrufsrecht\Frontend
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Frontend;

class WithdrawalForm {

	public function init(): void {
		error_log( 'WithdrawalForm::init() called - registering hooks' );
		
		// SIMPLIFIED: Remove problematic hooks, use direct processing instead
		// Removed: template_redirect, wp, init hooks that caused timing issues
		
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_shortcode( 'withdrawal_form', array( $this, 'render_form' ) );
		add_shortcode( 'widerrufsformular', array( $this, 'render_simple_form' ) );
		add_shortcode( 'widerrufsrecht_form', array( $this, 'render_unified_form' ) );
		error_log( 'WithdrawalForm::init() completed - hooks registered (simplified)' );
	}
	
	public function __construct() {
		// Auto-initialize when class is instantiated
		$this->init();
	}

	public function enqueue_scripts(): void {
		if ( ! $this->should_load_scripts() ) {
			return;
		}

		wp_enqueue_script( 'jquery' );

		// Registriere und lade eigenes Stylesheet
		wp_register_style( 'withdrawal-form', false );
		wp_enqueue_style( 'withdrawal-form' );
		wp_add_inline_style( 'withdrawal-form', $this->get_form_styles() );

		// JavaScript direkt inline
		wp_add_inline_script( 'jquery', $this->get_form_script() );
	}

	private function should_load_scripts(): bool {
		global $post;

		// Lade immer wenn wir im Frontend sind und WithdrawalForm möglicherweise gerendert wird
		if ( is_admin() ) {
			return false;
		}

		// Lade auf Account-Seiten (für withdrawal endpoint)
		if ( is_wc_endpoint_url( 'withdrawal' ) ) {
			return true;
		}

		// Lade auf Seiten mit dem Shortcode
		if ( $post && ( has_shortcode( $post->post_content, 'withdrawal_form' ) || has_shortcode( $post->post_content, 'widerrufsformular' ) ) ) {
			return true;
		}

		return false;
	}

	private function ensure_styles_loaded(): void {
		// Only load styles if headers not sent to avoid conflicts
		if ( headers_sent() ) {
			return;
		}

		// Registriere und lade Styles direkt wenn noch nicht geladen
		if ( ! wp_style_is( 'withdrawal-form', 'enqueued' ) ) {
			wp_register_style( 'withdrawal-form', false );
			wp_enqueue_style( 'withdrawal-form' );
			wp_add_inline_style( 'withdrawal-form', $this->get_form_styles() );
		}

		// JavaScript auch laden
		if ( ! wp_script_is( 'withdrawal-form-js', 'enqueued' ) ) {
			wp_enqueue_script( 'jquery' );
			wp_register_script( 'withdrawal-form-js', false, array( 'jquery' ) );
			wp_enqueue_script( 'withdrawal-form-js' );
			wp_add_inline_script( 'withdrawal-form-js', $this->get_form_script() );
		}
	}

	private function process_withdrawal_directly( array $post_data ): void {
		error_log( 'WithdrawalForm: process_withdrawal_directly() called' );
		
		// Handle file uploads
		$uploaded_files = array();
		if ( ! empty( $_FILES['withdrawal_images']['name'][0] ) ) {
			$upload_dir = wp_upload_dir();
			$withdrawal_dir = $upload_dir['basedir'] . '/withdrawal-attachments/';
			
			if ( ! file_exists( $withdrawal_dir ) ) {
				wp_mkdir_p( $withdrawal_dir );
			}
			
			for ( $i = 0; $i < count( $_FILES['withdrawal_images']['name'] ); $i++ ) {
				if ( $_FILES['withdrawal_images']['error'][$i] === UPLOAD_ERR_OK ) {
					$file_name = sanitize_file_name( $_FILES['withdrawal_images']['name'][$i] );
					$file_tmp = $_FILES['withdrawal_images']['tmp_name'][$i];
					$file_size = $_FILES['withdrawal_images']['size'][$i];
					
					// File size check (max 5MB)
					if ( $file_size > 5 * 1024 * 1024 ) {
						continue;
					}
					
					// File type check
					$allowed_types = array( 'jpg', 'jpeg', 'png', 'gif', 'pdf' );
					$file_ext = strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) );
					if ( ! in_array( $file_ext, $allowed_types ) ) {
						continue;
					}
					
					// Generate unique filename
					$unique_name = time() . '_' . uniqid() . '_' . $file_name;
					$file_path = $withdrawal_dir . $unique_name;
					
					if ( move_uploaded_file( $file_tmp, $file_path ) ) {
						$uploaded_files[] = array(
							'original_name' => $file_name,
							'file_path' => $file_path,
							'file_url' => $upload_dir['baseurl'] . '/withdrawal-attachments/' . $unique_name,
							'file_size' => $file_size,
						);
					}
				}
			}
		}
		
		// Sanitize data (similar to simple form)
		$data = array(
			'customer_name'     => sanitize_text_field( $post_data['customer_name'] ?? '' ),
			'customer_email'    => sanitize_email( $post_data['customer_email'] ?? '' ),
			'street'           => sanitize_text_field( $post_data['street'] ?? '' ),
			'house_number'     => sanitize_text_field( $post_data['house_number'] ?? '' ),
			'postal_code'      => sanitize_text_field( $post_data['postal_code'] ?? '' ),
			'city'            => sanitize_text_field( $post_data['city'] ?? '' ),
			'country'         => sanitize_text_field( $post_data['country'] ?? 'DE' ),
			'withdrawal_reason' => sanitize_textarea_field( $post_data['withdrawal_reason'] ?? '' ),
			'digital_signature' => sanitize_text_field( $post_data['digital_signature'] ?? '' ),
			'uploaded_files'   => $uploaded_files,
			'timestamp'       => current_time( 'mysql' ),
			'order_id'        => absint( $post_data['order_id'] ?? 0 ),
		);
		
		// Validate required fields
		if ( empty( $data['customer_name'] ) || empty( $data['customer_email'] ) || empty( $data['digital_signature'] ) ) {
			wp_die( 'Bitte füllen Sie alle Pflichtfelder aus.' );
		}
		
		if ( ! is_email( $data['customer_email'] ) ) {
			wp_die( 'Bitte geben Sie eine gültige E-Mail-Adresse ein.' );
		}
		
		// Save to database (simplified)
		$logs = get_option( 'withdrawal_logs', array() );
		$logs[] = $data;
		update_option( 'withdrawal_logs', $logs );
		
		// Send confirmation email
		$this->send_withdrawal_confirmation_email( $data );
		
		error_log( 'WithdrawalForm: Withdrawal processed successfully for ' . $data['customer_email'] );
	}

	public function handle_form_submission(): void {
		// Prevent multiple processing of the same request
		static $processed = false;
		if ( $processed ) {
			return;
		}
		
		// SECURITY FIX: Define $is_get variable at the very beginning to prevent undefined variable error
		$is_get = $_SERVER['REQUEST_METHOD'] === 'GET';
		
		// Debug logging to see if this is called
		error_log( 'WithdrawalForm::handle_form_submission() called. REQUEST_METHOD: ' . $_SERVER['REQUEST_METHOD'] );
		error_log( 'REQUEST_URI: ' . $_SERVER['REQUEST_URI'] );
		
		// CRITICAL FIX: Check if this is a withdrawal form submission by looking at POST data
		$is_post_request = $_SERVER['REQUEST_METHOD'] === 'POST';
		$has_withdrawal_data = isset( $_POST['customer_name'] ) || isset( $_POST['withdrawal_nonce'] );
		
		error_log( 'Is POST request: ' . ( $is_post_request ? 'yes' : 'no' ) );
		error_log( 'Has withdrawal data: ' . ( $has_withdrawal_data ? 'yes' : 'no' ) );
		
		// Debug: Log all POST keys
		if ( $is_post_request ) {
			error_log( 'POST keys: ' . implode( ', ', array_keys( $_POST ) ) );
		}
		
		// Only process if this is a POST request with withdrawal form data
		if ( ! $is_post_request || ! $has_withdrawal_data ) {
			return;
		}
		
		// Mark as processed
		$processed = true;
		
		// SECURITY FIX: Remove debug logging of personal data
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG && current_user_can( 'manage_options' ) ) {
			error_log( 'WITHDRAWAL FORM: Form data received (sanitized debug for admin only)' );
		}
		
		// SECURITY FIX: Remove unnecessary debug logging
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG && current_user_can( 'manage_options' ) ) {
			error_log( 'WITHDRAWAL FORM: Processing submission (admin debug only)' );
		}

		// For GET requests, copy data to $_POST to maintain compatibility
		if ( $is_get ) {
			$_POST = array_merge( $_POST, $_GET );
		}

		// Prevent header modification if headers already sent
		if ( headers_sent() ) {
			return;
		}

		// Einfache Nonce-Prüfung
		if ( ! wp_verify_nonce( $_POST['withdrawal_nonce'] ?? '', 'withdrawal' ) ) {
			wp_die( 'Sicherheitsprüfung fehlgeschlagen. Bitte versuchen Sie es erneut.' );
		}

		// Daten extrahieren und validieren
		$data = array(
			'customer_name'     => sanitize_text_field( $_POST['customer_name'] ?? '' ),
			'customer_email'    => sanitize_email( $_POST['customer_email'] ?? '' ),
			'order_id'          => absint( $_POST['order_id'] ?? 0 ),
			'withdrawal_reason' => sanitize_textarea_field( $_POST['withdrawal_reason'] ?? '' ),
			// Adressfelder
			'street'            => sanitize_text_field( $_POST['street'] ?? '' ),
			'house_number'      => sanitize_text_field( $_POST['house_number'] ?? '' ),
			'postal_code'       => sanitize_text_field( $_POST['postal_code'] ?? '' ),
			'city'              => sanitize_text_field( $_POST['city'] ?? '' ),
			'country'           => sanitize_text_field( $_POST['country'] ?? '' ),
			// Rückerstattungsart
			'refund_type'       => sanitize_text_field( $_POST['refund_type'] ?? '' ),
			// Digitale Unterschrift
			'digital_signature' => sanitize_text_field( $_POST['digital_signature'] ?? '' ),
		);

		// Einfache Validierung
		$required_fields = array(
			'customer_name'     => 'Name',
			'customer_email'    => 'E-Mail-Adresse',
			'street'            => 'Straße',
			'house_number'      => 'Hausnummer',
			'postal_code'       => 'PLZ',
			'city'              => 'Stadt',
			'country'           => 'Land',
			'refund_type'       => 'Art der Rückerstattung',
			'digital_signature' => 'Digitale Unterschrift',
		);

		foreach ( $required_fields as $field => $label ) {
			if ( empty( $data[ $field ] ) ) {
				wp_die( "Pflichtfeld fehlt: $label" );
			}
		}

		if ( ! is_email( $data['customer_email'] ) ) {
			wp_die( 'Bitte geben Sie eine gültige E-Mail-Adresse ein.' );
		}

		// Bilder-Upload verarbeiten
		$uploaded_files         = $this->handle_file_uploads();
		$data['uploaded_files'] = $uploaded_files;

		// Widerruf verarbeiten
		$this->process_withdrawal( $data );
	}

	private function handle_file_uploads(): array {
		$uploaded_files = array();

		// Lade WordPress Upload-Funktionen
		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		// Verarbeite bis zu 3 Bild-Uploads
		for ( $i = 1; $i <= 3; $i++ ) {
			$file_key = "withdrawal_image_$i";

			if ( ! empty( $_FILES[ $file_key ]['name'] ) ) {
				// SECURITY: Validate file upload first
				$validation = \DKT\Widerrufsrecht\Security\SecurityValidator::validate_file_upload( $_FILES[ $file_key ] );
				if ( ! $validation['valid'] ) {
					// Skip invalid files - consider logging this
					continue;
				}

				$upload = wp_handle_upload( $_FILES[ $file_key ], array( 'test_form' => false ) );

				if ( ! isset( $upload['error'] ) ) {
					$uploaded_files[] = array(
						'url'  => $upload['url'],
						'file' => $upload['file'],
						'type' => $upload['type'],
					);
				}
			}
		}

		return $uploaded_files;
	}

	private function process_withdrawal( array $data ): void {
		// Log-Eintrag erstellen
		$log_entry = array(
			'id'            => wp_generate_uuid4(),
			'timestamp'     => current_time( 'mysql' ),
			'customer_data' => $data,
			'ip'            => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
			'status'        => 'submitted',
		);

		// In Datenbank oder Log-Datei speichern
		$this->save_withdrawal_log( $log_entry );

		// E-Mail senden (falls gewünscht)
		$this->send_confirmation_email( $data );

		// Weiterleitung zur konfigurierten Erfolgsseite oder Erfolgsmeldung
		// Nur redirecten wenn Headers noch nicht gesendet wurden
		if ( headers_sent() ) {
			return;
		}

		$options         = get_option( 'widerrufsrecht_button_options', array() );
		$success_page_id = $options['success_page_id'] ?? 0;

		if ( $success_page_id > 0 && get_post_status( $success_page_id ) === 'publish' ) {
			// Zur konfigurierten Erfolgsseite weiterleiten
			wp_redirect( get_permalink( $success_page_id ) );
		} else {
			// VERBESSERTE LÖSUNG: Zurück zur FORMULAR-Seite (nicht HTTP_REFERER)
			// Finde die Seite mit dem withdrawal_form Shortcode
			$form_page = $this->find_withdrawal_form_page();
			
			if ( $form_page ) {
				$redirect_url = add_query_arg( 'withdrawal', 'success', get_permalink( $form_page->ID ) );
			} else {
				// Fallback: Verwende aktuelle Seite falls Formular-Seite nicht gefunden
				$current_url = home_url( $_SERVER['REQUEST_URI'] ?? '/' );
				$current_url = remove_query_arg( array( 'withdrawal', 'withdrawal_success' ), $current_url );
				$redirect_url = add_query_arg( 'withdrawal', 'success', $current_url );
			}
			
			wp_redirect( $redirect_url );
		}
		exit;
	}

	private function find_withdrawal_form_page() {
		// Suche nach Seiten, die das withdrawal_form Shortcode enthalten
		$pages = get_posts( array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			's'              => '[withdrawal_form',
			'meta_query'     => array(
				'relation' => 'OR',
				array(
					'key'     => '_wp_page_template',
					'compare' => 'EXISTS'
				),
			)
		) );

		foreach ( $pages as $page ) {
			if ( has_shortcode( $page->post_content, 'withdrawal_form' ) ) {
				return $page;
			}
		}

		// Fallback: Suche nach Seiten mit "widerruf" im Titel oder Slug
		$fallback_pages = get_posts( array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'meta_query'     => array(
				array(
					'key'     => 'post_title',
					'value'   => 'widerruf',
					'compare' => 'LIKE'
				),
			)
		) );

		return $fallback_pages ? $fallback_pages[0] : null;
	}

	private function save_withdrawal_log( array $log_entry ): void {
		// Einfache Lösung: In wp_options speichern
		$logs   = get_option( 'withdrawal_logs', array() );
		$logs[] = $log_entry;

		// Nur die letzten 1000 Einträge behalten
		if ( count( $logs ) > 1000 ) {
			$logs = array_slice( $logs, -1000 );
		}

		update_option( 'withdrawal_logs', $logs );
	}

	private function send_confirmation_email( array $data ): void {
		$subject = 'Widerrufsbestätigung';
		$message = sprintf(
			"Hallo %s,\n\nhiermit bestätigen wir den Eingang Ihres Widerrufs.\n\n" .
			"Bestellung: #%d\n" .
			"Zeitpunkt: %s\n" .
			"Rückerstattung: %s\n" .
			"Digitale Unterschrift: %s\n\n" .
			"Mit freundlichen Grüßen\n" .
			'Ihr Team',
			$data['customer_name'],
			$data['order_id'],
			current_time( 'd.m.Y H:i' ),
			$data['refund_type'] === 'voucher' ? 'Gutschein' : 'Geld zurück',
			$data['digital_signature']
		);

		wp_mail( $data['customer_email'], $subject, $message );
	}

	private function get_order_data( int $order_id ): array {
		// Debug logging
		error_log( 'WithdrawalForm::get_order_data() called with order_id: ' . $order_id );
		
		$default_data = array(
			'customer_name'  => '',
			'customer_email' => '',
			'street'         => '',
			'house_number'   => '',
			'postal_code'    => '',
			'city'           => '',
			'country'        => 'DE',
			'order_id'       => $order_id,
		);

		if ( ! $order_id || ! class_exists( 'WooCommerce' ) ) {
			error_log( 'WithdrawalForm::get_order_data() - No order_id or WooCommerce not available' );
			return $default_data;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			error_log( 'WithdrawalForm::get_order_data() - Order not found for ID: ' . $order_id );
			return $default_data;
		}
		
		error_log( 'WithdrawalForm::get_order_data() - Order found: ' . $order->get_order_number() );

		// Extrahiere Adressdaten
		$billing_address = $order->get_billing_address_1();
		$street_parts    = $this->parse_street_address( $billing_address );

		$order_data = array(
			'customer_name'  => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
			'customer_email' => $order->get_billing_email(),
			'street'         => $street_parts['street'],
			'house_number'   => $street_parts['house_number'],
			'postal_code'    => $order->get_billing_postcode(),
			'city'           => $order->get_billing_city(),
			'country'        => $order->get_billing_country() ?: 'DE',
			'order_id'       => $order_id,
		);
		
		error_log( 'WithdrawalForm::get_order_data() - Returning data: ' . json_encode( $order_data ) );
		
		return $order_data;
	}

	private function parse_street_address( string $address ): array {
		// Erweiterte Hausnummer-Patterns für verschiedene Formate
		$patterns = array(
			// Deutsches Format: "Musterstraße 123a"
			'/^(.+?)\s+(\d+[a-zA-Z]?)$/',
			// Österreichisches Format: "Karl-Heinz-Str. 67/8/3"
			'/^(.+?)\s+(\d+(?:\/\d+)*[a-zA-Z]?)$/',
			// Format mit Komma: "Musterstraße, 123"
			'/^(.+?),\s*(\d+[a-zA-Z]?)$/',
		);

		foreach ( $patterns as $pattern ) {
			if ( preg_match( $pattern, trim( $address ), $matches ) ) {
				return array(
					'street'       => trim( $matches[1] ),
					'house_number' => trim( $matches[2] ),
				);
			}
		}

		// Fallback: Alles als Straße
		return array(
			'street'       => $address,
			'house_number' => '',
		);
	}

	public function render_form( $atts = array() ): string {
		// UNIFIED: Use the complete template from the unified form
		// This ensures consistency between [withdrawal_form] and [widerrufsformular]
		return $this->render_simple_form( $atts );
	}
	
	public function render_form_old( $atts = array() ): string {
		// Generate unique instance ID for this form to prevent conflicts with multiple forms on same page
		static $form_instance = 0;
		$form_instance++;
		$unique_id = 'form_' . $form_instance . '_' . wp_rand( 1000, 9999 );
		
		// DIRECT PHP PROCESSING: Handle form submission directly (like the working simple form)
		if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['withdrawal_submit'] ) && isset( $_POST['withdrawal_nonce'] ) && wp_verify_nonce( $_POST['withdrawal_nonce'], 'withdrawal' ) ) {
			error_log( 'WithdrawalForm: Direct POST processing triggered' );
			
			// Process the withdrawal directly
			$this->process_withdrawal_directly( $_POST );
			
			// Redirect to success page
			// Clean URL without POST parameters
			$clean_url = strtok($_SERVER['REQUEST_URI'], '?');
			wp_redirect( add_query_arg( 'withdrawal', 'success', $clean_url ) );
			exit;
		}

		$atts = shortcode_atts(
			array(
				'order_id' => get_query_var( 'order_id', 0 ),
			),
			$atts
		);

		// Check for order ID from GlobalWithdrawalManager context
		if ( ! $atts['order_id'] ) {
			$atts['order_id'] = \DKT\Widerrufsrecht\Frontend\GlobalWithdrawalManager::get_current_order_id();
		}

		// Check for order_id in GET parameters
		if ( ! $atts['order_id'] && isset( $_GET['order_id'] ) ) {
			$atts['order_id'] = absint( $_GET['order_id'] );
		}

		// Note: Removed redirect logic to prevent "headers already sent" errors during shortcode rendering
		// Instead, show a message with link to My Account withdrawal endpoint for logged-in users

		// Erfolgsmeldung anzeigen
		if ( isset( $_GET['withdrawal'] ) && $_GET['withdrawal'] === 'success' ) {
			ob_start();
			?>
			<div class="withdrawal-success-inline">
				<div class="success-icon">✅</div>
				<h2>Widerruf erfolgreich eingereicht!</h2>
				<div class="success-content">
					<p><strong>Vielen Dank für Ihre Mitteilung.</strong></p>
					<p>Ihr Widerruf wurde erfolgreich entgegengenommen und wird nun bearbeitet.</p>
					<p>Sie erhalten in Kürze eine Bestätigungsmail an Ihre E-Mail-Adresse.</p>
				</div>
				<div class="success-actions">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="button button-primary">Zurück zur Startseite</a>
					<?php if ( class_exists( 'WooCommerce' ) && is_user_logged_in() ): ?>
						<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" class="button button-secondary">Zu Ihrem Konto</a>
					<?php endif; ?>
				</div>
			</div>
			<style>
				.withdrawal-success-inline {
					background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
					border: 2px solid #28a745;
					color: #155724;
					padding: 40px;
					border-radius: 12px;
					text-align: center;
					max-width: 600px;
					margin: 20px auto;
					box-shadow: 0 4px 12px rgba(40, 167, 69, 0.2);
				}
				.withdrawal-success-inline .success-icon {
					font-size: 60px;
					margin-bottom: 20px;
					display: block;
				}
				.withdrawal-success-inline h2 {
					color: #155724;
					margin-bottom: 20px;
					font-size: 24px;
					font-weight: 600;
				}
				.withdrawal-success-inline .success-content {
					margin-bottom: 30px;
				}
				.withdrawal-success-inline .success-content p {
					margin-bottom: 10px;
					line-height: 1.6;
				}
				.withdrawal-success-inline .success-actions {
					display: flex;
					gap: 15px;
					justify-content: center;
					flex-wrap: wrap;
				}
				.withdrawal-success-inline .button {
					display: inline-block;
					padding: 12px 24px;
					text-decoration: none;
					border-radius: 6px;
					font-weight: 600;
					transition: all 0.3s ease;
					border: none;
					cursor: pointer;
				}
				.withdrawal-success-inline .button-primary {
					background: #28a745;
					color: white;
				}
				.withdrawal-success-inline .button-primary:hover {
					background: #218838;
					color: white;
				}
				.withdrawal-success-inline .button-secondary {
					background: #6c757d;
					color: white;
				}
				.withdrawal-success-inline .button-secondary:hover {
					background: #545b62;
					color: white;
				}
				@media (max-width: 768px) {
					.withdrawal-success-inline {
						margin: 15px;
						padding: 25px;
					}
					.withdrawal-success-inline .success-actions {
						flex-direction: column;
					}
					.withdrawal-success-inline .button {
						width: 100%;
						text-align: center;
					}
				}
			</style>
			<?php
			return ob_get_clean();
		}

		// Bestelldaten laden falls order_id vorhanden
		$order_data = $this->get_order_data( absint( $atts['order_id'] ) );

		ob_start();
		?>
		<style type="text/css">
		<?php echo $this->get_form_styles(); ?>
		</style>
		<div class="withdrawal-form">
			<h2>Widerruf einreichen</h2>
			
			<?php echo $this->render_form_intro( $order_data ); ?>
			
			<form method="post" action="" class="withdrawal-form-simple" enctype="multipart/form-data">
				<?php wp_nonce_field( 'withdrawal', 'withdrawal_nonce', true, true ); ?>
				<input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr( $_SERVER['REQUEST_URI'] ); ?>" />
				
				<!-- Persönliche Daten -->
				<fieldset class="form-section">
					<legend>Persönliche Daten</legend>
					
					<div class="form-row">
						<div class="form-field">
							<label for="customer_name">VOLLSTÄNDIGER NAME <span style="color: #dc2626;">*</span></label>
							<input type="text" id="customer_name" name="customer_name" required 
									value="<?php echo esc_attr( $order_data['customer_name'] ); ?>"
									placeholder="Max Mustermann">
						</div>
						
						<div class="form-field">
							<label for="customer_email">E-MAIL-ADRESSE <span style="color: #dc2626;">*</span></label>
							<input type="email" id="customer_email" name="customer_email" required
									value="<?php echo esc_attr( $order_data['customer_email'] ); ?>"
									placeholder="max@example.com">
						</div>
					</div>
				</fieldset>

				<!-- Adresse -->
				<fieldset class="form-section">
					<legend>Adresse</legend>
					
					<div class="form-row">
						<div class="form-field">
							<label for="street">STRASSE <span style="color: #dc2626;">*</span></label>
							<input type="text" id="street" name="street" required
									value="<?php echo esc_attr( $order_data['street'] ); ?>"
									placeholder="Musterstraße">
						</div>
						
						<div class="form-field form-field-small">
							<label for="house_number">HAUSNUMMER <span style="color: #dc2626;">*</span></label>
							<input type="text" id="house_number" name="house_number" required
									value="<?php echo esc_attr( $order_data['house_number'] ); ?>"
									placeholder="123">
						</div>
					</div>
					
					<div class="form-row">
						<div class="form-field form-field-small">
							<label for="postal_code">PLZ <span style="color: #dc2626;">*</span></label>
							<input type="text" id="postal_code" name="postal_code" required
									value="<?php echo esc_attr( $order_data['postal_code'] ); ?>"
									placeholder="12345">
						</div>
						
						<div class="form-field">
							<label for="city">STADT <span style="color: #dc2626;">*</span></label>
							<input type="text" id="city" name="city" required
									value="<?php echo esc_attr( $order_data['city'] ); ?>"
									placeholder="Musterstadt">
						</div>
					</div>
					
					<div class="form-field">
						<label for="country">LAND <span style="color: #dc2626;">*</span></label>
						<select id="country" name="country" required>
							<option value="">Bitte wählen</option>
							<option value="AT" <?php selected( $order_data['country'], 'AT' ); ?>>Österreich</option>
							<option value="BE" <?php selected( $order_data['country'], 'BE' ); ?>>Belgien</option>
							<option value="BG" <?php selected( $order_data['country'], 'BG' ); ?>>Bulgarien</option>
							<option value="HR" <?php selected( $order_data['country'], 'HR' ); ?>>Kroatien</option>
							<option value="CY" <?php selected( $order_data['country'], 'CY' ); ?>>Zypern</option>
							<option value="CZ" <?php selected( $order_data['country'], 'CZ' ); ?>>Tschechien</option>
							<option value="DK" <?php selected( $order_data['country'], 'DK' ); ?>>Dänemark</option>
							<option value="EE" <?php selected( $order_data['country'], 'EE' ); ?>>Estland</option>
							<option value="FI" <?php selected( $order_data['country'], 'FI' ); ?>>Finnland</option>
							<option value="FR" <?php selected( $order_data['country'], 'FR' ); ?>>Frankreich</option>
							<option value="DE" <?php selected( $order_data['country'], 'DE' ); ?>>Deutschland</option>
							<option value="GR" <?php selected( $order_data['country'], 'GR' ); ?>>Griechenland</option>
							<option value="HU" <?php selected( $order_data['country'], 'HU' ); ?>>Ungarn</option>
							<option value="IE" <?php selected( $order_data['country'], 'IE' ); ?>>Irland</option>
							<option value="IT" <?php selected( $order_data['country'], 'IT' ); ?>>Italien</option>
							<option value="LV" <?php selected( $order_data['country'], 'LV' ); ?>>Lettland</option>
							<option value="LT" <?php selected( $order_data['country'], 'LT' ); ?>>Litauen</option>
							<option value="LU" <?php selected( $order_data['country'], 'LU' ); ?>>Luxemburg</option>
							<option value="MT" <?php selected( $order_data['country'], 'MT' ); ?>>Malta</option>
							<option value="NL" <?php selected( $order_data['country'], 'NL' ); ?>>Niederlande</option>
							<option value="PL" <?php selected( $order_data['country'], 'PL' ); ?>>Polen</option>
							<option value="PT" <?php selected( $order_data['country'], 'PT' ); ?>>Portugal</option>
							<option value="RO" <?php selected( $order_data['country'], 'RO' ); ?>>Rumänien</option>
							<option value="SK" <?php selected( $order_data['country'], 'SK' ); ?>>Slowakei</option>
							<option value="SI" <?php selected( $order_data['country'], 'SI' ); ?>>Slowenien</option>
							<option value="ES" <?php selected( $order_data['country'], 'ES' ); ?>>Spanien</option>
							<option value="SE" <?php selected( $order_data['country'], 'SE' ); ?>>Schweden</option>
							<option value="CH" <?php selected( $order_data['country'], 'CH' ); ?>>Schweiz</option>
						</select>
					</div>
				</fieldset>

				<!-- Bestellung -->
				<fieldset class="form-section">
					<legend>Bestellung</legend>
					
					<div class="form-field">
						<label for="order_id">Bestellnummer</label>
						<input type="number" id="order_id" name="order_id" value="<?php echo esc_attr( $atts['order_id'] ); ?>">
					</div>
					
					<div class="form-field">
						<label for="withdrawal_reason">Grund für Widerruf</label>
						<textarea id="withdrawal_reason" name="withdrawal_reason" rows="4" placeholder="Bitte beschreiben Sie kurz den Grund für Ihren Widerruf..."></textarea>
					</div>

					<div class="form-field">
						<label>Belege hochladen (optional)</label>
						<div class="upload-area" id="withdrawalUploadArea_<?php echo esc_attr( $unique_id ); ?>">
							<div class="upload-text">
								<strong>📎 Dateien hier hinziehen oder klicken zum Auswählen</strong><br>
								<small>Erlaubt: JPG, PNG, GIF, PDF (max. 5MB pro Datei, max. 5 Dateien)</small>
							</div>
							<input type="file" id="withdrawal_images_<?php echo esc_attr( $unique_id ); ?>" name="withdrawal_images[]" 
								   accept=".jpg,.jpeg,.png,.gif,.pdf" multiple style="display: none;">
						</div>
						<div id="filePreview_<?php echo esc_attr( $unique_id ); ?>" class="file-preview"></div>
					</div>
				</fieldset>

				<!-- Rückerstattung -->
				<fieldset class="form-section">
					<legend>Art der Rückerstattung</legend>
					
					<div class="radio-group">
						<label class="radio-label">
							<input type="radio" name="refund_type" value="money" checked required>
							<span>Geld zurück</span>
						</label>
						
						<label class="radio-label">
							<input type="radio" name="refund_type" value="voucher" required>
							<span>Gutschein</span>
						</label>
					</div>
				</fieldset>

				<!-- Bilder Upload -->
				<fieldset class="form-section">
					<legend>Bilder (optional)</legend>
					
					<div class="image-upload-grid">
						<div class="image-upload-box" data-input="withdrawal_image_1">
							<div class="upload-icon">
								<svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M14 2H6C5.46957 2 4.96086 2.21071 4.58579 2.58579C4.21071 2.96086 4 3.46957 4 4V20C4 20.5304 4.21071 21.0391 4.58579 21.4142C4.96086 21.7893 5.46957 22 6 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V8L14 2Z" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<polyline points="14,2 14,8 20,8" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<circle cx="10" cy="13" r="2" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<path d="M8 21L12 17L16 21" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
								</svg>
							</div>
							<div class="upload-text">Datei auswählen oder hier ablegen</div>
							<div class="upload-subtext">JPG, PNG, max 5MB</div>
							<input type="file" id="withdrawal_image_1" name="withdrawal_image_1" accept="image/*">
							<div class="file-name"></div>
						</div>
						
						<div class="image-upload-box" data-input="withdrawal_image_2">
							<div class="upload-icon">
								<svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M14 2H6C5.46957 2 4.96086 2.21071 4.58579 2.58579C4.21071 2.96086 4 3.46957 4 4V20C4 20.5304 4.21071 21.0391 4.58579 21.4142C4.96086 21.7893 5.46957 22 6 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V8L14 2Z" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<polyline points="14,2 14,8 20,8" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<circle cx="10" cy="13" r="2" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<path d="M8 21L12 17L16 21" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
								</svg>
							</div>
							<div class="upload-text">Datei auswählen oder hier ablegen</div>
							<div class="upload-subtext">JPG, PNG, max 5MB</div>
							<input type="file" id="withdrawal_image_2" name="withdrawal_image_2" accept="image/*">
							<div class="file-name"></div>
						</div>
						
						<div class="image-upload-box" data-input="withdrawal_image_3">
							<div class="upload-icon">
								<svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M14 2H6C5.46957 2 4.96086 2.21071 4.58579 2.58579C4.21071 2.96086 4 3.46957 4 4V20C4 20.5304 4.21071 21.0391 4.58579 21.4142C4.96086 21.7893 5.46957 22 6 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V8L14 2Z" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<polyline points="14,2 14,8 20,8" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<circle cx="10" cy="13" r="2" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<path d="M8 21L12 17L16 21" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
								</svg>
							</div>
							<div class="upload-text">Datei auswählen oder hier ablegen</div>
							<div class="upload-subtext">JPG, PNG, max 5MB</div>
							<input type="file" id="withdrawal_image_3" name="withdrawal_image_3" accept="image/*">
							<div class="file-name"></div>
						</div>
					</div>
				</fieldset>

				<!-- Digitale Unterschrift -->
				<fieldset class="form-section">
					<legend>Digitale Unterschrift</legend>
					
					<div class="form-field">
						<label for="signature_canvas_<?php echo esc_attr( $unique_id ); ?>">UNTERSCHRIFT <span style="color: #dc2626;">*</span></label>
						<div class="signature-container" data-unique-id="<?php echo esc_attr( $unique_id ); ?>">
							<canvas id="signature_canvas_<?php echo esc_attr( $unique_id ); ?>" class="withdrawal-signature-canvas" width="600" height="150" style="border: 1px solid #ccc; background: white; cursor: crosshair;"></canvas>
							<div class="signature-actions">
								<button type="button" id="clear_signature_<?php echo esc_attr( $unique_id ); ?>" class="signature-btn clear-signature-btn">Löschen</button>
								<span class="signature-help">Unterschreiben Sie mit Maus oder Finger</span>
							</div>
						</div>
						<input type="hidden" id="digital_signature_<?php echo esc_attr( $unique_id ); ?>" class="digital-signature-input" name="digital_signature" required>
						<small>Bitte unterschreiben Sie mit Maus, Touchpad oder Finger im Feld oben</small>
					</div>
				</fieldset>

				<!-- Bestätigung -->
				<fieldset class="form-section">
					<div class="form-field checkbox-field">
						<label class="checkbox-label">
							<input type="checkbox" id="withdrawal_confirmation" required>
							Hiermit erkläre ich verbindlich den Widerruf vom Kaufvertrag. Mir ist bewusst, dass diese Erklärung unwiderruflich ist. <span style="color: #dc2626;">*</span>
						</label>
					</div>
				</fieldset>

				<div class="form-actions">
					<button type="submit" name="withdrawal_submit" value="1" class="withdrawal-submit-btn">
						Widerruf verbindlich einreichen
					</button>
				</div>

				<div class="form-help">
					<p><small><span style="color: #dc2626;">*</span> Pflichtfelder</small></p>
				</div>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	private function render_form_intro( array $order_data ): string {
		$has_order_data = ! empty( $order_data['order_id'] );
		$is_logged_in   = is_user_logged_in();

		$intro_html = '<div class="withdrawal-form-intro">';

		if ( $has_order_data ) {
			// User has order data (came from My Orders or has order_id)
			$intro_html .= '
				<div class="intro-message intro-order">
					<p><strong>Bestellung gefunden!</strong><br>Ihre Bestelldaten wurden automatisch ausgefüllt.</p>
					<p><small>Bestellung #' . esc_html( $order_data['order_id'] ) . ' • ' . esc_html( $order_data['customer_name'] ) . '</small></p>
				</div>';
		} elseif ( $is_logged_in ) {
			// Logged in user without order data (came from global page)
			$my_orders_url = wc_get_page_permalink( 'myaccount' ) . 'orders/';
			$intro_html   .= '
				<div class="intro-message intro-account">
					<p><strong>Tipp:</strong> Sie können das Widerrufsformular auch direkt über Ihre <a href="' . esc_url( $my_orders_url ) . '">Bestellungen</a> aufrufen.</p>
					<p><small>Dort werden Ihre Bestelldaten automatisch ausgefüllt.</small></p>
				</div>';
		} else {
			// Guest user on global page
			$login_url   = wc_get_page_permalink( 'myaccount' );
			$intro_html .= '
				<div class="intro-message intro-guest">
					<p><strong>Hinweis:</strong> Diese Seite ist für alle Kunden zugänglich.</p>
					<p><small>Als <a href="' . esc_url( $login_url ) . '">registrierter Kunde</a> können Sie Widerrufe komfortabler über Ihr Kundenkonto einreichen.</small></p>
				</div>';
		}

		$intro_html .= '</div>';

		return $intro_html;
	}

	private function render_success_message(): string {
		return '
		<div class="withdrawal-success">
			<h2>Widerruf erfolgreich eingereicht</h2>
			<p>Ihr Widerruf wurde erfolgreich entgegengenommen.</p>
			<p>Sie erhalten in Kürze eine Bestätigung per E-Mail.</p>
		</div>';
	}

	private function get_form_styles(): string {
		return '
		/* Autofill-Detection CSS Animation */
		@keyframes autofill {
			0%, 100% { opacity: 1; }
		}
		
		input:-webkit-autofill {
			animation: autofill 0.001s;
		}
		
		.withdrawal-form {
			max-width: 1200px;
			width: 100%;
			margin: 20px 0;
			padding: 40px;
			background: #ffffff;
			border: 1px solid #e5e5e5;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
			box-sizing: border-box;
			box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
		}
		
		/* Complete override for WooCommerce My Account context */
		.woocommerce-my-account-withdrawal {
			max-width: none !important;
			padding: 0 !important;
			margin: 0 !important;
		}
		
		.woocommerce-my-account-withdrawal .withdrawal-form {
			max-width: 1200px !important;
			width: 100% !important;
			margin: 20px 0 !important;
			padding: 40px !important;
			background: #ffffff !important;
			border: 1px solid #e5e5e5 !important;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important;
			box-sizing: border-box !important;
			box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05) !important;
		}
		
		.woocommerce-my-account-withdrawal .withdrawal-form * {
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important;
			box-sizing: border-box !important;
		}
		
		.woocommerce-my-account-withdrawal .withdrawal-form h2 {
			margin: 0 0 30px 0 !important;
			padding: 0 0 15px 0 !important;
			border-bottom: 2px solid #e5e5e5 !important;
			font-size: 28px !important;
			color: #333 !important;
			font-weight: 600 !important;
			text-align: left !important;
		}
		
		.woocommerce-my-account-withdrawal fieldset.form-section {
			border: 1px solid #e9ecef !important;
			margin-bottom: 20px !important;
			padding: 0 !important;
			background: #ffffff !important;
			border-radius: 8px !important;
			box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08) !important;
			min-width: 0 !important;
			position: relative !important;
			overflow: hidden !important;
		}
		
		.woocommerce-my-account-withdrawal .form-section legend {
			font-weight: 700 !important;
			padding: 12px 16px !important;
			background: #f8f9fa !important;
			color: #333 !important;
			border: none !important;
			border-bottom: 1px solid #e9ecef !important;
			border-radius: 0 !important;
			margin: 0 !important;
			width: 100% !important;
			box-sizing: border-box !important;
			font-size: 16px !important;
			text-transform: uppercase !important;
			letter-spacing: 0.5px !important;
			display: block !important;
			position: relative !important;
		}
		
		.woocommerce-my-account-withdrawal .form-section > *:not(legend) {
			padding: 16px !important;
		}
		
		.woocommerce-my-account-withdrawal .form-row {
			display: flex !important;
			gap: 15px !important;
			margin-bottom: 15px !important;
		}
		
		.woocommerce-my-account-withdrawal .form-field {
			flex: 1 !important;
			margin-bottom: 15px !important;
			text-align: left !important;
		}
		
		.woocommerce-my-account-withdrawal .form-field-small {
			flex: 0 0 180px !important;
		}
		
		.woocommerce-my-account-withdrawal .form-field label {
			display: block !important;
			margin-bottom: 5px !important;
			font-weight: 500 !important;
			font-size: 14px !important;
			color: #4a4a4a !important;
			text-transform: uppercase !important;
			letter-spacing: 0.3px !important;
			text-align: left !important;
		}
		
		.woocommerce-my-account-withdrawal .form-field input,
		.woocommerce-my-account-withdrawal .form-field textarea,
		.woocommerce-my-account-withdrawal .form-field select {
			width: 100% !important;
			padding: 15px 18px !important;
			border: 2px solid #e5e5e5 !important;
			font-size: 16px !important;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important;
			box-sizing: border-box !important;
			border-radius: 6px !important;
			min-height: 50px !important;
			background: white !important;
			transition: all 0.2s ease !important;
		}
		
		.woocommerce-my-account-withdrawal .form-field input:focus,
		.woocommerce-my-account-withdrawal .form-field textarea:focus,
		.woocommerce-my-account-withdrawal .form-field select:focus {
			outline: none !important;
			border-color: #3C087E !important;
			box-shadow: 0 0 0 3px rgba(60, 8, 126, 0.1) !important;
		}
		
		.woocommerce-my-account-withdrawal .withdrawal-submit-btn {
			background: #3C087E !important;
			color: white !important;
			border: none !important;
			padding: 18px 36px !important;
			font-size: 18px !important;
			font-weight: 600 !important;
			border-radius: 8px !important;
			cursor: pointer !important;
			transition: all 0.3s ease !important;
			width: 100% !important;
			max-width: 400px !important;
			margin: 20px auto 0 auto !important;
			display: block !important;
		}
		
		.woocommerce-my-account-withdrawal .withdrawal-submit-btn:hover {
			background: #5a1a9e !important;
			transform: translateY(-2px) !important;
			box-shadow: 0 6px 20px rgba(60, 8, 126, 0.3) !important;
		}
		
		.withdrawal-form * {
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
		}
		
		.withdrawal-form h2 {
			margin: 0 0 30px 0;
			padding: 0 0 15px 0;
			border-bottom: 2px solid #e5e5e5;
			font-size: 28px;
			color: #333;
			font-weight: 600;
			text-align: left;
		}

		.withdrawal-form-intro {
			margin: 0 0 30px 0;
		}

		.intro-message {
			padding: 10px 15px;
			border-radius: 8px;
			margin-bottom: 15px;
		}

		.intro-order {
			background: rgba(16, 185, 129, 0.08);
			border: 1px solid #10b981;
			color: #065f46;
		}

		.intro-account {
			background: #f8f9fa;
			border: 1px solid #ddd;
			color: #333;
		}

		.intro-guest {
			background: #f8f9fa;
			border: 1px solid #ddd;
			color: #333;
		}

		.intro-message p {
			margin: 0 0 2px 0;
			line-height: 1.3;
		}

		.intro-message p:last-child {
			margin: 0;
		}

		.intro-message a {
			color: inherit;
			text-decoration: underline;
			font-weight: 600;
		}

		.intro-message a:hover {
			text-decoration: none;
		}
		
		fieldset.form-section {
			border: 1px solid #e9ecef;
			margin-bottom: 20px;
			padding: 0;
			background: #ffffff;
			border-radius: 8px;
			box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
			min-width: 0;
			position: relative;
			overflow: hidden;
		}
		
		.form-section legend {
			font-weight: 700;
			padding: 12px 16px;
			background: #f8f9fa;
			color: #333;
			border: none;
			border-bottom: 1px solid #e9ecef;
			border-radius: 0;
			margin: 0;
			width: 100%;
			box-sizing: border-box;
			font-size: 16px;
			text-transform: uppercase;
			letter-spacing: 0.5px;
			display: block;
			position: relative;
		}
		
		.form-section > *:not(legend) {
			padding: 16px;
		}
		
		.form-row {
			display: flex;
			gap: 15px;
			margin-bottom: 15px;
		}
		
		.form-row:last-child {
			margin-bottom: 0;
		}
		
		.form-field {
			flex: 1;
			margin-bottom: 15px;
			text-align: left;
		}
		
		.form-field-small {
			flex: 0 0 180px;
		}
		
		.form-field:last-child {
			margin-bottom: 0;
		}
		
		.form-field label {
			display: block;
			margin-bottom: 5px;
			font-weight: 500;
			font-size: 14px;
			color: #4a4a4a;
			text-transform: uppercase;
			letter-spacing: 0.3px;
			text-align: left;
		}
		
		.form-field input,
		.form-field textarea,
		.form-field select {
			width: 100%;
			padding: 15px 18px;
			border: 2px solid #e5e5e5;
			font-size: 16px;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
			box-sizing: border-box;
			border-radius: 6px;
			min-height: 50px;
			background: white;
			transition: all 0.2s ease;
		}
		
		.form-field input:focus,
		.form-field textarea:focus,
		.form-field select:focus {
			outline: none;
			border-color: #3C087E;
			box-shadow: 0 0 0 3px rgba(60, 8, 126, 0.1);
		}
		
		.form-field small {
			display: block;
			margin-top: 8px;
			font-size: 12px;
			color: #6b7280;
			text-align: left;
		}
		
		.radio-group {
			display: flex;
			gap: 20px;
			text-align: left;
		}
		
		.radio-label {
			display: flex;
			align-items: center;
			cursor: pointer;
			font-size: 16px;
			font-weight: 500;
			color: #4a4a4a;
		}
		
		.radio-label input[type="radio"] {
			width: auto;
			margin-right: 12px;
			transform: scale(1.2);
		}
		
		.checkbox-field {
			background: transparent;
			border: none;
			padding: 10px 0 0 0;
			border-radius: 0;
		}
		
		.checkbox-label {
			display: inline-flex;
			align-items: baseline;
			cursor: pointer;
			font-size: 15px;
			line-height: 1.5;
			color: #4a4a4a;
			text-align: left;
		}
		
		.checkbox-label input[type="checkbox"] {
			width: auto !important;
			margin: 0 8px 0 0 !important;
			padding: 0 !important;
			transform: scale(1.2);
			flex-shrink: 0;
			position: relative;
			top: 3px;
			min-height: auto !important;
			border-radius: 0 !important;
		}
		
		.checkbox-label input[type="checkbox"]:checked {
			accent-color: #dc2626;
		}
		
		.checkbox-label:has(input[type="checkbox"]:checked) {
			color: #dc2626;
		}
		
		.form-actions {
			text-align: left;
			margin-top: 30px;
		}
		
		.withdrawal-submit-btn {
			padding: 18px 40px;
			background: #039c1a;
			color: white;
			border: 2px solid #039c1a;
			font-size: 16px;
			font-weight: 600;
			cursor: pointer;
			border-radius: 0;
			min-height: 55px;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
			transition: all 0.3s ease;
			box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
		}
		
		.withdrawal-submit-btn:hover {
			background: #027a15;
			border-color: #027a15;
			transform: translateY(-1px);
			box-shadow: 0 3px 6px rgba(0, 0, 0, 0.15);
		}
		
		.withdrawal-submit-btn:disabled {
			background: #039c1a !important;
			color: white !important;
			border-color: #039c1a !important;
			cursor: pointer !important;
			opacity: 1 !important;
		}
		
		.form-help {
			margin-top: 20px;
			text-align: left;
			font-size: 12px;
			color: #6b7280;
		}
		
		.withdrawal-success {
			max-width: 500px;
			margin: 50px auto;
			padding: 30px;
			text-align: center;
			background: #d4edda;
			border: 1px solid #c3e6cb;
			color: #155724;
		}
		
		/* Drag & Drop Upload Styling */
		.image-upload-grid {
			display: grid;
			grid-template-columns: repeat(3, 1fr);
			gap: 15px;
			margin-top: 10px;
		}
		
		.image-upload-box {
			border: 2px dashed #d1d5db;
			border-radius: 10px;
			padding: 15px;
			text-align: center;
			cursor: pointer;
			transition: all 0.3s ease;
			background: #ffffff;
			position: relative;
			min-height: 100px;
			display: flex;
			flex-direction: column;
			justify-content: center;
			align-items: center;
		}
		
		.image-upload-box input[type="file"] {
			position: absolute;
			top: 0;
			left: 0;
			width: 100%;
			height: 100%;
			opacity: 0;
			cursor: pointer;
			z-index: 2;
		}
		
		.image-upload-box:hover {
			border-color: #666;
			background: #f9f9f9;
			transform: translateY(-1px);
			box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
		}
		
		.image-upload-box.drag-over {
			border-color: #333;
			background: #f0f0f0;
			transform: scale(1.01);
			box-shadow: 0 3px 8px rgba(0, 0, 0, 0.15);
		}
		
		.image-upload-box.has-file {
			border-color: #059669;
			background: #f0fdf4;
		}
		
		.upload-icon {
			margin-bottom: 12px;
			pointer-events: none;
		}
		
		.upload-icon svg {
			width: 36px;
			height: 36px;
		}
		
		.upload-text {
			font-weight: 600;
			margin-bottom: 8px;
			font-size: 14px;
			color: #4a4a4a;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
		}
		
		.upload-subtext {
			font-size: 12px;
			color: #6b7280;
			margin-bottom: 12px;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
		}
		
		.file-name {
			font-size: 12px;
			color: #059669;
			font-weight: 600;
			margin-top: 8px;
			word-break: break-all;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
		}
		
		/* Signature Canvas Styling */
		.signature-container {
			width: 100%;
			max-width: 600px;
			margin: 15px 0;
		}
		
		.signature-container canvas {
			width: 100%;
			height: 150px;
			border: 2px solid #e5e5e5;
			border-radius: 8px;
			display: block;
			background: white;
		}
		
		.signature-actions {
			display: flex;
			justify-content: space-between;
			align-items: center;
			margin-top: 15px;
		}
		
		.signature-btn {
			padding: 10px 18px;
			background: #6b7280;
			color: white;
			border: none;
			border-radius: 0;
			font-size: 13px;
			font-weight: 500;
			cursor: pointer;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
			transition: all 0.2s ease;
		}
		
		.signature-btn:hover {
			background: #dc2626;
			transform: translateY(-1px);
		}
		
		.signature-help {
			font-size: 12px;
			color: #6b7280;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
		}
		
		/* Responsive Design */
		@media (max-width: 1200px) {
			.withdrawal-form {
				margin: 15px;
				padding: 40px;
			}
			
			.image-upload-grid {
				gap: 12px;
			}
		}
		
		@media (max-width: 768px) {
			.withdrawal-form {
				margin: 10px;
				padding: 25px;
			}
			
			.form-row {
				flex-direction: column;
				gap: 15px;
			}
			
			.form-field-small {
				flex: 1;
			}
			
			.form-field input,
			.form-field textarea,
			.form-field select {
				font-size: 16px;
				padding: 12px;
			}
			
			.signature-container canvas {
				height: 120px;
			}
			
			.image-upload-grid {
				grid-template-columns: repeat(3, 1fr);
				gap: 10px;
			}
			
			.image-upload-box {
				padding: 12px 8px;
				min-height: 80px;
			}
			
			.radio-group {
				flex-direction: column;
				gap: 15px;
			}
		}
		
		@media (max-width: 480px) {
			.withdrawal-form {
				margin: 5px;
				padding: 15px;
			}
			
			.withdrawal-form h2 {
				font-size: 20px;
			}
			
			.form-section {
				padding: 12px;
			}
			
			.signature-container canvas {
				height: 100px;
			}
			
			.image-upload-grid {
				gap: 8px;
			}
			
			.image-upload-box {
				padding: 10px 8px;
				min-height: 70px;
			}
			
			.upload-icon svg {
				width: 24px;
				height: 24px;
			}
			
			.upload-text {
				font-size: 12px;
			}
			
			.upload-subtext {
				font-size: 10px;
			}
		}

		/* Upload-Bereich */
		.upload-area {
			border: 2px dashed #ddd;
			border-radius: 8px;
			padding: 25px;
			text-align: center;
			cursor: pointer;
			transition: all 0.3s ease;
			background: #fafafa;
			margin-bottom: 15px;
		}
		
		.upload-area:hover,
		.upload-area.dragover {
			border-color: #e74c3c;
			background: #fff5f5;
		}
		
		.upload-text strong {
			color: #333;
			font-size: 14px;
		}
		
		.upload-text small {
			color: #666;
			font-size: 12px;
		}
		
		.file-preview {
			max-height: 200px;
			overflow-y: auto;
		}
		
		.file-item {
			display: flex;
			align-items: center;
			padding: 8px;
			background: #f8f9fa;
			border: 1px solid #ddd;
			border-radius: 6px;
			margin-bottom: 6px;
			font-size: 12px;
		}
		
		.file-info {
			flex: 1;
			margin-left: 8px;
		}
		
		.file-name {
			font-weight: 600;
			color: #333;
		}
		
		.file-size {
			font-size: 11px;
			color: #666;
		}
		
		.file-remove {
			background: #dc3545;
			color: white;
			border: none;
			padding: 4px 8px;
			border-radius: 4px;
			cursor: pointer;
			font-size: 10px;
		}
		
		.file-remove:hover {
			background: #c82333;
		}
		
		.file-icon {
			width: 20px;
			height: 20px;
			background: #28a745;
			color: white;
			display: flex;
			align-items: center;
			justify-content: center;
			border-radius: 4px;
			font-size: 10px;
		}
		';
	}

	private function get_form_script( $unique_id = '' ): string {
		return '
		jQuery(document).ready(function($) {
			console.log("WITHDRAWAL FORM: Enhanced robust initialization for multiple forms");
			
			// Initialize all signature canvases on the page
			function initAllSignatureCanvases() {
				$(".withdrawal-signature-canvas").each(function() {
					const canvas = this;
					const $canvas = $(canvas);
					const $container = $canvas.closest(".signature-container");
					const uniqueId = $container.data("unique-id");
					
					// Skip if already initialized
					if ($canvas.data("initialized")) {
						console.log("WITHDRAWAL FORM: Canvas already initialized:", uniqueId);
						return;
					}
					
					console.log("WITHDRAWAL FORM: Initializing canvas:", uniqueId);
					initSingleCanvas(canvas, $container);
					$canvas.data("initialized", true);
				});
			}
			
			// Initialize a single canvas
			function initSingleCanvas(canvas, $container) {
				if (!canvas) return;
				
				try {
					const ctx = canvas.getContext("2d");
					if (!ctx) {
						console.warn("WITHDRAWAL FORM: Could not get canvas context");
						return;
					}
					
					let isDrawing = false;
					const $signatureInput = $container.closest(".form-field").find(".digital-signature-input");
					
					// Setup canvas properties
					ctx.strokeStyle = "#000";
					ctx.lineWidth = 2;
					ctx.lineCap = "round";
					
					// Event handlers with proper error handling
					function startDrawing(e) {
						try {
							isDrawing = true;
							const rect = canvas.getBoundingClientRect();
							const x = (e.clientX || (e.touches && e.touches[0].clientX)) - rect.left;
							const y = (e.clientY || (e.touches && e.touches[0].clientY)) - rect.top;
							
							ctx.beginPath();
							ctx.moveTo(x * (canvas.width / rect.width), y * (canvas.height / rect.height));
							
							// Mark signature as present for this specific form
							$signatureInput.val("signature_drawn");
						} catch (error) {
							console.error("WITHDRAWAL FORM: Error in startDrawing:", error);
						}
					}
					
					function draw(e) {
						if (!isDrawing) return;
						
						try {
							const rect = canvas.getBoundingClientRect();
							const x = (e.clientX || (e.touches && e.touches[0].clientX)) - rect.left;
							const y = (e.clientY || (e.touches && e.touches[0].clientY)) - rect.top;
							
							ctx.lineTo(x * (canvas.width / rect.width), y * (canvas.height / rect.height));
							ctx.stroke();
						} catch (error) {
							console.error("WITHDRAWAL FORM: Error in draw:", error);
						}
					}
					
					function stopDrawing() {
						isDrawing = false;
					}
					
					// Bind events with error handling
					canvas.addEventListener("mousedown", startDrawing);
					canvas.addEventListener("mousemove", draw);
					canvas.addEventListener("mouseup", stopDrawing);
					canvas.addEventListener("mouseout", stopDrawing);
					
					// Touch support
					canvas.addEventListener("touchstart", function(e) {
						e.preventDefault();
						startDrawing(e.touches[0]);
					});
					canvas.addEventListener("touchmove", function(e) {
						e.preventDefault();
						draw(e.touches[0]);
					});
					canvas.addEventListener("touchend", function(e) {
						e.preventDefault();
						stopDrawing();
					});
					
					// Clear button for this specific canvas
					$container.find(".clear-signature-btn").off("click").on("click", function() {
						try {
							ctx.clearRect(0, 0, canvas.width, canvas.height);
							$signatureInput.val("");
						} catch (error) {
							console.error("WITHDRAWAL FORM: Error clearing signature:", error);
						}
					});
					
					console.log("WITHDRAWAL FORM: Signature canvas initialized");
					
				} catch (error) {
					console.error("WITHDRAWAL FORM: Failed to initialize signature canvas:", error);
				}
			}
			
			// File upload handlers with robust error handling
			function initFileUploadHandlers() {
				$(".image-upload-box").each(function() {
					const $box = $(this);
					const $input = $box.find("input[type=\"file\"]");
					const $fileName = $box.find(".file-name");
					
					if (!$input.length) return;
					
					try {
						// File selection handler
						$input.off("change").on("change", function() {
							const file = this.files[0];
							if (file) {
								$fileName.text(file.name);
								$box.addClass("has-file");
								$box.find(".upload-text").text("Datei ausgewählt:");
							} else {
								$fileName.text("");
								$box.removeClass("has-file");
								$box.find(".upload-text").text("Datei auswählen oder hier ablegen");
							}
						});
						
						// Drag and drop with proper event handling
						$box.off("dragover dragenter dragleave drop");
						
						$box.on("dragover dragenter", function(e) {
							e.preventDefault();
							e.stopPropagation();
							$box.addClass("drag-over");
						});
						
						$box.on("dragleave", function(e) {
							e.preventDefault();
							e.stopPropagation();
							if (!$box.is(e.target) && !$box.has(e.target).length) {
								$box.removeClass("drag-over");
							}
						});
						
						$box.on("drop", function(e) {
							e.preventDefault();
							e.stopPropagation();
							$box.removeClass("drag-over");
							
							try {
								const files = e.originalEvent.dataTransfer.files;
								if (files.length > 0) {
									const file = files[0];
									if (file.type.startsWith("image/")) {
										$input[0].files = files;
										$input.trigger("change");
									} else {
										alert("Bitte wählen Sie eine Bilddatei aus (JPG, PNG, etc.)");
									}
								}
							} catch (error) {
								console.error("WITHDRAWAL FORM: Error handling file drop:", error);
							}
						});
						
					} catch (error) {
						console.error("WITHDRAWAL FORM: Error initializing file upload for box:", error);
					}
				});
				
				console.log("WITHDRAWAL FORM: File upload handlers initialized");
			}
			
			// Form validation setup
			function setupFormValidation() {
				// Enable submit button by default
				$(".withdrawal-submit-btn").prop("disabled", false);
				
				// Basic validation on form changes
				$("input, select, textarea").off("change.withdrawal").on("change.withdrawal", function() {
					// Basic validation without blocking
					const submitBtn = $(".withdrawal-submit-btn");
					submitBtn.prop("disabled", false);
				});
				
				console.log("WITHDRAWAL FORM: Form validation setup complete");
			}
			
			// Initialize everything
			function initAll() {
				console.log("WITHDRAWAL FORM: Initializing all forms on page");
				
				// Initialize all signature canvases
				initAllSignatureCanvases();
				
				// Initialize file upload handlers
				initFileUploadHandlers();
				
				// Setup form validation
				setupFormValidation();
			}
			
			// Initialize on document ready
			initAll();
			
			// Re-check initialization after potential AJAX/dynamic content loads
			setTimeout(initAll, 500);
			setTimeout(initAll, 1000);
			setTimeout(initAll, 2000);
			
			// Initialize file upload areas
			function initFileUploads() {
				$("[id^=withdrawalUploadArea_]").each(function() {
					const $uploadArea = $(this);
					const uniqueId = this.id.split("_").slice(1).join("_");
					const $fileInput = $("#withdrawal_images_" + uniqueId);
					const $filePreview = $("#filePreview_" + uniqueId);
					
					if ($uploadArea.data("upload-initialized")) {
						return;
					}
					$uploadArea.data("upload-initialized", true);
					
					let selectedFiles = [];
					const maxFiles = 5;
					const maxSize = 5 * 1024 * 1024; // 5MB
					
					// Click handler
					$uploadArea.on("click", function() {
						$fileInput.click();
					});
					
					// Drag & Drop
					$uploadArea.on("dragover", function(e) {
						e.preventDefault();
						$(this).addClass("dragover");
					});
					
					$uploadArea.on("dragleave", function(e) {
						e.preventDefault();
						$(this).removeClass("dragover");
					});
					
					$uploadArea.on("drop", function(e) {
						e.preventDefault();
						$(this).removeClass("dragover");
						handleFiles(e.originalEvent.dataTransfer.files);
					});
					
					// File input change
					$fileInput.on("change", function(e) {
						handleFiles(e.target.files);
					});
					
					function handleFiles(files) {
						const allowedTypes = ["image/jpeg", "image/jpg", "image/png", "image/gif", "application/pdf"];
						
						for (let file of files) {
							if (selectedFiles.length >= maxFiles) {
								alert("Maximal " + maxFiles + " Dateien erlaubt.");
								break;
							}
							
							if (!allowedTypes.includes(file.type)) {
								alert("Dateityp nicht erlaubt: " + file.name);
								continue;
							}
							
							if (file.size > maxSize) {
								alert("Datei zu groß: " + file.name + ". Maximal 5MB erlaubt.");
								continue;
							}
							
							if (selectedFiles.find(f => f.name === file.name && f.size === file.size)) {
								continue;
							}
							
							selectedFiles.push(file);
						}
						
						updateFilePreview();
						updateFileInput();
					}
					
					function updateFilePreview() {
						$filePreview.empty();
						
						selectedFiles.forEach(function(file, index) {
							const $fileItem = $("<div>").addClass("file-item");
							const $fileIcon = $("<div>").addClass("file-icon").text(getFileIcon(file.type));
							const $fileInfo = $("<div>").addClass("file-info");
							const $fileName = $("<div>").addClass("file-name").text(file.name);
							const $fileSize = $("<div>").addClass("file-size").text(formatFileSize(file.size));
							const $removeBtn = $("<button>").addClass("file-remove").text("X").attr("type", "button");
							
							$fileInfo.append($fileName).append($fileSize);
							$fileItem.append($fileIcon).append($fileInfo).append($removeBtn);
							$filePreview.append($fileItem);
							
							$removeBtn.on("click", function() {
								selectedFiles.splice(index, 1);
								updateFilePreview();
								updateFileInput();
							});
						});
					}
					
					function updateFileInput() {
						const dt = new DataTransfer();
						selectedFiles.forEach(file => dt.items.add(file));
						$fileInput[0].files = dt.files;
					}
					
					function getFileIcon(fileType) {
						if (fileType.startsWith("image/")) return "🖼️";
						if (fileType === "application/pdf") return "📄";
						return "📎";
					}
					
					function formatFileSize(bytes) {
						if (bytes === 0) return "0 Bytes";
						const k = 1024;
						const sizes = ["Bytes", "KB", "MB"];
						const i = Math.floor(Math.log(bytes) / Math.log(k));
						return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + " " + sizes[i];
					}
				});
			}
			
			// Initialize image upload functionality
			function initImageUploads() {
				// Image upload handlers are handled by initFileUploads()
				// This function exists for compatibility
				console.log("WITHDRAWAL FORM: initImageUploads called (handled by initFileUploads)");
			}
			
			// Initialize all functionality
			function initAll() {
				initAllSignatureCanvases();
				initImageUploads();
				initFileUploads();
			}

			// Global reinitialization function for external use
			window.reinitWithdrawalForm = function() {
				console.log("WITHDRAWAL FORM: External reinitialization requested");
				initAll();
			};
			
			console.log("WITHDRAWAL FORM: Enhanced script for multiple forms loaded");
		});
		';
	}

	/**
	 * SIMPLIFIED: Render simple form for widerrufsformular shortcode
	 * This is a clean, working implementation without complex JavaScript
	 */
	public function render_simple_form( $atts = array() ): string {
		// DIRECT EMBEDDING: Use the unified template instead of iframe
		ob_start();
		include plugin_dir_path( dirname( dirname( __FILE__ ) ) ) . 'templates/form-withdrawal.php';
		return ob_get_clean();
		
		// Get order data for pre-filling
		$order_data = array(
			'customer_name' => '',
			'customer_email' => '',
			'street' => '',
			'house_number' => '',
			'postal_code' => '',
			'city' => '',
			'country' => '',
			'order_number' => '',
		);

		if ( $order_id && class_exists( 'WooCommerce' ) && is_user_logged_in() ) {
			$order = wc_get_order( $order_id );
			if ( $order && $order->get_customer_id() === get_current_user_id() ) {
				// Split address (street and house number)
				$address_1 = $order->get_billing_address_1();
				$street = '';
				$house_number = '';
				
				// Try to extract house number at the end
				if ( preg_match( '/^(.+?)\s+(\d+.*)$/', $address_1, $matches ) ) {
					$street = trim( $matches[1] );
					$house_number = trim( $matches[2] );
				} else {
					$street = $address_1;
				}
				
				$order_data = array(
					'customer_name' => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
					'customer_email' => $order->get_billing_email(),
					'street' => $street,
					'house_number' => $house_number,
					'postal_code' => $order->get_billing_postcode(),
					'city' => $order->get_billing_city(),
					'country' => $order->get_billing_country(),
					'order_number' => $order->get_order_number(),
				);
			}
		}

		// Handle form submission with detailed debugging
		error_log( 'WITHDRAWAL FORM DEBUG: render_simple_form called' );
		error_log( 'WITHDRAWAL FORM DEBUG: REQUEST_METHOD = ' . $_SERVER['REQUEST_METHOD'] );
		error_log( 'WITHDRAWAL FORM DEBUG: withdrawal_submit present = ' . ( isset( $_POST['withdrawal_submit'] ) ? 'yes' : 'no' ) );
		if ( isset( $_POST['withdrawal_nonce'] ) ) {
			error_log( 'WITHDRAWAL FORM DEBUG: nonce present = yes' );
			error_log( 'WITHDRAWAL FORM DEBUG: nonce verification = ' . ( wp_verify_nonce( $_POST['withdrawal_nonce'], 'simple_withdrawal_action' ) ? 'passed' : 'failed' ) );
		} else {
			error_log( 'WITHDRAWAL FORM DEBUG: nonce present = no' );
		}
		
		if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['withdrawal_submit'] ) && wp_verify_nonce( $_POST['withdrawal_nonce'] ?? '', 'simple_withdrawal_action' ) ) {
			error_log( 'WITHDRAWAL FORM DEBUG: Processing form submission' );
			$this->process_simple_withdrawal( $_POST );
			return '<div class="withdrawal-success"><h2>✅ Widerruf erfolgreich eingereicht!</h2><p>Vielen Dank! Ihr Widerruf wurde eingereicht und Sie erhalten eine Bestätigungs-E-Mail.</p></div>';
		}

		return $this->get_shortcode_form_html( $order_data );
	}

	/**
	 * Render unified form using template
	 */
	public function render_unified_form( $atts = array() ): string {
		ob_start();
		include plugin_dir_path( dirname( dirname( __FILE__ ) ) ) . 'templates/form-withdrawal.php';
		return ob_get_clean();
	}

	/**
	 * Process simple withdrawal form submission
	 */
	private function process_simple_withdrawal( $post_data ): void {
		// Process file uploads
		$uploaded_files = array();
		if ( ! empty( $_FILES['withdrawal_images']['name'][0] ) ) {
			$upload_dir = wp_upload_dir();
			$withdrawal_dir = $upload_dir['basedir'] . '/withdrawal-attachments/';
			
			if ( ! file_exists( $withdrawal_dir ) ) {
				wp_mkdir_p( $withdrawal_dir );
			}
			
			for ( $i = 0; $i < count( $_FILES['withdrawal_images']['name'] ); $i++ ) {
				if ( $_FILES['withdrawal_images']['error'][$i] === UPLOAD_ERR_OK ) {
					$file_name = sanitize_file_name( $_FILES['withdrawal_images']['name'][$i] );
					$file_tmp = $_FILES['withdrawal_images']['tmp_name'][$i];
					$file_size = $_FILES['withdrawal_images']['size'][$i];
					
					// File size check (max 5MB)
					if ( $file_size > 5 * 1024 * 1024 ) {
						continue;
					}
					
					// File type check
					$allowed_types = array( 'jpg', 'jpeg', 'png', 'gif', 'pdf' );
					$file_ext = strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) );
					if ( ! in_array( $file_ext, $allowed_types ) ) {
						continue;
					}
					
					// Generate unique filename
					$unique_name = time() . '_' . uniqid() . '_' . $file_name;
					$file_path = $withdrawal_dir . $unique_name;
					
					if ( move_uploaded_file( $file_tmp, $file_path ) ) {
						$uploaded_files[] = $unique_name;
					}
				}
			}
		}

		// Collect withdrawal data
		$withdrawal_data = array(
			'customer_name' => sanitize_text_field( $post_data['customer_name'] ),
			'customer_email' => sanitize_email( $post_data['customer_email'] ),
			'street' => sanitize_text_field( $post_data['street'] ),
			'house_number' => sanitize_text_field( $post_data['house_number'] ),
			'postal_code' => sanitize_text_field( $post_data['postal_code'] ),
			'city' => sanitize_text_field( $post_data['city'] ),
			'country' => sanitize_text_field( $post_data['country'] ),
			'order_number' => sanitize_text_field( $post_data['order_number'] ),
			'withdrawal_reason' => sanitize_textarea_field( $post_data['withdrawal_reason'] ),
			'digital_signature' => $post_data['digital_signature'] ?? '',
			'uploaded_files' => $uploaded_files,
		);

		// Save withdrawal data (you can extend this to save to database)
		$this->save_withdrawal_data( $withdrawal_data );
	}

	/**
	 * Save withdrawal data to log or database
	 */
	private function save_withdrawal_data( $data ): void {
		$log_message = "Widerruf eingereicht:\n";
		$log_message .= "Name: {$data['customer_name']}\n";
		$log_message .= "E-Mail: {$data['customer_email']}\n";
		$log_message .= "Adresse: {$data['street']} {$data['house_number']}, {$data['postal_code']} {$data['city']}, {$data['country']}\n";
		$log_message .= "Bestellnummer: {$data['order_number']}\n";
		$log_message .= "Grund: {$data['withdrawal_reason']}\n";
		
		if ( ! empty( $data['uploaded_files'] ) ) {
			$log_message .= "Dateien: " . implode( ', ', $data['uploaded_files'] ) . "\n";
		}
		
		error_log( $log_message );
	}

	/**
	 * Get shortcode-compatible form HTML
	 */
	private function get_shortcode_form_html( $order_data ): string {
		$unique_id = 'wr_' . uniqid();
		
		ob_start();
		?>
		<style>
		/* Enhanced fieldset-based styling to match original design */
		.withdrawal-form-container {
			max-width: 800px;
			margin: 0 auto;
			padding: 20px;
			background: white;
			border-radius: 8px;
			box-shadow: 0 2px 10px rgba(0,0,0,0.1);
		}

		.withdrawal-form {
			display: flex;
			flex-direction: column;
			gap: 24px;
		}

		.form-section {
			border: 1px solid #d1d5db;
			border-radius: 8px;
			padding: 20px;
			background: #fafafa;
		}

		.form-section legend {
			font-weight: 600;
			color: #374151;
			padding: 0 10px;
			margin-bottom: 16px;
			font-size: 16px;
		}

		.form-field {
			margin-bottom: 16px;
		}

		.form-field:last-child {
			margin-bottom: 0;
		}

		.form-field label {
			display: block;
			font-weight: 500;
			color: #374151;
			margin-bottom: 6px;
			font-size: 14px;
		}

		.form-field input,
		.form-field select,
		.form-field textarea {
			width: 100%;
			padding: 10px 12px;
			border: 1px solid #d1d5db;
			border-radius: 6px;
			font-size: 14px;
			background: white;
		}

		.form-field input:focus,
		.form-field select:focus,
		.form-field textarea:focus {
			outline: none;
			border-color: #3b82f6;
			box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
		}

		.form-row {
			display: grid;
			grid-template-columns: 1fr 1fr;
			gap: 16px;
		}

		.radio-group {
			display: flex;
			gap: 16px;
			flex-wrap: wrap;
			margin-top: 8px;
		}

		.radio-label {
			display: flex;
			align-items: center;
			font-weight: 400;
			cursor: pointer;
		}

		.radio-label input[type="radio"] {
			margin-right: 8px;
			width: auto;
		}

		.checkbox-field {
			display: flex;
			align-items: flex-start;
			gap: 8px;
		}

		.checkbox-label {
			display: flex;
			align-items: flex-start;
			gap: 8px;
			cursor: pointer;
			font-size: 14px;
			line-height: 1.4;
		}

		.checkbox-label input[type="checkbox"] {
			margin: 0;
			width: auto;
			flex-shrink: 0;
			margin-top: 2px;
		}

		/* Image upload styling */
		.image-upload-grid {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
			gap: 16px;
			margin-top: 12px;
		}

		.image-upload-box {
			border: 2px dashed #d1d5db;
			border-radius: 8px;
			padding: 20px;
			text-align: center;
			cursor: pointer;
			transition: border-color 0.2s;
			background: white;
		}

		.image-upload-box:hover {
			border-color: #3b82f6;
		}

		.image-upload-box.has-file {
			border-color: #10b981;
			border-style: solid;
		}

		.upload-icon svg {
			margin-bottom: 8px;
		}

		.upload-text {
			font-weight: 500;
			color: #374151;
			margin-bottom: 4px;
		}

		.upload-subtext {
			font-size: 12px;
			color: #6b7280;
		}

		.file-name {
			font-size: 12px;
			color: #059669;
			margin-top: 8px;
			font-weight: 500;
		}

		.image-upload-box input[type="file"] {
			display: none;
		}

		/* Signature styling */
		.signature-container {
			border: 1px solid #d1d5db;
			border-radius: 6px;
			padding: 12px;
			background: white;
			text-align: center;
		}

		.withdrawal-signature-canvas {
			border: 1px solid #d1d5db;
			border-radius: 4px;
			background: white;
			cursor: crosshair;
			max-width: 100%;
			height: auto;
		}

		.signature-actions {
			margin-top: 12px;
			display: flex;
			justify-content: space-between;
			align-items: center;
		}

		.signature-btn {
			padding: 8px 16px;
			background: #ef4444;
			color: white;
			border: none;
			border-radius: 4px;
			cursor: pointer;
			font-size: 12px;
		}

		.signature-help {
			font-size: 12px;
			color: #6b7280;
		}

		/* Form actions */
		.form-actions {
			padding-top: 20px;
			text-align: center;
		}

		.withdrawal-submit-btn {
			background: #059669;
			color: white;
			border: none;
			padding: 14px 28px;
			border-radius: 6px;
			font-size: 16px;
			font-weight: 600;
			cursor: pointer;
			transition: background-color 0.2s;
		}

		.withdrawal-submit-btn:hover {
			background: #047857;
		}

		.form-help {
			text-align: center;
			margin-top: 16px;
		}

		.withdrawal-success {
			background: #d1fae5;
			border: 1px solid #10b981;
			color: #047857;
			padding: 16px;
			border-radius: 6px;
			text-align: center;
			font-weight: 500;
			margin-bottom: 20px;
		}

		/* Mobile responsiveness */
		@media (max-width: 768px) {
			.form-row {
				grid-template-columns: 1fr;
			}
			
			.radio-group {
				flex-direction: column;
				gap: 8px;
			}
			
			.image-upload-grid {
				grid-template-columns: 1fr;
			}
			
			.withdrawal-signature-canvas {
				width: 100%;
				height: 120px;
			}
		}
		</style>

		<div class="withdrawal-form-container">
			<form method="post" class="withdrawal-form" enctype="multipart/form-data">
				<?php wp_nonce_field( 'simple_withdrawal_action', 'withdrawal_nonce' ); ?>
				
				<!-- Persönliche Daten -->
				<fieldset class="form-section">
					<legend>Persönliche Daten</legend>
					
					<div class="form-row">
						<div class="form-field">
							<label for="customer_name">Name <span style="color: #dc2626;">*</span></label>
							<input type="text" id="customer_name" name="customer_name" required 
								   value="<?php echo esc_attr( $order_data['customer_name'] ); ?>">
						</div>
						<div class="form-field">
							<label for="customer_email">E-Mail <span style="color: #dc2626;">*</span></label>
							<input type="email" id="customer_email" name="customer_email" required 
								   value="<?php echo esc_attr( $order_data['customer_email'] ); ?>">
						</div>
					</div>
					
					<div class="form-field">
						<label for="address">Adresse <span style="color: #dc2626;">*</span></label>
						<input type="text" id="street" name="street" required 
							   value="<?php echo esc_attr( $order_data['street'] ); ?>">
					</div>
					
					<div class="form-row">
						<div class="form-field">
							<label for="postal_code">PLZ <span style="color: #dc2626;">*</span></label>
							<input type="text" id="postal_code" name="postal_code" required 
								   value="<?php echo esc_attr( $order_data['postal_code'] ); ?>">
						</div>
						<div class="form-field">
							<label for="city">Ort <span style="color: #dc2626;">*</span></label>
							<input type="text" id="city" name="city" required 
								   value="<?php echo esc_attr( $order_data['city'] ); ?>">
						</div>
					</div>
				</fieldset>

				<!-- Bestelldaten -->
				<fieldset class="form-section">
					<legend>Bestelldaten</legend>
					
					<div class="form-row">
						<div class="form-field">
							<label for="order_number">Bestellnummer <span style="color: #dc2626;">*</span></label>
							<input type="text" id="order_number" name="order_number" required 
								   value="<?php echo esc_attr( $order_data['order_number'] ); ?>">
						</div>
						<div class="form-field">
							<label for="order_date">Bestelldatum <span style="color: #dc2626;">*</span></label>
							<input type="date" id="order_date" name="order_date" required>
						</div>
					</div>
				</fieldset>

				<!-- Grund für den Widerruf -->
				<fieldset class="form-section">
					<legend>Grund für den Widerruf</legend>
					
					<div class="form-field">
						<label for="withdrawal_reason">Grund (optional)</label>
						<textarea id="withdrawal_reason" name="withdrawal_reason" rows="4" 
								  placeholder="Beschreiben Sie kurz den Grund für Ihren Widerruf..."></textarea>
					</div>

					<div class="form-field">
						<label>Gewünschte Rückerstattung <span style="color: #dc2626;">*</span></label>
						<div class="radio-group">
							<label class="radio-label">
								<input type="radio" name="refund_type" value="money" required>
								<span>Geld zurück</span>
							</label>
							
							<label class="radio-label">
								<input type="radio" name="refund_type" value="voucher" required>
								<span>Gutschein</span>
							</label>
						</div>
					</div>
				</fieldset>

				<!-- Bilder Upload -->
				<fieldset class="form-section">
					<legend>Bilder (optional)</legend>
					
					<div class="image-upload-grid">
						<div class="image-upload-box" data-input="withdrawal_image_1">
							<div class="upload-icon">
								<svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M14 2H6C5.46957 2 4.96086 2.21071 4.58579 2.58579C4.21071 2.96086 4 3.46957 4 4V20C4 20.5304 4.21071 21.0391 4.58579 21.4142C4.96086 21.7893 5.46957 22 6 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V8L14 2Z" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<polyline points="14,2 14,8 20,8" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<circle cx="10" cy="13" r="2" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<path d="M8 21L12 17L16 21" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
								</svg>
							</div>
							<div class="upload-text">Datei auswählen oder hier ablegen</div>
							<div class="upload-subtext">JPG, PNG, max 5MB</div>
							<input type="file" id="withdrawal_images" name="withdrawal_images[]" accept="image/*" multiple>
							<div class="file-name"></div>
						</div>
					</div>
				</fieldset>

				<!-- Digitale Unterschrift -->
				<fieldset class="form-section">
					<legend>Digitale Unterschrift</legend>
					
					<div class="form-field">
						<label for="signature_canvas_<?php echo esc_attr( $unique_id ); ?>">UNTERSCHRIFT <span style="color: #dc2626;">*</span></label>
						<div class="signature-container" data-unique-id="<?php echo esc_attr( $unique_id ); ?>">
							<canvas id="signature_canvas_<?php echo esc_attr( $unique_id ); ?>" class="withdrawal-signature-canvas" width="600" height="150" style="border: 1px solid #ccc; background: white; cursor: crosshair;"></canvas>
							<div class="signature-actions">
								<button type="button" id="clear_signature_<?php echo esc_attr( $unique_id ); ?>" class="signature-btn clear-signature-btn">Löschen</button>
								<span class="signature-help">Unterschreiben Sie mit Maus oder Finger</span>
							</div>
						</div>
						<input type="hidden" id="digital_signature_<?php echo esc_attr( $unique_id ); ?>" class="digital-signature-input" name="digital_signature" required>
						<small>Bitte unterschreiben Sie mit Maus, Touchpad oder Finger im Feld oben</small>
					</div>
				</fieldset>

				<!-- Bestätigung -->
				<fieldset class="form-section">
					<div class="form-field checkbox-field">
						<label class="checkbox-label">
							<input type="checkbox" id="withdrawal_confirmation" required>
							Hiermit erkläre ich verbindlich den Widerruf vom Kaufvertrag. Mir ist bewusst, dass diese Erklärung unwiderruflich ist. <span style="color: #dc2626;">*</span>
						</label>
					</div>
				</fieldset>

				<div class="form-actions">
					<button type="submit" name="withdrawal_submit" value="1" class="withdrawal-submit-btn">
						Widerruf verbindlich einreichen
					</button>
				</div>

				<div class="form-help">
					<p><small><span style="color: #dc2626;">*</span> Pflichtfelder</small></p>
				</div>
			</form>
		</div>

		<script>
		document.addEventListener('DOMContentLoaded', function() {
			// Initialize image uploads
			document.querySelectorAll('.image-upload-box').forEach(function(box) {
				const input = box.querySelector('input[type="file"]');
				const fileName = box.querySelector('.file-name');
				
				if (input && fileName) {
					box.addEventListener('click', function() {
						input.click();
					});
					
					input.addEventListener('change', function() {
						if (this.files && this.files.length > 0) {
							let fileNames = [];
							for (let i = 0; i < this.files.length; i++) {
								fileNames.push(this.files[i].name);
							}
							fileName.textContent = fileNames.join(', ');
							box.classList.add('has-file');
						} else {
							fileName.textContent = '';
							box.classList.remove('has-file');
						}
					});
					
					// Drag and drop
					box.addEventListener('dragover', function(e) {
						e.preventDefault();
						box.style.borderColor = '#3b82f6';
					});
					
					box.addEventListener('dragleave', function() {
						box.style.borderColor = '#d1d5db';
					});
					
					box.addEventListener('drop', function(e) {
						e.preventDefault();
						box.style.borderColor = '#d1d5db';
						
						if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
							input.files = e.dataTransfer.files;
							let fileNames = [];
							for (let i = 0; i < e.dataTransfer.files.length; i++) {
								fileNames.push(e.dataTransfer.files[i].name);
							}
							fileName.textContent = fileNames.join(', ');
							box.classList.add('has-file');
						}
					});
				}
			});
			
			// Initialize signature canvas
			const canvas = document.getElementById('signature_canvas_<?php echo esc_js( $unique_id ); ?>');
			const hiddenInput = document.getElementById('digital_signature_<?php echo esc_js( $unique_id ); ?>');
			const clearBtn = document.getElementById('clear_signature_<?php echo esc_js( $unique_id ); ?>');
			
			if (canvas && hiddenInput) {
				const ctx = canvas.getContext('2d');
				let isDrawing = false;
				
				function startDrawing(e) {
					isDrawing = true;
					const rect = canvas.getBoundingClientRect();
					const x = (e.clientX || e.touches[0].clientX) - rect.left;
					const y = (e.clientY || e.touches[0].clientY) - rect.top;
					ctx.moveTo(x, y);
				}
				
				function draw(e) {
					if (!isDrawing) return;
					e.preventDefault();
					const rect = canvas.getBoundingClientRect();
					const x = (e.clientX || e.touches[0].clientX) - rect.left;
					const y = (e.clientY || e.touches[0].clientY) - rect.top;
					ctx.lineTo(x, y);
					ctx.stroke();
				}
				
				function stopDrawing() {
					if (isDrawing) {
						isDrawing = false;
						hiddenInput.value = canvas.toDataURL();
					}
				}
				
				// Mouse events
				canvas.addEventListener('mousedown', startDrawing);
				canvas.addEventListener('mousemove', draw);
				canvas.addEventListener('mouseup', stopDrawing);
				canvas.addEventListener('mouseout', stopDrawing);
				
				// Touch events
				canvas.addEventListener('touchstart', startDrawing);
				canvas.addEventListener('touchmove', draw);
				canvas.addEventListener('touchend', stopDrawing);
				
				// Clear button
				if (clearBtn) {
					clearBtn.addEventListener('click', function() {
						ctx.clearRect(0, 0, canvas.width, canvas.height);
						hiddenInput.value = '';
					});
				}
				
				// Set drawing style
				ctx.strokeStyle = '#000';
				ctx.lineWidth = 2;
				ctx.lineCap = 'round';
			}
		});
		</script>
		<?php
		
		return ob_get_clean();
	}

	/**
	 * BACKUP: Original render method with complete form HTML
	 */
	public function render_simple_form_backup( $atts = array() ): string {
		// Get order data if available
		$order_id = absint( $_GET['order_id'] ?? 0 );
		$order = null;
		$order_data = array();
		
		if ( $order_id > 0 && is_user_logged_in() ) {
			$order = wc_get_order( $order_id );
			if ( $order && $order->get_customer_id() === get_current_user_id() ) {
				$billing_address = $order->get_address( 'billing' );
				$order_data = array(
					'order_number' => $order->get_order_number(),
					'order_date' => $order->get_date_created()->format( 'd.m.Y' ),
					'customer_name' => $billing_address['first_name'] . ' ' . $billing_address['last_name'],
					'email' => $billing_address['email'],
					'address' => $billing_address['address_1'] . ' ' . $billing_address['address_2'],
					'postcode' => $billing_address['postcode'],
					'city' => $billing_address['city'],
					'country' => $billing_address['country'],
				);
			}
		}
		
		// Handle form submission
		if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['withdrawal_submit'] ) && isset( $_POST['withdrawal_nonce'] ) && wp_verify_nonce( $_POST['withdrawal_nonce'], 'withdrawal' ) ) {
			$this->process_withdrawal_directly( $_POST );
			$clean_url = strtok($_SERVER['REQUEST_URI'], '?');
			wp_redirect( add_query_arg( 'withdrawal', 'success', $clean_url ) );
			exit;
		}

		$unique_id = 'simple_' . uniqid();
		
		ob_start();
		?>
		<style>
		/* Enhanced fieldset-based styling to match original design */
		.withdrawal-form-container {
			max-width: 800px;
			margin: 0 auto;
			padding: 20px;
			background: white;
			border-radius: 8px;
			box-shadow: 0 2px 10px rgba(0,0,0,0.1);
		}

		.withdrawal-form {
			display: flex;
			flex-direction: column;
			gap: 24px;
		}

		.form-section {
			border: 1px solid #d1d5db;
			border-radius: 8px;
			padding: 20px;
			background: #fafafa;
		}

		.form-section legend {
			font-weight: 600;
			color: #374151;
			padding: 0 10px;
			margin-bottom: 16px;
			font-size: 16px;
		}

		.form-field {
			margin-bottom: 16px;
		}

		.form-field:last-child {
			margin-bottom: 0;
		}

		.form-field label {
			display: block;
			font-weight: 500;
			color: #374151;
			margin-bottom: 6px;
			font-size: 14px;
		}

		.form-field input,
		.form-field select,
		.form-field textarea {
			width: 100%;
			padding: 10px 12px;
			border: 1px solid #d1d5db;
			border-radius: 6px;
			font-size: 14px;
			background: white;
		}

		.form-field input:focus,
		.form-field select:focus,
		.form-field textarea:focus {
			outline: none;
			border-color: #3b82f6;
			box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
		}

		.form-row {
			display: grid;
			grid-template-columns: 1fr 1fr;
			gap: 16px;
		}

		.radio-group {
			display: flex;
			gap: 16px;
			flex-wrap: wrap;
			margin-top: 8px;
		}

		.radio-label {
			display: flex;
			align-items: center;
			font-weight: 400;
			cursor: pointer;
		}

		.radio-label input[type="radio"] {
			margin-right: 8px;
			width: auto;
		}

		.checkbox-field {
			display: flex;
			align-items: flex-start;
			gap: 8px;
		}

		.checkbox-label {
			display: flex;
			align-items: flex-start;
			gap: 8px;
			cursor: pointer;
			font-size: 14px;
			line-height: 1.4;
		}

		.checkbox-label input[type="checkbox"] {
			margin: 0;
			width: auto;
			flex-shrink: 0;
			margin-top: 2px;
		}

		/* Image upload styling */
		.image-upload-grid {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
			gap: 16px;
			margin-top: 12px;
		}

		.image-upload-box {
			border: 2px dashed #d1d5db;
			border-radius: 8px;
			padding: 20px;
			text-align: center;
			cursor: pointer;
			transition: border-color 0.2s;
			background: white;
		}

		.image-upload-box:hover {
			border-color: #3b82f6;
		}

		.image-upload-box.has-file {
			border-color: #10b981;
			border-style: solid;
		}

		.upload-icon svg {
			margin-bottom: 8px;
		}

		.upload-text {
			font-weight: 500;
			color: #374151;
			margin-bottom: 4px;
		}

		.upload-subtext {
			font-size: 12px;
			color: #6b7280;
		}

		.file-name {
			font-size: 12px;
			color: #059669;
			margin-top: 8px;
			font-weight: 500;
		}

		.image-upload-box input[type="file"] {
			display: none;
		}

		/* Signature styling */
		.signature-container {
			border: 1px solid #d1d5db;
			border-radius: 6px;
			padding: 12px;
			background: white;
			text-align: center;
		}

		.withdrawal-signature-canvas {
			border: 1px solid #d1d5db;
			border-radius: 4px;
			background: white;
			cursor: crosshair;
			max-width: 100%;
			height: auto;
		}

		.signature-actions {
			margin-top: 12px;
			display: flex;
			justify-content: space-between;
			align-items: center;
		}

		.signature-btn {
			padding: 8px 16px;
			background: #ef4444;
			color: white;
			border: none;
			border-radius: 4px;
			cursor: pointer;
			font-size: 12px;
		}

		.signature-help {
			font-size: 12px;
			color: #6b7280;
		}

		/* Form actions */
		.form-actions {
			padding-top: 20px;
			text-align: center;
		}

		.withdrawal-submit-btn {
			background: #059669;
			color: white;
			border: none;
			padding: 14px 28px;
			border-radius: 6px;
			font-size: 16px;
			font-weight: 600;
			cursor: pointer;
			transition: background-color 0.2s;
		}

		.withdrawal-submit-btn:hover {
			background: #047857;
		}

		.form-help {
			text-align: center;
			margin-top: 16px;
		}

		.withdrawal-success {
			background: #d1fae5;
			border: 1px solid #10b981;
			color: #047857;
			padding: 16px;
			border-radius: 6px;
			text-align: center;
			font-weight: 500;
			margin-bottom: 20px;
		}

		/* Mobile responsiveness */
		@media (max-width: 768px) {
			.form-row {
				grid-template-columns: 1fr;
			}
			
			.radio-group {
				flex-direction: column;
				gap: 8px;
			}
			
			.image-upload-grid {
				grid-template-columns: 1fr;
			}
			
			.withdrawal-signature-canvas {
				width: 100%;
				height: 120px;
			}
		}
		</style>

		<div class="withdrawal-form-container">
			<form method="post" class="withdrawal-form" enctype="multipart/form-data">
				<?php wp_nonce_field( 'withdrawal', 'withdrawal_nonce' ); ?>
				
				<!-- Persönliche Daten -->
				<fieldset class="form-section">
					<legend>Persönliche Daten</legend>
					
					<div class="form-row">
						<div class="form-field">
							<label for="customer_name">Name <span style="color: #dc2626;">*</span></label>
							<input type="text" id="customer_name" name="customer_name" required value="<?php echo esc_attr( $order_data['customer_name'] ?? '' ); ?>">
						</div>
						<div class="form-field">
							<label for="email">E-Mail <span style="color: #dc2626;">*</span></label>
							<input type="email" id="email" name="email" required value="<?php echo esc_attr( $order_data['email'] ?? '' ); ?>">
						</div>
					</div>
					
					<div class="form-field">
						<label for="address">Adresse <span style="color: #dc2626;">*</span></label>
						<input type="text" id="address" name="address" required value="<?php echo esc_attr( $order_data['address'] ?? '' ); ?>">
					</div>
					
					<div class="form-row">
						<div class="form-field">
							<label for="postcode">PLZ <span style="color: #dc2626;">*</span></label>
							<input type="text" id="postcode" name="postcode" required value="<?php echo esc_attr( $order_data['postcode'] ?? '' ); ?>">
						</div>
						<div class="form-field">
							<label for="city">Ort <span style="color: #dc2626;">*</span></label>
							<input type="text" id="city" name="city" required value="<?php echo esc_attr( $order_data['city'] ?? '' ); ?>">
						</div>
					</div>
				</fieldset>

				<!-- Bestelldaten -->
				<fieldset class="form-section">
					<legend>Bestelldaten</legend>
					
					<div class="form-row">
						<div class="form-field">
							<label for="order_number">Bestellnummer <span style="color: #dc2626;">*</span></label>
							<input type="text" id="order_number" name="order_number" required value="<?php echo esc_attr( $order_data['order_number'] ?? '' ); ?>">
						</div>
						<div class="form-field">
							<label for="order_date">Bestelldatum <span style="color: #dc2626;">*</span></label>
							<input type="date" id="order_date" name="order_date" required value="<?php echo esc_attr( date( 'Y-m-d', strtotime( $order_data['order_date'] ?? '' ) ) ); ?>">
						</div>
					</div>
				</fieldset>

				<!-- Grund für den Widerruf -->
				<fieldset class="form-section">
					<legend>Grund für den Widerruf</legend>
					
					<div class="form-field">
						<label for="withdrawal_reason">Grund (optional)</label>
						<textarea id="withdrawal_reason" name="withdrawal_reason" rows="4" placeholder="Beschreiben Sie kurz den Grund für Ihren Widerruf..."></textarea>
					</div>

					<div class="form-field">
						<label>Gewünschte Rückerstattung <span style="color: #dc2626;">*</span></label>
						<div class="radio-group">
							<label class="radio-label">
								<input type="radio" name="refund_type" value="money" required>
								<span>Geld zurück</span>
							</label>
							
							<label class="radio-label">
								<input type="radio" name="refund_type" value="voucher" required>
								<span>Gutschein</span>
							</label>
						</div>
					</div>
				</fieldset>

				<!-- Bilder Upload -->
				<fieldset class="form-section">
					<legend>Bilder (optional)</legend>
					
					<div class="image-upload-grid">
						<div class="image-upload-box" data-input="withdrawal_image_1">
							<div class="upload-icon">
								<svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M14 2H6C5.46957 2 4.96086 2.21071 4.58579 2.58579C4.21071 2.96086 4 3.46957 4 4V20C4 20.5304 4.21071 21.0391 4.58579 21.4142C4.96086 21.7893 5.46957 22 6 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V8L14 2Z" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<polyline points="14,2 14,8 20,8" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<circle cx="10" cy="13" r="2" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<path d="M8 21L12 17L16 21" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
								</svg>
							</div>
							<div class="upload-text">Datei auswählen oder hier ablegen</div>
							<div class="upload-subtext">JPG, PNG, max 5MB</div>
							<input type="file" id="withdrawal_image_1" name="withdrawal_image_1" accept="image/*">
							<div class="file-name"></div>
						</div>
						
						<div class="image-upload-box" data-input="withdrawal_image_2">
							<div class="upload-icon">
								<svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M14 2H6C5.46957 2 4.96086 2.21071 4.58579 2.58579C4.21071 2.96086 4 3.46957 4 4V20C4 20.5304 4.21071 21.0391 4.58579 21.4142C4.96086 21.7893 5.46957 22 6 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V8L14 2Z" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<polyline points="14,2 14,8 20,8" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<circle cx="10" cy="13" r="2" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<path d="M8 21L12 17L16 21" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
								</svg>
							</div>
							<div class="upload-text">Datei auswählen oder hier ablegen</div>
							<div class="upload-subtext">JPG, PNG, max 5MB</div>
							<input type="file" id="withdrawal_image_2" name="withdrawal_image_2" accept="image/*">
							<div class="file-name"></div>
						</div>
						
						<div class="image-upload-box" data-input="withdrawal_image_3">
							<div class="upload-icon">
								<svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M14 2H6C5.46957 2 4.96086 2.21071 4.58579 2.58579C4.21071 2.96086 4 3.46957 4 4V20C4 20.5304 4.21071 21.0391 4.58579 21.4142C4.96086 21.7893 5.46957 22 6 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V8L14 2Z" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<polyline points="14,2 14,8 20,8" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<circle cx="10" cy="13" r="2" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
									<path d="M8 21L12 17L16 21" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
								</svg>
							</div>
							<div class="upload-text">Datei auswählen oder hier ablegen</div>
							<div class="upload-subtext">JPG, PNG, max 5MB</div>
							<input type="file" id="withdrawal_image_3" name="withdrawal_image_3" accept="image/*">
							<div class="file-name"></div>
						</div>
					</div>
				</fieldset>

				<!-- Digitale Unterschrift -->
				<fieldset class="form-section">
					<legend>Digitale Unterschrift</legend>
					
					<div class="form-field">
						<label for="signature_canvas_<?php echo esc_attr( $unique_id ); ?>">UNTERSCHRIFT <span style="color: #dc2626;">*</span></label>
						<div class="signature-container" data-unique-id="<?php echo esc_attr( $unique_id ); ?>">
							<canvas id="signature_canvas_<?php echo esc_attr( $unique_id ); ?>" class="withdrawal-signature-canvas" width="600" height="150" style="border: 1px solid #ccc; background: white; cursor: crosshair;"></canvas>
							<div class="signature-actions">
								<button type="button" id="clear_signature_<?php echo esc_attr( $unique_id ); ?>" class="signature-btn clear-signature-btn">Löschen</button>
								<span class="signature-help">Unterschreiben Sie mit Maus oder Finger</span>
							</div>
						</div>
						<input type="hidden" id="digital_signature_<?php echo esc_attr( $unique_id ); ?>" class="digital-signature-input" name="digital_signature" required>
						<small>Bitte unterschreiben Sie mit Maus, Touchpad oder Finger im Feld oben</small>
					</div>
				</fieldset>

				<!-- Bestätigung -->
				<fieldset class="form-section">
					<div class="form-field checkbox-field">
						<label class="checkbox-label">
							<input type="checkbox" id="withdrawal_confirmation" required>
							Hiermit erkläre ich verbindlich den Widerruf vom Kaufvertrag. Mir ist bewusst, dass diese Erklärung unwiderruflich ist. <span style="color: #dc2626;">*</span>
						</label>
					</div>
				</fieldset>

				<div class="form-actions">
					<button type="submit" name="withdrawal_submit" value="1" class="withdrawal-submit-btn">
						Widerruf verbindlich einreichen
					</button>
				</div>

				<div class="form-help">
					<p><small><span style="color: #dc2626;">*</span> Pflichtfelder</small></p>
				</div>
			</form>
		</div>

		<script>
		document.addEventListener('DOMContentLoaded', function() {
			// Initialize image uploads
			document.querySelectorAll('.image-upload-box').forEach(function(box) {
				const input = box.querySelector('input[type="file"]');
				const fileName = box.querySelector('.file-name');
				
				box.addEventListener('click', function() {
					input.click();
				});
				
				input.addEventListener('change', function() {
					if (this.files && this.files[0]) {
						fileName.textContent = this.files[0].name;
						box.classList.add('has-file');
					}
				});
				
				// Drag and drop
				box.addEventListener('dragover', function(e) {
					e.preventDefault();
					box.style.borderColor = '#3b82f6';
				});
				
				box.addEventListener('dragleave', function() {
					box.style.borderColor = '#d1d5db';
				});
				
				box.addEventListener('drop', function(e) {
					e.preventDefault();
					box.style.borderColor = '#d1d5db';
					
					if (e.dataTransfer.files && e.dataTransfer.files[0]) {
						input.files = e.dataTransfer.files;
						fileName.textContent = e.dataTransfer.files[0].name;
						box.classList.add('has-file');
					}
				});
			});
			
			// Initialize signature canvas
			const canvas = document.getElementById('signature_canvas_<?php echo esc_js( $unique_id ); ?>');
			const hiddenInput = document.getElementById('digital_signature_<?php echo esc_js( $unique_id ); ?>');
			const clearBtn = document.getElementById('clear_signature_<?php echo esc_js( $unique_id ); ?>');
			
			if (canvas) {
				const ctx = canvas.getContext('2d');
				let isDrawing = false;
				
				function startDrawing(e) {
					isDrawing = true;
					const rect = canvas.getBoundingClientRect();
					const x = (e.clientX || e.touches[0].clientX) - rect.left;
					const y = (e.clientY || e.touches[0].clientY) - rect.top;
					ctx.moveTo(x, y);
				}
				
				function draw(e) {
					if (!isDrawing) return;
					e.preventDefault();
					const rect = canvas.getBoundingClientRect();
					const x = (e.clientX || e.touches[0].clientX) - rect.left;
					const y = (e.clientY || e.touches[0].clientY) - rect.top;
					ctx.lineTo(x, y);
					ctx.stroke();
				}
				
				function stopDrawing() {
					if (isDrawing) {
						isDrawing = false;
						hiddenInput.value = canvas.toDataURL();
					}
				}
				
				// Mouse events
				canvas.addEventListener('mousedown', startDrawing);
				canvas.addEventListener('mousemove', draw);
				canvas.addEventListener('mouseup', stopDrawing);
				canvas.addEventListener('mouseout', stopDrawing);
				
				// Touch events
				canvas.addEventListener('touchstart', startDrawing);
				canvas.addEventListener('touchmove', draw);
				canvas.addEventListener('touchend', stopDrawing);
				
				// Clear button
				clearBtn.addEventListener('click', function() {
					ctx.clearRect(0, 0, canvas.width, canvas.height);
					hiddenInput.value = '';
				});
				
				// Set drawing style
				ctx.strokeStyle = '#000';
				ctx.lineWidth = 2;
				ctx.lineCap = 'round';
			}
		});
		</script>
		<?php
		
		return ob_get_clean();
	}
}