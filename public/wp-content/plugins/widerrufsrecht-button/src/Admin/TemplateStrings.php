<?php
/**
 * Template strings for email templates and default texts
 * Extracted from SettingsPage to reduce file size
 *
 * @package DKT\Widerrufsrecht\Admin
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Admin;

class TemplateStrings {

	public static function get_default_license_email_template_german(): string {
		return '<div style=\"font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9;\">
	<div style=\"background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);\">
		<h2 style=\"color: #2c3e50; margin-bottom: 20px; text-align: center;\">🔑 Ihr Lizenzschlüssel</h2>
		<p>Vielen Dank für Ihren Kauf von <strong>{product_name}</strong>!</p>
		
		<div style=\"background: #e8f5e8; border: 1px solid #c3e6c3; padding: 20px; border-radius: 6px; margin: 25px 0;\">
			<h3 style=\"color: #2d5a2d; margin-top: 0;\">Ihre Lizenzdetails:</h3>
			<p style=\"margin: 10px 0;\"><strong>Lizenzschlüssel:</strong><br>
			<code style=\"background: #f8f9fa; padding: 8px 12px; border-radius: 4px; font-family: monospace; font-size: 14px; display: inline-block; margin-top: 5px;\">{license_key}</code></p>
			<p style=\"margin: 10px 0;\"><strong>Bestellnummer:</strong> #{order_number}</p>
			<p style=\"margin: 10px 0;\"><strong>Gültig bis:</strong> {expiry}</p>
		</div>
		
		<h3 style=\"color: #2c3e50;\">So aktivieren Sie Ihre Lizenz:</h3>
		<ol style=\"line-height: 1.6;\">
			<li>Installieren Sie das Widerrufsrecht Button Plugin auf Ihrer Website</li>
			<li>Gehen Sie zu <strong>Widerrufsrecht → Settings → License</strong></li>
			<li>Tragen Sie Ihren Lizenzschlüssel in das Feld \"Client API Key\" ein</li>
			<li>Speichern Sie die Einstellungen</li>
		</ol>
		
		<div style=\"background: #e3f2fd; border: 1px solid #90caf9; padding: 15px; border-radius: 6px; margin: 25px 0;\">
			<p style=\"margin: 0;\"><strong>💡 Tipp:</strong> Sie können Ihre Lizenz und alle Aktivierungen im <a href=\"{portal_url}\" style=\"color: #1976d2;\">Lizenz-Portal</a> verwalten.</p>
		</div>
		
		<p>Bei Fragen stehen wir Ihnen gerne zur Verfügung!</p>
		<p>Mit freundlichen Grüßen<br><strong>{site_name}</strong></p>
	</div>
	
	<div style=\"text-align: center; margin-top: 20px;\">
		<p style=\"font-size: 12px; color: #666;\">Diese E-Mail wurde automatisch generiert.</p>
	</div>
</div>';
	}

	public static function get_default_license_email_template_english(): string {
		return '<div style=\"font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9;\">
	<div style=\"background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);\">
		<h2 style=\"color: #2c3e50; margin-bottom: 20px; text-align: center;\">🔑 Your License Key</h2>
		<p>Thank you for purchasing <strong>{product_name}</strong>!</p>
		
		<div style=\"background: #e8f5e8; border: 1px solid #c3e6c3; padding: 20px; border-radius: 6px; margin: 25px 0;\">
			<h3 style=\"color: #2d5a2d; margin-top: 0;\">Your License Details:</h3>
			<p style=\"margin: 10px 0;\"><strong>License Key:</strong><br>
			<code style=\"background: #f8f9fa; padding: 8px 12px; border-radius: 4px; font-family: monospace; font-size: 14px; display: inline-block; margin-top: 5px;\">{license_key}</code></p>
			<p style=\"margin: 10px 0;\"><strong>Order Number:</strong> #{order_number}</p>
			<p style=\"margin: 10px 0;\"><strong>Valid Until:</strong> {expiry}</p>
		</div>
		
		<h3 style=\"color: #2c3e50;\">How to Activate Your License:</h3>
		<ol style=\"line-height: 1.6;\">
			<li>Install the Withdrawal Rights Button plugin on your website</li>
			<li>Go to <strong>Withdrawal Rights → Settings → License</strong></li>
			<li>Enter your license key in the \"Client API Key\" field</li>
			<li>Save the settings</li>
		</ol>
		
		<div style=\"background: #e3f2fd; border: 1px solid #90caf9; padding: 15px; border-radius: 6px; margin: 25px 0;\">
			<p style=\"margin: 0;\"><strong>💡 Tip:</strong> You can manage your license and all activations in the <a href=\"{portal_url}\" style=\"color: #1976d2;\">License Portal</a>.</p>
		</div>
		
		<p>If you have any questions, please don\\\'t hesitate to contact us!</p>
		<p>Best regards<br><strong>{site_name}</strong></p>
	</div>
	
	<div style=\"text-align: center; margin-top: 20px;\">
		<p style=\"font-size: 12px; color: #666;\">This email was generated automatically.</p>
	</div>
</div>';
	}

	public static function get_default_html_template_german(): string {
		return '<div style=\"font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;\">
	<h2 style=\"color: #333; margin-bottom: 20px;\">Widerruf erhalten</h2>
	<p>Sehr geehrte/r {name},</p>
	<p>wir bestätigen den Erhalt Ihres Widerrufs.</p>
	<div style=\"background: #f8f9fa; padding: 15px; border-radius: 4px; margin: 20px 0;\">
		<p style=\"margin: 0;\"><strong>Bestellnummer:</strong> {order_id}</p>
		<p style=\"margin: 5px 0 0;\"><strong>Eingereicht am:</strong> {timestamp}</p>
	</div>
	<p>Wir werden Ihren Widerruf schnellstmöglich bearbeiten und Sie über die weiteren Schritte informieren.</p>
	
	<div style=\"background: #e8f4fd; padding: 15px; border-radius: 4px; margin: 20px 0; border-left: 4px solid #0073aa;\">
		<h3 style=\"margin-top: 0; color: #333; font-size: 16px;\">Rücksendung der Ware</h3>
		<p>Falls Sie Ware zurücksenden müssen, verwenden Sie bitte folgende Adresse:</p>
		<div style=\"background: white; padding: 12px; border-radius: 3px; font-family: monospace; white-space: pre-line;\">
{return_address_formatted}</div>
	</div>
	
	<p>Mit freundlichen Grüßen<br>{site_name}</p>
	<hr style=\"margin: 30px 0; border: none; border-top: 1px solid #ddd;\">
	<p style=\"font-size: 12px; color: #666;\">Diese E-Mail wurde automatisch generiert.</p>
</div>';
	}

	public static function get_default_html_template_english(): string {
		return '<div style=\"font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;\">
	<h2 style=\"color: #333; margin-bottom: 20px;\">Withdrawal Received</h2>
	<p>Dear {name},</p>
	<p>We confirm receipt of your withdrawal request.</p>
	<div style=\"background: #f8f9fa; padding: 15px; border-radius: 4px; margin: 20px 0;\">
		<p style=\"margin: 0;\"><strong>Order Number:</strong> {order_id}</p>
		<p style=\"margin: 5px 0 0;\"><strong>Submitted on:</strong> {timestamp}</p>
	</div>
	<p>We will process your withdrawal request as soon as possible and inform you about the next steps.</p>
	
	<div style=\"background: #e8f4fd; padding: 15px; border-radius: 4px; margin: 20px 0; border-left: 4px solid #0073aa;\">
		<h3 style=\"margin-top: 0; color: #333; font-size: 16px;\">Return Address</h3>
		<p>If you need to return goods, please use the following address:</p>
		<div style=\"background: white; padding: 12px; border-radius: 3px; font-family: monospace; white-space: pre-line;\">
{return_address_formatted}</div>
	</div>
	
	<p>Best regards<br>{site_name}</p>
	<hr style=\"margin: 30px 0; border: none; border-top: 1px solid #ddd;\">
	<p style=\"font-size: 12px; color: #666;\">This email was generated automatically.</p>
</div>';
	}

	public static function get_default_auto_withdrawal_html_template_german(): string {
		return '
<div style=\"font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #ffffff;\">
	<div style=\"background-color: #f8f9fa; padding: 20px; border-bottom: 2px solid #0A7CFF;\">
		<h1 style=\"margin: 0; color: #333; font-size: 24px;\">Widerrufsbelehrung</h1>
		<p style=\"margin: 5px 0 0; color: #666; font-size: 14px;\">Bestellung #{order_number}</p>
	</div>

	<div style=\"padding: 30px 20px;\">
		<p style=\"font-size: 16px; line-height: 1.6; color: #333;\">Sehr geehrte/r {customer_name},</p>

		<p style=\"font-size: 14px; line-height: 1.6; color: #333;\">
			vielen Dank für Ihre Bestellung. Gemäß EU-Verbraucherrechterichtlinie 2023/2673 Art. 12 möchten wir Sie über Ihr Widerrufsrecht informieren:
		</p>

		<div style=\"background-color: #f8f9fa; border-left: 4px solid #0A7CFF; padding: 20px; margin: 25px 0;\">
			<h2 style=\"margin: 0 0 15px; color: #333; font-size: 18px;\">🔄 Ihr Widerrufsrecht</h2>
			<p style=\"margin: 0 0 10px; font-size: 14px; line-height: 1.6;\">
				Sie haben das Recht, binnen <strong>14 Tagen</strong> ohne Angabe von Gründen diesen Vertrag zu widerrufen.
			</p>
			<p style=\"margin: 0; font-size: 14px; line-height: 1.6;\">
				Die Widerrufsfrist beträgt 14 Tage ab dem Tag, an dem Sie oder ein von Ihnen benannter Dritter, der nicht Beförderer ist, die Waren in Besitz genommen haben bzw. hat.
			</p>
		</div>

		<div style=\"background-color: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 20px; margin: 25px 0;\">
			<h3 style=\"margin: 0 0 15px; color: #856404; font-size: 16px;\">⏰ Ihre Widerrufsfrist endet am</h3>
			<p style=\"margin: 0; font-size: 18px; font-weight: bold; color: #856404;\">
				{withdrawal_deadline}
			</p>
		</div>

		<div style=\"background-color: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 20px; margin: 25px 0;\">
			<h3 style=\"margin: 0 0 15px; color: #333; font-size: 16px;\">📝 So können Sie widerrufen</h3>
			<p style=\"margin: 0 0 15px; font-size: 14px; line-height: 1.6;\">
				Um Ihr Widerrufsrecht auszuüben, müssen Sie uns mittels einer eindeutigen Erklärung über Ihren Entschluss, diesen Vertrag zu widerrufen, informieren.
			</p>
			
			<div style=\"background-color: #ffffff; border: 2px solid #0A7CFF; border-radius: 8px; padding: 15px; margin: 15px 0;\">
				<h4 style=\"margin: 0 0 10px; color: #0A7CFF; font-size: 14px;\">🌐 Online-Widerruf (empfohlen)</h4>
				<p style=\"margin: 0 0 10px; font-size: 13px; line-height: 1.4;\">
					Nutzen Sie unser Online-Widerrufsformular für eine schnelle und sichere Abwicklung:
				</p>
				<a href=\"{withdrawal_form_url}\" style=\"display: inline-block; background-color: #0A7CFF; color: #ffffff; text-decoration: none; padding: 10px 20px; border-radius: 5px; font-weight: bold; font-size: 14px;\">
					Zum Widerrufsformular
				</a>
			</div>

			<div style=\"margin: 15px 0;\">
				<h4 style=\"margin: 0 0 10px; color: #333; font-size: 14px;\">📧 Per E-Mail</h4>
				<p style=\"margin: 0; font-size: 13px; line-height: 1.4;\">
					E-Mail an: <a href=\"mailto:{contact_email}\" style=\"color: #0A7CFF;\">{contact_email}</a>
				</p>
			</div>

			<div style=\"margin: 15px 0;\">
				<h4 style=\"margin: 0 0 10px; color: #333; font-size: 14px;\">📮 Per Post</h4>
				<p style=\"margin: 0; font-size: 13px; line-height: 1.4;\">
					{return_address_formatted}
				</p>
			</div>
		</div>

		<div style=\"background-color: #e7f3ff; border: 1px solid #b3d9ff; border-radius: 8px; padding: 20px; margin: 25px 0;\">
			<h3 style=\"margin: 0 0 15px; color: #004085; font-size: 16px;\">📦 Rücksendung der Waren</h3>
			<p style=\"margin: 0 0 10px; font-size: 14px; line-height: 1.6;\">
				Sie müssen die Waren unverzüglich und in jedem Fall spätestens binnen 14 Tagen ab dem Tag, an dem Sie uns über den Widerruf informiert haben, an uns zurücksenden oder übergeben.
			</p>
			<p style=\"margin: 0; font-size: 13px; color: #666; line-height: 1.4;\">
				<strong>Rücksendung an:</strong><br>
				{return_address_formatted}
			</p>
		</div>

		<div style=\"background-color: #f0f8f0; border: 1px solid #c3e6c3; border-radius: 8px; padding: 15px; margin: 25px 0;\">
			<p style=\"margin: 0; font-size: 13px; color: #155724; line-height: 1.4;\">
				💰 <strong>Kostenerstattung:</strong> Wir erstatten Ihnen alle Zahlungen, die wir von Ihnen erhalten haben, spätestens binnen 14 Tagen ab Erhalt Ihrer Widerrufserklärung.
			</p>
		</div>

		<hr style=\"border: none; height: 1px; background-color: #dee2e6; margin: 30px 0;\">

		<p style=\"font-size: 14px; line-height: 1.6; color: #333;\">
			Bei Fragen zu Ihrem Widerrufsrecht können Sie sich gerne an uns wenden:
		</p>
		
		<div style=\"font-size: 13px; color: #666; line-height: 1.4;\">
			<p style=\"margin: 5px 0;\"><strong>E-Mail:</strong> {contact_email}</p>
			<p style=\"margin: 5px 0;\"><strong>Telefon:</strong> {contact_phone}</p>
		</div>

		<p style=\"font-size: 14px; line-height: 1.6; color: #333; margin-top: 20px;\">
			Mit freundlichen Grüßen<br>
			<strong>{site_name}</strong>
		</p>
	</div>

	<div style=\"background-color: #f8f9fa; padding: 15px 20px; border-top: 1px solid #dee2e6;\">
		<p style=\"font-size: 12px; color: #666; margin: 0; text-align: center;\">
			Diese Widerrufsbelehrung wurde gemäß EU-Richtlinie 2023/2673 Art. 12 automatisch generiert.
		</p>
	</div>
</div>';
	}

	public static function get_default_auto_withdrawal_text_template_german(): string {
		return 'WIDERRUFSBELEHRUNG
Bestellung #{order_number}

Sehr geehrte/r {customer_name},

vielen Dank für Ihre Bestellung. Gemäß EU-Verbraucherrechterichtlinie 2023/2673 Art. 12 möchten wir Sie über Ihr Widerrufsrecht informieren:

=== IHR WIDERRUFSRECHT ===

Sie haben das Recht, binnen 14 Tagen ohne Angabe von Gründen diesen Vertrag zu widerrufen.

Die Widerrufsfrist beträgt 14 Tage ab dem Tag, an dem Sie oder ein von Ihnen benannter Dritter, der nicht Beförderer ist, die Waren in Besitz genommen haben bzw. hat.

IHRE WIDERRUFSFRIST ENDET AM: {withdrawal_deadline}

=== SO KÖNNEN SIE WIDERRUFEN ===

Um Ihr Widerrufsrecht auszuüben, müssen Sie uns mittels einer eindeutigen Erklärung über Ihren Entschluss, diesen Vertrag zu widerrufen, informieren.

ONLINE-WIDERRUF (empfohlen):
Nutzen Sie unser Online-Widerrufsformular: {withdrawal_form_url}

PER E-MAIL:
E-Mail an: {contact_email}

PER POST:
{return_address_formatted}

=== RÜCKSENDUNG DER WAREN ===

Sie müssen die Waren unverzüglich und in jedem Fall spätestens binnen 14 Tagen ab dem Tag, an dem Sie uns über den Widerruf informiert haben, an uns zurücksenden oder übergeben.

Rücksendung an:
{return_address_formatted}

=== KOSTENERSTATTUNG ===

Wir erstatten Ihnen alle Zahlungen, die wir von Ihnen erhalten haben, spätestens binnen 14 Tagen ab Erhalt Ihrer Widerrufserklärung.

=== KONTAKT ===

Bei Fragen zu Ihrem Widerrufsrecht:
E-Mail: {contact_email}
Telefon: {contact_phone}

Mit freundlichen Grüßen
{site_name}

---
Diese Widerrufsbelehrung wurde gemäß EU-Richtlinie 2023/2673 Art. 12 automatisch generiert.

Verfügbare Variablen: {customer_name}, {order_number}, {withdrawal_deadline}, {withdrawal_form_url}, {contact_email}, {contact_phone}, {return_address_formatted}, {site_name}';
	}

	public static function get_default_auto_withdrawal_html_template_english(): string {
		return '
<div style=\"font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #ffffff;\">
	<div style=\"background-color: #f8f9fa; padding: 20px; border-bottom: 2px solid #0A7CFF;\">
		<h1 style=\"margin: 0; color: #333; font-size: 24px;\">Withdrawal Instructions</h1>
		<p style=\"margin: 5px 0 0; color: #666; font-size: 14px;\">Order #{order_number}</p>
	</div>

	<div style=\"padding: 30px 20px;\">
		<p style=\"font-size: 16px; line-height: 1.6; color: #333;\">Dear {customer_name},</p>

		<p style=\"font-size: 14px; line-height: 1.6; color: #333;\">
			Thank you for your order. In accordance with EU Consumer Rights Directive 2023/2673 Art. 12, we would like to inform you about your right of withdrawal:
		</p>

		<div style=\"background-color: #f8f9fa; border-left: 4px solid #0A7CFF; padding: 20px; margin: 25px 0;\">
			<h2 style=\"margin: 0 0 15px; color: #333; font-size: 18px;\">🔄 Your Right of Withdrawal</h2>
			<p style=\"margin: 0 0 10px; font-size: 14px; line-height: 1.6;\">
				You have the right to withdraw from this contract within <strong>14 days</strong> without giving any reason.
			</p>
			<p style=\"margin: 0; font-size: 14px; line-height: 1.6;\">
				The withdrawal period will expire after 14 days from the day on which you acquire, or a third party other than the carrier and indicated by you acquires, physical possession of the goods.
			</p>
		</div>

		<div style=\"background-color: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 20px; margin: 25px 0;\">
			<h3 style=\"margin: 0 0 15px; color: #856404; font-size: 16px;\">⏰ Your withdrawal period expires on</h3>
			<p style=\"margin: 0; font-size: 18px; font-weight: bold; color: #856404;\">
				{withdrawal_deadline}
			</p>
		</div>

		<div style=\"background-color: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 20px; margin: 25px 0;\">
			<h3 style=\"margin: 0 0 15px; color: #333; font-size: 16px;\">📝 How to withdraw</h3>
			<p style=\"margin: 0 0 15px; font-size: 14px; line-height: 1.6;\">
				To exercise the right of withdrawal, you must inform us of your decision to withdraw from this contract by an unequivocal statement.
			</p>
			
			<div style=\"background-color: #ffffff; border: 2px solid #0A7CFF; border-radius: 8px; padding: 15px; margin: 15px 0;\">
				<h4 style=\"margin: 0 0 10px; color: #0A7CFF; font-size: 14px;\">🌐 Online Withdrawal (recommended)</h4>
				<p style=\"margin: 0 0 10px; font-size: 13px; line-height: 1.4;\">
					Use our online withdrawal form for fast and secure processing:
				</p>
				<a href=\"{withdrawal_form_url}\" style=\"display: inline-block; background-color: #0A7CFF; color: #ffffff; text-decoration: none; padding: 10px 20px; border-radius: 5px; font-weight: bold; font-size: 14px;\">
					Go to Withdrawal Form
				</a>
			</div>

			<div style=\"margin: 15px 0;\">
				<h4 style=\"margin: 0 0 10px; color: #333; font-size: 14px;\">📧 By Email</h4>
				<p style=\"margin: 0; font-size: 13px; line-height: 1.4;\">
					Email to: <a href=\"mailto:{contact_email}\" style=\"color: #0A7CFF;\">{contact_email}</a>
				</p>
			</div>

			<div style=\"margin: 15px 0;\">
				<h4 style=\"margin: 0 0 10px; color: #333; font-size: 14px;\">📮 By Mail</h4>
				<p style=\"margin: 0; font-size: 13px; line-height: 1.4;\">
					{return_address_formatted}
				</p>
			</div>
		</div>

		<div style=\"background-color: #e7f3ff; border: 1px solid #b3d9ff; border-radius: 8px; padding: 20px; margin: 25px 0;\">
			<h3 style=\"margin: 0 0 15px; color: #004085; font-size: 16px;\">📦 Return of goods</h3>
			<p style=\"margin: 0 0 10px; font-size: 14px; line-height: 1.6;\">
				You shall send back the goods or hand them over to us without undue delay and in any event not later than 14 days from the day on which you communicate your withdrawal from this contract to us.
			</p>
			<p style=\"margin: 0; font-size: 13px; color: #666; line-height: 1.4;\">
				<strong>Return address:</strong><br>
				{return_address_formatted}
			</p>
		</div>

		<div style=\"background-color: #f0f8f0; border: 1px solid #c3e6c3; border-radius: 8px; padding: 15px; margin: 25px 0;\">
			<p style=\"margin: 0; font-size: 13px; color: #155724; line-height: 1.4;\">
				💰 <strong>Refund:</strong> We will reimburse all payments received from you, including delivery costs, no later than 14 days from the day we receive your withdrawal notice.
			</p>
		</div>

		<hr style=\"border: none; height: 1px; background-color: #dee2e6; margin: 30px 0;\">

		<p style=\"font-size: 14px; line-height: 1.6; color: #333;\">
			If you have any questions about your right of withdrawal, please feel free to contact us:
		</p>
		
		<div style=\"font-size: 13px; color: #666; line-height: 1.4;\">
			<p style=\"margin: 5px 0;\"><strong>Email:</strong> {contact_email}</p>
			<p style=\"margin: 5px 0;\"><strong>Phone:</strong> {contact_phone}</p>
		</div>

		<p style=\"font-size: 14px; line-height: 1.6; color: #333; margin-top: 20px;\">
			Best regards<br>
			<strong>{site_name}</strong>
		</p>
	</div>

	<div style=\"background-color: #f8f9fa; padding: 15px 20px; border-top: 1px solid #dee2e6;\">
		<p style=\"font-size: 12px; color: #666; margin: 0; text-align: center;\">
			This withdrawal instruction was generated automatically according to EU Directive 2023/2673 Art. 12.
		</p>
	</div>
</div>';
	}

	public static function get_default_auto_withdrawal_text_template_english(): string {
		return 'WITHDRAWAL INSTRUCTIONS
Order #{order_number}

Dear {customer_name},

Thank you for your order. In accordance with EU Consumer Rights Directive 2023/2673 Art. 12, we would like to inform you about your right of withdrawal:

=== YOUR RIGHT OF WITHDRAWAL ===

You have the right to withdraw from this contract within 14 days without giving any reason.

The withdrawal period will expire after 14 days from the day on which you acquire, or a third party other than the carrier and indicated by you acquires, physical possession of the goods.

YOUR WITHDRAWAL PERIOD EXPIRES ON: {withdrawal_deadline}

=== HOW TO WITHDRAW ===

To exercise the right of withdrawal, you must inform us of your decision to withdraw from this contract by an unequivocal statement.

ONLINE WITHDRAWAL (recommended):
Use our online withdrawal form: {withdrawal_form_url}

BY EMAIL:
Email to: {contact_email}

BY MAIL:
{return_address_formatted}

=== RETURN OF GOODS ===

You shall send back the goods or hand them over to us without undue delay and in any event not later than 14 days from the day on which you communicate your withdrawal from this contract to us.

Return address:
{return_address_formatted}

=== REFUND ===

We will reimburse all payments received from you, including delivery costs, no later than 14 days from the day we receive your withdrawal notice.

=== CONTACT ===

If you have questions about your right of withdrawal:
Email: {contact_email}
Phone: {contact_phone}

Best regards
{site_name}

---
This withdrawal instruction was generated automatically according to EU Directive 2023/2673 Art. 12.

Available variables: {customer_name}, {order_number}, {withdrawal_deadline}, {withdrawal_form_url}, {contact_email}, {contact_phone}, {return_address_formatted}, {site_name}';
	}

	public static function get_default_auto_withdrawal_html_german(): string {
		return '<div style=\"font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9;\">
	<h1 style=\"color: #2c3e50; text-align: center; margin-bottom: 30px;\">Widerrufsrecht</h1>
	
	<div style=\"background: white; padding: 30px; border-radius: 8px; margin-bottom: 20px;\">
		<h2 style=\"color: #3C087E; margin-bottom: 20px;\">Wichtige Information zu Ihrem Widerrufsrecht</h2>
		
		<p>Liebe/r {customer_name},</p>
		
		<p>hiermit informieren wir Sie gemäß EU-Richtlinie 2023/2673 Artikel 12 über Ihr Widerrufsrecht bei Ihrer Bestellung #{order_id}.</p>
		
		<h3 style=\"color: #2c3e50; margin-top: 30px; margin-bottom: 15px;\">Widerrufsrecht</h3>
		<p>Sie haben das Recht, binnen vierzehn Tagen ohne Angabe von Gründen diesen Vertrag zu widerrufen.</p>
		
		<p>Die Widerrufsfrist beträgt vierzehn Tage ab dem Tag, an dem Sie oder ein von Ihnen benannter Dritter, der nicht der Beförderer ist, die Waren in Besitz genommen haben bzw. hat.</p>
		
		<h3 style=\"color: #2c3e50; margin-top: 30px; margin-bottom: 15px;\">Widerrufsfolgen</h3>
		<p>Wenn Sie diesen Vertrag widerrufen, haben wir Ihnen alle Zahlungen, die wir von Ihnen erhalten haben, einschließlich der Lieferkosten (mit Ausnahme der zusätzlichen Kosten, die sich daraus ergeben, dass Sie eine andere Art der Lieferung als die von uns angebotene, günstigste Standardlieferung gewählt haben), unverzüglich und spätestens binnen vierzehn Tagen ab dem Tag zurückzuzahlen, an dem die Mitteilung über Ihren Widerruf dieses Vertrags bei uns eingegangen ist.</p>
		
		<div style=\"background: #e8f4f8; padding: 20px; border-radius: 6px; margin: 30px 0;\">
			<h3 style=\"color: #155724; margin-top: 0;\">Rücksendeadresse</h3>
			<p style=\"margin-bottom: 0;\">{return_address_formatted}</p>
		</div>
		
		<p style=\"text-align: center; margin-top: 30px;\">
			<a href=\"{withdrawal_form_url}\" style=\"background: #3C087E; color: white; padding: 15px 30px; text-decoration: none; border-radius: 6px; display: inline-block;\">Jetzt online widerrufen</a>
		</p>
	</div>
	
	<p style=\"font-size: 12px; color: #666; text-align: center;\">Diese E-Mail wurde automatisch generiert.</p>
</div>';
	}

	public static function get_default_auto_withdrawal_text_german(): string {
		return 'Wichtige Information zu Ihrem Widerrufsrecht

Liebe/r {customer_name},

hiermit informieren wir Sie gemäß EU-Richtlinie 2023/2673 Artikel 12 über Ihr Widerrufsrecht bei Ihrer Bestellung #{order_id}.

WIDERRUFSRECHT

Sie haben das Recht, binnen vierzehn Tagen ohne Angabe von Gründen diesen Vertrag zu widerrufen.

Die Widerrufsfrist beträgt vierzehn Tage ab dem Tag, an dem Sie oder ein von Ihnen benannter Dritter, der nicht der Beförderer ist, die Waren in Besitz genommen haben bzw. hat.

WIDERRUFSFOLGEN

Wenn Sie diesen Vertrag widerrufen, haben wir Ihnen alle Zahlungen, die wir von Ihnen erhalten haben, einschließlich der Lieferkosten (mit Ausnahme der zusätzlichen Kosten, die sich daraus ergeben, dass Sie eine andere Art der Lieferung als die von uns angebotene, günstigste Standardlieferung gewählt haben), unverzüglich und spätestens binnen vierzehn Tagen ab dem Tag zurückzuzahlen, an dem die Mitteilung über Ihren Widerruf dieses Vertrags bei uns eingegangen ist.

RÜCKSENDEADRESSE:
{return_address_formatted}

Online widerrufen: {withdrawal_form_url}

Mit freundlichen Grüßen
{site_name}

---
Diese E-Mail wurde automatisch generiert.';
	}

	public static function get_default_auto_withdrawal_html_english(): string {
		return '<div style=\"font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9;\">
	<h1 style=\"color: #2c3e50; text-align: center; margin-bottom: 30px;\">Right of Withdrawal</h1>
	
	<div style=\"background: white; padding: 30px; border-radius: 8px; margin-bottom: 20px;\">
		<h2 style=\"color: #3C087E; margin-bottom: 20px;\">Important Information About Your Right of Withdrawal</h2>
		
		<p>Dear {customer_name},</p>
		
		<p>We hereby inform you according to EU Directive 2023/2673 Article 12 about your right of withdrawal for your order #{order_id}.</p>
		
		<h3 style=\"color: #2c3e50; margin-top: 30px; margin-bottom: 15px;\">Right of Withdrawal</h3>
		<p>You have the right to withdraw from this contract within fourteen days without giving any reason.</p>
		
		<p>The withdrawal period expires fourteen days after the day on which you acquire, or a third party other than the carrier and indicated by you acquires, physical possession of the goods.</p>
		
		<h3 style=\"color: #2c3e50; margin-top: 30px; margin-bottom: 15px;\">Effects of Withdrawal</h3>
		<p>If you withdraw from this contract, we shall reimburse to you all payments received from you, including the costs of delivery (with the exception of the supplementary costs resulting from your choice of a type of delivery other than the least expensive type of standard delivery offered by us), without undue delay and in any event not later than 14 days from the day on which we are informed about your decision to withdraw from this contract.</p>
		
		<div style=\"background: #e8f4f8; padding: 20px; border-radius: 6px; margin: 30px 0;\">
			<h3 style=\"color: #155724; margin-top: 0;\">Return Address</h3>
			<p style=\"margin-bottom: 0;\">{return_address_formatted}</p>
		</div>
		
		<p style=\"text-align: center; margin-top: 30px;\">
			<a href=\"{withdrawal_form_url}\" style=\"background: #3C087E; color: white; padding: 15px 30px; text-decoration: none; border-radius: 6px; display: inline-block;\">Withdraw Online Now</a>
		</p>
	</div>
	
	<p style=\"font-size: 12px; color: #666; text-align: center;\">This email was generated automatically.</p>
</div>';
	}

	public static function get_default_auto_withdrawal_text_english(): string {
		return 'Important Information About Your Right of Withdrawal

Dear {customer_name},

We hereby inform you according to EU Directive 2023/2673 Article 12 about your right of withdrawal for your order #{order_id}.

RIGHT OF WITHDRAWAL

You have the right to withdraw from this contract within fourteen days without giving any reason.

The withdrawal period expires fourteen days after the day on which you acquire, or a third party other than the carrier and indicated by you acquires, physical possession of the goods.

EFFECTS OF WITHDRAWAL

If you withdraw from this contract, we shall reimburse to you all payments received from you, including the costs of delivery (with the exception of the supplementary costs resulting from your choice of a type of delivery other than the least expensive type of standard delivery offered by us), without undue delay and in any event not later than 14 days from the day on which we are informed about your decision to withdraw from this contract.

RETURN ADDRESS:
{return_address_formatted}

Withdraw online: {withdrawal_form_url}

Best regards
{site_name}

---
This email was generated automatically.';
	}

	public static function get_default_auto_withdrawal_html_austrian(): string {
		return '<div style=\"font-family: Arial, sans-serif;max-width: 600px;margin: 0 auto;background-color: #ffffff\">
    <div style=\"background-color: #f8f9fa;padding: 20px;border-bottom: 2px solid #0A7CFF\">
        <h1 style=\"margin: 0;color: #333;font-size: 24px\">Rücktrittsbelehrung</h1>
        <p style=\"margin: 5px 0 0;color: #666;font-size: 14px\">Bestellung #{order_number}</p>
    </div>

    <div style=\"padding: 30px 20px\">
        <p style=\"font-size: 16px;line-height: 1.6;color: #333\">Sehr geehrte/r {customer_name},</p>

        <p style=\"font-size: 14px;line-height: 1.6;color: #333\">
            vielen Dank für Ihre Bestellung. Gemäß österreichischem Konsumentenschutzgesetz möchten wir Sie über Ihr Rücktrittsrecht informieren:
        </p>

        <div style=\"background-color: #f8f9fa;border-left: 4px solid #0A7CFF;padding: 20px;margin: 25px 0\">
            <h2 style=\"margin: 0 0 15px;color: #333;font-size: 18px\">🔄 Ihr Rücktrittsrecht</h2>
            <p style=\"margin: 0 0 10px;font-size: 14px;line-height: 1.6\">
                Sie haben das Recht, binnen <strong>14 Tagen</strong> ohne Angabe von Gründen von diesem Vertrag zurückzutreten.
            </p>
            <p style=\"margin: 0;font-size: 14px;line-height: 1.6\">
                Die Rücktrittsfrist beträgt 14 Tage ab dem Tag, an dem Sie oder ein von Ihnen benannter Dritter, der nicht Beförderer ist, die Waren in Besitz genommen haben bzw. hat.
            </p>
        </div>

        <div style=\"background-color: #fff3cd;border: 1px solid #ffeaa7;border-radius: 8px;padding: 20px;margin: 25px 0\">
            <h3 style=\"margin: 0 0 15px;color: #856404;font-size: 16px\">⏰ Ihre Rücktrittsfrist endet am</h3>
            <p style=\"margin: 0;font-size: 18px;font-weight: bold;color: #856404\">
                {withdrawal_deadline}
            </p>
        </div>

        <div style=\"background-color: #f8f9fa;border: 1px solid #dee2e6;border-radius: 8px;padding: 20px;margin: 25px 0\">
            <h3 style=\"margin: 0 0 15px;color: #333;font-size: 16px\">📝 So können Sie zurücktreten</h3>
            <p style=\"margin: 0 0 15px;font-size: 14px;line-height: 1.6\">
                Um Ihr Rücktrittsrecht auszuüben, müssen Sie uns mittels einer eindeutigen Erklärung über Ihren Entschluss, von diesem Vertrag zurückzutreten, informieren.
            </p>
            
            <div style=\"background-color: #ffffff;border: 2px solid #0A7CFF;border-radius: 8px;padding: 15px;margin: 15px 0\">
                <h4 style=\"margin: 0 0 10px;color: #0A7CFF;font-size: 14px\">🌐 Online-Rücktritt (empfohlen)</h4>
                <p style=\"margin: 0 0 10px;font-size: 13px;line-height: 1.4\">
                    Nutzen Sie unser Online-Rücktrittsformular für eine schnelle und sichere Abwicklung:
                </p>
                <a href=\"{withdrawal_form_url}\" style=\"background-color: #0A7CFF;color: #ffffff;text-decoration: none;padding: 10px 20px;border-radius: 5px;font-weight: bold;font-size: 14px\">
                    Zum Rücktrittsformular
                </a>
            </div>

            <div style=\"margin: 15px 0\">
                <h4 style=\"margin: 0 0 10px;color: #333;font-size: 14px\">📧 Per E-Mail</h4>
                <p style=\"margin: 0;font-size: 13px;line-height: 1.4\">
                    E-Mail an: <a href=\"mailto:{contact_email}\" style=\"color: #0A7CFF\">{contact_email}</a>
                </p>
            </div>

            <div style=\"margin: 15px 0\">
                <h4 style=\"margin: 0 0 10px;color: #333;font-size: 14px\">📮 Per Post</h4>
                <p style=\"margin: 0;font-size: 13px;line-height: 1.4\">
                    {return_address_formatted}
                </p>
            </div>
        </div>

        <div style=\"background-color: #e7f3ff;border: 1px solid #b3d9ff;border-radius: 8px;padding: 20px;margin: 25px 0\">
            <h3 style=\"margin: 0 0 15px;color: #004085;font-size: 16px\">📦 Rücksendung der Waren</h3>
            <p style=\"margin: 0 0 10px;font-size: 14px;line-height: 1.6\">
                Sie müssen die Waren unverzüglich und in jedem Fall spätestens binnen 14 Tagen ab dem Tag, an dem Sie uns über den Rücktritt informiert haben, an uns zurücksenden oder übergeben.
            </p>
            <p style=\"margin: 0;font-size: 13px;color: #666;line-height: 1.4\">
                <strong>Rücksendung an:</strong><br>
                {return_address_formatted}
            </p>
        </div>

        <div style=\"background-color: #f0f8f0;border: 1px solid #c3e6c3;border-radius: 8px;padding: 15px;margin: 25px 0\">
            <p style=\"margin: 0;font-size: 13px;color: #155724;line-height: 1.4\">
                💰 <strong>Kostenerstattung:</strong> Wir erstatten Ihnen alle Zahlungen, die wir von Ihnen erhalten haben, spätestens binnen 14 Tagen ab Erhalt Ihrer Rücktrittserklärung.
            </p>
        </div>

        <hr style=\"border: none;height: 1px;background-color: #dee2e6;margin: 30px 0\">

        <p style=\"font-size: 14px;line-height: 1.6;color: #333\">
            Bei Fragen zu Ihrem Rücktrittsrecht können Sie sich gerne an uns wenden:
        </p>
        
        <div style=\"font-size: 13px;color: #666;line-height: 1.4\">
            <p style=\"margin: 5px 0\"><strong>E-Mail:</strong> {contact_email}</p>
            <p style=\"margin: 5px 0\"><strong>Telefon:</strong> {contact_phone}</p>
        </div>

        <p style=\"font-size: 14px;line-height: 1.6;color: #333;margin-top: 20px\">
            Mit freundlichen Grüßen<br>
            <strong>{site_name}</strong>
        </p>
    </div>

    <div style=\"background-color: #f8f9fa;padding: 15px 20px;border-top: 1px solid #dee2e6\">
        <p style=\"font-size: 12px;color: #666;margin: 0;text-align: center\">
            Diese Rücktrittsbelehrung wurde gemäß österreichischem Konsumentenschutzgesetz automatisch generiert.
        </p>
    </div>
</div>';
	}

	public static function get_default_auto_withdrawal_text_austrian(): string {
		return 'RÜCKTRITTSBELEHRUNG
Bestellung #{order_number}

Sehr geehrte/r {customer_name},

vielen Dank für Ihre Bestellung. Gemäß österreichischem Konsumentenschutzgesetz möchten wir Sie über Ihr Rücktrittsrecht informieren:

=== IHR RÜCKTRITTSRECHT ===

Sie haben das Recht, binnen 14 Tagen ohne Angabe von Gründen von diesem Vertrag zurückzutreten.

Die Rücktrittsfrist beträgt 14 Tage ab dem Tag, an dem Sie oder ein von Ihnen benannter Dritter, der nicht Beförderer ist, die Waren in Besitz genommen haben bzw. hat.

IHRE RÜCKTRITTSFRIST ENDET AM: {withdrawal_deadline}

=== SO KÖNNEN SIE ZURÜCKTRETEN ===

Um Ihr Rücktrittsrecht auszuüben, müssen Sie uns mittels einer eindeutigen Erklärung über Ihren Entschluss, von diesem Vertrag zurückzutreten, informieren.

ONLINE-RÜCKTRITT (empfohlen):
Nutzen Sie unser Online-Rücktrittsformular: {withdrawal_form_url}

PER E-MAIL:
E-Mail an: {contact_email}

PER POST:
{return_address_formatted}

=== RÜCKSENDUNG DER WAREN ===

Sie müssen die Waren unverzüglich und in jedem Fall spätestens binnen 14 Tagen ab dem Tag, an dem Sie uns über den Rücktritt informiert haben, an uns zurücksenden oder übergeben.

Rücksendung an:
{return_address_formatted}

=== KOSTENERSTATTUNG ===

Wir erstatten Ihnen alle Zahlungen, die wir von Ihnen erhalten haben, spätestens binnen 14 Tagen ab Erhalt Ihrer Rücktrittserklärung.

=== KONTAKT ===

Bei Fragen zu Ihrem Rücktrittsrecht:
E-Mail: {contact_email}
Telefon: {contact_phone}

Mit freundlichen Grüßen
{site_name}

---
Diese Rücktrittsbelehrung wurde gemäß österreichischem Konsumentenschutzgesetz automatisch generiert.

Verfügbare Variablen: {customer_name}, {order_number}, {withdrawal_deadline}, {withdrawal_form_url}, {contact_email}, {contact_phone}, {return_address_formatted}, {site_name}';
	}

	public static function get_default_text_template_german(): string {
		return 'WIDERRUFSBELEHRUNG
Bestellung #{order_number}

Sehr geehrte/r {customer_name},

vielen Dank für Ihre Bestellung. Gemäß EU-Verbraucherrechterichtlinie möchten wir Sie über Ihr Widerrufsrecht informieren:

=== IHR WIDERRUFSRECHT ===

Sie haben das Recht, binnen 14 Tagen ohne Angabe von Gründen diesen Vertrag zu widerrufen.

Die Widerrufsfrist beträgt 14 Tage ab dem Tag, an dem Sie oder ein von Ihnen benannter Dritter, der nicht Beförderer ist, die Waren in Besitz genommen haben bzw. hat.

IHRE WIDERRUFSFRIST ENDET AM: {withdrawal_deadline}

=== SO KÖNNEN SIE WIDERRUFEN ===

Um Ihr Widerrufsrecht auszuüben, müssen Sie uns mittels einer eindeutigen Erklärung über Ihren Entschluss, diesen Vertrag zu widerrufen, informieren.

ONLINE-WIDERRUF (empfohlen):
Nutzen Sie unser Online-Widerrufsformular: {withdrawal_form_url}

PER E-MAIL:
E-Mail an: {contact_email}

PER POST:
{return_address_formatted}

=== RÜCKSENDUNG DER WAREN ===

Sie müssen die Waren unverzüglich und in jedem Fall spätestens binnen 14 Tagen ab dem Tag, an dem Sie uns über den Widerruf informiert haben, an uns zurücksenden oder übergeben.

Rücksendung an:
{return_address_formatted}

=== KOSTENERSTATTUNG ===

Wir erstatten Ihnen alle Zahlungen, die wir von Ihnen erhalten haben, spätestens binnen 14 Tagen ab Erhalt Ihrer Widerrufserklärung.

=== KONTAKT ===

Bei Fragen zu Ihrem Widerrufsrecht:
E-Mail: {contact_email}
Telefon: {contact_phone}

Mit freundlichen Grüßen
{site_name}

---
Diese Widerrufsbelehrung wurde gemäß EU-Verbraucherrechterichtlinie automatisch generiert.';
	}

	public static function get_default_text_template_english(): string {
		return 'WITHDRAWAL NOTICE
Order #{order_number}

Dear {customer_name},

Thank you for your order. In accordance with EU Consumer Rights Directive, we would like to inform you about your right of withdrawal:

=== YOUR RIGHT OF WITHDRAWAL ===

You have the right to withdraw from this contract within 14 days without giving any reason.

The withdrawal period expires 14 days after the day on which you or a third party nominated by you, other than the carrier, acquires physical possession of the goods.

YOUR WITHDRAWAL DEADLINE IS: {withdrawal_deadline}

=== HOW TO WITHDRAW ===

To exercise your right of withdrawal, you must inform us of your decision to withdraw from this contract by an unequivocal statement.

ONLINE WITHDRAWAL (recommended):
Use our online withdrawal form: {withdrawal_form_url}

BY EMAIL:
Email to: {contact_email}

BY POST:
{return_address_formatted}

=== RETURNING THE GOODS ===

You must return the goods to us without undue delay and in any event not later than 14 days from the day on which you communicate your withdrawal from this contract to us.

Return to:
{return_address_formatted}

=== REFUND ===

We will reimburse all payments received from you no later than 14 days from the day on which we receive your withdrawal notice.

=== CONTACT ===

For questions about your right of withdrawal:
Email: {contact_email}
Phone: {contact_phone}

Best regards,
{site_name}

---
This withdrawal notice was automatically generated in accordance with EU Consumer Rights Directive.';
	}

	/**
	 * Get default withdrawal explanation in German
	 */
	public static function get_default_withdrawal_explanation_german(): string {
		return 'Das Widerrufsrecht ist ein gesetzlich verankertes Verbraucherrecht, das Ihnen ermöglicht, einen Kaufvertrag innerhalb von 14 Tagen ohne Angabe von Gründen zu widerrufen. Es dient Ihrem Schutz bei Online-Käufen und gibt Ihnen die Sicherheit, Ihre Entscheidung zu überdenken.';
	}

	/**
	 * Get default withdrawal explanation in English
	 */
	public static function get_default_withdrawal_explanation_english(): string {
		return 'The right of withdrawal is a legally established consumer right that allows you to withdraw from a purchase contract within 14 days without giving any reason. It serves to protect you when making online purchases and gives you the security to reconsider your decision.';
	}

	/**
	 * Get default deadline explanation in German
	 */
	public static function get_default_deadline_explanation_german(): string {
		return 'Die Widerrufsfrist beginnt am Tag nach dem Erhalt Ihrer Ware und beträgt 14 Kalendertage. Es zählt das Datum des Versands Ihrer Widerrufserklärung, nicht das Datum des Eingangs bei uns. Bewahren Sie daher einen Nachweis des Versands auf (z.B. Einschreibebeleg, E-Mail-Bestätigung).';
	}

	/**
	 * Get default deadline explanation in English
	 */
	public static function get_default_deadline_explanation_english(): string {
		return 'The withdrawal period begins the day after you receive your goods and lasts 14 calendar days. What counts is the date you send your withdrawal declaration, not the date we receive it. Therefore, keep proof of dispatch (e.g., registered mail receipt, email confirmation).';
	}

	/**
	 * Get default process explanation in German
	 */
	public static function get_default_process_explanation_german(): string {
		return 'Nach Erhalt Ihrer Widerrufserklärung erstatten wir Ihnen innerhalb von 14 Tagen alle Zahlungen zurück, die wir von Ihnen erhalten haben. Die Rückerstattung erfolgt über dasselbe Zahlungsmittel, das Sie bei der Bestellung verwendet haben. Die Ware muss innerhalb von 14 Tagen nach Widerruf an uns zurückgesendet werden.';
	}

	/**
	 * Get default process explanation in English
	 */
	public static function get_default_process_explanation_english(): string {
		return 'After receiving your withdrawal declaration, we will refund all payments we have received from you within 14 days. The refund will be made using the same payment method you used for your order. The goods must be returned to us within 14 days of withdrawal.';
	}
}
