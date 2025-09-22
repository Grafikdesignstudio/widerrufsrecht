<?php
/**
 * Automatic Withdrawal Instruction Email (EU Directive 2023/2673 Article 12)
 *
 * @package DKT\Widerrufsrecht\Emails
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Emails;

use DKT\Widerrufsrecht\Helpers\WithdrawalValidator;

class WithdrawalInstruction {

	public function init(): void {
		// Send withdrawal instruction after order completion
		add_action( 'woocommerce_order_status_processing', array( $this, 'send_withdrawal_instruction' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'send_withdrawal_instruction' ) );
	}

	/**
	 * Send withdrawal instruction email automatically
	 *
	 * @param int $order_id Order ID.
	 */
	public function send_withdrawal_instruction( int $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		// Check if already sent
		if ( $order->get_meta( '_withdrawal_instruction_sent', true ) ) {
			return;
		}

		$options = get_option( 'widerrufsrecht_button_options', array() );
		if ( empty( $options['enable_auto_withdrawal_instruction'] ) ) {
			return;
		}

		// Send the instruction
		$this->send_instruction_email( $order );

		// Mark as sent
		$order->update_meta_data( '_withdrawal_instruction_sent', current_time( 'mysql' ) );
		$order->save();
	}

	/**
	 * Send the withdrawal instruction email
	 *
	 * @param \WC_Order $order WooCommerce order.
	 */
	private function send_instruction_email( \WC_Order $order ): void {
		$customer_email = $order->get_billing_email();
		if ( ! $customer_email ) {
			return;
		}

		$is_german = $this->is_german_locale();

		$subject = $is_german
			? 'Widerrufsbelehrung für Ihre Bestellung #' . $order->get_order_number()
			: 'Withdrawal Instructions for Order #' . $order->get_order_number();

		$message = $this->get_instruction_content( $order );

		// Set HTML content type
		add_filter( 'wp_mail_content_type', array( $this, 'set_html_content_type' ) );

		// Send email
		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . get_option( 'blogname' ) . ' <' . get_option( 'admin_email' ) . '>',
		);

		$sent = wp_mail( $customer_email, $subject, $message, $headers );

		// Remove filter
		remove_filter( 'wp_mail_content_type', array( $this, 'set_html_content_type' ) );

		// Log result
		if ( $sent ) {
			$order->add_order_note(
				$is_german
					? 'Widerrufsbelehrung automatisch versendet'
					: 'Withdrawal instruction sent automatically'
			);
		}
	}

	/**
	 * Get withdrawal instruction content
	 *
	 * @param \WC_Order $order WooCommerce order.
	 * @return string HTML content.
	 */
	private function get_instruction_content( \WC_Order $order ): string {
		$is_german           = $this->is_german_locale();
		$deadline_date       = WithdrawalValidator::get_deadline_date_formatted( $order );
		$withdrawal_url      = wc_get_account_endpoint_url( 'withdrawal' ) . '?order_id=' . $order->get_id();
		$return_address_data = WithdrawalValidator::get_return_address_data();

		ob_start();
		?>
		<!DOCTYPE html>
		<html>
		<head>
			<meta charset="UTF-8">
			<title><?php echo $is_german ? 'Widerrufsbelehrung' : 'Withdrawal Instructions'; ?></title>
		</head>
		<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
			
			<div style="background: #f8f9fa; padding: 30px; border-radius: 8px; margin-bottom: 30px;">
				<h1 style="color: #2c3e50; margin: 0 0 20px 0; font-size: 24px;">
					<?php echo $is_german ? 'Widerrufsbelehrung' : 'Withdrawal Instructions'; ?>
				</h1>
				
				<p style="font-size: 16px; margin-bottom: 20px;">
					<?php echo $is_german ? 'Liebe/r Kunde/Kundin,' : 'Dear Customer,'; ?>
				</p>
				
				<p style="font-size: 14px; margin-bottom: 15px;">
					<?php
					echo $is_german
						? 'Vielen Dank für Ihre Bestellung. Hiermit informieren wir Sie gemäß EU-Richtlinie 2023/2673 über Ihr Widerrufsrecht:'
						: 'Thank you for your order. We hereby inform you about your right of withdrawal according to EU Directive 2023/2673:';
					?>
				</p>
			</div>

			<div style="background: white; border: 2px solid #e74c3c; border-radius: 8px; padding: 25px; margin-bottom: 30px;">
				<h2 style="color: #e74c3c; margin: 0 0 15px 0; font-size: 18px;">
					📋 <?php echo $is_german ? 'WIDERRUFSRECHT' : 'RIGHT OF WITHDRAWAL'; ?>
				</h2>
				
				<p style="font-size: 14px; margin-bottom: 15px; font-weight: bold;">
					<?php
					echo $is_german
						? 'Sie haben das Recht, binnen vierzehn Tagen ohne Angabe von Gründen diesen Vertrag zu widerrufen.'
						: 'You have the right to withdraw from this contract within fourteen days without giving any reason.';
					?>
				</p>
				
				<p style="font-size: 14px; margin-bottom: 15px;">
					<?php
					echo $is_german
						? 'Die Widerrufsfrist beträgt vierzehn Tage ab dem Tag des Vertragsschlusses.'
						: 'The withdrawal period expires fourteen days from the day of the conclusion of the contract.';
					?>
				</p>
				
				<?php if ( $deadline_date ) : ?>
				<div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 4px; margin: 15px 0;">
					<p style="margin: 0; font-weight: bold; color: #856404;">
						⏰ <?php echo $is_german ? 'Widerrufsfrist endet am:' : 'Withdrawal deadline:'; ?> 
						<span style="color: #d63031;"><?php echo esc_html( $deadline_date ); ?></span>
					</p>
				</div>
				<?php endif; ?>
			</div>

			<div style="background: #e8f5e8; border: 1px solid #27ae60; border-radius: 8px; padding: 25px; margin-bottom: 30px;">
				<h3 style="color: #27ae60; margin: 0 0 15px 0; font-size: 16px;">
					🖥️ <?php echo $is_german ? 'ONLINE WIDERRUF' : 'ONLINE WITHDRAWAL'; ?>
				</h3>
				
				<p style="font-size: 14px; margin-bottom: 20px;">
					<?php
					echo $is_german
						? 'Sie können Ihren Widerruf bequem online über unsere Website einreichen:'
						: 'You can conveniently submit your withdrawal online via our website:';
					?>
				</p>
				
				<div style="text-align: center; margin: 20px 0;">
					<a href="<?php echo esc_url( $withdrawal_url ); ?>" 
						style="background: #27ae60; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block; font-size: 16px;">
						<?php echo $is_german ? '🔗 Jetzt online widerrufen' : '🔗 Withdraw online now'; ?>
					</a>
				</div>
			</div>

			<div style="background: #f8f9fa; padding: 25px; border-radius: 8px; margin-bottom: 30px;">
				<h3 style="color: #2c3e50; margin: 0 0 15px 0; font-size: 16px;">
					📝 <?php echo $is_german ? 'WIDERRUFSFORMULAR' : 'WITHDRAWAL FORM'; ?>
				</h3>
				
				<p style="font-size: 14px; margin-bottom: 15px;">
					<?php
					echo $is_german
						? 'Alternativ können Sie das beigefügte Muster-Widerrufsformular verwenden, das jedoch nicht vorgeschrieben ist.'
						: 'Alternatively, you can use the attached sample withdrawal form, which is not mandatory.';
					?>
				</p>
				
				<div style="border: 2px dashed #bdc3c7; padding: 20px; margin: 15px 0; border-radius: 4px;">
					<h4 style="margin: 0 0 15px 0; font-size: 14px; color: #2c3e50;">
						<?php echo $is_german ? 'Muster-Widerrufsformular' : 'Sample Withdrawal Form'; ?>
					</h4>
					
					<p style="font-size: 13px; margin-bottom: 10px;">
						<?php echo $is_german ? '<strong>An:</strong>' : '<strong>To:</strong>'; ?><br>
						<?php
						// Show return address if available, otherwise shop address
						if ( ! empty( array_filter( $return_address_data, 'strlen' ) ) ) {
							echo esc_html( $return_address_data['return_address_formatted'] );
						} else {
							echo esc_html( get_option( 'blogname' ) ) . '<br>' . esc_html( get_option( 'admin_email' ) );
						}
						?>
					</p>
					
					<p style="font-size: 13px; margin-bottom: 10px;">
						<?php
						echo $is_german
							? 'Hiermit widerrufe(n) ich/wir (*) den von mir/uns (*) abgeschlossenen Vertrag über den Kauf der folgenden Waren (*):'
							: 'I/We (*) hereby give notice that I/We (*) withdraw from my/our (*) contract of sale of the following goods (*):';
						?>
					</p>
					
					<p style="font-size: 13px; margin-bottom: 10px;">
						<?php echo $is_german ? 'Bestellt am/erhalten am: _______________' : 'Ordered on/received on: _______________'; ?>
					</p>
					
					<p style="font-size: 13px; margin-bottom: 10px;">
						<?php echo $is_german ? 'Name des/der Verbraucher(s): _______________' : 'Name of consumer(s): _______________'; ?>
					</p>
					
					<p style="font-size: 13px; margin-bottom: 10px;">
						<?php echo $is_german ? 'Datum: _______________' : 'Date: _______________'; ?>
					</p>
					
					<p style="font-size: 12px; color: #7f8c8d; margin-top: 15px;">
						<?php echo $is_german ? '(*) Unzutreffendes streichen.' : '(*) Delete as appropriate.'; ?>
					</p>
				</div>
			</div>

			<?php if ( ! empty( array_filter( $return_address_data, 'strlen' ) ) ) : ?>
			<div style="background: #e3f2fd; border: 2px solid #2196f3; border-radius: 8px; padding: 25px; margin-bottom: 30px;">
				<h3 style="color: #1565c0; margin: 0 0 15px 0; font-size: 16px;">
					📦 <?php echo $is_german ? 'RÜCKSENDEADRESSE' : 'RETURN ADDRESS'; ?>
				</h3>
				
				<p style="font-size: 14px; margin-bottom: 15px; font-weight: 500;">
					<?php
					echo $is_german
						? 'Falls Sie Waren zurücksenden müssen, verwenden Sie bitte folgende Adresse:'
						: 'If you need to return goods, please use the following address:';
					?>
				</p>
				
				<div style="background: white; border: 1px solid #bbdefb; border-radius: 4px; padding: 20px; font-family: monospace; line-height: 1.8;">
					<strong style="color: #1565c0; font-size: 16px; display: block; margin-bottom: 10px;">
						<?php echo $is_german ? 'Rücksendung an:' : 'Return to:'; ?>
					</strong>
					
					<?php if ( ! empty( $return_address_data['return_name'] ) ) : ?>
						<div style="font-size: 14px; margin: 2px 0;"><?php echo esc_html( $return_address_data['return_name'] ); ?></div>
					<?php endif; ?>
					
					<?php if ( ! empty( $return_address_data['return_company'] ) ) : ?>
						<div style="font-size: 14px; margin: 2px 0; font-weight: bold;"><?php echo esc_html( $return_address_data['return_company'] ); ?></div>
					<?php endif; ?>
					
					<?php if ( ! empty( $return_address_data['return_street'] ) ) : ?>
						<div style="font-size: 14px; margin: 2px 0;"><?php echo esc_html( $return_address_data['return_street'] ); ?></div>
					<?php endif; ?>
					
					<?php if ( ! empty( $return_address_data['return_postcode'] ) && ! empty( $return_address_data['return_city'] ) ) : ?>
						<div style="font-size: 14px; margin: 2px 0;"><?php echo esc_html( $return_address_data['return_postcode'] . ' ' . $return_address_data['return_city'] ); ?></div>
					<?php endif; ?>
					
					<?php if ( ! empty( $return_address_data['return_country_name'] ) ) : ?>
						<div style="font-size: 14px; margin: 2px 0; font-weight: bold;"><?php echo esc_html( $return_address_data['return_country_name'] ); ?></div>
					<?php endif; ?>
				</div>
				
				<div style="background: #fff3e0; border: 1px solid #ffb74d; padding: 15px; border-radius: 4px; margin-top: 15px;">
					<p style="margin: 0; font-size: 13px; color: #ef6c00;">
						⚠️ 
						<?php
						echo $is_german
							? '<strong>Wichtig:</strong> Verwenden Sie ausschließlich diese Rücksendeadresse. Sendungen an andere Adressen können nicht bearbeitet werden.'
							: '<strong>Important:</strong> Use exclusively this return address. Shipments to other addresses cannot be processed.';
						?>
					</p>
				</div>
			</div>
			<?php endif; ?>

			<div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
				<h3 style="color: #856404; margin: 0 0 15px 0; font-size: 16px;">
					ℹ️ <?php echo $is_german ? 'WICHTIGE HINWEISE' : 'IMPORTANT INFORMATION'; ?>
				</h3>
				
				<p style="font-size: 14px; margin-bottom: 10px;">
					<?php
					echo $is_german
						? '• Sie müssen uns Ihre Entscheidung mittels einer eindeutigen Erklärung mitteilen'
						: '• You must inform us of your decision by means of a clear statement';
					?>
				</p>
				
				<p style="font-size: 14px; margin-bottom: 10px;">
					<?php
					echo $is_german
						? '• Die Widerrufsfrist ist gewahrt, wenn Sie die Mitteilung vor Ablauf der Frist absenden'
						: '• The deadline is met if you send your communication before the withdrawal period expires';
					?>
				</p>
				
				<p style="font-size: 14px; margin-bottom: 10px;">
					<?php
					echo $is_german
						? '• Bei Widerruf erstatten wir alle Zahlungen unverzüglich zurück'
						: '• In case of withdrawal, we will refund all payments without delay';
					?>
				</p>
				
				<?php if ( ! empty( array_filter( $return_address_data, 'strlen' ) ) ) : ?>
				<p style="font-size: 14px; margin-bottom: 10px;">
					<?php
					echo $is_german
						? '• Nutzen Sie für Rücksendungen ausschließlich die oben angegebene Adresse'
						: '• Use exclusively the address provided above for returns';
					?>
				</p>
				<?php endif; ?>
			</div>

			<div style="border-top: 2px solid #bdc3c7; padding-top: 20px; text-align: center; color: #7f8c8d; font-size: 12px;">
				<p style="margin: 0;">
					<?php
					echo $is_german
						? 'Diese Belehrung entspricht der EU-Richtlinie 2023/2673 Artikel 12'
						: 'This instruction complies with EU Directive 2023/2673 Article 12';
					?>
				</p>
			</div>

		</body>
		</html>
		<?php
		return ob_get_clean();
	}

	/**
	 * Set HTML content type for wp_mail
	 */
	public function set_html_content_type(): string {
		return 'text/html';
	}

	/**
	 * Check if current locale is German
	 */
	private function is_german_locale(): bool {
		return strpos( get_locale(), 'de_' ) === 0;
	}
}