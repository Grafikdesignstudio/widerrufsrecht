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
	}

	public function enqueue_admin_assets( string $hook_suffix ): void {
		if ( 'woocommerce_page_widerrufsrecht-button' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 
			'widerrufsrecht-admin', 
			WIDERRUFSRECHT_BUTTON_URL . 'assets/css/admin.css', 
			array(), 
			WIDERRUFSRECHT_BUTTON_VERSION 
		);
		
		wp_enqueue_script( 
			'widerrufsrecht-admin', 
			WIDERRUFSRECHT_BUTTON_URL . 'assets/js/admin.js', 
			array( 'jquery' ), 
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
				'button_label'             => 'Vertrag widerrufen',
				'confirm_headline'         => 'Widerruf bestätigen',
				'confirm_body'             => 'Sind Sie sicher, dass Sie von diesem Vertrag zurücktreten möchten? Diese Aktion kann nicht rückgängig gemacht werden.',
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
				'enable_acknowledgement'   => true,
				'acknowledgement_subject'  => 'Bestätigung Ihres Widerrufs - {site_name}',
				'acknowledgement_html'     => $this->get_default_html_template_german(),
				'acknowledgement_text'     => $this->get_default_text_template_german(),
			);
		} else {
			return array(
				'license_key'              => '',
				'button_label'             => 'Withdraw from contract',
				'confirm_headline'         => 'Confirm Withdrawal',
				'confirm_body'             => 'Are you sure you want to withdraw from this contract? This action cannot be undone.',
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
				'enable_acknowledgement'   => true,
				'acknowledgement_subject'  => 'Confirmation of Your Withdrawal - {site_name}',
				'acknowledgement_html'     => $this->get_default_html_template_english(),
				'acknowledgement_text'     => $this->get_default_text_template_english(),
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
		?>
		<h3><?php esc_html_e( 'Withdrawal Request Log', 'widerrufsrecht-button' ); ?></h3>
		<p><?php printf( esc_html__( 'Total requests: %d', 'widerrufsrecht-button' ), count( $logs ) ); ?></p>
		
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
			<h3><?php esc_html_e( 'License Key', 'widerrufsrecht-button' ); ?></h3>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'License Key', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_license_key_field(); ?></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php
	}
}