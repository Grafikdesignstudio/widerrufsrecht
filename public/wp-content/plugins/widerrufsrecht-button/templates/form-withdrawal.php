<?php
/**
 * Complete Withdrawal Form Template
 * Used by [widerrufsformular] shortcode
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Handle form submission
if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['withdrawal_submit'] ) ) {
	$nonce_valid = wp_verify_nonce( $_POST['withdrawal_nonce'] ?? '', 'withdrawal_form' );
	
	if ( $nonce_valid ) {
		// Process the form
		$withdrawal_data = array(
			'timestamp' => current_time( 'mysql' ),
			'name' => sanitize_text_field( $_POST['customer_name'] ?? '' ),
			'email' => sanitize_email( $_POST['customer_email'] ?? '' ),
			'order_id' => absint( $_POST['order_id'] ?? 0 ),
			'street' => sanitize_text_field( $_POST['street'] ?? '' ),
			'house_number' => sanitize_text_field( $_POST['house_number'] ?? '' ),
			'postal_code' => sanitize_text_field( $_POST['postal_code'] ?? '' ),
			'city' => sanitize_text_field( $_POST['city'] ?? '' ),
			'country' => sanitize_text_field( $_POST['country'] ?? '' ),
			'reason' => sanitize_textarea_field( $_POST['withdrawal_reason'] ?? '' ),
			'refund_type' => sanitize_text_field( $_POST['refund_type'] ?? '' ),
			'digital_signature' => sanitize_textarea_field( $_POST['digital_signature'] ?? '' ),
			'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
		);
		
		// Store in database
		$withdrawals = get_option( 'unified_withdrawals', array() );
		$withdrawals[] = $withdrawal_data;
		update_option( 'unified_withdrawals', $withdrawals );
		
		// Send emails
		$admin_email = get_option( 'admin_email' );
		$message = "Neuer Widerruf eingereicht:\n\n";
		$message .= "Name: {$withdrawal_data['name']}\n";
		$message .= "E-Mail: {$withdrawal_data['email']}\n";
		$message .= "Bestellung: #{$withdrawal_data['order_id']}\n";
		$message .= "Adresse: {$withdrawal_data['street']} {$withdrawal_data['house_number']}, {$withdrawal_data['postal_code']} {$withdrawal_data['city']}, {$withdrawal_data['country']}\n";
		$message .= "Grund: {$withdrawal_data['reason']}\n";
		$message .= "Rückerstattung: {$withdrawal_data['refund_type']}\n";
		
		wp_mail( $admin_email, 'Neuer Widerruf eingereicht', $message );
		wp_mail( $withdrawal_data['email'], 'Ihr Widerruf wurde eingereicht', "Hallo {$withdrawal_data['name']},\n\nIhr Widerruf wurde erfolgreich eingereicht.\n\nMit freundlichen Grüßen\nIhr Team" );
		
		// Show success message
		echo '<div style="background: #d4edda; color: #155724; padding: 20px; border-radius: 5px; margin: 20px 0;">
			<h2>✅ Widerruf erfolgreich eingereicht!</h2>
			<p>Vielen Dank! Ihr Widerruf wurde eingereicht. Sie erhalten eine Bestätigungs-E-Mail.</p>
		</div>';
		return;
	}
}

// Get order data if available
$order_id = intval( $_GET['order_id'] ?? 0 );
$order_data = array();

if ( $order_id && function_exists( 'wc_get_order' ) ) {
	$order = wc_get_order( $order_id );
	if ( $order ) {
		$order_data = array(
			'name' => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
			'email' => $order->get_billing_email(),
			'street' => $order->get_billing_address_1(),
			'house_number' => $order->get_billing_address_2(),
			'postal_code' => $order->get_billing_postcode(),
			'city' => $order->get_billing_city(),
			'country' => $order->get_billing_country(),
			'order_number' => $order->get_order_number(),
		);
	}
}

// Generate unique ID for this form instance
$unique_id = 'form_' . wp_rand(1, 999) . '_' . wp_rand(1000, 9999);
?>

<style>
	.withdrawal-form {
		background: #ffffff;
		border: 1px solid #e5e7eb;
		border-radius: 12px;
		padding: 40px;
		margin: 30px auto;
		max-width: 900px;
		font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
		box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
	}
	
	.withdrawal-form h1 {
		color: #1f2937;
		font-size: 28px;
		font-weight: 700;
		margin-bottom: 30px;
		text-align: center;
		border-bottom: 2px solid #e5e7eb;
		padding-bottom: 20px;
	}
	
	.form-section {
		margin-bottom: 35px;
		border: 1px solid #e5e7eb;
		border-radius: 8px;
		padding: 25px;
		background: #f9fafb;
	}
	
	.form-section legend {
		background: #ffffff;
		padding: 8px 16px;
		border: 1px solid #e5e7eb;
		border-radius: 6px;
		font-weight: 600;
		font-size: 16px;
		color: #374151;
		margin-bottom: 20px;
	}
	
	.form-row {
		display: flex;
		gap: 20px;
		margin-bottom: 20px;
	}
	
	.form-field {
		flex: 1;
		display: flex;
		flex-direction: column;
	}
	
	.form-field-small {
		flex: 0 0 150px;
	}
	
	.form-field label {
		font-weight: 600;
		font-size: 14px;
		color: #374151;
		margin-bottom: 8px;
		text-transform: uppercase;
		letter-spacing: 0.025em;
	}
	
	.form-field input,
	.form-field textarea,
	.form-field select {
		padding: 12px 16px;
		border: 1px solid #d1d5db;
		border-radius: 6px;
		font-size: 16px;
		font-family: inherit;
		background: #ffffff;
		transition: all 0.2s ease;
	}
	
	.form-field input:focus,
	.form-field textarea:focus,
	.form-field select:focus {
		outline: none;
		border-color: #3b82f6;
		box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
	}
	
	.form-field textarea {
		min-height: 100px;
		resize: vertical;
		font-family: inherit;
	}
	
	.radio-group {
		display: flex;
		gap: 20px;
		flex-wrap: wrap;
	}
	
	.radio-label {
		display: flex;
		align-items: center;
		font-weight: 500;
		color: #374151;
		cursor: pointer;
		padding: 12px 20px;
		border: 1px solid #d1d5db;
		border-radius: 6px;
		background: #ffffff;
		transition: all 0.2s ease;
	}
	
	.radio-label:hover {
		background: #f3f4f6;
		border-color: #9ca3af;
	}
	
	.radio-label input[type="radio"] {
		margin-right: 10px;
		margin: 0 10px 0 0;
	}
	
	.checkbox-field {
		margin: 20px 0;
	}
	
	.checkbox-label {
		display: flex;
		align-items: flex-start;
		font-weight: 500;
		color: #374151;
		cursor: pointer;
		line-height: 1.5;
	}
	
	.checkbox-label input[type="checkbox"] {
		margin-right: 12px;
		margin-top: 2px;
		flex-shrink: 0;
	}
	
	.image-upload-grid {
		display: grid;
		grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
		gap: 20px;
		margin: 20px 0;
	}
	
	.image-upload-box {
		border: 2px dashed #d1d5db;
		border-radius: 8px;
		padding: 20px;
		text-align: center;
		background: #ffffff;
		cursor: pointer;
		transition: all 0.2s ease;
		position: relative;
		min-height: 120px;
		display: flex;
		flex-direction: column;
		justify-content: center;
		align-items: center;
	}
	
	.image-upload-box:hover {
		border-color: #3b82f6;
		background: #f8fafc;
	}
	
	.image-upload-box input[type="file"] {
		position: absolute;
		width: 100%;
		height: 100%;
		opacity: 0;
		cursor: pointer;
	}
	
	.upload-icon {
		margin-bottom: 10px;
	}
	
	.upload-text {
		font-weight: 500;
		color: #374151;
		margin-bottom: 5px;
	}
	
	.upload-subtext {
		font-size: 12px;
		color: #6b7280;
	}
	
	.file-name {
		font-size: 12px;
		color: #059669;
		margin-top: 10px;
		font-weight: 500;
	}
	
	.upload-area {
		border: 2px dashed #d1d5db;
		border-radius: 8px;
		padding: 30px;
		text-align: center;
		background: #f9fafb;
		cursor: pointer;
		transition: all 0.2s ease;
		margin: 15px 0;
	}
	
	.upload-area:hover {
		border-color: #3b82f6;
		background: #f0f9ff;
	}
	
	.upload-text {
		color: #374151;
		font-size: 16px;
		margin-bottom: 10px;
	}
	
	.upload-text small {
		color: #6b7280;
		font-size: 14px;
	}
	
	.file-preview {
		margin-top: 15px;
	}
	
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
		cursor: crosshair;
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
		border-radius: 6px;
		font-size: 13px;
		font-weight: 500;
		cursor: pointer;
		font-family: inherit;
		transition: all 0.2s ease;
	}
	
	.signature-btn:hover {
		background: #dc2626;
		transform: translateY(-1px);
	}
	
	.signature-help {
		font-size: 12px;
		color: #6b7280;
		font-family: inherit;
	}
	
	.form-actions {
		text-align: center;
		margin-top: 40px;
		padding-top: 30px;
		border-top: 1px solid #e5e7eb;
	}
	
	.withdrawal-submit-btn {
		background: #dc2626;
		color: white;
		padding: 16px 40px;
		border: none;
		border-radius: 8px;
		font-size: 18px;
		font-weight: 600;
		cursor: pointer;
		font-family: inherit;
		transition: all 0.2s ease;
		box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
	}
	
	.withdrawal-submit-btn:hover {
		background: #b91c1c;
		transform: translateY(-2px);
		box-shadow: 0 8px 12px -2px rgba(0, 0, 0, 0.15);
	}
	
	.form-help {
		text-align: center;
		margin-top: 20px;
		color: #6b7280;
	}
	
	/* Responsive Design */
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
		
		.signature-container canvas {
			height: 120px;
		}
		
		.image-upload-grid {
			grid-template-columns: repeat(3, 1fr);
			gap: 10px;
		}
		
		.radio-group {
			flex-direction: column;
			gap: 15px;
		}
	}
