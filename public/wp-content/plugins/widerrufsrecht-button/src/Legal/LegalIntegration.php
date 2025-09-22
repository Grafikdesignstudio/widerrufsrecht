<?php
/**
 * Legal Integration - Shortcodes and Hooks for EU Compliance
 *
 * @package DKT\Widerrufsrecht\Legal
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Legal;

use DKT\Widerrufsrecht\Legal\PreContractualInformation;

class LegalIntegration {

	public function init(): void {
		// Register shortcodes
		add_shortcode( 'withdrawal_instruction', array( $this, 'withdrawal_instruction_shortcode' ) );
		add_shortcode( 'withdrawal_form_eu', array( $this, 'withdrawal_form_shortcode' ) );
		add_shortcode( 'withdrawal_template', array( $this, 'withdrawal_template_shortcode' ) );
		add_shortcode( 'pre_contractual_info', array( $this, 'pre_contractual_info_shortcode' ) );
		add_shortcode( 'withdrawal_privacy_info', array( $this, 'withdrawal_privacy_info_shortcode' ) );

		// Handle form submissions
		add_action( 'init', array( $this, 'handle_form_submission' ) );

		// Add to WooCommerce email templates
		add_action( 'woocommerce_email_order_meta', array( $this, 'add_withdrawal_instruction_to_emails' ), 10, 3 );

		// Add automatic withdrawal instruction to order completion
		add_action( 'woocommerce_order_status_completed', array( $this, 'send_automatic_withdrawal_instruction' ) );
		add_action( 'woocommerce_order_status_processing', array( $this, 'send_automatic_withdrawal_instruction' ) );

		// Add pre-contractual information to product pages
		add_action( 'woocommerce_single_product_summary', array( $this, 'display_pre_contractual_info' ), 25 );

		// Add structured data for pre-contractual information
		add_action( 'wp_head', array( $this, 'add_pre_contractual_structured_data' ) );
	}

	/**
	 * Shortcode for withdrawal instruction
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function withdrawal_instruction_shortcode( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'include_form' => 'true',
				'trader_name'  => '',
				'trader_email' => '',
			),
			$atts
		);

		$trader_info = array();
		if ( ! empty( $atts['trader_name'] ) ) {
			$trader_info['name'] = $atts['trader_name'];
		}
		if ( ! empty( $atts['trader_email'] ) ) {
			$trader_info['email'] = $atts['trader_email'];
		}

		if ( $atts['include_form'] === 'true' ) {
			return WithdrawalInstruction::get_complete_instruction( $trader_info );
		} else {
			return WithdrawalInstruction::get_instruction_text( $trader_info );
		}
	}

	/**
	 * Shortcode for interactive withdrawal form
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function withdrawal_form_shortcode( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'order_id'     => '',
				'trader_name'  => '',
				'trader_email' => '',
			),
			$atts
		);

		$order_data  = array();
		$trader_info = array();

		// Pre-fill from order if order_id provided
		if ( ! empty( $atts['order_id'] ) && function_exists( 'wc_get_order' ) ) {
			$order = wc_get_order( $atts['order_id'] );
			if ( $order ) {
				$order_data = $this->extract_order_data( $order );
			}
		}

		// Override trader info if provided
		if ( ! empty( $atts['trader_name'] ) ) {
			$trader_info['name'] = $atts['trader_name'];
		}
		if ( ! empty( $atts['trader_email'] ) ) {
			$trader_info['email'] = $atts['trader_email'];
		}

		return WithdrawalForm::render_form( $order_data, $trader_info );
	}

	/**
	 * Shortcode for withdrawal form template (printable)
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function withdrawal_template_shortcode( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'trader_name'  => '',
				'trader_email' => '',
			),
			$atts
		);

		$trader_info = array();
		if ( ! empty( $atts['trader_name'] ) ) {
			$trader_info['name'] = $atts['trader_name'];
		}
		if ( ! empty( $atts['trader_email'] ) ) {
			$trader_info['email'] = $atts['trader_email'];
		}

		return WithdrawalInstruction::get_withdrawal_form_template( $trader_info );
	}

	/**
	 * Handle withdrawal form submissions
	 */
	public function handle_form_submission(): void {
		// TEMPORÄR DEAKTIVIERT - Backup in LegalIntegration.php.backup
		// Um zu reaktivieren: Entferne die return-Anweisung
		return;

		if ( ! isset( $_POST['submit_withdrawal_form'] ) || ! isset( $_POST['action'] ) ) {
			return;
		}

		if ( $_POST['action'] !== 'process_eu_withdrawal_form' ) {
			return;
		}

		$result = WithdrawalForm::process_form_submission( $_POST );

		if ( $result['success'] ) {
			wp_redirect(
				add_query_arg(
					array(
						'withdrawal_submitted' => '1',
						'withdrawal_id'        => $result['withdrawal_id'],
					)
				)
			);
			exit;
		} else {
			wp_redirect(
				add_query_arg(
					array(
						'withdrawal_error' => urlencode( $result['message'] ),
					)
				)
			);
			exit;
		}
	}

	/**
	 * Add withdrawal instruction to WooCommerce emails
	 *
	 * @param \WC_Order $order       Order object.
	 * @param bool      $sent_to_admin Whether sent to admin.
	 * @param bool      $plain_text  Whether plain text email.
	 */
	public function add_withdrawal_instruction_to_emails( \WC_Order $order, bool $sent_to_admin, bool $plain_text ): void {
		if ( $sent_to_admin ) {
			return; // Don't add to admin emails
		}

		$options = get_option( 'widerrufsrecht_button_options', array() );

		if ( empty( $options['enable_auto_withdrawal_instruction'] ) ) {
			return;
		}

		// Check if order is eligible for withdrawal
		if ( ! \DKT\Widerrufsrecht\Helpers\WithdrawalValidator::is_withdrawal_allowed( $order ) ) {
			return;
		}

		echo "\n\n" . ( $plain_text ? '=' : '<hr>' ) . "\n";
		echo $plain_text ?
			strip_tags( WithdrawalInstruction::get_complete_instruction() ) :
			WithdrawalInstruction::get_email_instruction();
	}

	/**
	 * Send automatic withdrawal instruction email
	 *
	 * @param int $order_id Order ID.
	 */
	public function send_automatic_withdrawal_instruction( int $order_id ): void {
		$options = get_option( 'widerrufsrecht_button_options', array() );

		if ( empty( $options['enable_auto_withdrawal_instruction'] ) ) {
			return;
		}

		if ( ! function_exists( 'wc_get_order' ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		// Check if already sent
		if ( $order->get_meta( '_withdrawal_instruction_sent' ) ) {
			return;
		}

		// Check if order is eligible
		if ( ! \DKT\Widerrufsrecht\Helpers\WithdrawalValidator::is_withdrawal_allowed( $order ) ) {
			return;
		}

		$customer_email = $order->get_billing_email();
		if ( empty( $customer_email ) ) {
			return;
		}

		$subject = sprintf(
			__( 'Widerrufsbelehrung für Ihre Bestellung #%1$s - %2$s', 'widerrufsrecht-button' ),
			$order->get_order_number(),
			get_option( 'blogname' )
		);

		$order_data  = $this->extract_order_data( $order );
		$instruction = WithdrawalInstruction::get_email_instruction();
		$form_link   = $this->get_withdrawal_form_link( $order_id );

		$message = sprintf(
			__(
				'Sehr geehrte/r %1$s,

im Anhang finden Sie die gesetzlich vorgeschriebene Widerrufsbelehrung für Ihre Bestellung.

Bestellung: #%2$s
Bestelldatum: %3$s

Sie können Ihren Widerruf auch bequem online einreichen: %4$s

%5$s

Mit freundlichen Grüßen
%6$s',
				'widerrufsrecht-button'
			),
			$order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
			$order->get_order_number(),
			$order->get_date_created()->format( 'd.m.Y' ),
			$form_link,
			$instruction,
			get_option( 'blogname' )
		);

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		if ( wp_mail( $customer_email, $subject, $message, $headers ) ) {
			$order->update_meta_data( '_withdrawal_instruction_sent', current_time( 'mysql' ) );
			$order->save();

			$order->add_order_note(
				__( 'Widerrufsbelehrung automatisch per E-Mail versandt.', 'widerrufsrecht-button' ),
				false
			);
		}
	}

	/**
	 * Extract order data for pre-filling forms
	 *
	 * @param \WC_Order $order Order object.
	 * @return array Order data.
	 */
	private function extract_order_data( \WC_Order $order ): array {
		$products = array();
		foreach ( $order->get_items() as $item ) {
			$products[] = sprintf( '%dx %s', $item->get_quantity(), $item->get_name() );
		}

		$billing_address = array_filter(
			array(
				$order->get_billing_address_1(),
				$order->get_billing_address_2(),
				$order->get_billing_postcode() . ' ' . $order->get_billing_city(),
				$order->get_billing_country(),
			)
		);

		return array(
			'order_id'         => $order->get_order_number(),
			'order_date'       => $order->get_date_created()->format( 'Y-m-d' ),
			'products'         => implode( ', ', $products ),
			'customer_name'    => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
			'customer_email'   => $order->get_billing_email(),
			'customer_address' => implode( "\n", $billing_address ),
		);
	}

	/**
	 * Shortcode for pre-contractual information
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function pre_contractual_info_shortcode( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'product_id' => get_the_ID(),
				'sections'   => 'all', // comma-separated list or 'all'
			),
			$atts
		);

		if ( ! function_exists( 'wc_get_product' ) ) {
			return '';
		}

		$product = wc_get_product( $atts['product_id'] );
		if ( ! $product ) {
			return '';
		}

		ob_start();
		PreContractualInformation::displayOnProductPage( $product );
		return ob_get_clean();
	}

	/**
	 * Display pre-contractual information on product pages
	 */
	public function display_pre_contractual_info(): void {
		$options = get_option( 'widerrufsrecht_button_options', array() );

		if ( empty( $options['enable_pre_contractual_info'] ) ) {
			return;
		}

		global $product;
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return;
		}

		PreContractualInformation::displayOnProductPage( $product );
	}

	/**
	 * Add structured data for pre-contractual information
	 */
	public function add_pre_contractual_structured_data(): void {
		if ( ! is_product() ) {
			return;
		}

		global $product;
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return;
		}

		$structured_data = PreContractualInformation::getStructuredData( $product );

		echo '<script type="application/ld+json">';
		echo wp_json_encode( $structured_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		echo '</script>' . "\n";
	}

	/**
	 * Shortcode for privacy information in privacy policy
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output for privacy policy.
	 */
	public function withdrawal_privacy_info_shortcode( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'style'               => 'detailed', // 'detailed', 'compact', 'list'
				'heading_level'       => '3', // h3, h4, h5
				'include_legal_basis' => 'true',
			),
			$atts
		);

		$locale      = get_locale();
		$is_german   = strpos( $locale, 'de_' ) === 0;
		$heading_tag = 'h' . absint( $atts['heading_level'] );

		ob_start();

		// CSS for better styling
		echo '<div class="withdrawal-privacy-info" style="margin: 15px 0; padding: 12px; background: #f8f9fa; border-radius: 4px;">';

		if ( $is_german ) {
			echo "<{$heading_tag} style='margin-top: 0; color: #333;'>Widerrufsverwaltung - Datenverarbeitung</{$heading_tag}>";

			if ( $atts['style'] === 'compact' ) {
				echo '<p>Bei der Nutzung unserer Online-Widerrufsfunktion verarbeiten wir Ihre personenbezogenen Daten zur rechtmäßigen Abwicklung Ihres Widerrufs gemäß EU-Verbraucherrechte-Richtlinie.</p>';
			} else {
				echo '<p>Unser Widerrufssystem verarbeitet zur rechtmäßigen Abwicklung: Kontaktdaten, Bestell-ID, Widerrufsgrund (optional), IP-Adresse/Zeitstempel und Dateien (falls hochgeladen).</p>';

				if ( $atts['style'] === 'list' ) {
					echo '<ul style="margin: 10px 0; padding-left: 20px;">';
					echo '<li><strong>Kontaktdaten:</strong> Name und E-Mail-Adresse</li>';
					echo '<li><strong>Bestellbezug:</strong> Bestell-ID (falls angegeben)</li>';
					echo '<li><strong>Widerrufsdetails:</strong> Grund des Widerrufs (optional)</li>';
					echo '<li><strong>Technische Daten:</strong> IP-Adresse und Zeitstempel der Einreichung</li>';
					echo '<li><strong>Anhänge:</strong> Hochgeladene Dateien/Belege (falls bereitgestellt)</li>';
					echo '</ul>';
				} else {
					echo '<p><strong>Verarbeitete Daten:</strong></p>';
					echo '<ul style="margin: 10px 0; padding-left: 20px;">';
					echo '<li>Name und E-Mail-Adresse für die Kommunikation</li>';
					echo '<li>Bestell-ID zur Zuordnung des Widerrufs</li>';
					echo '<li>Widerrufsgrund zur statistischen Auswertung (optional)</li>';
					echo '<li>IP-Adresse und Zeitstempel für Rechtssicherheit</li>';
					echo '<li>Hochgeladene Dateien als Widerrufsbelege (falls gewünscht)</li>';
					echo '</ul>';
				}

				echo '<p><strong>Rechtsgrundlage:</strong> Art. 6 Abs. 1 lit. b+c DSGVO. Speicherung in WordPress-Datenbank gemäß gesetzlichen Aufbewahrungsfristen.</p>';
			}

			if ( $atts['include_legal_basis'] === 'true' ) {
				echo '<p style="font-size: 0.9em; color: #666; margin-top: 15px;"><strong>Rechtsgrundlage:</strong> Art. 6 Abs. 1 lit. b DSGVO (Vertragserfüllung) und Art. 6 Abs. 1 lit. c DSGVO (rechtliche Verpflichtung zur Widerrufsabwicklung).</p>';
			}
		} else {
			echo "<{$heading_tag} style='margin-top: 0; color: #333;'>Withdrawal Management - Data Processing</{$heading_tag}>";

			if ( $atts['style'] === 'compact' ) {
				echo '<p>When using our online withdrawal function, we process your personal data for the lawful processing of your withdrawal in accordance with the EU Consumer Rights Directive.</p>';
			} else {
				echo '<p>Our withdrawal system processes the following personal data when you submit a withdrawal through our online system:</p>';

				if ( $atts['style'] === 'list' ) {
					echo '<ul style="margin: 10px 0; padding-left: 20px;">';
					echo '<li><strong>Contact data:</strong> Name and email address</li>';
					echo '<li><strong>Order reference:</strong> Order ID (if provided)</li>';
					echo '<li><strong>Withdrawal details:</strong> Reason for withdrawal (optional)</li>';
					echo '<li><strong>Technical data:</strong> IP address and timestamp of submission</li>';
					echo '<li><strong>Attachments:</strong> Uploaded files/documents (if provided)</li>';
					echo '</ul>';
				} else {
					echo '<p><strong>Processed data:</strong></p>';
					echo '<ul style="margin: 10px 0; padding-left: 20px;">';
					echo '<li>Name and email address for communication</li>';
					echo '<li>Order ID for withdrawal assignment</li>';
					echo '<li>Withdrawal reason for statistical evaluation (optional)</li>';
					echo '<li>IP address and timestamp for legal security</li>';
					echo '<li>Uploaded files as withdrawal evidence (if desired)</li>';
					echo '</ul>';
				}

				echo '<p><strong>Purpose of processing:</strong> Lawful processing of your withdrawal according to consumer protection laws and Art. 6-16 of the EU Consumer Rights Directive 2011/83/EU.</p>';
				echo '<p><strong>Data storage:</strong> The data is stored in our WordPress database and retained according to our retention policies and legal requirements.</p>';
			}

			if ( $atts['include_legal_basis'] === 'true' ) {
				echo '<p style="font-size: 0.9em; color: #666; margin-top: 15px;"><strong>Legal basis:</strong> Art. 6 para. 1 lit. b GDPR (contract performance) and Art. 6 para. 1 lit. c GDPR (legal obligation for withdrawal processing).</p>';
			}
		}

		echo '</div>';

		return ob_get_clean();
	}

	/**
	 * Get withdrawal form link
	 *
	 * @param int $order_id Order ID.
	 * @return string Form URL.
	 */
	private function get_withdrawal_form_link( int $order_id ): string {
		$options      = get_option( 'widerrufsrecht_button_options', array() );
		$form_page_id = $options['form_page_id'] ?? 0;

		if ( $form_page_id && get_post_status( $form_page_id ) === 'publish' ) {
			return add_query_arg( array( 'order_id' => $order_id ), get_permalink( $form_page_id ) );
		}

		return home_url( '/withdrawal-form/?order_id=' . $order_id );
	}
}
