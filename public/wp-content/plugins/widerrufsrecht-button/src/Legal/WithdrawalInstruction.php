<?php
/**
 * EU Legal Withdrawal Instruction (Widerrufsbelehrung)
 * Based on EU Consumer Rights Directive 2011/83/EU Annex I(A)
 *
 * @package DKT\Widerrufsrecht\Legal
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Legal;

class WithdrawalInstruction {

	/**
	 * Get the complete EU-compliant withdrawal instruction text
	 *
	 * @param array $trader_info Trader information (name, address, phone, email).
	 * @return string Complete withdrawal instruction text.
	 */
	public static function get_instruction_text( array $trader_info = array() ): string {
		$default_trader = array(
			'name'    => get_option( 'blogname', '' ),
			'address' => self::get_shop_address(),
			'phone'   => get_option( 'woocommerce_store_phone', '' ),
			'email'   => get_option( 'admin_email', '' ),
		);

		$trader = wp_parse_args( $trader_info, $default_trader );

		$instruction = "
<h2>Widerrufsbelehrung</h2>

<p>Verbraucher haben das folgende Widerrufsrecht:</p>

<h3>Widerrufsrecht</h3>
<p>Sie haben das Recht, binnen vierzehn Tagen ohne Angabe von Gründen diesen Vertrag zu widerrufen.</p>

<p>Die Widerrufsfrist beträgt vierzehn Tage ab dem Tag,</p>
<ul>
<li>an dem Sie oder ein von Ihnen benannter Dritter, der nicht der Beförderer ist, die Waren in Besitz genommen haben bzw. hat;</li>
<li>im Falle eines Vertrags über mehrere Waren, die Sie im Rahmen einer einheitlichen Bestellung bestellt haben und die getrennt geliefert werden: an dem Sie oder ein von Ihnen benannter Dritter die letzte Ware in Besitz genommen haben bzw. hat.</li>
</ul>

<p>Um Ihr Widerrufsrecht auszuüben, müssen Sie uns ({trader_name}, {trader_address}, {trader_phone}, {trader_email}) mittels einer eindeutigen Erklärung (z. B. ein mit der Post versandter Brief, Telefax oder E-Mail) über Ihren Entschluss, diesen Vertrag zu widerrufen, informieren.</p>

<p>Sie können dafür das beigefügte Muster-Widerrufsformular verwenden, das jedoch nicht vorgeschrieben ist.</p>

<p>Zur Wahrung der Widerrufsfrist reicht es aus, dass Sie die Mitteilung über die Ausübung des Widerrufsrechts vor Ablauf der Widerrufsfrist absenden.</p>

<h3>Folgen des Widerrufs</h3>
<p>Wenn Sie diesen Vertrag widerrufen, haben wir Ihnen alle Zahlungen, die wir von Ihnen erhalten haben – einschließlich der Lieferkosten (mit Ausnahme der zusätzlichen Kosten, die sich daraus ergeben, dass Sie eine andere Art der Lieferung als die von uns angebotene günstigste Standardlieferung gewählt haben) – unverzüglich und spätestens binnen vierzehn Tagen ab dem Tag zurückzuzahlen, an dem die Mitteilung über Ihren Widerruf bei uns eingegangen ist.</p>

<p>Für diese Rückzahlung verwenden wir dasselbe Zahlungsmittel, das Sie bei der ursprünglichen Transaktion eingesetzt haben, es sei denn, mit Ihnen wurde ausdrücklich etwas anderes vereinbart; in keinem Fall werden Ihnen wegen dieser Rückzahlung Entgelte berechnet.</p>

<p>Wir können die Rückzahlung verweigern, bis wir die Waren wieder zurückerhalten haben oder bis Sie den Nachweis erbracht haben, dass Sie die Waren zurückgesandt haben – je nachdem, welches der frühere Zeitpunkt ist.</p>

<p>Sie haben die Waren unverzüglich und in jedem Fall spätestens binnen vierzehn Tagen ab dem Tag, an dem Sie uns über den Widerruf dieses Vertrags unterrichten, an uns zurückzusenden oder zu übergeben.</p>

<p>Die Frist ist gewahrt, wenn Sie die Waren vor Ablauf der Frist von vierzehn Tagen absenden.</p>

<p>Sie tragen die unmittelbaren Kosten der Rücksendung der Waren.</p>

<p>Sie müssen für einen etwaigen Wertverlust der Waren nur aufkommen, wenn dieser Wertverlust auf einen zur Prüfung der Beschaffenheit, Eigenschaften und Funktionsweise der Waren nicht notwendigen Umgang mit ihnen zurückzuführen ist.</p>
";

		// Replace placeholders
		$instruction = str_replace(
			array( '{trader_name}', '{trader_address}', '{trader_phone}', '{trader_email}' ),
			array( 
				esc_html( $trader['name'] ), 
				esc_html( $trader['address'] ), 
				esc_html( $trader['phone'] ), 
				esc_html( $trader['email'] ) 
			),
			$instruction
		);

		return $instruction;
	}

	/**
	 * Get the EU-compliant withdrawal form template
	 *
	 * @param array $trader_info Trader information.
	 * @return string Withdrawal form template.
	 */
	public static function get_withdrawal_form_template( array $trader_info = array() ): string {
		$default_trader = array(
			'name'    => get_option( 'blogname', '' ),
			'address' => self::get_shop_address(),
			'email'   => get_option( 'admin_email', '' ),
		);

		$trader = wp_parse_args( $trader_info, $default_trader );

		$form = "
<h2>Muster-Widerrufsformular</h2>
<p><em>(Wenn Sie den Vertrag widerrufen wollen, dann füllen Sie bitte dieses Formular aus und senden Sie es zurück.)</em></p>

<div class=\"withdrawal-form-template\">
<p><strong>– An {trader_name}, {trader_address}, {trader_email}:</strong></p>

<p><strong>– Hiermit widerrufe ich den von mir abgeschlossenen Vertrag über den Kauf der folgenden Waren / die Erbringung der folgenden Dienstleistung:</strong></p>
<p>_________________________________</p>

<p><strong>– Bestellt am / erhalten am:</strong></p>
<p>_________________________________</p>

<p><strong>– Name des Verbrauchers:</strong></p>
<p>_________________________________</p>

<p><strong>– Anschrift des Verbrauchers:</strong></p>
<p>_________________________________</p>
<p>_________________________________</p>

<p><strong>– Unterschrift des Verbrauchers (nur bei Mitteilung auf Papier):</strong></p>
<p>_________________________________</p>

<p><strong>– Datum:</strong></p>
<p>_________________________________</p>
</div>
";

		// Replace placeholders
		$form = str_replace(
			array( '{trader_name}', '{trader_address}', '{trader_email}' ),
			array( 
				esc_html( $trader['name'] ), 
				esc_html( $trader['address'] ), 
				esc_html( $trader['email'] ) 
			),
			$form
		);

		return $form;
	}

	/**
	 * Get complete withdrawal instruction with form
	 *
	 * @param array $trader_info Trader information.
	 * @return string Complete instruction and form.
	 */
	public static function get_complete_instruction( array $trader_info = array() ): string {
		return self::get_instruction_text( $trader_info ) . "\n\n" . self::get_withdrawal_form_template( $trader_info );
	}

	/**
	 * Get formatted shop address
	 *
	 * @return string Formatted address.
	 */
	private static function get_shop_address(): string {
		if ( ! function_exists( 'WC' ) ) {
			return '';
		}

		$address_parts = array_filter( array(
			get_option( 'woocommerce_store_address' ),
			get_option( 'woocommerce_store_address_2' ),
			get_option( 'woocommerce_store_postcode' ) . ' ' . get_option( 'woocommerce_store_city' ),
		) );

		return implode( ', ', $address_parts );
	}

	/**
	 * Generate withdrawal instruction for email templates
	 *
	 * @param array $trader_info Optional trader information override.
	 * @return string HTML formatted instruction for emails.
	 */
	public static function get_email_instruction( array $trader_info = array() ): string {
		$instruction = self::get_complete_instruction( $trader_info );
		
		// Add basic email styling
		$instruction = '<div style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">' . $instruction . '</div>';
		
		return $instruction;
	}

	/**
	 * Get withdrawal instruction for PDF generation
	 *
	 * @param array $trader_info Optional trader information override.
	 * @return string Plain text instruction for PDFs.
	 */
	public static function get_pdf_instruction( array $trader_info = array() ): string {
		$instruction = self::get_complete_instruction( $trader_info );
		
		// Strip HTML for PDF
		return wp_strip_all_tags( $instruction );
	}
}