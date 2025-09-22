<?php
/**
 * Global Withdrawal Form Manager
 *
 * Manages the dual availability system for withdrawal forms:
 * 1. Global accessibility for all customers (including guests)
 * 2. My Account integration for registered customers with auto-filled data
 *
 * @package DKT\Widerrufsrecht\Frontend
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Frontend;

class GlobalWithdrawalManager {

	private const OPTION_NAME = 'widerrufsrecht_button_options';

	public function init(): void {
		// DISABLED: Automatic page creation removed as requested
		// Pages should not be automatically created without user consent
		// add_action( 'init', array( $this, 'maybe_create_withdrawal_page' ), 20 );
		// add_action( 'admin_init', array( $this, 'maybe_create_withdrawal_page' ), 20 );
	}

	/**
	 * Check if a global withdrawal page needs to be created
	 */
	public function maybe_create_withdrawal_page(): void {
		$options = get_option( self::OPTION_NAME, array() );
		$page_id = $options['global_withdrawal_page'] ?? 0;

		// If page ID is 0, auto-create a default page
		if ( $page_id === 0 ) {
			$this->create_default_withdrawal_page();
		}
		// If page ID is set but page doesn't exist, create new page
		elseif ( $page_id > 0 && ! get_post( $page_id ) ) {
			$this->create_default_withdrawal_page();
		}
	}

	/**
	 * Create the default withdrawal page automatically
	 */
	private function create_default_withdrawal_page(): void {
		// Check if page already exists by slug
		$existing_page = get_page_by_path( 'widerruf' );
		if ( $existing_page ) {
			$this->update_page_option( $existing_page->ID );
			return;
		}

		// Create new page
		$page_data = array(
			'post_title'   => __( 'Widerruf', 'widerrufsrecht-button' ),
			'post_name'    => 'widerruf',
			'post_content' => $this->get_default_page_content(),
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_author'  => get_current_user_id() ?: 1,
		);

		$page_id = wp_insert_post( $page_data );

		if ( $page_id && ! is_wp_error( $page_id ) ) {
			$this->update_page_option( $page_id );

			// Add meta to mark this as auto-created
			update_post_meta( $page_id, '_widerruf_auto_created', true );
		}
	}

	/**
	 * Update the option with the new page ID
	 */
	private function update_page_option( int $page_id ): void {
		$options                           = get_option( self::OPTION_NAME, array() );
		$options['global_withdrawal_page'] = $page_id;
		update_option( self::OPTION_NAME, $options );
	}

	/**
	 * Get default content for the withdrawal page
	 */
	private function get_default_page_content(): string {
		return '
<div class="global-withdrawal-intro">
	<h2>Widerruf</h2>
	<p>Hier können Sie Ihren Widerruf für eine Bestellung einreichen. Diese Seite ist für alle Kunden zugänglich.</p>
	<p><strong>Hinweis für registrierte Kunden:</strong> Sie können das Widerrufsformular auch bequem über Ihr Kundenkonto aufrufen, wo Ihre Bestelldaten automatisch ausgefüllt werden.</p>
</div>

[withdrawal_form]

<div class="legal-withdrawal-info">
	<h3>Wichtige Hinweise zum Widerrufsrecht</h3>
	<ul>
		<li>Das Widerrufsrecht beträgt in der Regel 14 Tage ab Erhalt der Ware</li>
		<li>Bei Dienstleistungen beginnt die Frist mit Vertragsabschluss</li>
		<li>Bestimmte Waren und Dienstleistungen sind vom Widerrufsrecht ausgeschlossen</li>
		<li>Weitere Details finden Sie in unseren AGB und der Widerrufsbelehrung</li>
	</ul>
</div>
		';
	}

	/**
	 * Get the URL of the global withdrawal page
	 */
	public static function get_global_withdrawal_url(): string {
		$options = get_option( self::OPTION_NAME, array() );
		$page_id = $options['global_withdrawal_page'] ?? 0;

		if ( $page_id > 0 && get_post( $page_id ) ) {
			return get_permalink( $page_id ) ?: '';
		}

		// Fallback to default slug
		return home_url( '/widerruf/' );
	}

	/**
	 * Get the URL for order-specific withdrawal (with pre-filled data)
	 */
	public static function get_order_withdrawal_url( int $order_id ): string {
		$my_account_url = wc_get_page_permalink( 'myaccount' );
		return add_query_arg(
			array(
				'order_id' => $order_id,
			),
			$my_account_url . 'withdrawal/'
		);
	}

	/**
	 * Check if we're on a withdrawal page/endpoint
	 */
	public static function is_withdrawal_page(): bool {
		// Check if we're on the WooCommerce withdrawal endpoint
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'withdrawal' ) ) {
			return true;
		}

		// Check if we're on the global withdrawal page
		$options = get_option( self::OPTION_NAME, array() );
		$page_id = $options['global_withdrawal_page'] ?? 0;

		if ( $page_id > 0 && is_page( $page_id ) ) {
			return true;
		}

		// Check by slug
		global $post;
		if ( $post && $post->post_name === 'widerruf' ) {
			return true;
		}

		return false;
	}

	/**
	 * Get order ID from current context (for pre-filling data)
	 */
	public static function get_current_order_id(): int {
		// Check URL parameter first (from order-specific link)
		$order_id = absint( $_GET['order_id'] ?? 0 );

		// Verify user has access to this order
		if ( $order_id > 0 && is_user_logged_in() ) {
			$order = wc_get_order( $order_id );
			if ( $order && $order->get_customer_id() === get_current_user_id() ) {
				return $order_id;
			}
		}

		return 0;
	}
}