</style>

<div class="withdrawal-form">
	<h1>Widerruf einreichen</h1>
	
	<form method="post" action="" class="withdrawal-form-simple" enctype="multipart/form-data">
		<?php wp_nonce_field( 'withdrawal_form', 'withdrawal_nonce' ); ?>
		<input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr( $_SERVER['REQUEST_URI'] ); ?>" />
		
		<!-- Persönliche Daten -->
		<fieldset class="form-section">
			<legend>Persönliche Daten</legend>
			
			<div class="form-row">
				<div class="form-field">
					<label for="customer_name">VOLLSTÄNDIGER NAME <span style="color: #dc2626;">*</span></label>
					<input type="text" id="customer_name" name="customer_name" required 
							value="<?php echo esc_attr( $order_data['name'] ?? '' ); ?>"
							placeholder="Max Mustermann">
				</div>
				
				<div class="form-field">
					<label for="customer_email">E-MAIL-ADRESSE <span style="color: #dc2626;">*</span></label>
					<input type="email" id="customer_email" name="customer_email" required
							value="<?php echo esc_attr( $order_data['email'] ?? '' ); ?>"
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
							value="<?php echo esc_attr( $order_data['street'] ?? '' ); ?>"
							placeholder="Musterstraße">
				</div>
				
				<div class="form-field form-field-small">
					<label for="house_number">HAUSNUMMER <span style="color: #dc2626;">*</span></label>
					<input type="text" id="house_number" name="house_number" required
							value="<?php echo esc_attr( $order_data['house_number'] ?? '' ); ?>"
							placeholder="123">
				</div>
			</div>
			
			<div class="form-row">
				<div class="form-field form-field-small">
					<label for="postal_code">PLZ <span style="color: #dc2626;">*</span></label>
					<input type="text" id="postal_code" name="postal_code" required
							value="<?php echo esc_attr( $order_data['postal_code'] ?? '' ); ?>"
							placeholder="12345">
				</div>
				
				<div class="form-field">
					<label for="city">STADT <span style="color: #dc2626;">*</span></label>
					<input type="text" id="city" name="city" required
							value="<?php echo esc_attr( $order_data['city'] ?? '' ); ?>"
							placeholder="Musterstadt">
				</div>
			</div>
			
			<div class="form-field">
				<label for="country">LAND <span style="color: #dc2626;">*</span></label>
				<select id="country" name="country" required>
					<option value="">Bitte wählen</option>
					<option value="AT" <?php selected( $order_data['country'] ?? '', 'AT' ); ?>>Österreich</option>
					<option value="BE" <?php selected( $order_data['country'] ?? '', 'BE' ); ?>>Belgien</option>
					<option value="BG" <?php selected( $order_data['country'] ?? '', 'BG' ); ?>>Bulgarien</option>
					<option value="HR" <?php selected( $order_data['country'] ?? '', 'HR' ); ?>>Kroatien</option>
					<option value="CY" <?php selected( $order_data['country'] ?? '', 'CY' ); ?>>Zypern</option>
					<option value="CZ" <?php selected( $order_data['country'] ?? '', 'CZ' ); ?>>Tschechien</option>
					<option value="DK" <?php selected( $order_data['country'] ?? '', 'DK' ); ?>>Dänemark</option>
					<option value="EE" <?php selected( $order_data['country'] ?? '', 'EE' ); ?>>Estland</option>
					<option value="FI" <?php selected( $order_data['country'] ?? '', 'FI' ); ?>>Finnland</option>
					<option value="FR" <?php selected( $order_data['country'] ?? '', 'FR' ); ?>>Frankreich</option>
					<option value="DE" <?php selected( $order_data['country'] ?? '', 'DE' ); ?>>Deutschland</option>
					<option value="GR" <?php selected( $order_data['country'] ?? '', 'GR' ); ?>>Griechenland</option>
					<option value="HU" <?php selected( $order_data['country'] ?? '', 'HU' ); ?>>Ungarn</option>
					<option value="IE" <?php selected( $order_data['country'] ?? '', 'IE' ); ?>>Irland</option>
					<option value="IT" <?php selected( $order_data['country'] ?? '', 'IT' ); ?>>Italien</option>
					<option value="LV" <?php selected( $order_data['country'] ?? '', 'LV' ); ?>>Lettland</option>
					<option value="LT" <?php selected( $order_data['country'] ?? '', 'LT' ); ?>>Litauen</option>
					<option value="LU" <?php selected( $order_data['country'] ?? '', 'LU' ); ?>>Luxemburg</option>
					<option value="MT" <?php selected( $order_data['country'] ?? '', 'MT' ); ?>>Malta</option>
					<option value="NL" <?php selected( $order_data['country'] ?? '', 'NL' ); ?>>Niederlande</option>
					<option value="PL" <?php selected( $order_data['country'] ?? '', 'PL' ); ?>>Polen</option>
					<option value="PT" <?php selected( $order_data['country'] ?? '', 'PT' ); ?>>Portugal</option>
					<option value="RO" <?php selected( $order_data['country'] ?? '', 'RO' ); ?>>Rumänien</option>
					<option value="SK" <?php selected( $order_data['country'] ?? '', 'SK' ); ?>>Slowakei</option>
					<option value="SI" <?php selected( $order_data['country'] ?? '', 'SI' ); ?>>Slowenien</option>
					<option value="ES" <?php selected( $order_data['country'] ?? '', 'ES' ); ?>>Spanien</option>
					<option value="SE" <?php selected( $order_data['country'] ?? '', 'SE' ); ?>>Schweden</option>
					<option value="CH" <?php selected( $order_data['country'] ?? '', 'CH' ); ?>>Schweiz</option>
				</select>
			</div>
		</fieldset>

		<!-- Bestellung -->
		<fieldset class="form-section">
			<legend>Bestellung</legend>
			
			<div class="form-field">
				<label for="order_id">Bestellnummer</label>
				<input type="number" id="order_id" name="order_id" value="<?php echo esc_attr( $order_id ); ?>">
			</div>
			
			<div class="form-field">
				<label for="withdrawal_reason">Grund für Widerruf</label>
				<textarea id="withdrawal_reason" name="withdrawal_reason" rows="4" placeholder="Bitte beschreiben Sie kurz den Grund für Ihren Widerruf..."></textarea>
			</div>

			<div class="form-field">
				<label>Belege hochladen (optional)</label>
				<div class="upload-area" id="withdrawalUploadArea_<?php echo $unique_id; ?>">
					<div class="upload-text">
						<strong>📎 Dateien hier hinziehen oder klicken zum Auswählen</strong><br>
						<small>Erlaubt: JPG, PNG, GIF, PDF (max. 5MB pro Datei, max. 5 Dateien)</small>
					</div>
					<input type="file" id="withdrawal_images_<?php echo $unique_id; ?>" name="withdrawal_images[]" 
						   accept=".jpg,.jpeg,.png,.gif,.pdf" multiple style="display: none;">
				</div>
				<div id="filePreview_<?php echo $unique_id; ?>" class="file-preview"></div>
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
				<label for="signature_canvas_<?php echo $unique_id; ?>">UNTERSCHRIFT <span style="color: #dc2626;">*</span></label>
				<div class="signature-container" data-unique-id="<?php echo $unique_id; ?>">
					<canvas id="signature_canvas_<?php echo $unique_id; ?>" class="withdrawal-signature-canvas" width="600" height="150" style="border: 1px solid #ccc; background: white; cursor: crosshair;"></canvas>
					<div class="signature-actions">
						<button type="button" id="clear_signature_<?php echo $unique_id; ?>" class="signature-btn clear-signature-btn">Löschen</button>
						<span class="signature-help">Unterschreiben Sie mit Maus oder Finger</span>
					</div>
				</div>
				<input type="hidden" id="digital_signature_<?php echo $unique_id; ?>" class="digital-signature-input" name="digital_signature" required>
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
	const uniqueId = '<?php echo $unique_id; ?>';
	
	// Digital signature functionality
	const canvas = document.getElementById('signature_canvas_' + uniqueId);
	const ctx = canvas.getContext('2d');
	const clearBtn = document.getElementById('clear_signature_' + uniqueId);
	const hiddenInput = document.getElementById('digital_signature_' + uniqueId);
	
	let isDrawing = false;
	let hasSignature = false;
	
	// Set canvas size properly
	const rect = canvas.getBoundingClientRect();
	canvas.width = rect.width * 2;
	canvas.height = rect.height * 2;
	ctx.scale(2, 2);
	
	// Drawing functions
	function startDrawing(e) {
		isDrawing = true;
		hasSignature = true;
		const rect = canvas.getBoundingClientRect();
		const x = (e.clientX || e.touches[0].clientX) - rect.left;
		const y = (e.clientY || e.touches[0].clientY) - rect.top;
		
		ctx.beginPath();
		ctx.moveTo(x, y);
	}
	
	function draw(e) {
		if (!isDrawing) return;
		
		const rect = canvas.getBoundingClientRect();
		const x = (e.clientX || e.touches[0].clientX) - rect.left;
		const y = (e.clientY || e.touches[0].clientY) - rect.top;
		
		ctx.lineWidth = 2;
		ctx.lineCap = 'round';
		ctx.strokeStyle = '#000';
		ctx.lineTo(x, y);
		ctx.stroke();
		
		// Save signature data
		hiddenInput.value = canvas.toDataURL();
	}
	
	function stopDrawing() {
		if (isDrawing) {
			isDrawing = false;
			ctx.beginPath();
		}
	}
	
	// Mouse events
	canvas.addEventListener('mousedown', startDrawing);
	canvas.addEventListener('mousemove', draw);
	canvas.addEventListener('mouseup', stopDrawing);
	canvas.addEventListener('mouseout', stopDrawing);
	
	// Touch events
	canvas.addEventListener('touchstart', function(e) {
		e.preventDefault();
		startDrawing(e);
	});
	canvas.addEventListener('touchmove', function(e) {
		e.preventDefault();
		draw(e);
	});
	canvas.addEventListener('touchend', function(e) {
		e.preventDefault();
		stopDrawing();
	});
	
	// Clear signature
	clearBtn.addEventListener('click', function() {
		ctx.clearRect(0, 0, canvas.width, canvas.height);
		hiddenInput.value = '';
		hasSignature = false;
	});
	
	// Form validation
	const form = document.querySelector('.withdrawal-form-simple');
	form.addEventListener('submit', function(e) {
		if (!hasSignature || !hiddenInput.value) {
			e.preventDefault();
			alert('Bitte fügen Sie Ihre digitale Unterschrift hinzu.');
			return false;
		}
	});
	
	// File upload functionality
	const uploadArea = document.getElementById('withdrawalUploadArea_' + uniqueId);
	const fileInput = document.getElementById('withdrawal_images_' + uniqueId);
	const filePreview = document.getElementById('filePreview_' + uniqueId);
	
	if (uploadArea && fileInput) {
		uploadArea.addEventListener('click', function() {
			fileInput.click();
		});
		
		uploadArea.addEventListener('dragover', function(e) {
			e.preventDefault();
			uploadArea.style.borderColor = '#3b82f6';
		});
		
		uploadArea.addEventListener('dragleave', function(e) {
			e.preventDefault();
			uploadArea.style.borderColor = '#d1d5db';
		});
		
		uploadArea.addEventListener('drop', function(e) {
			e.preventDefault();
			uploadArea.style.borderColor = '#d1d5db';
			fileInput.files = e.dataTransfer.files;
			showFilePreview();
		});
		
		fileInput.addEventListener('change', showFilePreview);
		
		function showFilePreview() {
			filePreview.innerHTML = '';
			if (fileInput.files.length > 0) {
				for (let i = 0; i < fileInput.files.length; i++) {
					const file = fileInput.files[i];
					const div = document.createElement('div');
					div.textContent = '📎 ' + file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
					div.style.margin = '5px 0';
					div.style.color = '#059669';
					filePreview.appendChild(div);
				}
			}
		}
	}
	
	// Individual image upload functionality
	const imageBoxes = document.querySelectorAll('.image-upload-box');
	imageBoxes.forEach(function(box) {
		const input = box.querySelector('input[type="file"]');
		const fileNameDiv = box.querySelector('.file-name');
		
		if (input && fileNameDiv) {
			box.addEventListener('click', function() {
				input.click();
			});
			
			input.addEventListener('change', function() {
				if (input.files.length > 0) {
					fileNameDiv.textContent = '✓ ' + input.files[0].name;
					box.style.borderColor = '#059669';
					box.style.backgroundColor = '#f0fdf4';
				} else {
					fileNameDiv.textContent = '';
					box.style.borderColor = '#d1d5db';
					box.style.backgroundColor = '#ffffff';
				}
			});
		}
	});
});

// Fallback function to prevent errors
function initImageUploads() {
	console.log("WITHDRAWAL FORM: initImageUploads called");
}
</script>