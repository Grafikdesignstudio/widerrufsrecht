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
		add_action( 'wp_loaded', array( $this, 'handle_form_submission' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_shortcode( 'withdrawal_form', array( $this, 'render_form' ) );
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
		if ( $post && has_shortcode( $post->post_content, 'withdrawal_form' ) ) {
			return true;
		}
		
		// Lade auch wenn andere Shortcodes das WithdrawalForm aufrufen könnten
		if ( $post && has_shortcode( $post->post_content, 'withdrawal_form' ) ) {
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

	public function handle_form_submission(): void {
		// Only process on POST requests
		if ( $_SERVER['REQUEST_METHOD'] !== 'POST' || ! isset( $_POST['withdrawal_submit'] ) ) {
			return;
		}

		// Prevent header modification if headers already sent
		if ( headers_sent() ) {
			return;
		}

		// Einfache Nonce-Prüfung
		if ( ! wp_verify_nonce( $_POST['withdrawal_nonce'], 'withdrawal' ) ) {
			wp_die( 'Sicherheitsprüfung fehlgeschlagen. Bitte versuchen Sie es erneut.' );
		}

		// Daten extrahieren und validieren
		$data = array(
			'customer_name' => sanitize_text_field( $_POST['customer_name'] ?? '' ),
			'customer_email' => sanitize_email( $_POST['customer_email'] ?? '' ),
			'order_id' => absint( $_POST['order_id'] ?? 0 ),
			'withdrawal_reason' => sanitize_textarea_field( $_POST['withdrawal_reason'] ?? '' ),
			// Adressfelder
			'street' => sanitize_text_field( $_POST['street'] ?? '' ),
			'house_number' => sanitize_text_field( $_POST['house_number'] ?? '' ),
			'postal_code' => sanitize_text_field( $_POST['postal_code'] ?? '' ),
			'city' => sanitize_text_field( $_POST['city'] ?? '' ),
			'country' => sanitize_text_field( $_POST['country'] ?? '' ),
			// Rückerstattungsart
			'refund_type' => sanitize_text_field( $_POST['refund_type'] ?? '' ),
			// Digitale Unterschrift
			'digital_signature' => sanitize_text_field( $_POST['digital_signature'] ?? '' ),
		);

		// Einfache Validierung
		$required_fields = array(
			'customer_name' => 'Name',
			'customer_email' => 'E-Mail-Adresse',
			'street' => 'Straße',
			'house_number' => 'Hausnummer',
			'postal_code' => 'PLZ',
			'city' => 'Stadt',
			'country' => 'Land',
			'refund_type' => 'Art der Rückerstattung',
			'digital_signature' => 'Digitale Unterschrift'
		);

		foreach ( $required_fields as $field => $label ) {
			if ( empty( $data[$field] ) ) {
				wp_die( "Pflichtfeld fehlt: $label" );
			}
		}

		if ( ! is_email( $data['customer_email'] ) ) {
			wp_die( 'Bitte geben Sie eine gültige E-Mail-Adresse ein.' );
		}

		// Bilder-Upload verarbeiten
		$uploaded_files = $this->handle_file_uploads();
		$data['uploaded_files'] = $uploaded_files;

		// Widerruf verarbeiten
		$this->process_withdrawal( $data );
	}

	private function handle_file_uploads(): array {
		$uploaded_files = array();
		
		// Lade WordPress Upload-Funktionen
		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once( ABSPATH . 'wp-admin/includes/file.php' );
		}
		
		// Verarbeite bis zu 3 Bild-Uploads
		for ( $i = 1; $i <= 3; $i++ ) {
			$file_key = "withdrawal_image_$i";
			
			if ( ! empty( $_FILES[$file_key]['name'] ) ) {
				// SECURITY: Validate file upload first
				$validation = \DKT\Widerrufsrecht\Security\SecurityValidator::validate_file_upload( $_FILES[$file_key] );
				if ( ! $validation['valid'] ) {
					// Skip invalid files - consider logging this
					continue;
				}
				
				$upload = wp_handle_upload( $_FILES[$file_key], array( 'test_form' => false ) );
				
				if ( ! isset( $upload['error'] ) ) {
					$uploaded_files[] = array(
						'url' => $upload['url'],
						'file' => $upload['file'],
						'type' => $upload['type']
					);
				}
			}
		}
		
		return $uploaded_files;
	}

	private function process_withdrawal( array $data ): void {
		// Log-Eintrag erstellen
		$log_entry = array(
			'id' => wp_generate_uuid4(),
			'timestamp' => current_time( 'mysql' ),
			'customer_data' => $data,
			'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
			'status' => 'submitted'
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
		
		$options = get_option( 'widerrufsrecht_button_options', array() );
		$success_page_id = $options['success_page_id'] ?? 0;
		
		if ( $success_page_id > 0 && get_post_status( $success_page_id ) === 'publish' ) {
			// Zur konfigurierten Erfolgsseite weiterleiten
			wp_redirect( get_permalink( $success_page_id ) );
		} else {
			// Zurück zur referrer Seite mit Success-Parameter
			wp_redirect( add_query_arg( 'withdrawal_success', '1', wp_get_referer() ) );
		}
		exit;
	}

	private function save_withdrawal_log( array $log_entry ): void {
		// Einfache Lösung: In wp_options speichern
		$logs = get_option( 'withdrawal_logs', array() );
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
			"Ihr Team",
			$data['customer_name'],
			$data['order_id'],
			current_time( 'd.m.Y H:i' ),
			$data['refund_type'] === 'voucher' ? 'Gutschein' : 'Geld zurück',
			$data['digital_signature']
		);

		wp_mail( $data['customer_email'], $subject, $message );
	}

	private function get_order_data( int $order_id ): array {
		$default_data = array(
			'customer_name' => '',
			'customer_email' => '',
			'street' => '',
			'house_number' => '',
			'postal_code' => '',
			'city' => '',
			'country' => 'DE',
			'order_id' => $order_id
		);

		if ( ! $order_id || ! class_exists( 'WooCommerce' ) ) {
			return $default_data;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return $default_data;
		}

		// Extrahiere Adressdaten
		$billing_address = $order->get_billing_address_1();
		$street_parts = $this->parse_street_address( $billing_address );

		return array(
			'customer_name' => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
			'customer_email' => $order->get_billing_email(),
			'street' => $street_parts['street'],
			'house_number' => $street_parts['house_number'],
			'postal_code' => $order->get_billing_postcode(),
			'city' => $order->get_billing_city(),
			'country' => $order->get_billing_country() ?: 'DE',
			'order_id' => $order_id
		);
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
					'street' => trim( $matches[1] ),
					'house_number' => trim( $matches[2] )
				);
			}
		}

		// Fallback: Alles als Straße
		return array(
			'street' => $address,
			'house_number' => ''
		);
	}

	public function render_form( $atts = array() ): string {
		// Form submission is handled in handle_form_submission() via wp_loaded hook
		// Do not process submissions during shortcode rendering to avoid header issues
		
		$atts = shortcode_atts( array(
			'order_id' => get_query_var( 'order_id', 0 )
		), $atts );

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
		if ( isset( $_GET['withdrawal_success'] ) ) {
			return $this->render_success_message();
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
				<?php wp_nonce_field( 'withdrawal', 'withdrawal_nonce' ); ?>
				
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
						<label for="signature_canvas">UNTERSCHRIFT <span style="color: #dc2626;">*</span></label>
						<div class="signature-container">
							<canvas id="signature_canvas" width="600" height="150" style="border: 1px solid #ccc; background: white; cursor: crosshair;"></canvas>
							<div class="signature-actions">
								<button type="button" id="clear_signature" class="signature-btn">Löschen</button>
								<span class="signature-help">Unterschreiben Sie mit Maus oder Finger</span>
							</div>
						</div>
						<input type="hidden" id="digital_signature" name="digital_signature" required>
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
					<button type="submit" name="withdrawal_submit" class="withdrawal-submit-btn">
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
		$is_logged_in = is_user_logged_in();
		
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
			$intro_html .= '
				<div class="intro-message intro-account">
					<p><strong>Tipp:</strong> Sie können das Widerrufsformular auch direkt über Ihre <a href="' . esc_url( $my_orders_url ) . '">Bestellungen</a> aufrufen.</p>
					<p><small>Dort werden Ihre Bestelldaten automatisch ausgefüllt.</small></p>
				</div>';
		} else {
			// Guest user on global page
			$login_url = wc_get_page_permalink( 'myaccount' );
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
			border: 1px solid #ddd;
			margin-bottom: 15px;
			padding: 15px;
			background: #ffffff;
			border-radius: 4px;
			box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
			min-width: 0;
			position: relative;
		}
		
		.form-section legend {
			font-weight: 700;
			padding: 0;
			background: transparent;
			color: #333;
			border: none;
			font-size: 18px;
			text-transform: uppercase;
			letter-spacing: 0.5px;
			margin: 0 0 5px 0;
			display: block;
			width: auto;
			position: relative;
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
		';
	}

	private function get_form_script(): string {
		return '
		jQuery(document).ready(function($) {
			// Signature Canvas Setup
			let isDrawing = false;
			let canvas, ctx;
			
			function initSignatureCanvas() {
				canvas = document.getElementById("signature_canvas");
				if (!canvas) return;
				
				ctx = canvas.getContext("2d");
				ctx.strokeStyle = "#000";
				ctx.lineWidth = 2;
				ctx.lineCap = "round";
				
				// Mouse events
				canvas.addEventListener("mousedown", startDrawing);
				canvas.addEventListener("mousemove", draw);
				canvas.addEventListener("mouseup", stopDrawing);
				canvas.addEventListener("mouseout", stopDrawing);
				
				// Touch events for mobile
				canvas.addEventListener("touchstart", handleTouch);
				canvas.addEventListener("touchmove", handleTouch);
				canvas.addEventListener("touchend", stopDrawing);
				
				// Clear button
				$("#clear_signature").click(function() {
					ctx.clearRect(0, 0, canvas.width, canvas.height);
					$("#digital_signature").val("");
					updateSubmitButton();
				});
			}
			
			function startDrawing(e) {
				isDrawing = true;
				const rect = canvas.getBoundingClientRect();
				const scaleX = canvas.width / rect.width;
				const scaleY = canvas.height / rect.height;
				
				ctx.beginPath();
				ctx.moveTo((e.clientX - rect.left) * scaleX, (e.clientY - rect.top) * scaleY);
				
				// Mark signature as present
				$("#digital_signature").val("signature_drawn");
				updateSubmitButton();
			}
			
			function draw(e) {
				if (!isDrawing) return;
				
				const rect = canvas.getBoundingClientRect();
				const scaleX = canvas.width / rect.width;
				const scaleY = canvas.height / rect.height;
				
				ctx.lineTo((e.clientX - rect.left) * scaleX, (e.clientY - rect.top) * scaleY);
				ctx.stroke();
			}
			
			function stopDrawing() {
				isDrawing = false;
			}
			
			function handleTouch(e) {
				e.preventDefault();
				const touch = e.touches[0];
				const mouseEvent = new MouseEvent(e.type === "touchstart" ? "mousedown" : 
					e.type === "touchmove" ? "mousemove" : "mouseup", {
					clientX: touch.clientX,
					clientY: touch.clientY
				});
				canvas.dispatchEvent(mouseEvent);
			}
			
			// Drag & Drop Upload Setup
			function initDragDropUpload() {
				$(".image-upload-box").each(function() {
					const $box = $(this);
					const inputId = $box.data("input");
					const $input = $box.find("input[type=\"file\"]");
					const $fileName = $box.find(".file-name");
					
					// File input change - direkt über das input element
					$input.on("change", function() {
						const file = this.files[0];
						if (file) {
							$fileName.text(file.name);
							$box.addClass("has-file");
							$box.find(".upload-text").text("Datei ausgewählt:");
						} else {
							// Reset wenn keine Datei gewählt
							$fileName.text("");
							$box.removeClass("has-file");
							$box.find(".upload-text").text("Datei auswählen oder hier ablegen");
						}
					});
					
					// Drag events
					$box.on("dragover dragenter", function(e) {
						e.preventDefault();
						e.stopPropagation();
						$box.addClass("drag-over");
					});
					
					$box.on("dragleave", function(e) {
						e.preventDefault();
						e.stopPropagation();
						// Nur entfernen wenn wirklich raus
						if (!$box.is(e.target) && !$box.has(e.target).length) {
							$box.removeClass("drag-over");
						}
					});
					
					$box.on("drop", function(e) {
						e.preventDefault();
						e.stopPropagation();
						$box.removeClass("drag-over");
						
						const files = e.originalEvent.dataTransfer.files;
						if (files.length > 0) {
							const file = files[0];
							if (file.type.startsWith("image/")) {
								// Set files to input element
								$input[0].files = files;
								$input.trigger("change"); // Trigger change event
							} else {
								alert("Bitte wählen Sie eine Bilddatei aus (JPG, PNG, etc.)");
							}
						}
					});
				});
			}
			
			function updateSubmitButton() {
				const checkbox = $("#withdrawal_confirmation");
				const submitBtn = $(".withdrawal-submit-btn");
				
				// Prüfe ob alle required Felder ausgefüllt sind
				let allRequiredFilled = true;
				$("input[required], select[required], textarea[required]").each(function() {
					if ($(this).attr("type") === "radio") {
						// Für Radio-Buttons prüfe ob mindestens einer in der Gruppe ausgewählt ist
						const name = $(this).attr("name");
						if (!$("input[name=\"" + name + "\"]:checked").length) {
							allRequiredFilled = false;
						}
					} else if ($(this).attr("type") === "hidden" && $(this).attr("id") === "digital_signature") {
						// Spezialbehandlung für Unterschrift
						if (!$(this).val()) {
							allRequiredFilled = false;
						}
					} else if (!$(this).val().trim()) {
						allRequiredFilled = false;
					}
				});
				
				if (checkbox.is(":checked") && allRequiredFilled) {
					submitBtn.prop("disabled", false);
				} else {
					submitBtn.prop("disabled", true);
				}
			}
			
			// Initialize everything
			initSignatureCanvas();
			initDragDropUpload();
			
			// Form submit event handler to prevent hanging
			$("form.withdrawal-form-simple").on("submit", function(e) {
				console.log("WITHDRAWAL DEBUG: Form submit event triggered");
				
				const submitBtn = $(this).find(".withdrawal-submit-btn");
				const originalText = submitBtn.text();
				
				console.log("WITHDRAWAL DEBUG: Submit button found:", submitBtn.length);
				console.log("WITHDRAWAL DEBUG: Original text:", originalText);
				
				// Disable button and show loading text
				submitBtn.prop("disabled", true).text("Wird eingereicht...");
				
				console.log("WITHDRAWAL DEBUG: Button disabled and text changed");
				
				// Re-enable button after 30 seconds as failsafe
				setTimeout(function() {
					if (submitBtn.prop("disabled")) {
						console.log("WITHDRAWAL DEBUG: Re-enabling button after timeout");
						submitBtn.prop("disabled", false).text(originalText);
					}
				}, 30000);
				
				// Log form data
				const formData = new FormData(this);
				console.log("WITHDRAWAL DEBUG: Form data:");
				for (let [key, value] of formData.entries()) {
					console.log("  " + key + ":", value);
				}
				
				console.log("WITHDRAWAL DEBUG: Allowing form to submit");
				// Allow form to submit normally
				return true;
			});
			
			// Event-Listener für alle Formularfelder
			$(document).on("change keyup", "input, select, textarea", updateSubmitButton);
			
			// Initial state
			updateSubmitButton();
		});
		';
	}
}