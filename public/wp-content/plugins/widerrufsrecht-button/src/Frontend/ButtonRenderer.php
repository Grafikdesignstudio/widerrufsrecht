<?php
/**
 * Frontend button renderer
 *
 * @package DKT\Widerrufsrecht\Frontend
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Frontend;

class ButtonRenderer {

	private bool $styles_enqueued = false;
	private static bool $rendered_on_thankyou = false;

	public function init(): void {
		add_shortcode( 'withdrawal_button', array( $this, 'render_shortcode' ) );
		add_shortcode( 'widerruf_button', array( $this, 'render_shortcode' ) );

		$options = get_option( 'widerrufsrecht_button_options', array() );

		// Register hooks based on enabled placements
		if ( ! empty( $options['enable_thankyou'] ) ) {
			add_action( 'woocommerce_thankyou', array( $this, 'render_on_thankyou' ), 20 );
		}

		if ( ! empty( $options['enable_myaccount_orders'] ) ) {
			add_filter( 'woocommerce_my_account_my_orders_actions', array( $this, 'add_myaccount_orders_action' ), 10, 2 );
		}

		if ( ! empty( $options['enable_myaccount_single'] ) ) {
			add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_on_myaccount_single' ) );
		}

		// Handle withdrawal URL visits
		add_action( 'init', array( $this, 'handle_withdrawal_url' ) );

		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'wp_ajax_widerrufsrecht_submit', array( $this, 'handle_ajax_submit' ) );
		add_action( 'wp_ajax_nopriv_widerrufsrecht_submit', array( $this, 'handle_ajax_submit' ) );
	}

	public function register_assets(): void {
		wp_register_style(
			'widerrufsrecht-button',
			WIDERRUFSRECHT_BUTTON_URL . 'assets/css/frontend.css',
			array(),
			WIDERRUFSRECHT_BUTTON_VERSION
		);

		wp_register_script(
			'widerrufsrecht-button',
			WIDERRUFSRECHT_BUTTON_URL . 'assets/js/withdrawal.js',
			array( 'jquery' ),
			WIDERRUFSRECHT_BUTTON_VERSION,
			true
		);

		$options = get_option( 'widerrufsrecht_button_options', array() );
		
		wp_localize_script(
			'widerrufsrecht-button',
			'widerrufsrechtData',
			array(
				'apiUrl'              => rest_url( 'widerruf/v1/request' ),
				'nonce'               => wp_create_nonce( 'widerruf_request' ),
				'confirmHeadline'     => $options['confirm_headline'] ?? __( 'Confirm Withdrawal', 'widerrufsrecht-button' ),
				'confirmBody'         => $options['confirm_body'] ?? __( 'Are you sure you want to withdraw from this contract? This action cannot be undone.', 'widerrufsrecht-button' ),
				'confirmText'         => __( 'Confirm Withdrawal', 'widerrufsrecht-button' ),
				'cancelText'          => __( 'Cancel', 'widerrufsrecht-button' ),
				'submitText'          => __( 'Submit Withdrawal', 'widerrufsrecht-button' ),
				'submittingText'      => __( 'Submitting...', 'widerrufsrecht-button' ),
				'successHeadline'     => $options['confirm_headline'] ?? __( 'Withdrawal successfully submitted', 'widerrufsrecht-button' ),
				'successText'         => $options['confirm_body'] ?? __( 'Your withdrawal request has been received successfully.', 'widerrufsrecht-button' ),
				'errorText'           => __( 'An error occurred. Please try again later.', 'widerrufsrecht-button' ),
				'requiredFieldsText'  => __( 'Name and email are required.', 'widerrufsrecht-button' ),
				'invalidEmailText'    => __( 'Please enter a valid email address.', 'widerrufsrecht-button' ),
				'requestIdText'       => __( 'Request ID', 'widerrufsrecht-button' ),
				'timestampText'       => __( 'Submitted at', 'widerrufsrecht-button' ),
			)
		);
	}

	private function enqueue_assets(): void {
		if ( ! $this->styles_enqueued ) {
			wp_enqueue_style( 'widerrufsrecht-button' );
			wp_enqueue_script( 'widerrufsrecht-button' );
			$this->styles_enqueued = true;
		}
	}

	/**
	 * Generate secure withdrawal URL with order ID and nonce
	 *
	 * @param int $order_id Order ID.
	 * @return string Secure URL.
	 */
	public function get_withdrawal_url( int $order_id ): string {
		// Check if there's a dedicated withdrawal form page
		$options = get_option( 'widerrufsrecht_button_options', array() );
		$form_page_id = $options['form_page_id'] ?? 0;
		
		if ( $form_page_id && get_post_status( $form_page_id ) === 'publish' ) {
			// Link to dedicated page with order parameters
			$nonce = wp_create_nonce( 'widerruf_request_' . $order_id );
			$url = add_query_arg(
				array(
					'order_id' => $order_id,
					'nonce'    => $nonce,
				),
				get_permalink( $form_page_id )
			);
		} else {
			// Fallback to modal/inline approach
			$nonce = wp_create_nonce( 'withdrawal_' . $order_id );
			$url   = add_query_arg(
				array(
					'withdrawal_action' => 'show',
					'order_id'          => $order_id,
					'nonce'             => $nonce,
				),
				home_url( '/' )
			);
		}
		
		return esc_url( $url );
	}

	/**
	 * Handle withdrawal URL visits
	 */
	public function handle_withdrawal_url(): void {
		if ( ! isset( $_GET['withdrawal_action'] ) || $_GET['withdrawal_action'] !== 'show' ) {
			return;
		}

		$order_id = absint( $_GET['order_id'] ?? 0 );
		$nonce    = sanitize_text_field( $_GET['nonce'] ?? '' );

		if ( ! $order_id || ! wp_verify_nonce( $nonce, 'withdrawal_' . $order_id ) ) {
			return;
		}

		// Show a page with the withdrawal form
		add_action( 'template_redirect', function() use ( $order_id ) {
			$this->display_withdrawal_page( $order_id );
			exit;
		} );
	}

	/**
	 * Display standalone withdrawal page
	 */
	private function display_withdrawal_page( int $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			wp_die( __( 'Invalid order.', 'widerrufsrecht-button' ) );
		}

		?>
		<!DOCTYPE html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php bloginfo( 'charset' ); ?>">
			<meta name="viewport" content="width=device-width, initial-scale=1">
			<title><?php esc_html_e( 'Withdrawal Request', 'widerrufsrecht-button' ); ?></title>
			<?php wp_head(); ?>
			<style>
				body {
					padding: 40px;
					font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
					line-height: 1.6;
					color: #333;
				}
				.withdrawal-container {
					max-width: 600px;
					margin: 0 auto;
				}
				h1 {
					color: #23282d;
					margin-bottom: 30px;
				}
				.order-info {
					background: #f9f9f9;
					padding: 20px;
					border-radius: 5px;
					margin-bottom: 30px;
				}
			</style>
		</head>
		<body>
			<div class="withdrawal-container">
				<h1><?php esc_html_e( 'Withdrawal Request', 'widerrufsrecht-button' ); ?></h1>
				<div class="order-info">
					<p><strong><?php esc_html_e( 'Order Number:', 'widerrufsrecht-button' ); ?></strong> #<?php echo esc_html( $order->get_order_number() ); ?></p>
					<p><strong><?php esc_html_e( 'Order Date:', 'widerrufsrecht-button' ); ?></strong> <?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></p>
				</div>
				<?php echo do_shortcode( '[withdrawal_button order_id="' . $order_id . '"]' ); ?>
			</div>
			<?php wp_footer(); ?>
		</body>
		</html>
		<?php
	}

	public function render_shortcode( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'order_id'   => 0,
				'text'       => '',
				'class'      => '',
				'style'      => '',
			),
			$atts,
			'withdrawal_button'
		);

		$options = get_option( 'widerrufsrecht_button_options', array() );
		$locale = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		
		// Use custom text or default from settings
		if ( empty( $atts['text'] ) ) {
			$button_text = $options['button_label'] ?? ( $is_german ? 'Vertrag widerrufen' : __( 'Withdraw from contract', 'widerrufsrecht-button' ) );
		} else {
			$button_text = $atts['text'];
		}
		
		// Get order ID from various sources
		$order_id = (int) $atts['order_id'];
		if ( ! $order_id ) {
			// Try to get order ID from current context
			if ( is_wc_endpoint_url( 'order-received' ) ) {
				global $wp;
				$order_id = absint( $wp->query_vars['order-received'] );
			} elseif ( is_wc_endpoint_url( 'view-order' ) ) {
				global $wp;
				$order_id = absint( $wp->query_vars['view-order'] );
			}
		}
		
		// Build button URL
		$withdrawal_url = $order_id ? $this->get_withdrawal_url( $order_id ) : $this->get_withdrawal_url( 0 );
		
		// Add custom classes
		$button_class = 'widerruf-btn';
		if ( ! empty( $atts['class'] ) ) {
			$button_class .= ' ' . esc_attr( $atts['class'] );
		}
		
		// Add custom inline styles
		$inline_style = '';
		if ( ! empty( $atts['style'] ) ) {
			$inline_style = 'style="' . esc_attr( $atts['style'] ) . '"';
		}
		
		// Return button HTML
		return sprintf(
			'<a href="%s" class="%s" %s>%s</a>',
			esc_url( $withdrawal_url ),
			esc_attr( $button_class ),
			$inline_style,
			esc_html( $button_text )
		);
	}

	public function render_on_thankyou( int $order_id ): void {
		if ( self::$rendered_on_thankyou ) {
			return; // Prevent duplicate rendering
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$options = get_option( 'widerrufsrecht_button_options', array() );
		$button_label = $options['button_label'] ?? __( 'Withdraw from contract', 'widerrufsrecht-button' );
		$withdrawal_url = $this->get_withdrawal_url( $order_id );

		$locale = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		
		$headline = $is_german ? 'Widerrufsrecht' : __( 'Withdrawal Right', 'widerrufsrecht-button' );
		$description = $is_german ? 
			'Sie haben das Recht, binnen der gesetzlichen Frist von diesem Vertrag zurückzutreten.' : 
			__( 'You have the right to withdraw from this contract within the statutory period.', 'widerrufsrecht-button' );
		
		echo '<div class="widerrufsrecht-thankyou-section">';
		echo '<h2>' . esc_html( $headline ) . '</h2>';
		echo '<p>' . esc_html( $description ) . '</p>';
		echo '<p><a href="' . esc_url( $withdrawal_url ) . '" class="widerruf-btn">' . esc_html( $button_label ) . '</a></p>';
		echo '</div>';

		self::$rendered_on_thankyou = true;
	}

	public function add_myaccount_orders_action( array $actions, \WC_Order $order ): array {
		$locale = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		
		$button_text = $is_german ? 'Widerruf beantragen' : __( 'Withdraw', 'widerrufsrecht-button' );
		
		$actions['withdrawal'] = array(
			'url'  => $this->get_withdrawal_url( $order->get_id() ),
			'name' => $button_text,
		);
		return $actions;
	}

	public function render_on_myaccount_single( \WC_Order $order ): void {
		// Skip if already rendered on thank you page in same request
		if ( self::$rendered_on_thankyou ) {
			return;
		}
		
		// Skip if this is the thank you page (order-received endpoint)
		if ( is_wc_endpoint_url( 'order-received' ) ) {
			return;
		}

		$options = get_option( 'widerrufsrecht_button_options', array() );
		$button_label = $options['button_label'] ?? __( 'Withdraw from contract', 'widerrufsrecht-button' );
		$withdrawal_url = $this->get_withdrawal_url( $order->get_id() );

		$locale = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		
		$headline = $is_german ? 'Widerrufsrecht' : __( 'Withdrawal Right', 'widerrufsrecht-button' );
		$description = $is_german ? 
			'Sie haben das Recht, binnen der gesetzlichen Frist von diesem Vertrag zurückzutreten.' : 
			__( 'You have the right to withdraw from this contract within the statutory period.', 'widerrufsrecht-button' );

		echo '<div class="widerrufsrecht-myaccount-section">';
		echo '<h2>' . esc_html( $headline ) . '</h2>';
		echo '<p>' . esc_html( $description ) . '</p>';
		echo '<p><a href="' . esc_url( $withdrawal_url ) . '" class="widerruf-btn">' . esc_html( $button_label ) . '</a></p>';
		echo '</div>';
	}

	/**
	 * Generate URL for withdrawal button
	 *
	 * @param int $order_id Optional order ID.
	 * @return string URL for withdrawal button.
	 */
	private function get_button_url( int $order_id = 0 ): string {
		$options = get_option( 'widerrufsrecht_button_options', array() );
		$form_page_id = $options['form_page_id'] ?? 0;
		
		// If form page is set and valid, build redirect URL
		if ( $form_page_id && get_permalink( $form_page_id ) ) {
			$url = get_permalink( $form_page_id );
			
			$args = array(
				'_wpnonce' => wp_create_nonce( 'widerruf_request' ),
			);
			
			if ( $order_id > 0 ) {
				$args['order_id'] = $order_id;
			}
			
			return add_query_arg( $args, $url );
		}
		
		// Fallback to # if no form page is configured
		return '#';
	}

	private function render_button( int $product_id = 0, int $order_id = 0 ): string {
		$this->enqueue_assets();

		$options      = get_option( 'widerrufsrecht_button_options', array() );
		$button_label = $options['button_label'] ?? __( 'Withdraw from contract', 'widerrufsrecht-button' );
		
		// Generate link to form page or fallback to #
		$url = $this->get_button_url( $order_id );

		$data_attrs = array();
		if ( $product_id > 0 ) {
			$data_attrs[] = sprintf( 'data-product_id="%d"', $product_id );
		}
		if ( $order_id > 0 ) {
			$data_attrs[] = sprintf( 'data-order_id="%d"', $order_id );
		}

		$html  = '<div class="widerrufsrecht-button-wrapper">';
		$html .= sprintf(
			'<a href="%s" class="widerruf-btn" %s aria-label="%s" role="button">%s</a>',
			esc_url( $url ),
			implode( ' ', $data_attrs ),
			esc_attr( sprintf( __( 'Open withdrawal form for %s', 'widerrufsrecht-button' ), $button_label ) ),
			esc_html( $button_label )
		);
		$html .= '<div class="widerrufsrecht-modal" style="display:none;">';
		$html .= '<div class="widerrufsrecht-modal-content">';
		$html .= '<span class="widerrufsrecht-close">&times;</span>';
		$html .= '<h2>' . esc_html__( 'Submit Withdrawal', 'widerrufsrecht-button' ) . '</h2>';
		$html .= '<form class="widerrufsrecht-form">';
		$html .= '<p><label>' . esc_html__( 'Name', 'widerrufsrecht-button' ) . ' <span class="required">*</span><br>';
		$html .= '<input type="text" name="name" required></label></p>';
		$html .= '<p><label>' . esc_html__( 'Email', 'widerrufsrecht-button' ) . ' <span class="required">*</span><br>';
		$html .= '<input type="email" name="email" required></label></p>';

		if ( $order_id > 0 ) {
			$html .= sprintf( '<input type="hidden" name="order_id" value="%d">', $order_id );
		}

		$html .= '<p><label>' . esc_html__( 'Reason (optional)', 'widerrufsrecht-button' ) . '<br>';
		$html .= '<textarea name="reason" rows="4"></textarea></label></p>';
		$html .= '<p><button type="submit" class="button button-primary">' . esc_html__( 'Submit Withdrawal', 'widerrufsrecht-button' ) . '</button></p>';
		$html .= '</form>';
		$html .= '<div class="widerrufsrecht-message" style="display:none;"></div>';
		$html .= '</div>';
		$html .= '</div>';
		$html .= '</div>';

		return $html;
	}

	public function handle_ajax_submit(): void {
		check_ajax_referer( 'widerrufsrecht_submit', 'nonce' );

		$name     = sanitize_text_field( $_POST['name'] ?? '' );
		$email    = sanitize_email( $_POST['email'] ?? '' );
		$order_id = absint( $_POST['order_id'] ?? 0 );
		$reason   = sanitize_textarea_field( $_POST['reason'] ?? '' );

		if ( empty( $name ) || empty( $email ) ) {
			wp_send_json_error( __( 'Name and email are required.', 'widerrufsrecht-button' ) );
		}

		$request_id = wp_generate_uuid4();
		$log_entry  = array(
			'id'       => $request_id,
			'ts'       => current_time( 'mysql' ),
			'name'     => $name,
			'email'    => $email,
			'order_id' => $order_id,
			'reason'   => $reason,
			'channel'  => 'online_button',
			'ip'       => $this->get_customer_ip(),
		);

		$log   = get_option( 'widerrufsrecht_button_log', array() );
		$log[] = $log_entry;
		update_option( 'widerrufsrecht_button_log', $log );

		$options = get_option( 'widerrufsrecht_button_options', array() );

		wp_send_json_success(
			array(
				'request_id'       => $request_id,
				'confirm_headline' => $options['confirm_headline'] ?? __( 'Withdrawal successfully submitted', 'widerrufsrecht-button' ),
				'confirm_body'     => $options['confirm_body'] ?? __( 'Your withdrawal request has been received successfully.', 'widerrufsrecht-button' ),
			)
		);
	}

	/**
	 * Get customer IP address
	 */
	private function get_customer_ip(): string {
		if ( function_exists( 'wc_get_customer_ip_address' ) ) {
			return wc_get_customer_ip_address();
		}
		return $_SERVER['REMOTE_ADDR'] ?? '';
	}
}