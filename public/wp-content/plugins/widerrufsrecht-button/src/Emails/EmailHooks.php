<?php
/**
 * Email hooks for withdrawal button integration
 *
 * @package DKT\Widerrufsrecht\Emails
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Emails;

use DKT\Widerrufsrecht\Frontend\ButtonRenderer;

class EmailHooks {

	private ButtonRenderer $button_renderer;
	private array $processed_emails = array();

	public function __construct( ButtonRenderer $button_renderer ) {
		$this->button_renderer = $button_renderer;
	}

	public function init(): void {
		$options = get_option( 'widerrufsrecht_button_options', array() );

		if ( empty( $options['enable_emails'] ) ) {
			return;
		}

		// HTML email hooks
		add_action( 'woocommerce_email_after_order_table', array( $this, 'add_html_withdrawal_block' ), 20, 4 );

		// Plain text email hooks
		add_action( 'woocommerce_email_order_details', array( $this, 'add_plain_text_withdrawal_block' ), 30, 4 );
	}

	/**
	 * Add withdrawal block to HTML emails
	 */
	public function add_html_withdrawal_block( \WC_Order $order, bool $sent_to_admin, bool $plain_text, \WC_Email $email ): void {
		if ( $sent_to_admin || $plain_text || ! $this->should_include_in_email( $email->id ) ) {
			return;
		}

		// Prevent duplicate rendering
		$email_key = $email->id . '_' . $order->get_id();
		if ( in_array( $email_key, $this->processed_emails, true ) ) {
			return;
		}
		$this->processed_emails[] = $email_key;

		$withdrawal_url = $this->button_renderer->get_withdrawal_url( $order->get_id() );
		$button_label   = $this->get_button_label();

		?>
		<table cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top: 30px; border-collapse: collapse;">
			<tr>
				<td style="padding: 20px; background-color: #f8f9fa; border: 1px solid #e9ecef; border-radius: 4px;">
					<h3 style="margin: 0 0 15px; font-size: 16px; color: #333; font-family: Arial, sans-serif;">
						<?php esc_html_e( 'Withdrawal Right', 'widerrufsrecht-button' ); ?>
					</h3>
					<p style="margin: 0 0 15px; font-size: 14px; line-height: 1.5; color: #555; font-family: Arial, sans-serif;">
						<?php
						echo esc_html(
							$this->is_german_locale()
								? 'Sie haben das Recht, binnen vierzehn Tagen ohne Angabe von Gründen diesen Vertrag zu widerrufen.'
								: 'You have the right to withdraw from this contract within 14 days without giving any reason.'
						);
						?>
					</p>
					<table cellspacing="0" cellpadding="0" border="0">
						<tr>
							<td style="padding: 12px 24px; background-color: #0073aa; border-radius: 3px;">
								<a href="<?php echo esc_url( $withdrawal_url ); ?>" 
								   style="color: #ffffff; text-decoration: none; font-weight: bold; font-size: 14px; font-family: Arial, sans-serif; display: block;">
									<?php echo esc_html( $button_label ); ?>
								</a>
							</td>
						</tr>
					</table>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Add withdrawal info to plain text emails
	 */
	public function add_plain_text_withdrawal_block( \WC_Order $order, bool $sent_to_admin, bool $plain_text, \WC_Email $email ): void {
		if ( $sent_to_admin || ! $plain_text || ! $this->should_include_in_email( $email->id ) ) {
			return;
		}

		// Prevent duplicate rendering
		$email_key = 'plain_' . $email->id . '_' . $order->get_id();
		if ( in_array( $email_key, $this->processed_emails, true ) ) {
			return;
		}
		$this->processed_emails[] = $email_key;

		$withdrawal_url = $this->button_renderer->get_withdrawal_url( $order->get_id() );
		$button_label   = $this->get_button_label();

		echo "\n" . str_repeat( '=', 60 ) . "\n";
		echo strtoupper( __( 'Withdrawal Right', 'widerrufsrecht-button' ) ) . "\n";
		echo str_repeat( '=', 60 ) . "\n\n";

		if ( $this->is_german_locale() ) {
			echo __( 'Sie haben das Recht, binnen vierzehn Tagen ohne Angabe von Gründen diesen Vertrag zu widerrufen.', 'widerrufsrecht-button' ) . "\n\n";
		} else {
			echo __( 'You have the right to withdraw from this contract within 14 days without giving any reason.', 'widerrufsrecht-button' ) . "\n\n";
		}

		echo $button_label . ': ' . $withdrawal_url . "\n\n";
	}

	/**
	 * Check if withdrawal block should be included in this email type
	 */
	private function should_include_in_email( string $email_id ): bool {
		$options = get_option( 'widerrufsrecht_button_options', array() );

		$email_mappings = array(
			'customer_processing_order' => 'enable_in_processing',
			'customer_completed_order'  => 'enable_in_completed',
			'customer_on_hold_order'    => 'enable_in_on_hold',
			'customer_invoice'          => 'enable_in_invoice',
		);

		$setting_key = $email_mappings[ $email_id ] ?? '';
		return ! empty( $options[ $setting_key ] );
	}

	/**
	 * Get button label from settings
	 */
	private function get_button_label(): string {
		$options = get_option( 'widerrufsrecht_button_options', array() );
		return $options['button_label'] ?? (
			$this->is_german_locale()
				? 'Vertrag widerrufen'
				: 'Withdraw from contract'
		);
	}

	/**
	 * Check if current locale is German
	 */
	private function is_german_locale(): bool {
		return strpos( get_locale(), 'de_' ) === 0;
	}
}