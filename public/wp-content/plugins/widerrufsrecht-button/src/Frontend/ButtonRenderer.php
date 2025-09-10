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

	public function init(): void {
		add_shortcode( 'withdrawal_button', array( $this, 'render_shortcode' ) );

		$options   = get_option( 'widerrufsrecht_button_options', array() );
		$placement = $options['placement'] ?? 'shortcode_only';

		if ( 'product_page' === $placement ) {
			add_action( 'woocommerce_single_product_summary', array( $this, 'render_on_product_page' ), 25 );
		} elseif ( 'order_details' === $placement ) {
			add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_on_order_details' ) );
		}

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
			WIDERRUFSRECHT_BUTTON_URL . 'assets/js/frontend.js',
			array( 'jquery' ),
			WIDERRUFSRECHT_BUTTON_VERSION,
			true
		);

		wp_localize_script(
			'widerrufsrecht-button',
			'widerrufsrecht_ajax',
			array(
				'url'   => rest_url( 'widerruf/v1/request' ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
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

	public function render_shortcode( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'product_id' => 0,
				'order_id'   => 0,
			),
			$atts,
			'withdrawal_button'
		);

		return $this->render_button( (int) $atts['product_id'], (int) $atts['order_id'] );
	}

	public function render_on_product_page(): void {
		global $product;

		if ( ! $product ) {
			return;
		}

		echo $this->render_button( $product->get_id(), 0 );
	}

	public function render_on_order_details( \WC_Order $order ): void {
		echo $this->render_button( 0, $order->get_id() );
	}

	private function render_button( int $product_id = 0, int $order_id = 0 ): string {
		$this->enqueue_assets();

		$options      = get_option( 'widerrufsrecht_button_options', array() );
		$button_label = $options['button_label'] ?? __( 'Vertrag widerrufen', 'widerrufsrecht-button' );

		$data_attrs = array();
		if ( $product_id > 0 ) {
			$data_attrs[] = sprintf( 'data-product_id="%d"', $product_id );
		}
		if ( $order_id > 0 ) {
			$data_attrs[] = sprintf( 'data-order_id="%d"', $order_id );
		}

		$html  = '<div class="widerrufsrecht-button-wrapper">';
		$html .= sprintf(
			'<button type="button" class="widerrufsrecht-button button" %s>%s</button>',
			implode( ' ', $data_attrs ),
			esc_html( $button_label )
		);
		$html .= '<div class="widerrufsrecht-modal" style="display:none;">';
		$html .= '<div class="widerrufsrecht-modal-content">';
		$html .= '<span class="widerrufsrecht-close">&times;</span>';
		$html .= '<h2>' . esc_html__( 'Widerruf einreichen', 'widerrufsrecht-button' ) . '</h2>';
		$html .= '<form class="widerrufsrecht-form">';
		$html .= '<p><label>' . esc_html__( 'Name', 'widerrufsrecht-button' ) . ' <span class="required">*</span><br>';
		$html .= '<input type="text" name="name" required></label></p>';
		$html .= '<p><label>' . esc_html__( 'E-Mail', 'widerrufsrecht-button' ) . ' <span class="required">*</span><br>';
		$html .= '<input type="email" name="email" required></label></p>';

		if ( $order_id > 0 ) {
			$html .= sprintf( '<input type="hidden" name="order_id" value="%d">', $order_id );
		}

		$html .= '<p><label>' . esc_html__( 'Grund (optional)', 'widerrufsrecht-button' ) . '<br>';
		$html .= '<textarea name="reason" rows="4"></textarea></label></p>';
		$html .= '<p><button type="submit" class="button button-primary">' . esc_html__( 'Widerruf absenden', 'widerrufsrecht-button' ) . '</button></p>';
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
			'ip'       => $_SERVER['REMOTE_ADDR'] ?? '',
		);

		$log   = get_option( 'widerrufsrecht_button_log', array() );
		$log[] = $log_entry;
		update_option( 'widerrufsrecht_button_log', $log );

		$options = get_option( 'widerrufsrecht_button_options', array() );

		wp_send_json_success(
			array(
				'request_id'       => $request_id,
				'confirm_headline' => $options['confirm_headline'] ?? __( 'Widerruf erfolgreich eingereicht', 'widerrufsrecht-button' ),
				'confirm_body'     => $options['confirm_body'] ?? __( 'Ihr Widerruf wurde erfolgreich entgegengenommen.', 'widerrufsrecht-button' ),
			)
		);
	}
}

