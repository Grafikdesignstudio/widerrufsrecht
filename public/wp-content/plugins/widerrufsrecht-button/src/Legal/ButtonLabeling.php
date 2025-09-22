<?php
/**
 * EU Button Labeling Compliance
 * Implements Article 8(2) of Consumer Rights Directive 2011/83/EU
 *
 * @package DKT\Widerrufsrecht\Legal
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Legal;

class ButtonLabeling {

	public function init(): void {
		// WooCommerce checkout button
		add_filter( 'woocommerce_order_button_text', array( $this, 'customize_order_button_text' ) );

		// Add button validation JavaScript
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_button_validation_script' ) );

		// Validate button compliance on checkout
		add_action( 'woocommerce_checkout_process', array( $this, 'validate_button_compliance' ) );

		// Add order summary before checkout
		add_action( 'woocommerce_checkout_before_order_review_heading', array( $this, 'add_order_summary_notice' ) );

		// Third-party plugin compatibility
		add_action( 'init', array( $this, 'ensure_third_party_compliance' ), 20 );
	}

	/**
	 * Customize WooCommerce order button text to be EU compliant
	 *
	 * @param string $button_text Current button text.
	 * @return string EU compliant button text.
	 */
	public function customize_order_button_text( string $button_text ): string {
		$options = get_option( 'widerrufsrecht_button_options', array() );

		// Check if custom button text is set
		if ( ! empty( $options['order_button_text'] ) ) {
			return $options['order_button_text'];
		}

		// Default EU-compliant text based on language
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		if ( $is_german ) {
			return 'Zahlungspflichtig bestellen';
		} else {
			return 'Place order with obligation to pay';
		}
	}

	/**
	 * Enqueue JavaScript for button validation
	 */
	public function enqueue_button_validation_script(): void {
		if ( ! is_checkout() && ! is_cart() ) {
			return;
		}

		wp_enqueue_script(
			'widerruf-button-validation',
			WIDERRUFSRECHT_BUTTON_URL . 'assets/js/button-validation.js',
			array( 'jquery' ),
			WIDERRUFSRECHT_BUTTON_VERSION,
			true
		);

		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		wp_localize_script(
			'widerruf-button-validation',
			'widerrufsButtonValidation',
			array(
				'requiredTexts' => array(
					'de' => array(
						'zahlungspflichtig bestellen',
						'kostenpflichtig bestellen',
						'jetzt kostenpflichtig bestellen',
						'zahlungspflichtig kaufen',
					),
					'en' => array(
						'place order with obligation to pay',
						'order with obligation to pay',
						'buy with obligation to pay',
						'purchase with obligation to pay',
					),
				),
				'language'      => $is_german ? 'de' : 'en',
				'warning'       => $is_german ?
						'Achtung: Der Bestellbutton muss eindeutig auf die Zahlungspflicht hinweisen!' :
						'Warning: The order button must clearly indicate the payment obligation!',
			)
		);
	}

	/**
	 * Validate button compliance during checkout
	 */
	public function validate_button_compliance(): void {
		// This is a server-side validation backup
		// Main validation happens client-side for better UX

		if ( ! $this->is_button_compliant() ) {
			wc_add_notice(
				__( 'Checkout-Fehler: Button-Kennzeichnung entspricht nicht den EU-Vorschriften.', 'widerrufsrecht-button' ),
				'error'
			);
		}
	}

	/**
	 * Add order summary notice before checkout
	 */
	public function add_order_summary_notice(): void {
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		$notice_text = $is_german ?
			'Bevor Sie Ihre Bestellung abschließen, überprüfen Sie bitte alle Angaben. Mit Klick auf "Zahlungspflichtig bestellen" gehen Sie eine verbindliche Zahlungsverpflichtung ein.' :
			'Before completing your order, please review all details. By clicking "Place order with obligation to pay" you enter into a binding payment obligation.';

		echo '<div class="wc-eu-order-notice">';
		echo '<p><strong>' . esc_html( $notice_text ) . '</strong></p>';
		echo '</div>';
	}

	/**
	 * Ensure third-party plugin compliance
	 */
	public function ensure_third_party_compliance(): void {
		// PayPal Express Checkout
		add_filter( 'woocommerce_paypal_express_checkout_button_text', array( $this, 'customize_paypal_button_text' ) );

		// Stripe
		add_filter( 'wc_stripe_checkout_button_text', array( $this, 'customize_stripe_button_text' ) );

		// Amazon Pay
		add_filter( 'woocommerce_amazon_payments_checkout_button_text', array( $this, 'customize_amazon_button_text' ) );

		// Generic filter for other payment gateways
		add_filter( 'woocommerce_gateway_checkout_button_text', array( $this, 'customize_gateway_button_text' ), 10, 2 );
	}

	/**
	 * Customize PayPal button text
	 *
	 * @param string $button_text Current button text.
	 * @return string EU compliant button text.
	 */
	public function customize_paypal_button_text( string $button_text ): string {
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		return $is_german ?
			'Zahlungspflichtig mit PayPal bezahlen' :
			'Pay with PayPal with obligation to pay';
	}

	/**
	 * Customize Stripe button text
	 *
	 * @param string $button_text Current button text.
	 * @return string EU compliant button text.
	 */
	public function customize_stripe_button_text( string $button_text ): string {
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		return $is_german ?
			'Zahlungspflichtig mit Karte bezahlen' :
			'Pay with card with obligation to pay';
	}

	/**
	 * Customize Amazon Pay button text
	 *
	 * @param string $button_text Current button text.
	 * @return string EU compliant button text.
	 */
	public function customize_amazon_button_text( string $button_text ): string {
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		return $is_german ?
			'Zahlungspflichtig mit Amazon Pay' :
			'Pay with Amazon Pay with obligation to pay';
	}

	/**
	 * Generic gateway button text customization
	 *
	 * @param string $button_text Current button text.
	 * @param object $gateway Payment gateway object.
	 * @return string EU compliant button text.
	 */
	public function customize_gateway_button_text( string $button_text, $gateway ): string {
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		$gateway_name = $gateway->get_title();

		return $is_german ?
			sprintf( 'Zahlungspflichtig mit %s bezahlen', $gateway_name ) :
			sprintf( 'Pay with %s with obligation to pay', $gateway_name );
	}

	/**
	 * Check if current button implementation is compliant
	 *
	 * @return bool True if compliant, false otherwise.
	 */
	private function is_button_compliant(): bool {
		// This would check the actual rendered button text
		// Implementation depends on specific theme and plugins

		$options = get_option( 'widerrufsrecht_button_options', array() );

		// If custom text is set, assume it's compliant
		if ( ! empty( $options['order_button_text'] ) ) {
			return $this->validate_button_text( $options['order_button_text'] );
		}

		return true; // Default implementation is compliant
	}

	/**
	 * Validate if button text is EU compliant
	 *
	 * @param string $button_text Button text to validate.
	 * @return bool True if compliant, false otherwise.
	 */
	private function validate_button_text( string $button_text ): bool {
		$button_text_lower = strtolower( trim( $button_text ) );
		$locale            = get_locale();
		$is_german         = strpos( $locale, 'de_' ) === 0;

		if ( $is_german ) {
			$required_keywords = array( 'zahlungspflichtig', 'kostenpflichtig' );
			$required_actions  = array( 'bestellen', 'kaufen', 'bezahlen' );
		} else {
			$required_keywords = array( 'obligation to pay', 'payment obligation' );
			$required_actions  = array( 'order', 'buy', 'purchase', 'pay' );
		}

		// Check if button contains required keywords and actions
		$has_keyword = false;
		foreach ( $required_keywords as $keyword ) {
			if ( strpos( $button_text_lower, $keyword ) !== false ) {
				$has_keyword = true;
				break;
			}
		}

		$has_action = false;
		foreach ( $required_actions as $action ) {
			if ( strpos( $button_text_lower, $action ) !== false ) {
				$has_action = true;
				break;
			}
		}

		return $has_keyword && $has_action;
	}

	/**
	 * Get recommended button texts for different contexts
	 *
	 * @return array Array of recommended button texts.
	 */
	public static function get_recommended_button_texts(): array {
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		if ( $is_german ) {
			return array(
				'default' => 'Zahlungspflichtig bestellen',
				'short'   => 'Kostenpflichtig bestellen',
				'paypal'  => 'Zahlungspflichtig mit PayPal bezahlen',
				'card'    => 'Zahlungspflichtig mit Karte bezahlen',
				'bank'    => 'Zahlungspflichtig per Überweisung bestellen',
				'invoice' => 'Zahlungspflichtig auf Rechnung bestellen',
			);
		} else {
			return array(
				'default' => 'Place order with obligation to pay',
				'short'   => 'Order with obligation to pay',
				'paypal'  => 'Pay with PayPal with obligation to pay',
				'card'    => 'Pay with card with obligation to pay',
				'bank'    => 'Pay by bank transfer with obligation to pay',
				'invoice' => 'Order on invoice with obligation to pay',
			);
		}
	}

	/**
	 * Add settings field for custom order button text
	 */
	public static function add_settings_fields(): void {
		add_settings_field(
			'order_button_text',
			__( 'Bestellbutton-Text', 'widerrufsrecht-button' ),
			array( __CLASS__, 'render_order_button_text_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_general'
		);
	}

	/**
	 * Render order button text settings field
	 */
	public static function render_order_button_text_field(): void {
		$options     = get_option( 'widerrufsrecht_button_options', array() );
		$value       = $options['order_button_text'] ?? '';
		$recommended = self::get_recommended_button_texts();
		?>
		<input type="text" 
				name="widerrufsrecht_button_options[order_button_text]" 
				value="<?php echo esc_attr( $value ); ?>"
				class="regular-text"
				placeholder="<?php echo esc_attr( $recommended['default'] ); ?>" />
		<p class="description">
			<?php esc_html_e( 'EU-konformer Text für den Bestellbutton. Muss eindeutig auf die Zahlungspflicht hinweisen.', 'widerrufsrecht-button' ); ?>
		</p>
		<div class="recommended-texts">
			<strong><?php esc_html_e( 'Empfohlene Texte:', 'widerrufsrecht-button' ); ?></strong>
			<ul>
				<?php foreach ( $recommended as $context => $text ) : ?>
				<li><code><?php echo esc_html( $text ); ?></code> 
					<button type="button" class="button-link use-recommended-text" data-text="<?php echo esc_attr( $text ); ?>">
						<?php esc_html_e( 'Verwenden', 'widerrufsrecht-button' ); ?>
					</button>
				</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}
}