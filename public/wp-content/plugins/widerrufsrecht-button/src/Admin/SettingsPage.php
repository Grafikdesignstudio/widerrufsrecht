<?php
/**
 * Settings page for the plugin
 *
 * @package DKT\Widerrufsrecht\Admin
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Admin;

class SettingsPage {

	private const OPTION_NAME = 'widerrufsrecht_button_options';
	private const CAPABILITY  = 'manage_woocommerce';

	public function init(): void {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	public function add_menu_page(): void {
		add_submenu_page(
			'woocommerce',
			__( 'Widerrufsrecht Button Settings', 'widerrufsrecht-button' ),
			__( 'Widerrufsrecht Button', 'widerrufsrecht-button' ),
			self::CAPABILITY,
			'widerrufsrecht-button',
			array( $this, 'render_page' )
		);
	}

	public function register_settings(): void {
		register_setting(
			'widerrufsrecht_button_settings',
			self::OPTION_NAME,
			array(
				'sanitize_callback' => array( $this, 'sanitize_options' ),
			)
		);

		add_settings_section(
			'widerrufsrecht_button_general',
			__( 'General Settings', 'widerrufsrecht-button' ),
			null,
			'widerrufsrecht-button'
		);

		add_settings_field(
			'license_key',
			__( 'License Key', 'widerrufsrecht-button' ),
			array( $this, 'render_license_key_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_general'
		);

		add_settings_field(
			'placement',
			__( 'Button Placement', 'widerrufsrecht-button' ),
			array( $this, 'render_placement_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_general'
		);

		add_settings_field(
			'button_label',
			__( 'Button Label', 'widerrufsrecht-button' ),
			array( $this, 'render_button_label_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_general'
		);

		add_settings_section(
			'widerrufsrecht_button_email',
			__( 'Email Settings', 'widerrufsrecht-button' ),
			null,
			'widerrufsrecht-button'
		);

		add_settings_field(
			'email_from_name',
			__( 'From Name', 'widerrufsrecht-button' ),
			array( $this, 'render_email_from_name_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_email'
		);

		add_settings_field(
			'email_from_address',
			__( 'From Email', 'widerrufsrecht-button' ),
			array( $this, 'render_email_from_address_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_email'
		);

		add_settings_section(
			'widerrufsrecht_button_messages',
			__( 'Confirmation Messages', 'widerrufsrecht-button' ),
			null,
			'widerrufsrecht-button'
		);

		add_settings_field(
			'confirm_headline',
			__( 'Confirmation Headline', 'widerrufsrecht-button' ),
			array( $this, 'render_confirm_headline_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_messages'
		);

		add_settings_field(
			'confirm_body',
			__( 'Confirmation Body', 'widerrufsrecht-button' ),
			array( $this, 'render_confirm_body_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_messages'
		);
	}

	public function sanitize_options( array $input ): array {
		$sanitized = array();

		$sanitized['license_key']        = sanitize_text_field( $input['license_key'] ?? '' );
		$sanitized['placement']          = in_array( $input['placement'] ?? '', array( 'product_page', 'order_details', 'shortcode_only' ), true )
			? $input['placement']
			: 'shortcode_only';
		$sanitized['email_from_name']    = sanitize_text_field( $input['email_from_name'] ?? '' );
		$sanitized['email_from_address'] = sanitize_email( $input['email_from_address'] ?? '' );
		$sanitized['button_label']       = sanitize_text_field( $input['button_label'] ?? __( 'Vertrag widerrufen', 'widerrufsrecht-button' ) );
		$sanitized['confirm_headline']   = sanitize_text_field( $input['confirm_headline'] ?? '' );
		$sanitized['confirm_body']       = wp_kses_post( $input['confirm_body'] ?? '' );

		return $sanitized;
	}

	public function render_page(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$options = get_option( self::OPTION_NAME, array() );
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			
			<?php settings_errors( 'widerrufsrecht_button_messages' ); ?>
			
			<form method="post" action="options.php">
				<?php
				settings_fields( 'widerrufsrecht_button_settings' );
				do_settings_sections( 'widerrufsrecht-button' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	public function render_license_key_field(): void {
		$options = get_option( self::OPTION_NAME, array() );
		$value   = $options['license_key'] ?? '';
		?>
		<input type="text" 
				id="license_key" 
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[license_key]" 
				value="<?php echo esc_attr( $value ); ?>" 
				class="regular-text" />
		<p class="description">
			<?php esc_html_e( 'Enter your license key to activate pro features.', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	public function render_placement_field(): void {
		$options = get_option( self::OPTION_NAME, array() );
		$value   = $options['placement'] ?? 'shortcode_only';
		?>
		<select id="placement" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[placement]">
			<option value="shortcode_only" <?php selected( $value, 'shortcode_only' ); ?>>
				<?php esc_html_e( 'Shortcode only', 'widerrufsrecht-button' ); ?>
			</option>
			<option value="product_page" <?php selected( $value, 'product_page' ); ?>>
				<?php esc_html_e( 'Product page', 'widerrufsrecht-button' ); ?>
			</option>
			<option value="order_details" <?php selected( $value, 'order_details' ); ?>>
				<?php esc_html_e( 'Order details', 'widerrufsrecht-button' ); ?>
			</option>
		</select>
		<p class="description">
			<?php esc_html_e( 'Choose where to automatically display the withdrawal button.', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	public function render_button_label_field(): void {
		$options = get_option( self::OPTION_NAME, array() );
		$value   = $options['button_label'] ?? __( 'Vertrag widerrufen', 'widerrufsrecht-button' );
		?>
		<input type="text" 
				id="button_label" 
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[button_label]" 
				value="<?php echo esc_attr( $value ); ?>" 
				class="regular-text" />
		<?php
	}

	public function render_email_from_name_field(): void {
		$options = get_option( self::OPTION_NAME, array() );
		$value   = $options['email_from_name'] ?? get_option( 'blogname' );
		?>
		<input type="text" 
				id="email_from_name" 
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[email_from_name]" 
				value="<?php echo esc_attr( $value ); ?>" 
				class="regular-text" />
		<?php
	}

	public function render_email_from_address_field(): void {
		$options = get_option( self::OPTION_NAME, array() );
		$value   = $options['email_from_address'] ?? get_option( 'admin_email' );
		?>
		<input type="email" 
				id="email_from_address" 
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[email_from_address]" 
				value="<?php echo esc_attr( $value ); ?>" 
				class="regular-text" />
		<?php
	}

	public function render_confirm_headline_field(): void {
		$options = get_option( self::OPTION_NAME, array() );
		$value   = $options['confirm_headline'] ?? __( 'Widerruf erfolgreich eingereicht', 'widerrufsrecht-button' );
		?>
		<input type="text" 
				id="confirm_headline" 
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[confirm_headline]" 
				value="<?php echo esc_attr( $value ); ?>" 
				class="large-text" />
		<?php
	}

	public function render_confirm_body_field(): void {
		$options = get_option( self::OPTION_NAME, array() );
		$value   = $options['confirm_body'] ?? __( 'Ihr Widerruf wurde erfolgreich entgegengenommen. Sie erhalten in Kürze eine Bestätigung per E-Mail.', 'widerrufsrecht-button' );
		?>
		<textarea id="confirm_body" 
					name="<?php echo esc_attr( self::OPTION_NAME ); ?>[confirm_body]" 
					rows="4" 
					class="large-text"><?php echo esc_textarea( $value ); ?></textarea>
		<p class="description">
			<?php esc_html_e( 'Basic HTML is allowed.', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}
}
