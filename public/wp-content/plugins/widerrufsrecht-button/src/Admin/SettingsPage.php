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
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_post_widerruf_export_csv_simple', array( $this, 'export_csv_simple' ) );
	}

	public function enqueue_admin_assets( string $hook_suffix ): void {
		if ( 'woocommerce_page_widerrufsrecht-button' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		
		wp_enqueue_style( 
			'widerrufsrecht-admin', 
			WIDERRUFSRECHT_BUTTON_URL . 'assets/css/admin.css', 
			array( 'wp-color-picker' ), 
			WIDERRUFSRECHT_BUTTON_VERSION 
		);
		
		wp_enqueue_script( 
			'widerrufsrecht-admin', 
			WIDERRUFSRECHT_BUTTON_URL . 'assets/js/admin.js', 
			array( 'jquery', 'wp-color-picker' ), 
			WIDERRUFSRECHT_BUTTON_VERSION, 
			true 
		);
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

		// API Configuration fields
		add_settings_field(
			'api_base_url',
			__( 'API Base URL', 'widerrufsrecht-button' ),
			array( $this, 'render_api_base_url_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_general'
		);

		add_settings_field(
			'client_api_key',
			__( 'Client API Key', 'widerrufsrecht-button' ),
			array( $this, 'render_client_api_key_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_general'
		);

		add_settings_field(
			'sales_api_key',
			__( 'Sales API Key', 'widerrufsrecht-button' ),
			array( $this, 'render_sales_api_key_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_general'
		);

		add_settings_field(
			'webhook_secret',
			__( 'Webhook Secret', 'widerrufsrecht-button' ),
			array( $this, 'render_webhook_secret_field' ),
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

		add_settings_field(
			'form_page_id',
			__( 'Withdrawal Form Page', 'widerrufsrecht-button' ),
			array( $this, 'render_form_page_field' ),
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

		// Acknowledgement email section
		add_settings_section(
			'widerrufsrecht_button_acknowledgement',
			__( 'Acknowledgement Emails', 'widerrufsrecht-button' ),
			array( $this, 'render_acknowledgement_description' ),
			'widerrufsrecht-button'
		);

		add_settings_field(
			'enable_acknowledgement',
			__( 'Send Acknowledgement Email', 'widerrufsrecht-button' ),
			array( $this, 'render_checkbox_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_acknowledgement',
			array( 'field' => 'enable_acknowledgement', 'label' => __( 'Send immediate acknowledgement email to customer', 'widerrufsrecht-button' ) )
		);

		add_settings_field(
			'acknowledgement_subject',
			__( 'Email Subject', 'widerrufsrecht-button' ),
			array( $this, 'render_acknowledgement_subject_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_acknowledgement'
		);

		add_settings_field(
			'acknowledgement_html',
			__( 'HTML Email Template', 'widerrufsrecht-button' ),
			array( $this, 'render_acknowledgement_html_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_acknowledgement'
		);

		add_settings_field(
			'acknowledgement_text',
			__( 'Plain Text Email Template', 'widerrufsrecht-button' ),
			array( $this, 'render_acknowledgement_text_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_acknowledgement'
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
				'api_base_url'             => 'https://api.widerrufsrecht.eu',
				'client_api_key'           => '',
				'sales_api_key'            => '',
				'webhook_secret'           => '',
				'sales_email_subject'      => 'Ihr Lizenzschlüssel für {product_name} - {site_name}',
				'sales_email_body'         => $this->get_default_license_email_template_german(),
				'button_label'             => 'Vertrag widerrufen',
				'confirm_headline'         => 'Widerruf bestätigen',
				'confirm_body'             => 'Sind Sie sicher, dass Sie von diesem Vertrag zurücktreten möchten? Diese Aktion kann nicht rückgängig gemacht werden.',
				'email_from_name'          => get_option( 'blogname' ),
				'email_from_address'       => '',
				'enable_thankyou'          => false,
				'enable_myaccount_orders'  => false,
				'enable_myaccount_single'  => false,
				'enable_emails'            => false,
				'enable_in_processing'     => false,
				'enable_in_completed'      => false,
				'enable_in_on_hold'        => false,
				'enable_in_invoice'        => false,
				'enable_acknowledgement'   => true,
				'acknowledgement_subject'  => 'Bestätigung Ihres Widerrufs - {site_name}',
				'acknowledgement_html'     => $this->get_default_html_template_german(),
				'acknowledgement_text'     => $this->get_default_text_template_german(),
				'button_width_px'          => 220,
				'button_height_px'         => 48,
				'button_bg_color'          => '#0A7CFF',
				'button_hover_color'       => '#085FCC',
			);
		} else {
			return array(
				'license_key'              => '',
				'api_base_url'             => 'https://api.widerrufsrecht.eu',
				'client_api_key'           => '',
				'sales_api_key'            => '',
				'webhook_secret'           => '',
				'sales_email_subject'      => 'Your License Key for {product_name} - {site_name}',
				'sales_email_body'         => $this->get_default_license_email_template_english(),
				'button_label'             => 'Withdraw from contract',
				'confirm_headline'         => 'Confirm Withdrawal',
				'confirm_body'             => 'Are you sure you want to withdraw from this contract? This action cannot be undone.',
				'email_from_name'          => get_option( 'blogname' ),
				'email_from_address'       => '',
				'enable_thankyou'          => false,
				'enable_myaccount_orders'  => false,
				'enable_myaccount_single'  => false,
				'enable_emails'            => false,
				'enable_in_processing'     => false,
				'enable_in_completed'      => false,
				'enable_in_on_hold'        => false,
				'enable_in_invoice'        => false,
				'enable_acknowledgement'   => true,
				'acknowledgement_subject'  => 'Confirmation of Your Withdrawal - {site_name}',
				'acknowledgement_html'     => $this->get_default_html_template_english(),
				'acknowledgement_text'     => $this->get_default_text_template_english(),
				'button_width_px'          => 220,
				'button_height_px'         => 48,
				'button_bg_color'          => '#0A7CFF',
				'button_hover_color'       => '#085FCC',
			);
		}
	}

	public function sanitize_options( array $input ): array {
		$sanitized = array();
		$defaults = $this->get_default_options();

		$sanitized['license_key']        = sanitize_text_field( $input['license_key'] ?? '' );
		
		// API Configuration fields
		$sanitized['api_base_url']       = esc_url_raw( $input['api_base_url'] ?? 'https://api.widerrufsrecht.eu' );
		$sanitized['client_api_key']     = sanitize_text_field( $input['client_api_key'] ?? '' );
		$sanitized['sales_api_key']      = sanitize_text_field( $input['sales_api_key'] ?? '' );
		$sanitized['webhook_secret']     = sanitize_text_field( $input['webhook_secret'] ?? '' );
		
		// License Email Templates
		$sanitized['sales_email_subject'] = sanitize_text_field( $input['sales_email_subject'] ?? '' );
		$sanitized['sales_email_body']    = wp_kses_post( $input['sales_email_body'] ?? '' );
		
		$sanitized['email_from_name']    = sanitize_text_field( $input['email_from_name'] ?? $defaults['email_from_name'] );
		$sanitized['email_from_address'] = sanitize_email( $input['email_from_address'] ?? '' );
		$sanitized['button_label']       = sanitize_text_field( $input['button_label'] ?? $defaults['button_label'] );
		$sanitized['form_page_id']       = absint( $input['form_page_id'] ?? 0 );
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

		// Acknowledgement settings
		$sanitized['enable_acknowledgement']   = ! empty( $input['enable_acknowledgement'] );
		$sanitized['acknowledgement_subject']  = sanitize_text_field( $input['acknowledgement_subject'] ?? $defaults['acknowledgement_subject'] );
		$sanitized['acknowledgement_html']     = wp_kses_post( $input['acknowledgement_html'] ?? $defaults['acknowledgement_html'] );
		$sanitized['acknowledgement_text']     = sanitize_textarea_field( $input['acknowledgement_text'] ?? $defaults['acknowledgement_text'] );

		// Form settings
		$sanitized['max_files']                = max( 1, min( 10, absint( $input['max_files'] ?? 3 ) ) );
		$sanitized['max_file_size_mb']         = max( 1, min( 50, absint( $input['max_file_size_mb'] ?? 5 ) ) );
		$sanitized['allowed_mime']             = sanitize_text_field( $input['allowed_mime'] ?? 'image/jpeg,image/png,image/webp' );
		$sanitized['require_guest_verification'] = ! empty( $input['require_guest_verification'] );
		$sanitized['email_attach_uploads']     = ! empty( $input['email_attach_uploads'] );

		// Design settings
		$sanitized['button_width_px']    = max( 100, min( 500, absint( $input['button_width_px'] ?? 220 ) ) );
		$sanitized['button_height_px']   = max( 30, min( 100, absint( $input['button_height_px'] ?? 48 ) ) );
		$sanitized['button_bg_color']    = sanitize_hex_color( $input['button_bg_color'] ?? '#0A7CFF' );
		$sanitized['button_hover_color'] = sanitize_hex_color( $input['button_hover_color'] ?? '#085FCC' );

		return $sanitized;
	}

	public function render_page(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$active_tab = $_GET['tab'] ?? 'general';
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		?>
		<div class="wrap widerrufsrecht-admin">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			
			<?php settings_errors( 'widerrufsrecht_button_messages' ); ?>
			
			<nav class="nav-tab-wrapper">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerrufsrecht-button&tab=general' ) ); ?>" 
				   class="nav-tab <?php echo $active_tab === 'general' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'General', 'widerrufsrecht-button' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerrufsrecht-button&tab=placements' ) ); ?>" 
				   class="nav-tab <?php echo $active_tab === 'placements' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Placements', 'widerrufsrecht-button' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerrufsrecht-button&tab=emails' ) ); ?>" 
				   class="nav-tab <?php echo $active_tab === 'emails' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Emails', 'widerrufsrecht-button' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerrufsrecht-button&tab=form' ) ); ?>" 
				   class="nav-tab <?php echo $active_tab === 'form' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Form', 'widerrufsrecht-button' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerrufsrecht-button&tab=privacy' ) ); ?>" 
				   class="nav-tab <?php echo $active_tab === 'privacy' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Privacy', 'widerrufsrecht-button' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerrufsrecht-button&tab=logs' ) ); ?>" 
				   class="nav-tab <?php echo $active_tab === 'logs' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Logs', 'widerrufsrecht-button' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerrufsrecht-button&tab=license' ) ); ?>" 
				   class="nav-tab <?php echo $active_tab === 'license' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'License', 'widerrufsrecht-button' ); ?>
				</a>
			</nav>
			
			<div class="tab-content">
				<?php
				switch ( $active_tab ) {
					case 'placements':
						$this->render_placements_tab();
						break;
					case 'emails':
						$this->render_emails_tab();
						break;
					case 'form':
						$this->render_form_tab();
						break;
					case 'privacy':
						$this->render_privacy_tab();
						break;
					case 'logs':
						$this->render_logs_tab();
						break;
					case 'license':
						$this->render_license_tab();
						break;
					case 'general':
					default:
						$this->render_general_tab();
						break;
				}
				?>
			</div>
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

	public function render_form_page_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$form_page_id = $options['form_page_id'] ?? 0;
		$pages = get_pages( array( 'post_status' => 'publish' ) );
		?>
		<select name="<?php echo esc_attr( self::OPTION_NAME ); ?>[form_page_id]" class="regular-text">
			<option value=""><?php esc_html_e( 'Use modal popup (default)', 'widerrufsrecht-button' ); ?></option>
			<?php foreach ( $pages as $page ) : ?>
				<option value="<?php echo esc_attr( $page->ID ); ?>" <?php selected( $form_page_id, $page->ID ); ?>>
					<?php echo esc_html( $page->post_title ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description">
			<?php esc_html_e( 'Select a page containing the [withdrawal_form] shortcode to redirect users when they click the withdrawal button. If not set, the button will use a modal popup.', 'widerrufsrecht-button' ); ?>
		</p>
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
		$options = get_option( self::OPTION_NAME, array() );
		$value   = $options['email_from_address'] ?? '';
		?>
		<input type="email" 
				id="email_from_address" 
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[email_from_address]" 
				value="<?php echo esc_attr( $value ); ?>" 
				class="regular-text" 
				placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" />
		<p class="description">
			<?php 
			$locale = get_locale();
			$is_german = strpos( $locale, 'de_' ) === 0;
			echo $is_german ? 
				'Leer lassen, um die Standard-Admin-E-Mail zu verwenden.' : 
				esc_html__( 'Leave empty to use the default admin email.', 'widerrufsrecht-button' ); 
			?>
		</p>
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

	public function render_acknowledgement_description(): void {
		?>
		<p><?php esc_html_e( 'Configure automatic acknowledgement emails sent to customers after withdrawal submission.', 'widerrufsrecht-button' ); ?></p>
		<p><?php esc_html_e( 'Available variables: {name}, {order_id}, {timestamp}, {site_name}, {site_url}', 'widerrufsrecht-button' ); ?></p>
		<?php
	}

	public function render_acknowledgement_subject_field(): void {
		$options  = get_option( self::OPTION_NAME, $this->get_default_options() );
		$defaults = $this->get_default_options();
		$value    = $options['acknowledgement_subject'] ?? $defaults['acknowledgement_subject'];
		?>
		<input type="text" 
				id="acknowledgement_subject" 
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[acknowledgement_subject]" 
				value="<?php echo esc_attr( $value ); ?>" 
				class="large-text" />
		<?php
	}

	public function render_acknowledgement_html_field(): void {
		$options  = get_option( self::OPTION_NAME, $this->get_default_options() );
		$defaults = $this->get_default_options();
		$value    = $options['acknowledgement_html'] ?? $defaults['acknowledgement_html'];
		?>
		<textarea id="acknowledgement_html" 
					name="<?php echo esc_attr( self::OPTION_NAME ); ?>[acknowledgement_html]" 
					rows="10" 
					class="large-text"><?php echo esc_textarea( $value ); ?></textarea>
		<p class="description">
			<?php esc_html_e( 'HTML email template. HTML tags are allowed.', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	public function render_acknowledgement_text_field(): void {
		$options  = get_option( self::OPTION_NAME, $this->get_default_options() );
		$defaults = $this->get_default_options();
		$value    = $options['acknowledgement_text'] ?? $defaults['acknowledgement_text'];
		?>
		<textarea id="acknowledgement_text" 
					name="<?php echo esc_attr( self::OPTION_NAME ); ?>[acknowledgement_text]" 
					rows="8" 
					class="large-text"><?php echo esc_textarea( $value ); ?></textarea>
		<p class="description">
			<?php esc_html_e( 'Plain text email template for email clients that do not support HTML.', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	private function get_default_license_email_template_german(): string {
		return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9;">
	<div style="background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
		<h2 style="color: #2c3e50; margin-bottom: 20px; text-align: center;">🔑 Ihr Lizenzschlüssel</h2>
		<p>Vielen Dank für Ihren Kauf von <strong>{product_name}</strong>!</p>
		
		<div style="background: #e8f5e8; border: 1px solid #c3e6c3; padding: 20px; border-radius: 6px; margin: 25px 0;">
			<h3 style="color: #2d5a2d; margin-top: 0;">Ihre Lizenzdetails:</h3>
			<p style="margin: 10px 0;"><strong>Lizenzschlüssel:</strong><br>
			<code style="background: #f8f9fa; padding: 8px 12px; border-radius: 4px; font-family: monospace; font-size: 14px; display: inline-block; margin-top: 5px;">{license_key}</code></p>
			<p style="margin: 10px 0;"><strong>Bestellnummer:</strong> #{order_number}</p>
			<p style="margin: 10px 0;"><strong>Gültig bis:</strong> {expiry}</p>
		</div>
		
		<h3 style="color: #2c3e50;">So aktivieren Sie Ihre Lizenz:</h3>
		<ol style="line-height: 1.6;">
			<li>Installieren Sie das Widerrufsrecht Button Plugin auf Ihrer Website</li>
			<li>Gehen Sie zu <strong>Widerrufsrecht → Settings → License</strong></li>
			<li>Tragen Sie Ihren Lizenzschlüssel in das Feld "Client API Key" ein</li>
			<li>Speichern Sie die Einstellungen</li>
		</ol>
		
		<div style="background: #e3f2fd; border: 1px solid #90caf9; padding: 15px; border-radius: 6px; margin: 25px 0;">
			<p style="margin: 0;"><strong>💡 Tipp:</strong> Sie können Ihre Lizenz und alle Aktivierungen im <a href="{portal_url}" style="color: #1976d2;">Lizenz-Portal</a> verwalten.</p>
		</div>
		
		<p>Bei Fragen stehen wir Ihnen gerne zur Verfügung!</p>
		<p>Mit freundlichen Grüßen<br><strong>{site_name}</strong></p>
	</div>
	
	<div style="text-align: center; margin-top: 20px;">
		<p style="font-size: 12px; color: #666;">Diese E-Mail wurde automatisch generiert.</p>
	</div>
</div>';
	}

	private function get_default_license_email_template_english(): string {
		return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9;">
	<div style="background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
		<h2 style="color: #2c3e50; margin-bottom: 20px; text-align: center;">🔑 Your License Key</h2>
		<p>Thank you for purchasing <strong>{product_name}</strong>!</p>
		
		<div style="background: #e8f5e8; border: 1px solid #c3e6c3; padding: 20px; border-radius: 6px; margin: 25px 0;">
			<h3 style="color: #2d5a2d; margin-top: 0;">Your License Details:</h3>
			<p style="margin: 10px 0;"><strong>License Key:</strong><br>
			<code style="background: #f8f9fa; padding: 8px 12px; border-radius: 4px; font-family: monospace; font-size: 14px; display: inline-block; margin-top: 5px;">{license_key}</code></p>
			<p style="margin: 10px 0;"><strong>Order Number:</strong> #{order_number}</p>
			<p style="margin: 10px 0;"><strong>Valid Until:</strong> {expiry}</p>
		</div>
		
		<h3 style="color: #2c3e50;">How to Activate Your License:</h3>
		<ol style="line-height: 1.6;">
			<li>Install the Withdrawal Rights Button plugin on your website</li>
			<li>Go to <strong>Withdrawal Rights → Settings → License</strong></li>
			<li>Enter your license key in the "Client API Key" field</li>
			<li>Save the settings</li>
		</ol>
		
		<div style="background: #e3f2fd; border: 1px solid #90caf9; padding: 15px; border-radius: 6px; margin: 25px 0;">
			<p style="margin: 0;"><strong>💡 Tip:</strong> You can manage your license and all activations in the <a href="{portal_url}" style="color: #1976d2;">License Portal</a>.</p>
		</div>
		
		<p>If you have any questions, please don\'t hesitate to contact us!</p>
		<p>Best regards<br><strong>{site_name}</strong></p>
	</div>
	
	<div style="text-align: center; margin-top: 20px;">
		<p style="font-size: 12px; color: #666;">This email was generated automatically.</p>
	</div>
</div>';
	}

	private function get_default_html_template_german(): string {
		return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
	<h2 style="color: #333; margin-bottom: 20px;">Widerruf erhalten</h2>
	<p>Sehr geehrte/r {name},</p>
	<p>wir bestätigen den Erhalt Ihres Widerrufs.</p>
	<div style="background: #f8f9fa; padding: 15px; border-radius: 4px; margin: 20px 0;">
		<p style="margin: 0;"><strong>Bestellnummer:</strong> {order_id}</p>
		<p style="margin: 5px 0 0;"><strong>Eingereicht am:</strong> {timestamp}</p>
	</div>
	<p>Wir werden Ihren Widerruf schnellstmöglich bearbeiten und Sie über die weiteren Schritte informieren.</p>
	<p>Mit freundlichen Grüßen<br>{site_name}</p>
	<hr style="margin: 30px 0; border: none; border-top: 1px solid #ddd;">
	<p style="font-size: 12px; color: #666;">Diese E-Mail wurde automatisch generiert.</p>
</div>';
	}

	private function get_default_html_template_english(): string {
		return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
	<h2 style="color: #333; margin-bottom: 20px;">Withdrawal Received</h2>
	<p>Dear {name},</p>
	<p>We confirm receipt of your withdrawal request.</p>
	<div style="background: #f8f9fa; padding: 15px; border-radius: 4px; margin: 20px 0;">
		<p style="margin: 0;"><strong>Order Number:</strong> {order_id}</p>
		<p style="margin: 5px 0 0;"><strong>Submitted on:</strong> {timestamp}</p>
	</div>
	<p>We will process your withdrawal request as soon as possible and inform you about the next steps.</p>
	<p>Best regards<br>{site_name}</p>
	<hr style="margin: 30px 0; border: none; border-top: 1px solid #ddd;">
	<p style="font-size: 12px; color: #666;">This email was generated automatically.</p>
</div>';
	}

	private function get_default_text_template_german(): string {
		return "Sehr geehrte/r {name},\n\nwir bestätigen den Erhalt Ihres Widerrufs.\n\nBestellnummer: {order_id}\nEingereicht am: {timestamp}\n\nWir werden Ihren Widerruf schnellstmöglich bearbeiten und Sie über die weiteren Schritte informieren.\n\nMit freundlichen Grüßen\n{site_name}\n\n---\nDiese E-Mail wurde automatisch generiert.";
	}

	private function get_default_text_template_english(): string {
		return "Dear {name},\n\nWe confirm receipt of your withdrawal request.\n\nOrder Number: {order_id}\nSubmitted on: {timestamp}\n\nWe will process your withdrawal request as soon as possible and inform you about the next steps.\n\nBest regards\n{site_name}\n\n---\nThis email was generated automatically.";
	}

	private function render_general_tab(): void {
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'widerrufsrecht_button_settings' ); ?>
			
			<!-- Shortcode Information Box -->
			<?php 
			$locale = get_locale();
			$is_german = strpos( $locale, 'de_' ) === 0;
			?>
			<div class="notice notice-info" style="padding: 15px; margin-bottom: 20px;">
				<h3 style="margin-top: 0;"><?php echo $is_german ? 'Verfügbare Shortcodes' : esc_html__( 'Available Shortcodes', 'widerrufsrecht-button' ); ?></h3>
				
				<!-- Withdrawal Form Shortcode -->
				<div style="margin-bottom: 15px;">
					<h4><?php echo $is_german ? 'Widerrufsformular' : esc_html__( 'Withdrawal Form', 'widerrufsrecht-button' ); ?></h4>
					<div style="background: #fff; padding: 10px; border-left: 4px solid #00a0d2; margin: 10px 0;">
						<code style="font-size: 14px; background: transparent;">[withdrawal_form]</code>
						<button type="button" class="button copy-shortcode" data-shortcode="[withdrawal_form]" style="margin-left: 10px;">
							<?php echo $is_german ? 'Kopieren' : esc_html__( 'Copy', 'widerrufsrecht-button' ); ?>
						</button>
					</div>
					<p style="margin-left: 10px;"><?php echo $is_german ? 'Zeigt das komplette Widerrufsformular mit Datei-Upload an.' : esc_html__( 'Displays the complete withdrawal form with file upload.', 'widerrufsrecht-button' ); ?></p>
				</div>
				
				<!-- Withdrawal Button Shortcode -->
				<div style="margin-bottom: 15px;">
					<h4><?php echo $is_german ? 'Widerrufs-Button' : esc_html__( 'Withdrawal Button', 'widerrufsrecht-button' ); ?></h4>
					<div style="background: #fff; padding: 10px; border-left: 4px solid #00a0d2; margin: 10px 0;">
						<code style="font-size: 14px; background: transparent;">[withdrawal_button]</code> <?php echo $is_german ? 'oder' : 'or'; ?> <code style="font-size: 14px; background: transparent;">[widerruf_button]</code>
						<button type="button" class="button copy-shortcode" data-shortcode="[withdrawal_button]" style="margin-left: 10px;">
							<?php echo $is_german ? 'Kopieren' : esc_html__( 'Copy', 'widerrufsrecht-button' ); ?>
						</button>
					</div>
					<p style="margin-left: 10px;"><?php echo $is_german ? 'Zeigt einen Button an, der zum Widerrufsformular verlinkt.' : esc_html__( 'Displays a button that links to the withdrawal form.', 'widerrufsrecht-button' ); ?></p>
					
					<p style="margin-left: 10px;"><strong><?php echo $is_german ? 'Parameter:' : esc_html__( 'Parameters:', 'widerrufsrecht-button' ); ?></strong></p>
					<ul style="margin-left: 25px;">
						<li><code>order_id="123"</code> - <?php echo $is_german ? 'Bestell-ID für vorausgefüllte Daten' : esc_html__( 'Order ID for prefilled data', 'widerrufsrecht-button' ); ?></li>
						<li><code>text="Button Text"</code> - <?php echo $is_german ? 'Eigener Button-Text' : esc_html__( 'Custom button text', 'widerrufsrecht-button' ); ?></li>
						<li><code>class="custom-class"</code> - <?php echo $is_german ? 'Zusätzliche CSS-Klassen' : esc_html__( 'Additional CSS classes', 'widerrufsrecht-button' ); ?></li>
						<li><code>style="color: red;"</code> - <?php echo $is_german ? 'Inline CSS-Styles' : esc_html__( 'Inline CSS styles', 'widerrufsrecht-button' ); ?></li>
					</ul>
					
					<p style="margin-left: 10px;"><strong><?php echo $is_german ? 'Beispiel:' : esc_html__( 'Example:', 'widerrufsrecht-button' ); ?></strong></p>
					<code style="margin-left: 10px; background: #f1f1f1; padding: 5px; display: inline-block;">[withdrawal_button order_id="123" text="Jetzt widerrufen"]</code>
				</div>
			</div>
			
			<h3><?php echo $is_german ? 'Formular-Seiten Einstellungen' : esc_html__( 'Form Page Settings', 'widerrufsrecht-button' ); ?></h3>
			<table class="form-table">
				<tr>
					<th scope="row"><?php echo $is_german ? 'Widerrufsformular-Seite' : esc_html__( 'Withdrawal Form Page', 'widerrufsrecht-button' ); ?></th>
					<td>
						<?php $this->render_form_page_id_field(); ?>
						<p class="description" style="margin-top: 10px;">
							<strong><?php echo $is_german ? 'Wichtig:' : esc_html__( 'Important:', 'widerrufsrecht-button' ); ?></strong> 
							<?php echo $is_german ? 'Wählen Sie die Seite aus, auf der Sie den [withdrawal_form] Shortcode eingefügt haben. Die Widerrufs-Buttons verlinken auf diese Seite.' : esc_html__( 'Select the page where you have added the [withdrawal_form] shortcode. The withdrawal buttons will link to this page.', 'widerrufsrecht-button' ); ?>
						</p>
						<p class="description" style="margin-top: 10px;">
							<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=page' ) ); ?>" class="button button-small" target="_blank">
								<?php echo $is_german ? '+ Neue Seite erstellen' : esc_html__( '+ Create New Page', 'widerrufsrecht-button' ); ?>
							</a>
						</p>
					</td>
				</tr>
			</table>
			
			<h3><?php echo $is_german ? 'Button-Einstellungen' : esc_html__( 'Button Settings', 'widerrufsrecht-button' ); ?></h3>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Button Label', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_button_label_field(); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Confirmation Headline', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_confirm_headline_field(); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Confirmation Message', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_confirm_body_field(); ?></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	private function render_placements_tab(): void {
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'widerrufsrecht_button_settings' ); ?>
			<p><?php esc_html_e( 'Choose where the withdrawal button should be displayed.', 'widerrufsrecht-button' ); ?></p>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Thank You Page', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_checkbox_field( array( 'field' => 'enable_thankyou', 'label' => __( 'Show button on order thank you page', 'widerrufsrecht-button' ) ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'My Account Orders', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_checkbox_field( array( 'field' => 'enable_myaccount_orders', 'label' => __( 'Show action button in My Account orders list', 'widerrufsrecht-button' ) ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'My Account Order View', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_checkbox_field( array( 'field' => 'enable_myaccount_single', 'label' => __( 'Show button in My Account single order view', 'widerrufsrecht-button' ) ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Customer Emails', 'widerrufsrecht-button' ); ?></th>
					<td>
						<?php $this->render_checkbox_field( array( 'field' => 'enable_emails', 'label' => __( 'Include withdrawal link in customer emails', 'widerrufsrecht-button' ) ) ); ?>
						<div class="email-types" style="margin-top: 10px; padding-left: 20px;">
							<?php $this->render_checkbox_field( array( 'field' => 'enable_in_processing', 'label' => __( 'Processing emails', 'widerrufsrecht-button' ) ) ); ?><br>
							<?php $this->render_checkbox_field( array( 'field' => 'enable_in_completed', 'label' => __( 'Completed emails', 'widerrufsrecht-button' ) ) ); ?><br>
							<?php $this->render_checkbox_field( array( 'field' => 'enable_in_on_hold', 'label' => __( 'On-hold emails', 'widerrufsrecht-button' ) ) ); ?><br>
							<?php $this->render_checkbox_field( array( 'field' => 'enable_in_invoice', 'label' => __( 'Invoice emails', 'widerrufsrecht-button' ) ) ); ?>
						</div>
					</td>
				</tr>
			</table>
			
			<h3><?php esc_html_e( 'Button Design', 'widerrufsrecht-button' ); ?></h3>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Button Width (px)', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_button_width_field(); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Button Height (px)', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_button_height_field(); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Background Color', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_button_bg_color_field(); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Hover Color', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_button_hover_color_field(); ?></td>
				</tr>
			</table>
			
			<?php submit_button(); ?>
		</form>
		<?php
	}

	private function render_emails_tab(): void {
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'widerrufsrecht_button_settings' ); ?>
			<h3><?php esc_html_e( 'Email Settings', 'widerrufsrecht-button' ); ?></h3>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'From Name', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_email_from_name_field(); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'From Address', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_email_from_address_field(); ?></td>
				</tr>
			</table>
			
			<h3><?php esc_html_e( 'Acknowledgement Emails', 'widerrufsrecht-button' ); ?></h3>
			<p><?php esc_html_e( 'Configure automatic acknowledgement emails sent to customers after withdrawal submission.', 'widerrufsrecht-button' ); ?></p>
			<p><?php esc_html_e( 'Available variables: {name}, {order_id}, {timestamp}, {site_name}, {site_url}', 'widerrufsrecht-button' ); ?></p>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable Acknowledgement', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_checkbox_field( array( 'field' => 'enable_acknowledgement', 'label' => __( 'Send acknowledgement emails to customers', 'widerrufsrecht-button' ) ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Subject', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_acknowledgement_subject_field(); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'HTML Template', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_acknowledgement_html_field(); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Plain Text Template', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_acknowledgement_text_field(); ?></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	private function render_form_tab(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'widerrufsrecht_button_settings' ); ?>
			<h3><?php esc_html_e( 'Form Configuration', 'widerrufsrecht-button' ); ?></h3>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Maximum Files', 'widerrufsrecht-button' ); ?></th>
					<td>
						<input type="number" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[max_files]" 
							   value="<?php echo esc_attr( $options['max_files'] ?? 3 ); ?>" 
							   min="1" max="10" class="small-text" />
						<p class="description"><?php esc_html_e( 'Maximum number of files customers can upload per withdrawal request.', 'widerrufsrecht-button' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Maximum File Size (MB)', 'widerrufsrecht-button' ); ?></th>
					<td>
						<input type="number" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[max_file_size_mb]" 
							   value="<?php echo esc_attr( $options['max_file_size_mb'] ?? 5 ); ?>" 
							   min="1" max="50" class="small-text" />
						<p class="description"><?php esc_html_e( 'Maximum file size in megabytes.', 'widerrufsrecht-button' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Allowed MIME Types', 'widerrufsrecht-button' ); ?></th>
					<td>
						<input type="text" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[allowed_mime]" 
							   value="<?php echo esc_attr( $options['allowed_mime'] ?? 'image/jpeg,image/png,image/webp' ); ?>" 
							   class="large-text" />
						<p class="description"><?php esc_html_e( 'Comma-separated list of allowed MIME types. Default: image/jpeg,image/png,image/webp', 'widerrufsrecht-button' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Guest Verification', 'widerrufsrecht-button' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[require_guest_verification]" value="1" 
								   <?php checked( $options['require_guest_verification'] ?? true ); ?> />
							<?php esc_html_e( 'Require order verification for guest users', 'widerrufsrecht-button' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'When enabled, users without a valid nonce must verify their identity with order ID and billing email.', 'widerrufsrecht-button' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Email Attachments', 'widerrufsrecht-button' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[email_attach_uploads]" value="1" 
								   <?php checked( $options['email_attach_uploads'] ?? false ); ?> />
							<?php esc_html_e( 'Attach uploaded files to acknowledgement emails', 'widerrufsrecht-button' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'When enabled, uploaded files will be attached to emails (up to 10MB total). Otherwise, filenames will be listed in the email body.', 'widerrufsrecht-button' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	private function render_privacy_tab(): void {
		?>
		<h3><?php esc_html_e( 'Data Privacy Information', 'widerrufsrecht-button' ); ?></h3>
		<div class="privacy-info">
			<h4><?php esc_html_e( 'Data Collection', 'widerrufsrecht-button' ); ?></h4>
			<p><?php esc_html_e( 'This plugin collects and stores the following personal data when customers submit withdrawal requests:', 'widerrufsrecht-button' ); ?></p>
			<ul>
				<li><?php esc_html_e( 'Customer name and email address', 'widerrufsrecht-button' ); ?></li>
				<li><?php esc_html_e( 'Order ID (if provided)', 'widerrufsrecht-button' ); ?></li>
				<li><?php esc_html_e( 'Withdrawal reason (optional)', 'widerrufsrecht-button' ); ?></li>
				<li><?php esc_html_e( 'IP address', 'widerrufsrecht-button' ); ?></li>
				<li><?php esc_html_e( 'Submission timestamp', 'widerrufsrecht-button' ); ?></li>
				<li><?php esc_html_e( 'Uploaded files/attachments (if provided)', 'widerrufsrecht-button' ); ?></li>
			</ul>
			
			<h4><?php esc_html_e( 'Data Storage', 'widerrufsrecht-button' ); ?></h4>
			<p><?php esc_html_e( 'All data is stored in your WordPress database and is retained according to your data retention policies and legal requirements.', 'widerrufsrecht-button' ); ?></p>
			
			<h4><?php esc_html_e( 'Data Processing', 'widerrufsrecht-button' ); ?></h4>
			<p><?php esc_html_e( 'The collected data is used solely for processing withdrawal requests in compliance with consumer protection laws.', 'widerrufsrecht-button' ); ?></p>
		</div>
		<?php
	}

	private function render_logs_tab(): void {
		$logs = get_option( 'widerrufsrecht_button_log', array() );
		$logs = array_reverse( $logs ); // Show newest first
		
		// Create export URL
		$export_url = add_query_arg(
			array(
				'action' => 'widerruf_export_csv_simple',
				'_wpnonce' => wp_create_nonce( 'widerruf_export_csv' )
			),
			admin_url( 'admin-post.php' )
		);
		?>
		<h3><?php esc_html_e( 'Withdrawal Request Log', 'widerrufsrecht-button' ); ?></h3>
		<div style="margin-bottom: 20px;">
			<p style="margin-bottom: 15px;">
				<?php printf( esc_html__( 'Total requests: %d', 'widerrufsrecht-button' ), count( $logs ) ); ?>
			</p>
			
			<!-- Export Filter Form -->
			<div class="export-filters" style="background: #f9f9f9; padding: 15px; border-radius: 5px; margin-bottom: 15px;">
				<h4 style="margin-top: 0;">CSV-Export mit Filtern</h4>
				<form method="get" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: end;">
					<input type="hidden" name="action" value="widerruf_export_csv_simple" />
					<input type="hidden" name="_wpnonce" value="<?php echo wp_create_nonce( 'widerruf_export_csv' ); ?>" />
					
					<div>
						<label for="export_date_from" style="display: block; font-weight: 500; margin-bottom: 3px;">Von Datum:</label>
						<input type="date" id="export_date_from" name="date_from" style="width: 150px;" />
					</div>
					
					<div>
						<label for="export_date_to" style="display: block; font-weight: 500; margin-bottom: 3px;">Bis Datum:</label>
						<input type="date" id="export_date_to" name="date_to" style="width: 150px;" />
					</div>
					
					<div>
						<label for="export_channel" style="display: block; font-weight: 500; margin-bottom: 3px;">Produktkategorie:</label>
						<select id="export_channel" name="channel" style="width: 150px;">
							<option value="">Alle Kategorien</option>
							<?php
							$channels = $this->get_available_channels();
							foreach ( $channels as $channel ) :
								?>
								<option value="<?php echo esc_attr( $channel ); ?>">
									<?php echo esc_html( ucfirst( str_replace( '_', ' ', $channel ) ) ); ?>
								</option>
								<?php
							endforeach;
							?>
						</select>
					</div>
					
					<div>
						<label for="export_email_sent" style="display: block; font-weight: 500; margin-bottom: 3px;">E-Mail Status:</label>
						<select id="export_email_sent" name="email_sent" style="width: 150px;">
							<option value="">Alle Status</option>
							<option value="yes">E-Mail gesendet</option>
							<option value="no">E-Mail nicht gesendet</option>
						</select>
					</div>
					
					<div>
						<button type="submit" class="button button-primary">
							<span class="dashicons dashicons-download" style="vertical-align: text-bottom; margin-right: 5px;"></span>
							CSV exportieren
						</button>
					</div>
				</form>
				<p style="margin: 10px 0 0; font-size: 12px; color: #666;">
					<strong>Tipp:</strong> Lassen Sie Filter leer, um alle Einträge zu exportieren.
				</p>
			</div>
			
			<p style="margin-top: 10px;">
				<strong>Erweiterte Optionen:</strong> Für Suche und weitere Filter nutzen Sie 
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerruf-logs' ) ); ?>">WooCommerce → Widerrufs-Protokoll</a>
			</p>
		</div>
		
		<?php if ( ! empty( $logs ) ) : ?>
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Date', 'widerrufsrecht-button' ); ?></th>
					<th><?php esc_html_e( 'Name', 'widerrufsrecht-button' ); ?></th>
					<th><?php esc_html_e( 'Email', 'widerrufsrecht-button' ); ?></th>
					<th><?php esc_html_e( 'Order ID', 'widerrufsrecht-button' ); ?></th>
					<th><?php esc_html_e( 'Channel', 'widerrufsrecht-button' ); ?></th>
					<th><?php esc_html_e( 'Email Status', 'widerrufsrecht-button' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( array_slice( $logs, 0, 50 ) as $log ) : ?>
				<tr>
					<td><?php echo esc_html( $log['ts'] ?? '' ); ?></td>
					<td><?php echo esc_html( $log['name'] ?? '' ); ?></td>
					<td><?php echo esc_html( $log['email'] ?? '' ); ?></td>
					<td><?php echo esc_html( $log['order_id'] ?: 'N/A' ); ?></td>
					<td><?php echo esc_html( $log['channel'] ?? 'unknown' ); ?></td>
					<td>
						<?php if ( isset( $log['sent_ok'] ) && $log['sent_ok'] ) : ?>
							<span style="color: green;">✓ <?php esc_html_e( 'Sent', 'widerrufsrecht-button' ); ?></span>
						<?php else : ?>
							<span style="color: red;">✗ <?php esc_html_e( 'Failed', 'widerrufsrecht-button' ); ?></span>
						<?php endif; ?>
					</td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( count( $logs ) > 50 ) : ?>
		<p><em><?php printf( esc_html__( 'Showing latest 50 of %d total requests.', 'widerrufsrecht-button' ), count( $logs ) ); ?></em></p>
		<?php endif; ?>
		<?php else : ?>
		<p><?php esc_html_e( 'No withdrawal requests yet.', 'widerrufsrecht-button' ); ?></p>
		<?php endif; ?>
		<?php
	}

	private function render_license_tab(): void {
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'widerrufsrecht_button_settings' ); ?>
			
			<h3><?php esc_html_e( 'Client API Settings', 'widerrufsrecht-button' ); ?></h3>
			<p><?php esc_html_e( 'Settings for license validation on client sites.', 'widerrufsrecht-button' ); ?></p>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'API Base URL', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_api_base_url_field(); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Client API Key', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_client_api_key_field(); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Exclude Dev Domains', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_exclude_dev_domains_field(); ?></td>
				</tr>
			</table>
			
			<h3><?php esc_html_e( 'Sales API Settings', 'widerrufsrecht-button' ); ?></h3>
			<p><?php esc_html_e( 'Settings for creating and managing licenses (for license vendors only).', 'widerrufsrecht-button' ); ?></p>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Sales API Base URL', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_sales_api_base_url_field(); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Sales API Key', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_sales_api_key_field(); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Webhook Secret', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_webhook_secret_field(); ?></td>
				</tr>
			</table>
			
			<h3><?php esc_html_e( 'License Email Templates', 'widerrufsrecht-button' ); ?></h3>
			<p><?php esc_html_e( 'Email templates sent to customers when licenses are created.', 'widerrufsrecht-button' ); ?></p>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'License Email Subject', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_sales_email_subject_field(); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'License Email Body', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_sales_email_body_field(); ?></td>
				</tr>
			</table>
			
			<h3><?php esc_html_e( 'Form Integration', 'widerrufsrecht-button' ); ?></h3>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Form Page', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_form_page_id_field(); ?></td>
				</tr>
			</table>
			
			<?php submit_button(); ?>
		</form>
		<?php
	}

	public function export_csv_simple(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( __( 'You do not have sufficient permissions to access this page.', 'widerrufsrecht-button' ) );
		}

		if ( ! wp_verify_nonce( $_POST['_wpnonce'] ?? '', 'widerruf_export_csv' ) ) {
			wp_die( __( 'Security check failed.', 'widerrufsrecht-button' ) );
		}

		// Get filters from form submission
		$filters = array(
			'date_from'  => sanitize_text_field( $_POST['date_from'] ?? '' ),
			'date_to'    => sanitize_text_field( $_POST['date_to'] ?? '' ),
			'channel'    => sanitize_text_field( $_POST['channel'] ?? '' ),
			'email_sent' => sanitize_text_field( $_POST['email_sent'] ?? '' ),
		);

		$log = get_option( 'widerrufsrecht_button_log', array() );
		$filtered_log = $this->filter_log_entries( $log, $filters );

		// Set headers for CSV download
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=widerruf-protokoll-' . date( 'Y-m-d-H-i-s' ) . '.csv' );
		header( 'Cache-Control: no-cache, must-revalidate' );
		header( 'Expires: 0' );

		// Create file handle
		$output = fopen( 'php://output', 'w' );

		// Add BOM for UTF-8
		fwrite( $output, "\xEF\xBB\xBF" );

		// CSV headers
		fputcsv( $output, array(
			'ID',
			'Zeitstempel',
			'Name',
			'E-Mail',
			'Bestell-Nr.',
			'Grund',
			'Kanal',
			'IP-Adresse',
			'Anhang-IDs',
			'E-Mail gesendet',
		) );

		// CSV data
		foreach ( $filtered_log as $entry ) {
			$timestamp_iso = '';
			if ( ! empty( $entry['ts'] ) ) {
				$dt = \DateTime::createFromFormat( 'Y-m-d H:i:s', $entry['ts'] );
				if ( $dt ) {
					$timestamp_iso = $dt->format( 'c' ); // ISO 8601 format
				} else {
					$timestamp_iso = $entry['ts'];
				}
			}

			$attachment_ids = '';
			if ( ! empty( $entry['attachment_ids'] ) && is_array( $entry['attachment_ids'] ) ) {
				$attachment_ids = implode( ',', $entry['attachment_ids'] );
			}

			$reason = '';
			if ( ! empty( $entry['reason'] ) ) {
				$reason = wp_strip_all_tags( $entry['reason'] );
			}

			fputcsv( $output, array(
				$entry['id'] ?? '',
				$timestamp_iso,
				$entry['name'] ?? '',
				$entry['email'] ?? '',
				$entry['order_id'] ?? '',
				$reason,
				$entry['channel'] ?? '',
				$entry['ip'] ?? '',
				$attachment_ids,
				! empty( $entry['sent_ok'] ) ? 'Ja' : 'Nein',
			) );
		}

		fclose( $output );
		exit;
	}

	private function filter_log_entries( array $log, array $filters ): array {
		$filtered = array();

		foreach ( $log as $entry ) {
			// Date from filter
			if ( ! empty( $filters['date_from'] ) ) {
				$entry_date = substr( $entry['ts'] ?? '', 0, 10 );
				if ( $entry_date < $filters['date_from'] ) {
					continue;
				}
			}

			// Date to filter
			if ( ! empty( $filters['date_to'] ) ) {
				$entry_date = substr( $entry['ts'] ?? '', 0, 10 );
				if ( $entry_date > $filters['date_to'] ) {
					continue;
				}
			}

			// Product category filter
			if ( ! empty( $filters['channel'] ) ) {
				$order_categories = $this->get_order_categories( $entry['order_id'] ?? '' );
				if ( ! in_array( $filters['channel'], $order_categories, true ) ) {
					continue;
				}
			}

			// Email sent filter
			if ( ! empty( $filters['email_sent'] ) ) {
				$sent_ok = ! empty( $entry['sent_ok'] );
				if ( 
					( $filters['email_sent'] === 'yes' && ! $sent_ok ) ||
					( $filters['email_sent'] === 'no' && $sent_ok )
				) {
					continue;
				}
			}

			$filtered[] = $entry;
		}

		return $filtered;
	}

	private function get_available_channels(): array {
		$log = get_option( 'widerrufsrecht_button_log', array() );
		$categories = array();
		
		foreach ( $log as $entry ) {
			$order_id = $entry['order_id'] ?? '';
			if ( ! empty( $order_id ) ) {
				$order_categories = $this->get_order_categories( $order_id );
				foreach ( $order_categories as $category ) {
					if ( ! in_array( $category, $categories, true ) ) {
						$categories[] = $category;
					}
				}
			}
		}
		
		sort( $categories );
		return $categories;
	}

	private function get_order_categories( string $order_id ): array {
		if ( empty( $order_id ) || ! function_exists( 'wc_get_order' ) ) {
			return array();
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			// For test data or invalid orders, return default test categories
			return array( 'Test Kategorie' );
		}

		$categories = array();
		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( $product ) {
				$product_categories = get_the_terms( $product->get_id(), 'product_cat' );
				if ( $product_categories && ! is_wp_error( $product_categories ) ) {
					foreach ( $product_categories as $category ) {
						if ( ! in_array( $category->name, $categories, true ) ) {
							$categories[] = $category->name;
						}
					}
				} else {
					// If no categories found, use product name or default
					$categories[] = 'Unkategorisiert';
				}
			}
		}

		// If no categories found at all, provide a fallback
		if ( empty( $categories ) ) {
			$categories[] = 'Keine Kategorie';
		}

		return $categories;
	}

	public function render_api_base_url_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value = $options['api_base_url'] ?? 'https://api.widerrufsrecht.eu';
		?>
		<input type="url" id="api_base_url" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[api_base_url]" 
			   value="<?php echo esc_attr( $value ); ?>" class="regular-text" />
		<p class="description">
			<?php esc_html_e( 'Base URL for license validation API (client sites).', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	public function render_client_api_key_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value = $options['client_api_key'] ?? '';
		?>
		<input type="password" id="client_api_key" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[client_api_key]" 
			   value="<?php echo esc_attr( $value ); ?>" class="regular-text" />
		<p class="description">
			<?php esc_html_e( 'API key for license validation (enter your license key here on client sites).', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	public function render_exclude_dev_domains_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value = $options['exclude_dev_domains'] ?? true;
		?>
		<input type="checkbox" id="exclude_dev_domains" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[exclude_dev_domains]" 
			   value="1" <?php checked( $value, true ); ?> />
		<label for="exclude_dev_domains">
			<?php esc_html_e( 'Exclude development domains from license limits', 'widerrufsrecht-button' ); ?>
		</label>
		<p class="description">
			<?php
			$patterns = \DKT\Widerrufsrecht\License\DomainUtil::get_dev_domain_patterns();
			printf( 
				esc_html__( 'Development domains (%s) will not count against license limits.', 'widerrufsrecht-button' ),
				implode( ', ', array_map( 'esc_html', $patterns ) )
			);
			?>
		</p>
		<?php
	}

	public function render_sales_api_base_url_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value = $options['sales_api_base_url'] ?? 'https://api.widerrufsrecht.eu';
		?>
		<input type="url" id="sales_api_base_url" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[sales_api_base_url]" 
			   value="<?php echo esc_attr( $value ); ?>" class="regular-text" />
		<p class="description">
			<?php esc_html_e( 'Base URL for license creation/revocation API (license vendors only).', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	public function render_sales_api_key_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value = $options['sales_api_key'] ?? '';
		?>
		<input type="password" id="sales_api_key" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[sales_api_key]" 
			   value="<?php echo esc_attr( $value ); ?>" class="regular-text" />
		<p class="description">
			<?php esc_html_e( 'API key for creating and revoking licenses (license vendors only).', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	public function render_webhook_secret_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value = $options['webhook_secret'] ?? '';
		?>
		<input type="password" id="webhook_secret" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[webhook_secret]" 
			   value="<?php echo esc_attr( $value ); ?>" class="regular-text" />
		<p class="description">
			<?php esc_html_e( 'Shared secret for webhook HMAC verification.', 'widerrufsrecht-button' ); ?>
			<br>
			<strong><?php esc_html_e( 'Webhook URL:', 'widerrufsrecht-button' ); ?></strong>
			<code><?php echo esc_html( rest_url( 'widerruf/v1/webhook' ) ); ?></code>
		</p>
		<?php
	}

	public function render_sales_email_subject_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value = $options['sales_email_subject'] ?? '';
		if ( empty( $value ) ) {
			$locale = get_locale();
			$is_german = strpos( $locale, 'de_' ) === 0;
			$value = $is_german ? 
				'Ihr Lizenzschlüssel für {product_name} - {site_name}' : 
				'Your License Key for {product_name} - {site_name}';
		}
		?>
		<input type="text" id="sales_email_subject" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[sales_email_subject]" 
			   value="<?php echo esc_attr( $value ); ?>" class="large-text" />
		<p class="description">
			<?php esc_html_e( 'Email subject for license notifications. Available placeholders:', 'widerrufsrecht-button' ); ?>
			<br>
			<code>{license_key}</code>, <code>{expiry}</code>, <code>{portal_url}</code>, <code>{order_number}</code>, <code>{site_name}</code>, <code>{product_name}</code>
		</p>
		<?php
	}

	public function render_sales_email_body_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value = $options['sales_email_body'] ?? '';
		?>
		<textarea id="sales_email_body" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[sales_email_body]" 
				  rows="15" class="large-text"><?php echo esc_textarea( $value ); ?></textarea>
		<p class="description">
			<?php esc_html_e( 'HTML email template for license notifications. Leave empty for default. Available placeholders:', 'widerrufsrecht-button' ); ?>
			<br>
			<code>{license_key}</code>, <code>{expiry}</code>, <code>{portal_url}</code>, <code>{order_number}</code>, <code>{site_name}</code>, <code>{product_name}</code>
		</p>
		<?php
	}

	public function render_form_page_id_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value = $options['form_page_id'] ?? 0;
		?>
		<select id="form_page_id" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[form_page_id]" class="regular-text">
			<option value="0"><?php esc_html_e( 'Select a page...', 'widerrufsrecht-button' ); ?></option>
			<?php
			$pages = get_pages();
			foreach ( $pages as $page ) {
				printf(
					'<option value="%d" %s>%s</option>',
					$page->ID,
					selected( $value, $page->ID, false ),
					esc_html( $page->post_title )
				);
			}
			?>
		</select>
		<p class="description">
			<?php esc_html_e( 'Page containing the [withdrawal_form] shortcode.', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	public function render_button_width_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value = absint( $options['button_width_px'] ?? 220 );
		?>
		<input type="number" id="button_width_px" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[button_width_px]" 
			   value="<?php echo esc_attr( $value ); ?>" min="100" max="500" class="small-text" />
		<p class="description">
			<?php esc_html_e( 'Width of the withdrawal button in pixels (100-500px).', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	public function render_button_height_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value = absint( $options['button_height_px'] ?? 48 );
		$locale = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		?>
		<input type="number" id="button_height_px" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[button_height_px]" 
			   value="<?php echo esc_attr( $value ); ?>" min="30" max="100" class="small-text" />
		<p class="description">
			<?php echo $is_german ? 
				'Höhe des Widerrufs-Buttons in Pixel (30-100px).' : 
				esc_html__( 'Height of the withdrawal button in pixels (30-100px).', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	public function render_button_bg_color_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value = sanitize_hex_color( $options['button_bg_color'] ?? '#0A7CFF' );
		?>
		<input type="text" id="button_bg_color" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[button_bg_color]" 
			   value="<?php echo esc_attr( $value ); ?>" class="wp-color-picker" />
		<p class="description">
			<?php esc_html_e( 'Background color for the withdrawal button.', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	public function render_button_hover_color_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value = sanitize_hex_color( $options['button_hover_color'] ?? '#085FCC' );
		?>
		<input type="text" id="button_hover_color" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[button_hover_color]" 
			   value="<?php echo esc_attr( $value ); ?>" class="wp-color-picker" />
		<p class="description">
			<?php esc_html_e( 'Background color when hovering over the withdrawal button.', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}
}