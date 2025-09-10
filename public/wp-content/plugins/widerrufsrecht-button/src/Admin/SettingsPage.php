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
			'button_label',
			__( 'Button Label', 'widerrufsrecht-button' ),
			array( $this, 'render_button_label_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_general'
		);

		// Placement settings section
		add_settings_section(
			'widerrufsrecht_button_placements',
			__( 'Button Placements', 'widerrufsrecht-button' ),
			array( $this, 'render_placements_description' ),
			'widerrufsrecht-button'
		);

		add_settings_field(
			'enable_thankyou',
			__( 'Thank You Page', 'widerrufsrecht-button' ),
			array( $this, 'render_checkbox_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_placements',
			array( 'field' => 'enable_thankyou', 'label' => __( 'Show button on order thank you page', 'widerrufsrecht-button' ) )
		);

		add_settings_field(
			'enable_myaccount_orders',
			__( 'My Account Orders List', 'widerrufsrecht-button' ),
			array( $this, 'render_checkbox_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_placements',
			array( 'field' => 'enable_myaccount_orders', 'label' => __( 'Show action button in My Account orders list', 'widerrufsrecht-button' ) )
		);

		add_settings_field(
			'enable_myaccount_single',
			__( 'My Account Order View', 'widerrufsrecht-button' ),
			array( $this, 'render_checkbox_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_placements',
			array( 'field' => 'enable_myaccount_single', 'label' => __( 'Show button in My Account single order view', 'widerrufsrecht-button' ) )
		);

		add_settings_field(
			'enable_emails',
			__( 'Email Notifications', 'widerrufsrecht-button' ),
			array( $this, 'render_checkbox_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_placements',
			array( 'field' => 'enable_emails', 'label' => __( 'Include withdrawal link in customer emails', 'widerrufsrecht-button' ) )
		);

		// Email type settings section
		add_settings_section(
			'widerrufsrecht_button_email_types',
			__( 'Email Types', 'widerrufsrecht-button' ),
			array( $this, 'render_email_types_description' ),
			'widerrufsrecht-button'
		);

		add_settings_field(
			'enable_in_processing',
			__( 'Processing Order Email', 'widerrufsrecht-button' ),
			array( $this, 'render_checkbox_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_email_types',
			array( 'field' => 'enable_in_processing', 'label' => __( 'Include in processing order emails', 'widerrufsrecht-button' ) )
		);

		add_settings_field(
			'enable_in_completed',
			__( 'Completed Order Email', 'widerrufsrecht-button' ),
			array( $this, 'render_checkbox_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_email_types',
			array( 'field' => 'enable_in_completed', 'label' => __( 'Include in completed order emails', 'widerrufsrecht-button' ) )
		);

		add_settings_field(
			'enable_in_on_hold',
			__( 'On-Hold Order Email', 'widerrufsrecht-button' ),
			array( $this, 'render_checkbox_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_email_types',
			array( 'field' => 'enable_in_on_hold', 'label' => __( 'Include in on-hold order emails', 'widerrufsrecht-button' ) )
		);

		add_settings_field(
			'enable_in_invoice',
			__( 'Customer Invoice Email', 'widerrufsrecht-button' ),
			array( $this, 'render_checkbox_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_email_types',
			array( 'field' => 'enable_in_invoice', 'label' => __( 'Include in customer invoice emails', 'widerrufsrecht-button' ) )
		);

		// Email settings section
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

		// Messages section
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

	/**
	 * Get default options based on site locale
	 */
	private function get_default_options(): array {
		$locale = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		if ( $is_german ) {
			return array(
				'license_key'              => '',
				'button_label'             => 'Vertrag widerrufen',
				'confirm_headline'         => 'Widerruf erfolgreich eingereicht',
				'confirm_body'             => 'Ihr Widerruf wurde erfolgreich entgegengenommen. Sie erhalten in Kürze eine Bestätigung per E-Mail.',
				'email_from_name'          => get_option( 'blogname' ),
				'email_from_address'       => get_option( 'admin_email' ),
				'enable_thankyou'          => false,
				'enable_myaccount_orders'  => false,
				'enable_myaccount_single'  => false,
				'enable_emails'            => false,
				'enable_in_processing'     => false,
				'enable_in_completed'      => false,
				'enable_in_on_hold'        => false,
				'enable_in_invoice'        => false,
			);
		} else {
			return array(
				'license_key'              => '',
				'button_label'             => 'Withdraw from contract',
				'confirm_headline'         => 'Withdrawal successfully submitted',
				'confirm_body'             => 'Your withdrawal request has been received successfully. You will receive a confirmation email shortly.',
				'email_from_name'          => get_option( 'blogname' ),
				'email_from_address'       => get_option( 'admin_email' ),
				'enable_thankyou'          => false,
				'enable_myaccount_orders'  => false,
				'enable_myaccount_single'  => false,
				'enable_emails'            => false,
				'enable_in_processing'     => false,
				'enable_in_completed'      => false,
				'enable_in_on_hold'        => false,
				'enable_in_invoice'        => false,
			);
		}
	}

	public function sanitize_options( array $input ): array {
		$sanitized = array();
		$defaults = $this->get_default_options();

		$sanitized['license_key']        = sanitize_text_field( $input['license_key'] ?? '' );
		$sanitized['email_from_name']    = sanitize_text_field( $input['email_from_name'] ?? $defaults['email_from_name'] );
		$sanitized['email_from_address'] = sanitize_email( $input['email_from_address'] ?? $defaults['email_from_address'] );
		$sanitized['button_label']       = sanitize_text_field( $input['button_label'] ?? $defaults['button_label'] );
		$sanitized['confirm_headline']   = sanitize_text_field( $input['confirm_headline'] ?? $defaults['confirm_headline'] );
		$sanitized['confirm_body']       = wp_kses_post( $input['confirm_body'] ?? $defaults['confirm_body'] );

		// Placement checkboxes
		$sanitized['enable_thankyou']         = ! empty( $input['enable_thankyou'] );
		$sanitized['enable_myaccount_orders'] = ! empty( $input['enable_myaccount_orders'] );
		$sanitized['enable_myaccount_single'] = ! empty( $input['enable_myaccount_single'] );
		$sanitized['enable_emails']           = ! empty( $input['enable_emails'] );

		// Email type checkboxes
		$sanitized['enable_in_processing'] = ! empty( $input['enable_in_processing'] );
		$sanitized['enable_in_completed']  = ! empty( $input['enable_in_completed'] );
		$sanitized['enable_in_on_hold']    = ! empty( $input['enable_in_on_hold'] );
		$sanitized['enable_in_invoice']    = ! empty( $input['enable_in_invoice'] );

		return $sanitized;
	}

	public function render_page(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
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

	public function render_placements_description(): void {
		?>
		<p><?php esc_html_e( 'Choose where the withdrawal button should be displayed.', 'widerrufsrecht-button' ); ?></p>
		<?php
	}

	public function render_email_types_description(): void {
		?>
		<p><?php esc_html_e( 'Select which email types should include the withdrawal link.', 'widerrufsrecht-button' ); ?></p>
		<?php
	}

	public function render_checkbox_field( array $args ): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$field   = $args['field'];
		$label   = $args['label'];
		$value   = ! empty( $options[ $field ] );
		?>
		<label>
			<input type="checkbox" 
				   name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $field ); ?>]" 
				   value="1" 
				   <?php checked( $value ); ?> />
			<?php echo esc_html( $label ); ?>
		</label>
		<?php
	}

	public function render_license_key_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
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

	public function render_button_label_field(): void {
		$options  = get_option( self::OPTION_NAME, $this->get_default_options() );
		$defaults = $this->get_default_options();
		$value    = $options['button_label'] ?? $defaults['button_label'];
		?>
		<input type="text" 
				id="button_label" 
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[button_label]" 
				value="<?php echo esc_attr( $value ); ?>" 
				class="regular-text" />
		<?php
	}

	public function render_email_from_name_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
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
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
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
		$options  = get_option( self::OPTION_NAME, $this->get_default_options() );
		$defaults = $this->get_default_options();
		$value    = $options['confirm_headline'] ?? $defaults['confirm_headline'];
		?>
		<input type="text" 
				id="confirm_headline" 
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[confirm_headline]" 
				value="<?php echo esc_attr( $value ); ?>" 
				class="large-text" />
		<?php
	}

	public function render_confirm_body_field(): void {
		$options  = get_option( self::OPTION_NAME, $this->get_default_options() );
		$defaults = $this->get_default_options();
		$value    = $options['confirm_body'] ?? $defaults['confirm_body'];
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