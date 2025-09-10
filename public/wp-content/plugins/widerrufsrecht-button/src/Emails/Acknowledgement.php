<?php
/**
 * Acknowledgement email handler
 *
 * @package DKT\Widerrufsrecht\Emails
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Emails;

class Acknowledgement {

	/**
	 * Send acknowledgement email to customer
	 *
	 * @param string $to Customer email address.
	 * @param int    $order_id Order ID (0 if not order-related).
	 * @param string $name Customer name.
	 * @param string $email Customer email.
	 * @param string $timestamp Formatted timestamp.
	 * @param array  $attachment_ids Optional array of attachment IDs.
	 * @return bool True if email sent successfully.
	 */
	public function send_acknowledgement( string $to, int $order_id, string $name, string $email, string $timestamp, array $attachment_ids = array() ): bool {
		$options = get_option( 'widerrufsrecht_button_options', array() );

		// Check if acknowledgement emails are enabled
		if ( empty( $options['enable_acknowledgement'] ) ) {
			return false;
		}

		$subject  = $this->get_subject( $options );
		$html_body = $this->get_html_body( $options, $name, $order_id, $timestamp );
		$text_body = $this->get_text_body( $options, $name, $order_id, $timestamp );

		$from_name  = $options['email_from_name'] ?? get_option( 'blogname' );
		$from_email = $options['email_from_address'] ?? get_option( 'admin_email' );

		$headers = array(
			'From: ' . $from_name . ' <' . $from_email . '>',
			'Reply-To: ' . $from_email,
		);

		// If we have attachments, use wp_mail with attachments array
		if ( ! empty( $attachment_ids ) ) {
			$attachments = $this->get_attachment_paths( $attachment_ids );
			
			// Use wp_mail with attachments - it will handle multipart automatically
			add_filter( 'wp_mail_content_type', array( $this, 'set_html_mail_content_type' ) );
			$sent = wp_mail( $to, $subject, $html_body, $headers, $attachments );
			remove_filter( 'wp_mail_content_type', array( $this, 'set_html_mail_content_type' ) );
		} else {
			// Create multipart email with HTML and plain text
			$boundary = wp_generate_uuid4();
			
			$headers[] = 'MIME-Version: 1.0';
			$headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
			
			$message = $this->create_multipart_message( $html_body, $text_body, $boundary );
			$sent = wp_mail( $to, $subject, $message, $headers );
		}

		return $sent;
	}

	/**
	 * Get email subject with variable substitution
	 */
	private function get_subject( array $options ): string {
		$subject = $options['acknowledgement_subject'] ?? $this->get_default_subject();
		
		// Replace placeholders
		$subject = str_replace( '{site_name}', get_option( 'blogname' ), $subject );
		
		return $subject;
	}

	/**
	 * Get HTML email body with variable substitution
	 */
	private function get_html_body( array $options, string $name, int $order_id, string $timestamp ): string {
		$template = $options['acknowledgement_html'] ?? $this->get_default_html_template();
		
		return $this->replace_variables( $template, $name, $order_id, $timestamp );
	}

	/**
	 * Get plain text email body with variable substitution
	 */
	private function get_text_body( array $options, string $name, int $order_id, string $timestamp ): string {
		$template = $options['acknowledgement_text'] ?? $this->get_default_text_template();
		
		return $this->replace_variables( $template, $name, $order_id, $timestamp );
	}

	/**
	 * Replace template variables
	 */
	private function replace_variables( string $template, string $name, int $order_id, string $timestamp ): string {
		$replacements = array(
			'{name}'      => $name,
			'{order_id}'  => $order_id > 0 ? '#' . $order_id : __( 'N/A', 'widerrufsrecht-button' ),
			'{timestamp}' => $timestamp,
			'{site_name}' => get_option( 'blogname' ),
			'{site_url}'  => home_url(),
		);

		return str_replace( array_keys( $replacements ), array_values( $replacements ), $template );
	}

	/**
	 * Create multipart MIME message
	 */
	private function create_multipart_message( string $html_body, string $text_body, string $boundary ): string {
		$message = "This is a multi-part message in MIME format.\r\n\r\n";
		
		// Plain text part
		$message .= "--{$boundary}\r\n";
		$message .= "Content-Type: text/plain; charset=UTF-8\r\n";
		$message .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
		$message .= $text_body . "\r\n\r\n";
		
		// HTML part
		$message .= "--{$boundary}\r\n";
		$message .= "Content-Type: text/html; charset=UTF-8\r\n";
		$message .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
		$message .= $html_body . "\r\n\r\n";
		
		// End boundary
		$message .= "--{$boundary}--\r\n";
		
		return $message;
	}

	/**
	 * Get default subject based on locale
	 */
	private function get_default_subject(): string {
		if ( $this->is_german_locale() ) {
			return __( 'Bestätigung Ihres Widerrufs - {site_name}', 'widerrufsrecht-button' );
		}
		return __( 'Confirmation of Your Withdrawal - {site_name}', 'widerrufsrecht-button' );
	}

	/**
	 * Get default HTML template based on locale
	 */
	private function get_default_html_template(): string {
		if ( $this->is_german_locale() ) {
			return '
				<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
					<h2 style="color: #333; margin-bottom: 20px;">Widerruf erhalten</h2>
					<p>Sehr geehrte/r {name},</p>
					<p>wir bestätigen den Erhalt Ihres Widerrufs.</p>
					<div style="background: #f8f9fa; padding: 15px; border-radius: 4px; margin: 20px 0;">
						<p style="margin: 0;"><strong>Bestellnummer:</strong> {order_id}</p>
						<p style="margin: 5px 0 0;"><strong>Eingereicht am:</strong> {timestamp}</p>
					</div>
					<p>Wir werden Ihren Widerruf schnellstmöglich bearbeiten und Sie über die weiteren Schritte informieren.</p>
					<p>Mit freundlichen Grüßen<br>{site_name}</p>
					<hr style="margin: 30px 0; border: none; border-top: 1px solid #ddd;">
					<p style="font-size: 12px; color: #666;">Diese E-Mail wurde automatisch generiert.</p>
				</div>
			';
		}
		
		return '
			<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
				<h2 style="color: #333; margin-bottom: 20px;">Withdrawal Received</h2>
				<p>Dear {name},</p>
				<p>We confirm receipt of your withdrawal request.</p>
				<div style="background: #f8f9fa; padding: 15px; border-radius: 4px; margin: 20px 0;">
					<p style="margin: 0;"><strong>Order Number:</strong> {order_id}</p>
					<p style="margin: 5px 0 0;"><strong>Submitted on:</strong> {timestamp}</p>
				</div>
				<p>We will process your withdrawal request as soon as possible and inform you about the next steps.</p>
				<p>Best regards<br>{site_name}</p>
				<hr style="margin: 30px 0; border: none; border-top: 1px solid #ddd;">
				<p style="font-size: 12px; color: #666;">This email was generated automatically.</p>
			</div>
		';
	}

	/**
	 * Get default plain text template based on locale
	 */
	private function get_default_text_template(): string {
		if ( $this->is_german_locale() ) {
			return "Sehr geehrte/r {name},\n\nwir bestätigen den Erhalt Ihres Widerrufs.\n\nBestellnummer: {order_id}\nEingereicht am: {timestamp}\n\nWir werden Ihren Widerruf schnellstmöglich bearbeiten und Sie über die weiteren Schritte informieren.\n\nMit freundlichen Grüßen\n{site_name}\n\n---\nDiese E-Mail wurde automatisch generiert.";
		}
		
		return "Dear {name},\n\nWe confirm receipt of your withdrawal request.\n\nOrder Number: {order_id}\nSubmitted on: {timestamp}\n\nWe will process your withdrawal request as soon as possible and inform you about the next steps.\n\nBest regards\n{site_name}\n\n---\nThis email was generated automatically.";
	}

	/**
	 * Check if current locale is German
	 */
	private function is_german_locale(): bool {
		return strpos( get_locale(), 'de_' ) === 0;
	}

	/**
	 * Get attachment file paths from attachment IDs
	 *
	 * @param array $attachment_ids Array of attachment IDs.
	 * @return array Array of file paths.
	 */
	private function get_attachment_paths( array $attachment_ids ): array {
		$paths = array();
		
		foreach ( $attachment_ids as $id ) {
			$file_path = get_attached_file( $id );
			if ( $file_path && file_exists( $file_path ) ) {
				$paths[] = $file_path;
			}
		}
		
		return $paths;
	}

	/**
	 * Set HTML content type for wp_mail
	 *
	 * @return string HTML content type.
	 */
	public function set_html_mail_content_type(): string {
		return 'text/html';
	}
}