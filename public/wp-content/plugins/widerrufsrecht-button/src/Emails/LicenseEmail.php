<?php
/**
 * License email functionality
 *
 * @package DKT\Widerrufsrecht\Emails
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Emails;

class LicenseEmail {

	public function send_license_email(
		string $to_email,
		string $license_key,
		string $expiry,
		string $portal_url,
		string $order_number,
		string $product_name
	): bool {
		$options = get_option( 'widerrufsrecht_button_options', array() );

		$from_name  = $options['email_from_name'] ?? get_option( 'blogname' );
		$from_email = $options['email_from_address'] ?? get_option( 'admin_email' );
		$subject    = $options['sales_email_subject'] ?? $this->get_default_subject();
		$body       = $options['sales_email_body'] ?? $this->get_default_body();

		// Replace placeholders
		$placeholders = array(
			'{license_key}'  => $license_key,
			'{expiry}'       => $expiry,
			'{portal_url}'   => $portal_url,
			'{order_number}' => $order_number,
			'{site_name}'    => get_option( 'blogname' ),
			'{product_name}' => $product_name,
		);

		$subject = str_replace( array_keys( $placeholders ), array_values( $placeholders ), $subject );
		$body    = str_replace( array_keys( $placeholders ), array_values( $placeholders ), $body );

		// Set up headers
		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . $from_name . ' <' . $from_email . '>',
		);

		// Send email
		return wp_mail( $to_email, $subject, $body, $headers );
	}

	private function get_default_subject(): string {
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		if ( $is_german ) {
			return __( 'Ihr Lizenzschlüssel für {product_name} - {site_name}', 'widerrufsrecht-button' );
		} else {
			return __( 'Your License Key for {product_name} - {site_name}', 'widerrufsrecht-button' );
		}
	}

	private function get_default_body(): string {
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		if ( $is_german ) {
			return $this->get_default_german_body();
		} else {
			return $this->get_default_english_body();
		}
	}

	private function get_default_german_body(): string {
		return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f8f9fa;">
	<div style="background-color: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
		<h2 style="color: #333; margin-bottom: 20px; text-align: center;">Vielen Dank für Ihren Kauf!</h2>
		
		<p>Sehr geehrte Damen und Herren,</p>
		
		<p>vielen Dank für den Kauf von <strong>{product_name}</strong>. Hier sind Ihre Lizenzdetails:</p>
		
		<div style="background: #f1f3f4; padding: 20px; border-radius: 6px; margin: 25px 0; border-left: 4px solid #4285f4;">
			<h3 style="margin-top: 0; color: #333;">Ihre Lizenzinformationen</h3>
			<p style="margin: 10px 0;"><strong>Bestellnummer:</strong> {order_number}</p>
			<p style="margin: 10px 0;"><strong>Lizenzschlüssel:</strong> <code style="background: white; padding: 4px 8px; border-radius: 3px; font-family: monospace;">{license_key}</code></p>
			<p style="margin: 10px 0;"><strong>Gültig bis:</strong> {expiry}</p>
		</div>
		
		<h3 style="color: #333;">Nächste Schritte:</h3>
		<ol style="line-height: 1.6;">
			<li>Loggen Sie sich in Ihr WordPress-Admin-Panel ein</li>
			<li>Navigieren Sie zu <strong>WooCommerce → Widerrufsrecht Button</strong></li>
			<li>Geben Sie Ihren Lizenzschlüssel ein und klicken Sie auf "Aktivieren"</li>
			<li>Die Pro-Features sind nun verfügbar!</li>
		</ol>';

		if ( ! empty( '{portal_url}' ) ) {
			$body .= '
		<div style="text-align: center; margin: 30px 0;">
			<a href="{portal_url}" style="display: inline-block; background: #4285f4; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: bold;">
				Lizenz verwalten
			</a>
		</div>';
		}

		$body .= '
		<hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">
		
		<p style="color: #666; font-size: 14px;">
			Bei Fragen oder Problemen können Sie sich jederzeit an uns wenden. Wir helfen gerne weiter!
		</p>
		
		<p style="margin-top: 30px;">
			Mit freundlichen Grüßen<br>
			<strong>{site_name}</strong>
		</p>
	</div>
</div>';

		return $body;
	}

	private function get_default_english_body(): string {
		return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f8f9fa;">
	<div style="background-color: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
		<h2 style="color: #333; margin-bottom: 20px; text-align: center;">Thank You for Your Purchase!</h2>
		
		<p>Dear Customer,</p>
		
		<p>Thank you for purchasing <strong>{product_name}</strong>. Here are your license details:</p>
		
		<div style="background: #f1f3f4; padding: 20px; border-radius: 6px; margin: 25px 0; border-left: 4px solid #4285f4;">
			<h3 style="margin-top: 0; color: #333;">Your License Information</h3>
			<p style="margin: 10px 0;"><strong>Order Number:</strong> {order_number}</p>
			<p style="margin: 10px 0;"><strong>License Key:</strong> <code style="background: white; padding: 4px 8px; border-radius: 3px; font-family: monospace;">{license_key}</code></p>
			<p style="margin: 10px 0;"><strong>Valid Until:</strong> {expiry}</p>
		</div>
		
		<h3 style="color: #333;">Next Steps:</h3>
		<ol style="line-height: 1.6;">
			<li>Log into your WordPress admin panel</li>
			<li>Navigate to <strong>WooCommerce → Widerrufsrecht Button</strong></li>
			<li>Enter your license key and click "Activate"</li>
			<li>Pro features are now available!</li>
		</ol>';

		if ( ! empty( '{portal_url}' ) ) {
			$body .= '
		<div style="text-align: center; margin: 30px 0;">
			<a href="{portal_url}" style="display: inline-block; background: #4285f4; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: bold;">
				Manage License
			</a>
		</div>';
		}

		$body .= '
		<hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">
		
		<p style="color: #666; font-size: 14px;">
			If you have any questions or issues, please don\'t hesitate to contact us. We\'re here to help!
		</p>
		
		<p style="margin-top: 30px;">
			Best regards<br>
			<strong>{site_name}</strong>
		</p>
	</div>
</div>';

		return $body;
	}
}
