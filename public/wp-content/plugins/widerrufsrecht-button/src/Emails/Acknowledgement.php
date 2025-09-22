<?php
/**
 * Acknowledgement email handler
 *
 * @package DKT\Widerrufsrecht\Emails
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Emails;

use DKT\Widerrufsrecht\Helpers\WithdrawalValidator;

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

		// Determine whether to attach files or list them in the email body
		$should_attach_files = ! empty( $options['email_attach_uploads'] ) && ! empty( $attachment_ids );
		$attachments         = array();
		$file_list           = array();

		if ( ! empty( $attachment_ids ) ) {
			$attachment_data = $this->process_attachments( $attachment_ids, $should_attach_files );
			$attachments     = $attachment_data['attachments'];
			$file_list       = $attachment_data['file_list'];
		}

		$subject   = $this->get_subject( $options );
		$html_body = $this->get_html_body( $options, $name, $order_id, $timestamp, $file_list );
		$text_body = $this->get_text_body( $options, $name, $order_id, $timestamp, $file_list );

		$from_name  = $options['email_from_name'] ?? get_option( 'blogname' );
		$from_email = $options['email_from_address'] ?? get_option( 'admin_email' );

		$headers = array(
			'From: ' . $from_name . ' <' . $from_email . '>',
			'Reply-To: ' . $from_email,
		);

		// If we have attachments to include, use wp_mail with attachments array
		if ( ! empty( $attachments ) ) {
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
			$sent    = wp_mail( $to, $subject, $message, $headers );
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
	private function get_html_body( array $options, string $name, int $order_id, string $timestamp, array $file_list = array() ): string {
		$template = $options['acknowledgement_html'] ?? $this->get_default_html_template();

		return $this->replace_variables( $template, $name, $order_id, $timestamp, $file_list );
	}

	/**
	 * Get plain text email body with variable substitution
	 */
	private function get_text_body( array $options, string $name, int $order_id, string $timestamp, array $file_list = array() ): string {
		$template = $options['acknowledgement_text'] ?? $this->get_default_text_template();

		return $this->replace_variables( $template, $name, $order_id, $timestamp, $file_list );
	}

	/**
	 * Replace template variables
	 */
	private function replace_variables( string $template, string $name, int $order_id, string $timestamp, array $file_list = array() ): string {
		$file_list_html = '';
		$file_list_text = '';

		if ( ! empty( $file_list ) ) {
			$file_list_html  = '<div style="background: #f8f9fa; padding: 15px; border-radius: 4px; margin: 20px 0;">';
			$file_list_html .= '<p style="margin: 0 0 10px; font-weight: bold;">' . esc_html__( 'Uploaded Files:', 'widerrufsrecht-button' ) . '</p>';
			$file_list_html .= '<ul style="margin: 0; padding-left: 20px;">';
			foreach ( $file_list as $file_info ) {
				$file_list_html .= '<li>' . esc_html( $file_info['name'] ) . ' (' . esc_html( $file_info['size'] ) . ')</li>';
			}
			$file_list_html .= '</ul></div>';

			$file_list_text = "\n" . __( 'Uploaded Files:', 'widerrufsrecht-button' ) . "\n";
			foreach ( $file_list as $file_info ) {
				$file_list_text .= '- ' . $file_info['name'] . ' (' . $file_info['size'] . ")\n";
			}
		}

		// Get return address data
		$return_data = WithdrawalValidator::get_return_address_data();

		// Get contact information data (EU Directive 2023/2673 Article 16a)
		$options      = get_option( 'widerrufsrecht_button_options', array() );
		$contact_data = $this->get_contact_information_data( $options );

		$replacements = array(
			'{name}'                     => $name,
			'{order_id}'                 => $order_id > 0 ? '#' . $order_id : __( 'N/A', 'widerrufsrecht-button' ),
			'{timestamp}'                => $timestamp,
			'{site_name}'                => get_option( 'blogname' ),
			'{site_url}'                 => home_url(),
			'{file_list}'                => strpos( $template, '<' ) !== false ? $file_list_html : $file_list_text,
			'{return_name}'              => $return_data['return_name'] ?? '',
			'{return_company}'           => $return_data['return_company'] ?? '',
			'{return_street}'            => $return_data['return_street'] ?? '',
			'{return_postcode}'          => $return_data['return_postcode'] ?? '',
			'{return_city}'              => $return_data['return_city'] ?? '',
			'{return_country}'           => $return_data['return_country'] ?? '',
			'{return_country_name}'      => $return_data['return_country_name'] ?? '',
			'{return_address_formatted}' => $return_data['return_address_formatted'] ?? '',
			'{contact_phone}'            => $contact_data['contact_phone'],
			'{contact_email}'            => $contact_data['contact_email'],
			'{complaint_address}'        => $contact_data['complaint_address'],
			'{contact_info_formatted}'   => $contact_data['contact_info_formatted'],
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
					{file_list}
					<div style="background: #f1f1f1; padding: 15px; border-radius: 4px; margin: 20px 0;">
						<p style="margin: 0 0 10px; font-weight: bold;">Kontaktinformationen:</p>
						<div style="white-space: pre-line; font-size: 14px; color: #555;">{contact_info_formatted}</div>
					</div>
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
				{file_list}
				<div style="background: #f1f1f1; padding: 15px; border-radius: 4px; margin: 20px 0;">
					<p style="margin: 0 0 10px; font-weight: bold;">Contact Information:</p>
					<div style="white-space: pre-line; font-size: 14px; color: #555;">{contact_info_formatted}</div>
				</div>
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
			return "Sehr geehrte/r {name},\n\nwir bestätigen den Erhalt Ihres Widerrufs.\n\nBestellnummer: {order_id}\nEingereicht am: {timestamp}\n\nWir werden Ihren Widerruf schnellstmöglich bearbeiten und Sie über die weiteren Schritte informieren.{file_list}\n\nKONTAKTINFORMATIONEN:\n{contact_info_formatted}\n\nMit freundlichen Grüßen\n{site_name}\n\n---\nDiese E-Mail wurde automatisch generiert.";
		}

		return "Dear {name},\n\nWe confirm receipt of your withdrawal request.\n\nOrder Number: {order_id}\nSubmitted on: {timestamp}\n\nWe will process your withdrawal request as soon as possible and inform you about the next steps.{file_list}\n\nCONTACT INFORMATION:\n{contact_info_formatted}\n\nBest regards\n{site_name}\n\n---\nThis email was generated automatically.";
	}

	/**
	 * Check if current locale is German
	 */
	private function is_german_locale(): bool {
		return strpos( get_locale(), 'de_' ) === 0;
	}

	/**
	 * Process attachments based on settings and size limits
	 *
	 * @param array $attachment_ids Array of attachment IDs.
	 * @param bool  $should_attach Whether files should be attached to email.
	 * @return array Array with 'attachments' (file paths) and 'file_list' (file info).
	 */
	private function process_attachments( array $attachment_ids, bool $should_attach ): array {
		$attachments = array();
		$file_list   = array();
		$total_size  = 0;
		$max_size    = 10 * 1024 * 1024; // 10MB in bytes

		foreach ( $attachment_ids as $id ) {
			$file_path = get_attached_file( $id );
			if ( ! $file_path || ! file_exists( $file_path ) ) {
				continue;
			}

			$file_size = filesize( $file_path );
			$file_name = basename( $file_path );

			// Always add to file list for email body
			$file_list[] = array(
				'name' => $file_name,
				'size' => $this->format_file_size( $file_size ),
			);

			// Only add to attachments if we should attach and within size limit
			if ( $should_attach && ( $total_size + $file_size ) <= $max_size ) {
				$attachments[] = $file_path;
				$total_size   += $file_size;
			}
		}

		return array(
			'attachments' => $attachments,
			'file_list'   => $file_list,
		);
	}

	/**
	 * Format file size for human readability
	 *
	 * @param int $bytes File size in bytes.
	 * @return string Formatted file size.
	 */
	private function format_file_size( int $bytes ): string {
		if ( $bytes === 0 ) {
			return '0 B';
		}

		$units = array( 'B', 'KB', 'MB', 'GB' );
		$i     = floor( log( $bytes ) / log( 1024 ) );

		return round( $bytes / pow( 1024, $i ), 2 ) . ' ' . $units[ $i ];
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
	 * Get contact information data for email templates (EU Directive 2023/2673 Article 16a)
	 *
	 * @param array $options Plugin options.
	 * @return array Contact information data with formatted version.
	 */
	private function get_contact_information_data( array $options ): array {
		$contact_phone     = $options['contact_phone'] ?? '';
		$contact_email     = $options['contact_email'] ?? '';
		$complaint_address = $options['complaint_address'] ?? '';

		// Create formatted contact information
		$contact_parts = array();

		if ( ! empty( $contact_phone ) ) {
			$label           = $this->is_german_locale() ? 'Telefon:' : 'Phone:';
			$contact_parts[] = $label . ' ' . $contact_phone;
		}

		if ( ! empty( $contact_email ) ) {
			$label           = $this->is_german_locale() ? 'E-Mail:' : 'Email:';
			$contact_parts[] = $label . ' ' . $contact_email;
		}

		if ( ! empty( $complaint_address ) ) {
			$label           = $this->is_german_locale() ? 'Beschwerdeadresse:' : 'Complaints address:';
			$contact_parts[] = $label . "\n" . $complaint_address;
		}

		return array(
			'contact_phone'          => $contact_phone,
			'contact_email'          => $contact_email,
			'complaint_address'      => $complaint_address,
			'contact_info_formatted' => ! empty( $contact_parts ) ? implode( "\n", $contact_parts ) : '',
		);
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
