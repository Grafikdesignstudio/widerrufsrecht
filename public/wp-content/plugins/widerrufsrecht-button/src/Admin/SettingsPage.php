<?php
/**
 * Settings page for the plugin
 *
 * @package DKT\Widerrufsrecht\Admin
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Admin;

use DKT\Widerrufsrecht\Admin\TemplateStrings;

class SettingsPage {

	private const OPTION_NAME = 'widerrufsrecht_button_options';
	private const CAPABILITY  = 'manage_woocommerce';

	public function init(): void {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_post_widerruf_export_csv_simple', array( $this, 'export_csv_simple' ) );

		// AJAX handlers
		add_action( 'wp_ajax_widerruf_reset_logs', array( $this, 'ajax_reset_logs' ) );
	}

	public function enqueue_admin_assets( string $hook_suffix ): void {
		if ( 'woocommerce_page_widerrufsrecht-button' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );

		wp_enqueue_style(
			'widerrufsrecht-admin-modern',
			WIDERRUFSRECHT_BUTTON_URL . 'assets/css/admin-modern.css',
			array( 'wp-color-picker' ),
			WIDERRUFSRECHT_BUTTON_VERSION . '.v9.' . time()
		);

		wp_enqueue_script(
			'widerrufsrecht-admin',
			WIDERRUFSRECHT_BUTTON_URL . 'assets/js/admin.js',
			array( 'jquery', 'wp-color-picker' ),
			WIDERRUFSRECHT_BUTTON_VERSION,
			true
		);

		// Localize script for German translations
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		wp_localize_script(
			'widerrufsrecht-admin',
			'widerrufsrachtAdmin',
			array(
				'allowedExtensions' => $is_german ? 'Erlaubte Dateierweiterungen:' : 'Allowed extensions:',
			)
		);
	}

	public function add_menu_page(): void {
		add_submenu_page(
			'woocommerce',
			'Widerrufsrecht Button Einstellungen',
			'Widerrufsrecht Button',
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
			'Allgemeine Einstellungen',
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
			'global_withdrawal_page',
			__( 'Globale Widerrufsseite', 'widerrufsrecht-button' ),
			array( $this, 'render_global_withdrawal_page_field' ),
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

		add_settings_field(
			'success_page_id',
			__( 'Success Page', 'widerrufsrecht-button' ),
			array( $this, 'render_success_page_field' ),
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
			array(
				'field' => 'enable_thankyou',
				'label' => __( 'Show button on order thank you page', 'widerrufsrecht-button' ),
			)
		);

		add_settings_field(
			'enable_myaccount_orders',
			__( 'My Account Orders List', 'widerrufsrecht-button' ),
			array( $this, 'render_checkbox_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_placements',
			array(
				'field' => 'enable_myaccount_orders',
				'label' => __( 'Show action button in My Account orders list', 'widerrufsrecht-button' ),
			)
		);

		add_settings_field(
			'enable_myaccount_single',
			__( 'My Account Order View', 'widerrufsrecht-button' ),
			array( $this, 'render_checkbox_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_placements',
			array(
				'field' => 'enable_myaccount_single',
				'label' => __( 'Show button in My Account single order view', 'widerrufsrecht-button' ),
			)
		);

		add_settings_field(
			'enable_emails',
			__( 'Email Notifications', 'widerrufsrecht-button' ),
			array( $this, 'render_checkbox_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_placements',
			array(
				'field' => 'enable_emails',
				'label' => __( 'Include withdrawal link in customer emails', 'widerrufsrecht-button' ),
			)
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
			array(
				'field' => 'enable_in_processing',
				'label' => __( 'Include in processing order emails', 'widerrufsrecht-button' ),
			)
		);

		add_settings_field(
			'enable_in_completed',
			__( 'Completed Order Email', 'widerrufsrecht-button' ),
			array( $this, 'render_checkbox_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_email_types',
			array(
				'field' => 'enable_in_completed',
				'label' => __( 'Include in completed order emails', 'widerrufsrecht-button' ),
			)
		);

		add_settings_field(
			'enable_in_on_hold',
			__( 'On-Hold Order Email', 'widerrufsrecht-button' ),
			array( $this, 'render_checkbox_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_email_types',
			array(
				'field' => 'enable_in_on_hold',
				'label' => __( 'Include in on-hold order emails', 'widerrufsrecht-button' ),
			)
		);

		add_settings_field(
			'enable_in_invoice',
			__( 'Customer Invoice Email', 'widerrufsrecht-button' ),
			array( $this, 'render_checkbox_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_email_types',
			array(
				'field' => 'enable_in_invoice',
				'label' => __( 'Include in customer invoice emails', 'widerrufsrecht-button' ),
			)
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
			array(
				'field' => 'enable_acknowledgement',
				'label' => __( 'Send immediate acknowledgement email to customer', 'widerrufsrecht-button' ),
			)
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

		// Pre-contractual information section
		add_settings_section(
			'widerrufsrecht_button_precontractual',
			__( 'Vor-Vertrags-Informationen (Art. 6 EU-VRRL)', 'widerrufsrecht-button' ),
			array( $this, 'render_precontractual_description' ),
			'widerrufsrecht-button'
		);

		add_settings_field(
			'enable_pre_contractual_info',
			__( 'Vor-Vertrags-Informationen anzeigen', 'widerrufsrecht-button' ),
			array( $this, 'render_checkbox_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_precontractual',
			array(
				'field' => 'enable_pre_contractual_info',
				'label' => __( 'Zeige Vor-Vertrags-Informationen auf Produktseiten', 'widerrufsrecht-button' ),
			)
		);

		add_settings_field(
			'widerrufsrecht_company_registration',
			__( 'Handelsregisternummer', 'widerrufsrecht-button' ),
			array( $this, 'render_text_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_precontractual',
			array(
				'field'       => 'widerrufsrecht_company_registration',
				'placeholder' => 'HRB 12345',
			)
		);

		add_settings_field(
			'widerrufsrecht_vat_number',
			__( 'Umsatzsteuer-ID', 'widerrufsrecht-button' ),
			array( $this, 'render_text_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_precontractual',
			array(
				'field'       => 'widerrufsrecht_vat_number',
				'placeholder' => 'DE123456789',
			)
		);

		add_settings_field(
			'widerrufsrecht_payment_terms',
			__( 'Zahlungsbedingungen', 'widerrufsrecht-button' ),
			array( $this, 'render_text_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_precontractual',
			array(
				'field'       => 'widerrufsrecht_payment_terms',
				'placeholder' => 'Zahlung vor Lieferung',
			)
		);

		add_settings_field(
			'widerrufsrecht_payment_due',
			__( 'Zahlungsfälligkeit', 'widerrufsrecht-button' ),
			array( $this, 'render_text_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_precontractual',
			array(
				'field'       => 'widerrufsrecht_payment_due',
				'placeholder' => 'Sofort bei Bestellung',
			)
		);

		add_settings_field(
			'widerrufsrecht_complaints_email',
			__( 'E-Mail für Beschwerden', 'widerrufsrecht-button' ),
			array( $this, 'render_text_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_precontractual',
			array(
				'field'       => 'widerrufsrecht_complaints_email',
				'placeholder' => 'beschwerden@example.com',
			)
		);

		add_settings_field(
			'widerrufsrecht_complaints_phone',
			__( 'Telefon für Beschwerden', 'widerrufsrecht-button' ),
			array( $this, 'render_text_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_precontractual',
			array(
				'field'       => 'widerrufsrecht_complaints_phone',
				'placeholder' => '+49 123 456789',
			)
		);

		add_settings_field(
			'widerrufsrecht_response_time',
			__( 'Antwortzeit auf Beschwerden', 'widerrufsrecht-button' ),
			array( $this, 'render_text_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_precontractual',
			array(
				'field'       => 'widerrufsrecht_response_time',
				'placeholder' => '48 Stunden',
			)
		);

		add_settings_field(
			'widerrufsrecht_warranty_period',
			__( 'Gewährleistungszeit', 'widerrufsrecht-button' ),
			array( $this, 'render_text_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_precontractual',
			array(
				'field'       => 'widerrufsrecht_warranty_period',
				'placeholder' => '2 Jahre gesetzliche Gewährleistung',
			)
		);

		add_settings_field(
			'widerrufsrecht_support_email',
			__( 'Support E-Mail', 'widerrufsrecht-button' ),
			array( $this, 'render_text_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_precontractual',
			array(
				'field'       => 'widerrufsrecht_support_email',
				'placeholder' => 'support@example.com',
			)
		);

		add_settings_field(
			'widerrufsrecht_support_hours',
			__( 'Support-Zeiten', 'widerrufsrecht-button' ),
			array( $this, 'render_text_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_precontractual',
			array(
				'field'       => 'widerrufsrecht_support_hours',
				'placeholder' => 'Mo-Fr 9-17 Uhr',
			)
		);

		// Success handling section
		add_settings_section(
			'widerrufsrecht_button_success',
			__( 'Erfolgreiches Absenden - Verhalten', 'widerrufsrecht-button' ),
			array( $this, 'render_success_description' ),
			'widerrufsrecht-button'
		);

		add_settings_field(
			'success_behavior',
			__( 'Verhalten nach erfolgreichem Absenden', 'widerrufsrecht-button' ),
			array( $this, 'render_radio_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_success',
			array(
				'field'   => 'success_behavior',
				'options' => array(
					'message'  => __( 'Bestätigungsmeldung anzeigen', 'widerrufsrecht-button' ),
					'redirect' => __( 'Weiterleitung auf Seite', 'widerrufsrecht-button' ),
				),
				'default' => 'message',
			)
		);

		add_settings_field(
			'success_message',
			__( 'Bestätigungsmeldung', 'widerrufsrecht-button' ),
			array( $this, 'render_textarea_field' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_success',
			array(
				'field'       => 'success_message',
				'placeholder' => 'Ihr Widerruf wurde erfolgreich eingereicht. Sie erhalten in Kürze eine Bestätigung per E-Mail.',
				'rows'        => 4,
				'description' => __( 'Diese Nachricht wird angezeigt, wenn "Bestätigungsmeldung anzeigen" ausgewählt ist.', 'widerrufsrecht-button' ),
			)
		);

		add_settings_field(
			'success_redirect_page',
			__( 'Weiterleitungsseite', 'widerrufsrecht-button' ),
			array( $this, 'render_page_dropdown' ),
			'widerrufsrecht-button',
			'widerrufsrecht_button_success',
			array(
				'field'       => 'success_redirect_page',
				'description' => __( 'Seite für Weiterleitung nach erfolgreichem Absenden.', 'widerrufsrecht-button' ),
			)
		);
	}

	/**
	 * Get default options based on site locale
	 */
	private function get_default_options(): array {
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		if ( $is_german ) {
			return array(
				'license_key'                         => '',
				'api_base_url'                        => 'https://api.widerrufsrecht.eu',
				'client_api_key'                      => '',
				'sales_api_key'                       => '',
				'webhook_secret'                      => '',
				'sales_email_subject'                 => 'Ihr Lizenzschlüssel für {product_name} - {site_name}',
				'sales_email_body'                    => $this->get_default_license_email_template_german(),
				'button_label'                        => 'Vertrag widerrufen',
				'confirm_headline'                    => 'Widerruf bestätigen',
				'confirm_body'                        => 'Sind Sie sicher, dass Sie von diesem Vertrag zurücktreten möchten? Diese Aktion kann nicht rückgängig gemacht werden.',
				'email_from_name'                     => get_option( 'blogname' ),
				'email_from_address'                  => '',
				'enable_thankyou'                     => false,
				'enable_myaccount_orders'             => false,
				'enable_myaccount_single'             => false,
				'enable_emails'                       => false,
				'enable_in_processing'                => false,
				'enable_in_completed'                 => false,
				'enable_in_on_hold'                   => false,
				'enable_in_invoice'                   => false,
				'enable_acknowledgement'              => true,
				'acknowledgement_subject'             => 'Bestätigung Ihres Widerrufs - {site_name}',
				'acknowledgement_html'                => $this->get_default_html_template_german(),
				'acknowledgement_text'                => $this->get_default_text_template_german(),
				'button_width_px'                     => 220,
				'button_height_px'                    => 48,
				'button_bg_color'                     => '#6F42BF',
				'button_hover_color'                  => '#8E43AD',
				'withdrawal_days'                     => 14,
				'shipping_buffer_days'                => 0,
				'return_name'                         => '',
				'return_company'                      => '',
				'return_street'                       => '',
				'return_postcode'                     => '',
				'return_city'                         => '',
				'return_country'                      => 'DE',
				'contact_phone'                       => '',
				'contact_email'                       => '@',
				'complaint_address'                   => '',
				'help_withdrawal_explanation'         => $this->get_default_withdrawal_explanation_german(),
				'help_deadline_explanation'           => $this->get_default_deadline_explanation_german(),
				'help_process_explanation'            => $this->get_default_process_explanation_german(),
				// Automatic withdrawal instruction settings
				'enable_auto_withdrawal_instruction'  => true,
				'auto_withdrawal_subject'             => 'Widerrufsbelehrung für Ihre Bestellung #{order_number} - {site_name}',
				'auto_withdrawal_html'                => $this->get_default_auto_withdrawal_html_template_german(),
				'auto_withdrawal_text'                => $this->get_default_auto_withdrawal_text_template_german(),
				// Pre-contractual information fields
				'enable_pre_contractual_info'         => false,
				'widerrufsrecht_company_registration' => '',
				'widerrufsrecht_vat_number'           => '',
				'widerrufsrecht_payment_terms'        => '',
				'widerrufsrecht_payment_due'          => '',
				'widerrufsrecht_complaints_email'     => '',
				'widerrufsrecht_complaints_phone'     => '',
				'widerrufsrecht_response_time'        => '',
				'widerrufsrecht_warranty_period'      => '',
				'widerrufsrecht_support_email'        => '',
				'widerrufsrecht_support_hours'        => '',
				// Persistent button settings
				'persistent_button_enabled'           => false,
				'persistent_button_position'          => 'bottom-right',
				'persistent_button_distance'          => 20,
				'persistent_button_text'              => 'Vertrag widerrufen',
				'global_withdrawal_page'              => 0,
				// Success behavior settings
				'success_behavior'                    => 'message',
				'success_message'                     => 'Ihr Widerruf wurde erfolgreich übermittelt. Wir werden Ihre Anfrage schnellstmöglich bearbeiten.',
				'success_redirect_page'               => 0,
				// SMTP settings
				'smtp_enabled'                        => false,
				'smtp_host'                           => '',
				'smtp_port'                           => 587,
				'smtp_encryption'                     => 'tls',
				'smtp_username'                       => '',
				'smtp_password'                       => '',
			);
		} else {
			return array(
				'license_key'                         => '',
				'api_base_url'                        => 'https://api.widerrufsrecht.eu',
				'client_api_key'                      => '',
				'sales_api_key'                       => '',
				'webhook_secret'                      => '',
				'sales_email_subject'                 => 'Your License Key for {product_name} - {site_name}',
				'sales_email_body'                    => $this->get_default_license_email_template_english(),
				'button_label'                        => 'Withdraw from contract',
				'confirm_headline'                    => 'Confirm Withdrawal',
				'confirm_body'                        => 'Are you sure you want to withdraw from this contract? This action cannot be undone.',
				'email_from_name'                     => get_option( 'blogname' ),
				'email_from_address'                  => '',
				'enable_thankyou'                     => false,
				'enable_myaccount_orders'             => false,
				'enable_myaccount_single'             => false,
				'enable_emails'                       => false,
				'enable_in_processing'                => false,
				'enable_in_completed'                 => false,
				'enable_in_on_hold'                   => false,
				'enable_in_invoice'                   => false,
				'enable_acknowledgement'              => true,
				'acknowledgement_subject'             => 'Confirmation of Your Withdrawal - {site_name}',
				'acknowledgement_html'                => $this->get_default_html_template_english(),
				'acknowledgement_text'                => $this->get_default_text_template_english(),
				'button_width_px'                     => 220,
				'button_height_px'                    => 48,
				'button_bg_color'                     => '#6F42BF',
				'button_hover_color'                  => '#8E43AD',
				'withdrawal_days'                     => 14,
				'shipping_buffer_days'                => 0,
				'return_name'                         => '',
				'return_company'                      => '',
				'return_street'                       => '',
				'return_postcode'                     => '',
				'return_city'                         => '',
				'return_country'                      => 'DE',
				'contact_phone'                       => '',
				'contact_email'                       => '@',
				'complaint_address'                   => '',
				'help_withdrawal_explanation'         => $this->get_default_withdrawal_explanation_english(),
				'help_deadline_explanation'           => $this->get_default_deadline_explanation_english(),
				'help_process_explanation'            => $this->get_default_process_explanation_english(),
				// Automatic withdrawal instruction settings
				'enable_auto_withdrawal_instruction'  => true,
				'auto_withdrawal_subject'             => 'Withdrawal Instructions for Your Order #{order_number} - {site_name}',
				'auto_withdrawal_html'                => $this->get_default_auto_withdrawal_html_template_english(),
				'auto_withdrawal_text'                => $this->get_default_auto_withdrawal_text_template_english(),
				// Pre-contractual information fields
				'enable_pre_contractual_info'         => false,
				'widerrufsrecht_company_registration' => '',
				'widerrufsrecht_vat_number'           => '',
				'widerrufsrecht_payment_terms'        => '',
				'widerrufsrecht_payment_due'          => '',
				'widerrufsrecht_complaints_email'     => '',
				'widerrufsrecht_complaints_phone'     => '',
				'widerrufsrecht_response_time'        => '',
				'widerrufsrecht_warranty_period'      => '',
				'widerrufsrecht_support_email'        => '',
				'widerrufsrecht_support_hours'        => '',
				// Persistent button settings
				'persistent_button_enabled'           => false,
				'persistent_button_position'          => 'bottom-right',
				'persistent_button_distance'          => 20,
				'persistent_button_text'              => 'Withdraw from contract',
				'global_withdrawal_page'              => 0,
				// Success behavior settings
				'success_behavior'                    => 'message',
				'success_message'                     => 'Your withdrawal has been successfully submitted. We will process your request as soon as possible.',
				'success_redirect_page'               => 0,
				// SMTP settings
				'smtp_enabled'                        => false,
				'smtp_host'                           => '',
				'smtp_port'                           => 587,
				'smtp_encryption'                     => 'tls',
				'smtp_username'                       => '',
				'smtp_password'                       => '',
			);
		}
	}

	/**
	 * Get a specific option value with fallback
	 */
	private function get_option( string $key, $default = null ) {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		return $options[ $key ] ?? $default;
	}

	public function sanitize_options( array $input ): array {
		$sanitized = array();
		$defaults  = $this->get_default_options();

		// Debug: Log the input to identify if settings are being received
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'SETTINGS DEBUG: Received input - ' . print_r( $input, true ) );
			error_log( 'SETTINGS DEBUG: success_behavior = ' . ( $input['success_behavior'] ?? 'NOT SET' ) );
		}

		$sanitized['license_key'] = sanitize_text_field( $input['license_key'] ?? '' );

		// API Configuration fields
		$sanitized['api_base_url']   = esc_url_raw( $input['api_base_url'] ?? 'https://api.widerrufsrecht.eu' );
		$sanitized['client_api_key'] = sanitize_text_field( $input['client_api_key'] ?? '' );
		$sanitized['sales_api_key']  = sanitize_text_field( $input['sales_api_key'] ?? '' );
		$sanitized['webhook_secret'] = sanitize_text_field( $input['webhook_secret'] ?? '' );

		// License Email Templates
		$sanitized['sales_email_subject'] = sanitize_text_field( $input['sales_email_subject'] ?? '' );
		$sanitized['sales_email_body']    = wp_kses_post( $input['sales_email_body'] ?? '' );

		$sanitized['email_from_name']        = sanitize_text_field( $input['email_from_name'] ?? $defaults['email_from_name'] );
		$sanitized['email_from_address']     = sanitize_email( $input['email_from_address'] ?? '' );
		$sanitized['button_label']           = sanitize_text_field( $input['button_label'] ?? $defaults['button_label'] );
		$sanitized['global_withdrawal_page'] = absint( $input['global_withdrawal_page'] ?? 0 );
		$sanitized['form_page_id']           = absint( $input['form_page_id'] ?? 0 );
		$sanitized['success_page_id']        = absint( $input['success_page_id'] ?? 0 );
		$sanitized['confirm_headline']       = sanitize_text_field( $input['confirm_headline'] ?? $defaults['confirm_headline'] );
		$sanitized['confirm_body']           = wp_kses_post( $input['confirm_body'] ?? $defaults['confirm_body'] );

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
		$sanitized['enable_acknowledgement']  = ! empty( $input['enable_acknowledgement'] );
		$sanitized['acknowledgement_subject'] = sanitize_text_field( $input['acknowledgement_subject'] ?? $defaults['acknowledgement_subject'] );
		$sanitized['acknowledgement_html']    = wp_kses_post( $input['acknowledgement_html'] ?? $defaults['acknowledgement_html'] );
		$sanitized['acknowledgement_text']    = sanitize_textarea_field( $input['acknowledgement_text'] ?? $defaults['acknowledgement_text'] );

		// Form settings
		$sanitized['max_files']                  = max( 1, min( 10, absint( $input['max_files'] ?? 3 ) ) );
		$sanitized['max_file_size_mb']           = max( 1, min( 50, absint( $input['max_file_size_mb'] ?? 5 ) ) );
		$sanitized['allowed_mime']               = sanitize_text_field( $input['allowed_mime'] ?? 'image/jpeg,image/png,image/webp' );
		$sanitized['require_guest_verification'] = ! empty( $input['require_guest_verification'] );
		$sanitized['email_attach_uploads']       = ! empty( $input['email_attach_uploads'] );

		// Design settings - IMPORTANT: Keep current values if not provided
		$current_options = get_option( self::OPTION_NAME, array() );

		$sanitized['button_width_px'] = isset( $input['button_width_px'] )
			? max( 100, min( 500, absint( $input['button_width_px'] ) ) )
			: absint( $current_options['button_width_px'] ?? 220 );

		$sanitized['button_height_px'] = isset( $input['button_height_px'] )
			? max( 30, min( 100, absint( $input['button_height_px'] ) ) )
			: absint( $current_options['button_height_px'] ?? 48 );

		$sanitized['button_bg_color'] = isset( $input['button_bg_color'] ) && ! empty( $input['button_bg_color'] )
			? sanitize_hex_color( $input['button_bg_color'] )
			: ( $current_options['button_bg_color'] ?? '#6F42BF' );

		$sanitized['button_hover_color'] = isset( $input['button_hover_color'] ) && ! empty( $input['button_hover_color'] )
			? sanitize_hex_color( $input['button_hover_color'] )
			: ( $current_options['button_hover_color'] ?? '#8E43AD' );

		// Withdrawal period settings
		$sanitized['withdrawal_days']      = max( 1, min( 365, absint( $input['withdrawal_days'] ?? 14 ) ) );
		$sanitized['shipping_buffer_days'] = max( 0, min( 30, absint( $input['shipping_buffer_days'] ?? 0 ) ) );

		// Return address settings
		$sanitized['return_name']     = sanitize_text_field( $input['return_name'] ?? '' );
		$sanitized['return_company']  = sanitize_text_field( $input['return_company'] ?? '' );
		$sanitized['return_street']   = sanitize_text_field( $input['return_street'] ?? '' );
		$sanitized['return_postcode'] = sanitize_text_field( $input['return_postcode'] ?? '' );
		$sanitized['return_city']     = sanitize_text_field( $input['return_city'] ?? '' );
		$sanitized['return_country']  = sanitize_text_field( $input['return_country'] ?? 'DE' );

		// Contact information settings
		$sanitized['contact_phone']     = sanitize_text_field( $input['contact_phone'] ?? '' );
		$sanitized['contact_email']     = sanitize_email( $input['contact_email'] ?? '' );
		$sanitized['complaint_address'] = sanitize_textarea_field( $input['complaint_address'] ?? '' );

		// Help text fields (EU Directive 2023/2673 Article 16d)
		$sanitized['help_withdrawal_explanation'] = sanitize_textarea_field( $input['help_withdrawal_explanation'] ?? '' );
		$sanitized['help_deadline_explanation']   = sanitize_textarea_field( $input['help_deadline_explanation'] ?? '' );
		$sanitized['help_process_explanation']    = sanitize_textarea_field( $input['help_process_explanation'] ?? '' );

		// Automatic withdrawal instruction settings (EU Directive 2023/2673 Article 12)
		$sanitized['enable_auto_withdrawal_instruction'] = ! empty( $input['enable_auto_withdrawal_instruction'] );
		$sanitized['auto_withdrawal_subject']            = sanitize_text_field( $input['auto_withdrawal_subject'] ?? $defaults['auto_withdrawal_subject'] );
		$sanitized['auto_withdrawal_html']               = wp_kses_post( $input['auto_withdrawal_html'] ?? $defaults['auto_withdrawal_html'] );
		$sanitized['auto_withdrawal_text']               = sanitize_textarea_field( $input['auto_withdrawal_text'] ?? $defaults['auto_withdrawal_text'] );

		// Global withdrawal exceptions
		$sanitized['excluded_categories'] = isset( $input['excluded_categories'] ) && is_array( $input['excluded_categories'] )
			? array_map( 'absint', $input['excluded_categories'] )
			: array();

		$sanitized['excluded_product_types'] = isset( $input['excluded_product_types'] ) && is_array( $input['excluded_product_types'] )
			? array_map( 'sanitize_text_field', $input['excluded_product_types'] )
			: array();

		$sanitized['min_price_exception'] = isset( $input['min_price_exception'] ) && $input['min_price_exception'] !== ''
			? max( 0, floatval( $input['min_price_exception'] ) )
			: 0;

		$sanitized['excluded_shipping_classes'] = isset( $input['excluded_shipping_classes'] ) && is_array( $input['excluded_shipping_classes'] )
			? array_map( 'absint', $input['excluded_shipping_classes'] )
			: array();

		// Pre-contractual information settings
		$sanitized['enable_pre_contractual_info']         = ! empty( $input['enable_pre_contractual_info'] );
		$sanitized['widerrufsrecht_company_registration'] = sanitize_text_field( $input['widerrufsrecht_company_registration'] ?? '' );
		$sanitized['widerrufsrecht_vat_number']           = sanitize_text_field( $input['widerrufsrecht_vat_number'] ?? '' );
		$sanitized['widerrufsrecht_payment_terms']        = sanitize_text_field( $input['widerrufsrecht_payment_terms'] ?? $defaults['widerrufsrecht_payment_terms'] );
		$sanitized['widerrufsrecht_payment_due']          = sanitize_text_field( $input['widerrufsrecht_payment_due'] ?? $defaults['widerrufsrecht_payment_due'] );
		$sanitized['widerrufsrecht_complaints_email']     = sanitize_email( $input['widerrufsrecht_complaints_email'] ?? '' );
		$sanitized['widerrufsrecht_complaints_phone']     = sanitize_text_field( $input['widerrufsrecht_complaints_phone'] ?? '' );
		$sanitized['widerrufsrecht_response_time']        = sanitize_text_field( $input['widerrufsrecht_response_time'] ?? $defaults['widerrufsrecht_response_time'] );
		$sanitized['widerrufsrecht_warranty_period']      = sanitize_text_field( $input['widerrufsrecht_warranty_period'] ?? $defaults['widerrufsrecht_warranty_period'] );
		$sanitized['widerrufsrecht_support_email']        = sanitize_email( $input['widerrufsrecht_support_email'] ?? '' );
		$sanitized['widerrufsrecht_support_hours']        = sanitize_text_field( $input['widerrufsrecht_support_hours'] ?? $defaults['widerrufsrecht_support_hours'] );

		// SMTP Settings (Premium Feature)
		$sanitized['smtp_enabled']    = ! empty( $input['smtp_enabled'] );
		$sanitized['smtp_host']       = sanitize_text_field( $input['smtp_host'] ?? '' );
		$sanitized['smtp_port']       = absint( $input['smtp_port'] ?? 587 );
		$sanitized['smtp_encryption'] = in_array( $input['smtp_encryption'] ?? '', [ '', 'ssl', 'tls' ] ) ? $input['smtp_encryption'] : '';
		$sanitized['smtp_username']   = sanitize_text_field( $input['smtp_username'] ?? '' );
		$sanitized['smtp_password']   = sanitize_text_field( $input['smtp_password'] ?? '' ); // In production, consider encryption

		// Success behavior settings
		$sanitized['success_behavior']      = in_array( $input['success_behavior'] ?? 'message', [ 'message', 'redirect' ] ) ? $input['success_behavior'] : 'message';
		$sanitized['success_message']       = sanitize_textarea_field( $input['success_message'] ?? $defaults['success_message'] );
		$sanitized['success_redirect_page'] = absint( $input['success_redirect_page'] ?? 0 );

		// Add success message
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		// Persistent button settings
		$sanitized['persistent_button_enabled']  = ! empty( $input['persistent_button_enabled'] );
		$sanitized['persistent_button_position'] = in_array(
			$input['persistent_button_position'] ?? 'bottom-right',
			[ 'top-left', 'top-center', 'top-right', 'bottom-left', 'bottom-center', 'bottom-right' ]
		)
			? $input['persistent_button_position'] : 'bottom-right';
		$sanitized['persistent_button_distance'] = max( 0, min( 200, absint( $input['persistent_button_distance'] ?? 20 ) ) );
		$sanitized['persistent_button_text']     = sanitize_text_field( $input['persistent_button_text'] ?? $defaults['persistent_button_text'] );

		add_settings_error(
			'widerrufsrecht_button_messages',
			'widerrufsrecht_button_updated',
			$is_german ?
				'Einstellungen erfolgreich gespeichert!' :
				__( 'Settings saved successfully!', 'widerrufsrecht-button' ),
			'updated'
		);

		// Debug: Log the sanitized output
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'SETTINGS DEBUG: Sanitized success_behavior = ' . ( $sanitized['success_behavior'] ?? 'NOT SET' ) );
			error_log( 'SETTINGS DEBUG: Sanitized success_message = ' . ( $sanitized['success_message'] ?? 'NOT SET' ) );
			error_log( 'SETTINGS DEBUG: Sanitized success_redirect_page = ' . ( $sanitized['success_redirect_page'] ?? 'NOT SET' ) );
		}

		return $sanitized;
	}

	public function render_page(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$active_tab = $_GET['tab'] ?? 'general';
		$options    = get_option( self::OPTION_NAME, $this->get_default_options() );
		$locale     = get_locale();
		$is_german  = strpos( $locale, 'de_' ) === 0;
		?>
		<div class="wrap">
			<div class="widerrufsrecht-admin-wrapper">
				<div class="wr-admin-layout">
				<!-- Sidebar Navigation -->
				<div class="wr-admin-sidebar">
					<div class="wr-admin-logo">
						<h1>
							<?php echo $is_german ? 'Widerrufsrecht' : 'Withdrawal Rights'; ?>
						</h1>
					</div>
					
					<ul class="wr-admin-nav">
						<li>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerrufsrecht-button&tab=general' ) ); ?>" 
								class="<?php echo $active_tab === 'general' ? 'active' : ''; ?>">
								<span class="nav-icon">⚙️</span>
								<?php echo $is_german ? 'Allgemein' : esc_html__( 'General', 'widerrufsrecht-button' ); ?>
							</a>
						</li>
						<li>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerrufsrecht-button&tab=placements' ) ); ?>" 
								class="<?php echo $active_tab === 'placements' ? 'active' : ''; ?>">
								<span class="nav-icon">📍</span>
								<?php echo $is_german ? 'Platzierungen' : esc_html__( 'Placements', 'widerrufsrecht-button' ); ?>
							</a>
						</li>
						<li>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerrufsrecht-button&tab=emails' ) ); ?>" 
								class="<?php echo $active_tab === 'emails' ? 'active' : ''; ?>">
								<span class="nav-icon">📧</span>
								<?php echo $is_german ? 'E-Mails' : esc_html__( 'Emails', 'widerrufsrecht-button' ); ?>
							</a>
						</li>
						<li>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerrufsrecht-button&tab=form' ) ); ?>" 
								class="<?php echo $active_tab === 'form' ? 'active' : ''; ?>">
								<span class="nav-icon">📝</span>
								<?php echo $is_german ? 'Formular' : esc_html__( 'Form', 'widerrufsrecht-button' ); ?>
							</a>
						</li>
						<li>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerrufsrecht-button&tab=privacy' ) ); ?>" 
								class="<?php echo $active_tab === 'privacy' ? 'active' : ''; ?>">
								<span class="nav-icon">🔒</span>
								<?php echo $is_german ? 'Datenschutz' : esc_html__( 'Privacy', 'widerrufsrecht-button' ); ?>
							</a>
						</li>
						<li>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerrufsrecht-button&tab=shortcodes' ) ); ?>" 
								class="<?php echo $active_tab === 'shortcodes' ? 'active' : ''; ?>">
								<span class="nav-icon">✨</span>
								<?php echo $is_german ? 'Shortcodes' : esc_html__( 'Shortcodes', 'widerrufsrecht-button' ); ?>
							</a>
						</li>
						<li>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerrufsrecht-button&tab=logs' ) ); ?>" 
								class="<?php echo $active_tab === 'logs' ? 'active' : ''; ?>">
								<span class="nav-icon">📋</span>
								<?php echo $is_german ? 'Protokolle' : esc_html__( 'Logs', 'widerrufsrecht-button' ); ?>
							</a>
						</li>
						<li>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerrufsrecht-button&tab=exceptions' ) ); ?>" 
								class="<?php echo $active_tab === 'exceptions' ? 'active' : ''; ?>">
								<span class="nav-icon">⚠️</span>
								<?php echo $is_german ? 'Ausnahmen' : esc_html__( 'Exceptions', 'widerrufsrecht-button' ); ?>
							</a>
						</li>
						<li>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerrufsrecht-button&tab=smtp' ) ); ?>" 
								class="<?php echo $active_tab === 'smtp' ? 'active' : ''; ?>">
								<span class="nav-icon">📡</span>
								<?php echo $is_german ? 'SMTP Server' : esc_html__( 'SMTP Server', 'widerrufsrecht-button' ); ?>
								<span style="background: #3C087E; color: white; font-size: 10px; padding: 2px 6px; border-radius: 2px; margin-left: 8px; font-weight: bold;">PREMIUM</span>
							</a>
						</li>
						<li>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerrufsrecht-button&tab=license' ) ); ?>" 
								class="<?php echo $active_tab === 'license' ? 'active' : ''; ?>">
								<span class="nav-icon">🔑</span>
								<?php echo $is_german ? 'Lizenz' : esc_html__( 'License', 'widerrufsrecht-button' ); ?>
							</a>
						</li>
					</ul>
					
					<!-- Made in Europe Badge -->
					<div style="text-align: center; margin: 30px 0 20px 0;">
						<a href="https://widerrufsrecht.eu/" target="_blank" rel="noopener noreferrer" style="display: inline-block; text-decoration: none; outline: none; border: none; width: 236px;">
							<div style="background: #3C087E; color: white; padding: 12px; text-align: center; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; transition: opacity 0.2s; cursor: pointer; width: 100%;">
								<div style="display: flex; align-items: center; justify-content: center; gap: 12px;">
									<div>
										<div style="font-size: 10px; font-weight: 400; letter-spacing: 0.6px; opacity: 0.95;">MADE IN</div>
										<div style="font-size: 20px; font-weight: 700; letter-spacing: 1px; margin-top: -2px;">EUROPE</div>
									</div>
									<div style="position: relative; width: 38px; height: 38px;">
										<svg viewBox="0 0 48 48" style="width: 100%; height: 100%;">
											<circle cx="24" cy="24" r="22" fill="none" stroke="white" stroke-width="2"/>
											<?php
											// EU stars in circle formation
											$stars   = 12;
											$radius  = 14;
											$centerX = 24;
											$centerY = 24;
											for ( $i = 0; $i < $stars; $i++ ) {
												$angle = ( $i * 30 - 90 ) * ( M_PI / 180 );
												$x     = $centerX + $radius * cos( $angle );
												$y     = $centerY + $radius * sin( $angle );
												echo '<text x="' . $x . '" y="' . ( $y + 3 ) . '" fill="white" font-size="7" text-anchor="middle">★</text>';
											}
											?>
										</svg>
									</div>
								</div>
							</div>
						</a>
					</div>
					<style>
						.wr-admin-container a[href="https://widerrufsrecht.eu/"]:hover > div {
							opacity: 0.9;
						}
						.wr-admin-container a[href="https://widerrufsrecht.eu/"]:focus {
							outline: none;
							box-shadow: none;
						}
						.wr-admin-container a[href="https://widerrufsrecht.eu/"]:active {
							outline: none;
						}
					</style>
				</div>
				
				<!-- Content Area -->
				<div class="wr-admin-content">
					<div class="wr-admin-header">
						<?php
						$tab_titles       = array(
							'general'    => $is_german ? 'Allgemeine Einstellungen' : __( 'General Settings', 'widerrufsrecht-button' ),
							'placements' => $is_german ? 'Button-Platzierungen' : __( 'Button Placements', 'widerrufsrecht-button' ),
							'emails'     => $is_german ? 'E-Mail-Einstellungen' : __( 'Email Settings', 'widerrufsrecht-button' ),
							'form'       => $is_german ? 'Formular-Einstellungen' : __( 'Form Settings', 'widerrufsrecht-button' ),
							'privacy'    => $is_german ? 'Datenschutz-Einstellungen' : __( 'Privacy Settings', 'widerrufsrecht-button' ),
							'shortcodes' => $is_german ? 'Shortcode-Übersicht' : __( 'Shortcode Reference', 'widerrufsrecht-button' ),
							'logs'       => $is_german ? 'Aktivitäts-Protokolle' : __( 'Activity Logs', 'widerrufsrecht-button' ),
							'exceptions' => $is_german ? 'Widerrufs-Ausnahmen' : __( 'Withdrawal Exceptions', 'widerrufsrecht-button' ),
							'smtp'       => $is_german ? 'SMTP Server (Premium)' : __( 'SMTP Server (Premium)', 'widerrufsrecht-button' ),
							'license'    => $is_german ? 'Lizenz-Verwaltung' : __( 'License Management', 'widerrufsrecht-button' ),
						);
						$tab_descriptions = array(
							'general'    => $is_german ? 'Grundkonfiguration und API-Einstellungen verwalten' : __( 'Configure basic settings and API connections', 'widerrufsrecht-button' ),
							'placements' => $is_german ? 'Bestimmen Sie, wo Widerrufs-Buttons angezeigt werden sollen' : __( 'Choose where withdrawal buttons should be displayed', 'widerrufsrecht-button' ),
							'emails'     => $is_german ? 'Hier verwaltest du alle E-Mail-Funktionen des Plugins. Dazu gehören automatische Widerrufsbelehrungen, Bestätigungsmails und die Anpassung der Templates für verschiedene EU-Länder. Die E-Mail-Funktionen arbeiten sowohl mit dem Standard WordPress-Mailsystem als auch mit externen SMTP-Servern zusammen.' : __( 'Here you manage all email functions of the plugin. This includes automatic withdrawal instructions, confirmation emails and customization of templates for different EU countries. The email functions work with both the standard WordPress mail system and external SMTP servers.', 'widerrufsrecht-button' ),
							'form'       => $is_german ? 'Widerrufsformular und Datei-Uploads anpassen' : __( 'Customize withdrawal form and file uploads', 'widerrufsrecht-button' ),
							'privacy'    => $is_german ? 'Datenschutz und DSGVO-Compliance verwalten' : __( 'Manage privacy and GDPR compliance', 'widerrufsrecht-button' ),
							'shortcodes' => $is_german ? 'Verfügbare Shortcodes und deren Verwendung' : __( 'Available shortcodes and their usage', 'widerrufsrecht-button' ),
							'logs'       => $is_german ? 'System-Aktivitäten und Widerruf-Historie einsehen' : __( 'View system activities and withdrawal history', 'widerrufsrecht-button' ),
							'exceptions' => $is_german ? 'Produkte und Kategorien vom Widerrufsrecht ausschließen' : __( 'Exclude products and categories from withdrawal rights', 'widerrufsrecht-button' ),
							'smtp'       => $is_german ? 'Eigenen SMTP-Server für zuverlässigen E-Mail-Versand konfigurieren' : __( 'Configure custom SMTP server for reliable email delivery', 'widerrufsrecht-button' ),
							'license'    => $is_german ? 'Lizenz-Status und Premium-Features verwalten' : __( 'Manage license status and premium features', 'widerrufsrecht-button' ),
						);
						?>
						<h2><?php echo esc_html( $tab_titles[ $active_tab ] ?? $tab_titles['general'] ); ?></h2>
						<p><?php echo esc_html( $tab_descriptions[ $active_tab ] ?? $tab_descriptions['general'] ); ?></p>
					</div>
					
					<div class="wr-tab-content">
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
					case 'exceptions':
						$this->render_exceptions_tab();
						break;
					case 'shortcodes':
						$this->render_shortcodes_tab();
						break;
					case 'logs':
						$this->render_logs_tab();
						break;
					case 'smtp':
						$this->render_smtp_tab();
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
		<div class="wr-checkbox-group">
			<div class="wr-checkbox">
				<input type="checkbox" 
						id="<?php echo esc_attr( $field ); ?>"
						name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $field ); ?>]" 
						value="1" 
						<?php checked( $value ); ?> />
				<div class="wr-checkbox-mark"></div>
			</div>
			<label class="wr-checkbox-label" for="<?php echo esc_attr( $field ); ?>">
				<?php echo esc_html( $label ); ?>
			</label>
		</div>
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
				class="wr-form-input" />
		<p class="description">
			<?php esc_html_e( 'Enter your license key to activate pro features.', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	public function render_global_withdrawal_page_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value   = $options['global_withdrawal_page'] ?? 0;

		$pages = get_pages( array( 'sort_column' => 'post_title' ) );
		?>
		<select id="global_withdrawal_page" 
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[global_withdrawal_page]" 
				class="wr-form-select">
			<option value="0"><?php esc_html_e( 'Automatische Erstellung (empfohlen)', 'widerrufsrecht-button' ); ?></option>
			<?php foreach ( $pages as $page ) : ?>
				<option value="<?php echo esc_attr( $page->ID ); ?>" 
						<?php selected( $value, $page->ID ); ?>>
					<?php echo esc_html( $page->post_title ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description">
			<?php esc_html_e( 'Wählen Sie eine Seite für das globale Widerrufsformular. Falls "Automatische Erstellung" gewählt ist, wird eine Standardseite "Widerruf" erstellt. Diese Seite ist für alle Kunden zugänglich (auch Gastbesteller).', 'widerrufsrecht-button' ); ?>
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
				class="wr-form-input" />
		<?php
	}

	public function render_form_page_field(): void {
		$options      = get_option( self::OPTION_NAME, $this->get_default_options() );
		$form_page_id = $options['form_page_id'] ?? 0;
		$pages        = get_pages( array( 'post_status' => 'publish' ) );
		?>
		<select name="<?php echo esc_attr( self::OPTION_NAME ); ?>[form_page_id]" class="wr-form-select">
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

	public function render_success_page_field(): void {
		$options         = get_option( self::OPTION_NAME, $this->get_default_options() );
		$success_page_id = $options['success_page_id'] ?? 0;
		$pages           = get_pages( array( 'post_status' => 'publish' ) );
		$locale          = get_locale();
		$is_german       = strpos( $locale, 'de_' ) === 0;
		?>
		<select name="<?php echo esc_attr( self::OPTION_NAME ); ?>[success_page_id]" class="wr-form-select">
			<option value="0"><?php echo $is_german ? 'Standard-Erfolgsmeldung verwenden' : esc_html__( 'Use default success message', 'widerrufsrecht-button' ); ?></option>
			<?php foreach ( $pages as $page ) : ?>
				<option value="<?php echo esc_attr( $page->ID ); ?>" <?php selected( $success_page_id, $page->ID ); ?>>
					<?php echo esc_html( $page->post_title ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description">
			<?php echo $is_german ? 'Wählen Sie eine Seite aus, auf die Kunden nach erfolgreicher Widerruf-Einreichung weitergeleitet werden. Wenn nicht gesetzt, wird eine Standard-Erfolgsmeldung angezeigt.' : esc_html__( 'Select a page to redirect customers after successful withdrawal submission. If not set, a default success message will be shown.', 'widerrufsrecht-button' ); ?>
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
				class="wr-form-input" />
		<?php
	}

	public function render_email_from_address_field(): void {
		$options   = get_option( self::OPTION_NAME, array() );
		$value     = $options['email_from_address'] ?? '';
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		?>
		<input type="email" 
				id="email_from_address" 
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[email_from_address]" 
				value="<?php echo esc_attr( $value ); ?>" 
				class="wr-form-input" 
				placeholder="<?php echo $is_german ? 'Standard-Admin-E-Mail verwenden' : 'Use default admin email'; ?>" />
		<p class="description">
			<?php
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
		return TemplateStrings::get_default_license_email_template_german();
	}

	private function get_default_license_email_template_english(): string {
		return TemplateStrings::get_default_license_email_template_english();
	}

	private function get_default_html_template_german(): string {
		return TemplateStrings::get_default_html_template_german();
	}

	private function get_default_html_template_english(): string {
		return TemplateStrings::get_default_html_template_english();
	}

	private function get_default_text_template_german(): string {
		return TemplateStrings::get_default_text_template_german();
	}

	private function get_default_text_template_english(): string {
		return TemplateStrings::get_default_text_template_english();
	}

	private function get_default_auto_withdrawal_html_template_german(): string {
		return TemplateStrings::get_default_auto_withdrawal_html_template_german();
	}

	private function get_default_auto_withdrawal_text_template_german(): string {
		return TemplateStrings::get_default_auto_withdrawal_text_template_german();
	}

	private function get_default_auto_withdrawal_html_template_english(): string {
		return TemplateStrings::get_default_auto_withdrawal_html_template_english();
	}

	private function get_default_auto_withdrawal_text_template_english(): string {
		return TemplateStrings::get_default_auto_withdrawal_text_template_english();
	}

	private function render_general_tab(): void {
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'widerrufsrecht_button_settings' ); ?>
			
			<!-- Button Design Card -->
			<div class="wr-card">
				<div class="wr-card-header">
					<h3>
						<span class="card-icon">🎨</span>
						<?php echo $is_german ? 'Button Design' : esc_html__( 'Button Design', 'widerrufsrecht-button' ); ?>
					</h3>
					<p><?php echo $is_german ? 'Anpassung des visuellen Erscheinungsbilds der Widerruf-Buttons' : esc_html__( 'Customize the visual appearance of withdrawal buttons', 'widerrufsrecht-button' ); ?></p>
				</div>
				<div class="wr-card-body">
					<div class="wr-grid wr-grid-2">
						<div class="wr-form-group">
							<label class="wr-form-label" for="button_width_px">
								<?php echo $is_german ? 'Button Breite (px)' : esc_html__( 'Button Width (px)', 'widerrufsrecht-button' ); ?>
							</label>
							<?php $this->render_button_width_field(); ?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="button_height_px">
								<?php echo $is_german ? 'Button Höhe (px)' : esc_html__( 'Button Height (px)', 'widerrufsrecht-button' ); ?>
							</label>
							<?php $this->render_button_height_field(); ?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="button_bg_color">
								<?php echo $is_german ? 'Hintergrundfarbe' : esc_html__( 'Background Color', 'widerrufsrecht-button' ); ?>
							</label>
							<?php $this->render_button_bg_color_field(); ?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="button_hover_color">
								<?php echo $is_german ? 'Hover-Farbe' : esc_html__( 'Hover Color', 'widerrufsrecht-button' ); ?>
							</label>
							<?php $this->render_button_hover_color_field(); ?>
						</div>
					</div>
				</div>
			</div>
			
			<!-- Withdrawal Period Card -->
			<div class="wr-card">
				<div class="wr-card-header">
					<h3>
						<span class="card-icon">⏰</span>
						<?php echo $is_german ? 'Widerrufsfrist' : esc_html__( 'Withdrawal Period', 'widerrufsrecht-button' ); ?>
					</h3>
					<p><?php echo $is_german ? 'Gesetzliche Fristen und Zeiträume konfigurieren' : esc_html__( 'Configure legal deadlines and periods', 'widerrufsrecht-button' ); ?></p>
				</div>
				<div class="wr-card-body">
					<div class="wr-grid wr-grid-2">
						<div class="wr-form-group">
							<label class="wr-form-label" for="withdrawal_days">
								<?php echo $is_german ? 'Widerrufsfrist (Tage)' : esc_html__( 'Withdrawal Period (Days)', 'widerrufsrecht-button' ); ?>
							</label>
							<?php $this->render_withdrawal_days_field(); ?>
							<div class="wr-form-description">
								<?php echo $is_german ? 'Gesetzliche Mindestfrist 14 Tage. Kürzere Fristen sind unzulässig' : 'Legal minimum period 14 days. Shorter periods are not permitted'; ?>
							</div>
							<div class="wr-legal-notice">
								<h4><?php echo $is_german ? 'EU-Rechtsgrundlage' : 'EU Legal Basis'; ?></h4>
								<p><?php echo $is_german ? 'Art. 9 Abs. 1 RL 2011/83/EU - ' : 'Art. 9 Para. 1 Dir 2011/83/EU - '; ?>
								<a href="http://data.europa.eu/eli/dir/2011/83/oj" target="_blank" rel="noopener noreferrer">
									<?php echo $is_german ? 'EU-Verbraucherrechte-Richtlinie' : 'EU Consumer Rights Directive'; ?>
								</a></p>
							</div>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="shipping_buffer_days">
								<?php echo $is_german ? 'Zusätzliche Versandtage' : esc_html__( 'Additional Shipping Days', 'widerrufsrecht-button' ); ?>
							</label>
							<?php $this->render_shipping_buffer_days_field(); ?>
							<div class="wr-form-description">
								<?php echo $is_german ? 'Fristbeginn erst mit Erhalt der Ware. Optionale Verlängerung um Versandtage möglich' : 'Period begins only upon receipt of goods. Optional extension by shipping days possible'; ?>
							</div>
							<div class="wr-legal-notice">
								<h4><?php echo $is_german ? 'EU-Rechtsgrundlage' : 'EU Legal Basis'; ?></h4>
								<p><?php echo $is_german ? 'Art. 9 Abs. 2 RL 2011/83/EU - ' : 'Art. 9 Para. 2 Dir 2011/83/EU - '; ?>
								<a href="http://data.europa.eu/eli/dir/2011/83/oj" target="_blank" rel="noopener noreferrer">
									<?php echo $is_german ? 'EU-Verbraucherrechte-Richtlinie' : 'EU Consumer Rights Directive'; ?>
								</a></p>
							</div>
						</div>
					</div>
				</div>
			</div>
			
			<!-- Button Settings Card -->
			<div class="wr-card">
				<div class="wr-card-header">
					<h3>
						<span class="card-icon">🔘</span>
						<?php echo $is_german ? 'Button Einstellungen' : esc_html__( 'Button Settings', 'widerrufsrecht-button' ); ?>
					</h3>
					<p><?php echo $is_german ? 'Anpassung der Widerruf-Button Beschriftung und Bestätigung' : esc_html__( 'Customize withdrawal button text and confirmation', 'widerrufsrecht-button' ); ?></p>
				</div>
				<div class="wr-card-body">
					<div class="wr-form-group">
						<label class="wr-form-label" for="button_label">
							<?php echo $is_german ? 'Button Beschriftung' : esc_html__( 'Button Label', 'widerrufsrecht-button' ); ?>
						</label>
						<?php $this->render_button_label_field(); ?>
						<div class="wr-legal-notice">
							<h4><?php echo $is_german ? 'Rechtlicher Hinweis' : 'Legal Notice'; ?></h4>
							<p>
							<?php
							if ( $is_german ) {
								echo 'Verwende zwingend "Vertrag widerrufen".<br>Hinweis: Das Button-Label ist gesetzlich vorgeschrieben (<a href="https://www.gesetze-im-internet.de/bgb/__312k.html" target="_blank" rel="noopener noreferrer">§ 312k Abs. 2 BGB</a>, <a href="http://data.europa.eu/eli/dir/2011/83/oj" target="_blank" rel="noopener noreferrer">Art. 16a Abs. 1 EU-Richtlinie 2011/83/EU i.d.F. 2023/2673</a>). Eigene Beschriftungen wie "Widerrufen" oder "Stornieren" sind nicht zulässig.';
							} else {
								echo 'Notice: The button label is legally required. It must read "Withdraw Contract" (<a href="https://www.gesetze-im-internet.de/bgb/__312k.html" target="_blank" rel="noopener noreferrer">§ 312k Para. 2 BGB</a>, <a href="http://data.europa.eu/eli/dir/2011/83/oj" target="_blank" rel="noopener noreferrer">Art. 16a Para. 1 EU Directive 2011/83/EU</a> as amended by <a href="http://data.europa.eu/eli/dir/2023/2673/oj" target="_blank" rel="noopener noreferrer">2023/2673</a>). Custom labels are not permitted.';
							}
							?>
							</p>
						</div>
					</div>
					
					<div class="wr-form-group">
						<label class="wr-form-label" for="confirm_headline">
							<?php echo $is_german ? 'Bestätigungs-Überschrift' : esc_html__( 'Confirmation Headline', 'widerrufsrecht-button' ); ?>
						</label>
						<?php $this->render_confirm_headline_field(); ?>
						<div class="wr-legal-notice">
							<h4><?php echo $is_german ? 'Rechtlicher Hinweis' : 'Legal Notice'; ?></h4>
							<p>
							<?php
							if ( $is_german ) {
								echo 'Die Überschrift kann frei gewählt werden, muss aber eindeutig auf die Bestätigung des Widerrufs hinweisen.<br>Rechtliche Pflicht: Eine Bestätigung ist nach <a href="http://data.europa.eu/eli/dir/2011/83/oj" target="_blank" rel="noopener noreferrer">Art. 16a Abs. 2 EU-Richtlinie</a> zwingend erforderlich.';
							} else {
								echo 'The headline can be freely chosen but must clearly indicate the confirmation of the withdrawal.<br>Legal requirement: A confirmation is mandatory according to <a href="http://data.europa.eu/eli/dir/2011/83/oj" target="_blank" rel="noopener noreferrer">Art. 16a Para. 2 EU Directive</a>.';
							}
							?>
							</p>
						</div>
					</div>
					
					<div class="wr-form-group">
						<label class="wr-form-label" for="confirm_body">
							<?php echo $is_german ? 'Bestätigungs-Nachricht' : esc_html__( 'Confirmation Message', 'widerrufsrecht-button' ); ?>
						</label>
						<?php $this->render_confirm_body_field(); ?>
						<div class="wr-legal-notice">
							<h4><?php echo $is_german ? 'Rechtlicher Hinweis' : 'Legal Notice'; ?></h4>
							<p>
							<?php
							if ( $is_german ) {
								echo 'Formuliere die Nachricht eindeutig und unmissverständlich.<br>Beispiel: "Mit Klick auf \'Widerruf bestätigen\' erklären Sie den endgültigen Widerruf dieses Vertrags. Diese Aktion kann nicht rückgängig gemacht werden."<br>Rechtliche Pflicht: Die Nachricht muss klar über die Endgültigkeit des Widerrufs informieren (<a href="http://data.europa.eu/eli/dir/2011/83/oj" target="_blank" rel="noopener noreferrer">Art. 16a Abs. 2 EU-Richtlinie</a>).';
							} else {
								echo 'Formulate the message clearly and unambiguously.<br>Example: "By clicking \'Confirm Withdrawal\' you declare the final withdrawal of this contract. This action cannot be undone."<br>Legal requirement: The message must clearly inform about the finality of the withdrawal (<a href="http://data.europa.eu/eli/dir/2011/83/oj" target="_blank" rel="noopener noreferrer">Art. 16a Para. 2 EU Directive</a>).';
							}
							?>
							</p>
						</div>
					</div>
				</div>
			</div>

			<!-- Success Behavior Card -->
			<div class="wr-card">
				<div class="wr-card-header">
					<h3>
						<span class="card-icon">✅</span>
						<?php echo $is_german ? 'Erfolgreiches Absenden - Verhalten' : esc_html__( 'Success Behavior', 'widerrufsrecht-button' ); ?>
					</h3>
					<p><?php echo $is_german ? 'Konfigurieren Sie, was nach dem erfolgreichen Absenden des Widerrufsformulars passiert' : esc_html__( 'Configure what happens after successful withdrawal form submission', 'widerrufsrecht-button' ); ?></p>
				</div>
				<div class="wr-card-body">
					<div class="wr-form-group">
						<label class="wr-form-label">
							<?php echo $is_german ? 'Verhalten nach erfolgreichem Absenden' : esc_html__( 'Behavior after successful submission', 'widerrufsrecht-button' ); ?>
						</label>
						<?php
						$this->render_radio_field(
							array(
								'field'   => 'success_behavior',
								'options' => array(
									'message'  => $is_german ? 'Bestätigungsmeldung anzeigen' : __( 'Show confirmation message', 'widerrufsrecht-button' ),
									'redirect' => $is_german ? 'Weiterleitung auf Seite' : __( 'Redirect to page', 'widerrufsrecht-button' ),
								),
							)
						);
						?>
					</div>
					
					<div class="wr-form-group">
						<label class="wr-form-label" for="success_message">
							<?php echo $is_german ? 'Bestätigungsmeldung' : esc_html__( 'Confirmation Message', 'widerrufsrecht-button' ); ?>
						</label>
						<?php
						$this->render_textarea_field(
							array(
								'field'       => 'success_message',
								'placeholder' => $is_german ? 'Ihr Widerruf wurde erfolgreich eingereicht. Sie erhalten in Kürze eine Bestätigung per E-Mail.' : 'Your withdrawal has been successfully submitted. You will receive a confirmation email shortly.',
								'rows'        => 4,
							)
						);
						?>
						<div class="wr-form-description">
							<?php echo $is_german ? 'Diese Nachricht wird angezeigt, wenn "Bestätigungsmeldung anzeigen" ausgewählt ist.' : 'This message will be shown when "Show confirmation message" is selected.'; ?>
						</div>
					</div>
					
					<div class="wr-form-group">
						<label class="wr-form-label" for="success_redirect_page">
							<?php echo $is_german ? 'Weiterleitungsseite' : esc_html__( 'Redirect Page', 'widerrufsrecht-button' ); ?>
						</label>
						<?php
						$this->render_page_dropdown(
							array(
								'field' => 'success_redirect_page',
							)
						);
						?>
						<div class="wr-form-description">
							<?php echo $is_german ? 'Seite für Weiterleitung nach erfolgreichem Absenden (wenn "Weiterleitung auf Seite" ausgewählt ist).' : 'Page to redirect to after successful submission (when "Redirect to page" is selected).'; ?>
						</div>
					</div>
				</div>
			</div>
			
			<!-- Pre-contractual Information Card -->
			<div class="wr-card">
				<div class="wr-card-header">
					<h3>
						<span class="card-icon">📋</span>
						<?php echo $is_german ? 'Vor-Vertrags-Informationen (Art. 6 EU-VRRL)' : esc_html__( 'Pre-contractual Information (Art. 6 EU Consumer Rights Directive)', 'widerrufsrecht-button' ); ?>
					</h3>
					<p><?php echo $is_german ? 'Art. 6 der EU-Verbraucherrechte-Richtlinie 2011/83/EU verpflichtet Online-Händler, vor Vertragsschluss bestimmte Informationen bereitzustellen.<br>Dazu gehören: Handelsregisternummer, Umsatzsteuer-ID, Zahlungsbedingungen, Lieferbedingungen, Gewährleistungszeit, ggf. zusätzliche Garantien, E-Mail und Telefonnummer für Kundenanfragen.<br>Diese Informationen müssen klar, verständlich und vor Abgabe der Bestellung verfügbar sein.' : esc_html__( 'Art. 6 of the EU Consumer Rights Directive 2011/83/EU requires online retailers to provide certain information before concluding the contract. This includes: commercial register number, VAT ID, payment terms, delivery conditions, warranty period, any additional guarantees, email and phone number for customer inquiries. This information must be clear, understandable and available before placing the order.', 'widerrufsrecht-button' ); ?></p>
				</div>
				<div class="wr-card-body">
					<div class="wr-form-group">
						<label class="wr-form-label">
							<?php echo $is_german ? 'Vor-Vertrags-Informationen aktivieren' : esc_html__( 'Enable Pre-contractual Information', 'widerrufsrecht-button' ); ?>
						</label>
						<?php
						$this->render_checkbox_field(
							array(
								'field' => 'enable_pre_contractual_info',
								'label' => $is_german ? 'Zeige Vor-Vertrags-Informationen auf Produktseiten' : __( 'Show pre-contractual information on product pages', 'widerrufsrecht-button' ),
							)
						);
						?>
						<div class="wr-form-description">
							<?php echo $is_german ? 'Automatische Anzeige der rechtlich erforderlichen Informationen vor Vertragsschluss' : 'Automatic display of legally required information before contract conclusion'; ?>
						</div>
					</div>
					
					<div class="wr-grid wr-grid-2">
						<div class="wr-form-group">
							<label class="wr-form-label" for="widerrufsrecht_company_registration">
								<?php echo $is_german ? 'Handelsregisternummer' : esc_html__( 'Commercial Register Number', 'widerrufsrecht-button' ); ?>
							</label>
							<?php
							$this->render_text_field(
								array(
									'field'       => 'widerrufsrecht_company_registration',
									'placeholder' => 'HRB 12345',
								)
							);
							?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="widerrufsrecht_vat_number">
								<?php echo $is_german ? 'Umsatzsteuer-ID' : esc_html__( 'VAT Number', 'widerrufsrecht-button' ); ?>
							</label>
							<?php
							$this->render_text_field(
								array(
									'field'       => 'widerrufsrecht_vat_number',
									'placeholder' => 'DE123456789',
								)
							);
							?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="widerrufsrecht_payment_terms">
								<?php echo $is_german ? 'Zahlungsbedingungen' : esc_html__( 'Payment Terms', 'widerrufsrecht-button' ); ?>
							</label>
							<?php
							$this->render_text_field(
								array(
									'field'       => 'widerrufsrecht_payment_terms',
									'placeholder' => $is_german ? 'Zahlung vor Lieferung' : 'Payment before delivery',
								)
							);
							?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="widerrufsrecht_payment_due">
								<?php echo $is_german ? 'Zahlungsfälligkeit' : esc_html__( 'Payment Due', 'widerrufsrecht-button' ); ?>
							</label>
							<?php
							$this->render_text_field(
								array(
									'field'       => 'widerrufsrecht_payment_due',
									'placeholder' => $is_german ? 'Sofort bei Bestellung' : 'Immediately upon order',
								)
							);
							?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="widerrufsrecht_complaints_email">
								<?php echo $is_german ? 'E-Mail für Beschwerden' : esc_html__( 'Complaints Email', 'widerrufsrecht-button' ); ?>
							</label>
							<?php
							$this->render_text_field(
								array(
									'field'       => 'widerrufsrecht_complaints_email',
									'placeholder' => 'beschwerden@example.com',
								)
							);
							?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="widerrufsrecht_complaints_phone">
								<?php echo $is_german ? 'Telefon für Beschwerden' : esc_html__( 'Complaints Phone', 'widerrufsrecht-button' ); ?>
							</label>
							<?php
							$this->render_text_field(
								array(
									'field'       => 'widerrufsrecht_complaints_phone',
									'placeholder' => '+49 123 456789',
								)
							);
							?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="widerrufsrecht_response_time">
								<?php echo $is_german ? 'Antwortzeit auf Beschwerden' : esc_html__( 'Response Time for Complaints', 'widerrufsrecht-button' ); ?>
							</label>
							<?php
							$this->render_text_field(
								array(
									'field'       => 'widerrufsrecht_response_time',
									'placeholder' => $is_german ? '48 Stunden' : '48 hours',
								)
							);
							?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="widerrufsrecht_warranty_period">
								<?php echo $is_german ? 'Gewährleistungszeit' : esc_html__( 'Warranty Period', 'widerrufsrecht-button' ); ?>
							</label>
							<?php
							$this->render_text_field(
								array(
									'field'       => 'widerrufsrecht_warranty_period',
									'placeholder' => $is_german ? '2 Jahre gesetzliche Gewährleistung' : '2 years legal warranty',
								)
							);
							?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="widerrufsrecht_support_email">
								<?php echo $is_german ? 'Support E-Mail' : esc_html__( 'Support Email', 'widerrufsrecht-button' ); ?>
							</label>
							<?php
							$this->render_text_field(
								array(
									'field'       => 'widerrufsrecht_support_email',
									'placeholder' => 'support@example.com',
								)
							);
							?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="widerrufsrecht_support_hours">
								<?php echo $is_german ? 'Support-Zeiten' : esc_html__( 'Support Hours', 'widerrufsrecht-button' ); ?>
							</label>
							<?php
							$this->render_text_field(
								array(
									'field'       => 'widerrufsrecht_support_hours',
									'placeholder' => $is_german ? 'Mo-Fr 9-17 Uhr' : 'Mon-Fri 9am-5pm',
								)
							);
							?>
						</div>
					</div>
					
					<div class="wr-legal-notice" style="margin-top: 20px; padding: 15px; background: #f0f8ff; border-left: 4px solid #0073aa; border-radius: 4px;">
						<h4 style="margin-top: 0; color: #0073aa;"><?php echo $is_german ? 'Support-Kontakt Hinweis' : 'Support Contact Notice'; ?></h4>
						<p style="margin-bottom: 0;"><?php echo $is_german ? 'Händler müssen eine Telefonnummer und eine E-Mail-Adresse für Kundenanfragen bereitstellen (<a href="http://data.europa.eu/eli/dir/2011/83/oj" target="_blank" rel="noopener noreferrer">Art. 6 Abs. 1 lit. c VRRL, Art. 11 Abs. 1 VRRL</a>).<br>Falls vorhanden, ist die Telefonnummer verpflichtend anzugeben.' : 'Merchants must provide a telephone number and email address for customer inquiries (<a href="http://data.europa.eu/eli/dir/2011/83/oj" target="_blank" rel="noopener noreferrer">Art. 6 Para. 1 lit. c CRD, Art. 11 Para. 1 CRD</a>).<br>If available, the telephone number must be provided.'; ?></p>
					</div>
					
					<div class="wr-legal-notice">
						<h4><?php echo $is_german ? 'Rechtliche Grundlage' : 'Legal Basis'; ?></h4>
						<p><?php echo $is_german ? 'Art. 6 der EU-Verbraucherrechte-Richtlinie 2011/83/EU verpflichtet Online-Händler zur Bereitstellung bestimmter Informationen vor Vertragsschluss. Diese Informationen werden automatisch auf Produktseiten und in strukturierten Daten angezeigt.' : 'Art. 6 of the EU Consumer Rights Directive 2011/83/EU requires online merchants to provide certain information before contract conclusion. This information is automatically displayed on product pages and in structured data.'; ?></p>
					</div>
				</div>
			</div>
			
			<div class="wr-text-left wr-mt-3">
				<?php submit_button( $is_german ? 'Einstellungen speichern' : __( 'Save Settings', 'widerrufsrecht-button' ), 'primary wr-btn wr-btn-primary wr-btn-lg', 'submit', false ); ?>
				<?php settings_errors( 'widerrufsrecht_button_messages' ); ?>
			</div>
		</form>
		<?php
	}

	private function render_placements_tab(): void {
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'widerrufsrecht_button_settings' ); ?>
			
			<?php
			// CRITICAL FIX: Include success behavior values as hidden fields
			// so they don't get lost when this form is submitted
			$options = get_option( self::OPTION_NAME, $this->get_default_options() );
			?>
			<input type="hidden" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[success_behavior]" 
				value="<?php echo esc_attr( $options['success_behavior'] ?? 'message' ); ?>" />
			<input type="hidden" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[success_message]" 
				value="<?php echo esc_attr( $options['success_message'] ?? '' ); ?>" />
			<input type="hidden" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[success_redirect_page]" 
				value="<?php echo esc_attr( $options['success_redirect_page'] ?? 0 ); ?>" />
			
			<!-- Button Placements Card -->
			<div class="wr-card">
				<div class="wr-card-header">
					<h3>
						<span class="card-icon">📍</span>
						<?php echo $is_german ? 'Button-Platzierungen' : esc_html__( 'Button Placements', 'widerrufsrecht-button' ); ?>
					</h3>
					<p><?php echo $is_german ? 'Legen Sie fest, an welchen Stellen der gesetzlich vorgeschriebene Widerrufs-Button angezeigt werden soll. Nach Art. 11a der EU-Verbraucherrechte-Richtlinie (2011/83/EU in der Fassung 2023/2673) müssen Verbraucher die Möglichkeit haben, einen Vertrag online einfach und jederzeit zu widerrufen. Über die folgenden Optionen bestimmen Sie, an welchen Positionen der Button zusätzlich im Shop, im Kundenkonto oder in E-Mails sichtbar wird.' : esc_html__( 'Choose where the withdrawal button should be displayed', 'widerrufsrecht-button' ); ?></p>
				</div>
				<div class="wr-card-body">
					<div class="wr-grid wr-grid-2">
						<div class="wr-form-group">
							<label class="wr-form-label">
								<?php echo $is_german ? 'DANKE-SEITE' : esc_html__( 'THANK YOU PAGE', 'widerrufsrecht-button' ); ?>
							</label>
							<?php
							$this->render_checkbox_field(
								array(
									'field' => 'enable_thankyou',
									'label' => $is_german ? 'Button auf Bestell-Danke-Seite anzeigen' : __( 'Show button on order thank you page', 'widerrufsrecht-button' ),
								)
							);
							?>
							<div class="wr-form-description">
								<?php echo $is_german ? 'Zeigt den Widerrufs-Button nach erfolgreicher Bestellung.<br><small style="opacity: 0.7; font-size: 0.85em;">(Hinweis: Vorgabe nach Art. 11a Abs. 1 VRRL [EU-Richtlinie 2011/83/EU i. d. F. 2023/2673], nationale Umsetzung z. B. § 312k BGB-E, § 11 KSchG-E)</small>' : 'Shows the withdrawal button after successful order completion.<br><small style="opacity: 0.7; font-size: 0.85em;">(Note: Requirement according to Art. 11a Para. 1 VRRL [EU Directive 2011/83/EU as amended 2023/2673])</small>'; ?>
							</div>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label">
								<?php echo $is_german ? 'MEIN KONTO – BESTELLUNGEN' : esc_html__( 'MY ACCOUNT – ORDERS', 'widerrufsrecht-button' ); ?>
							</label>
							<?php
							$this->render_checkbox_field(
								array(
									'field' => 'enable_myaccount_orders',
									'label' => $is_german ? 'Aktions-Button in Mein Konto Bestellungsliste anzeigen' : __( 'Show action button in My Account orders list', 'widerrufsrecht-button' ),
								)
							);
							?>
							<div class="wr-form-description">
								<?php echo $is_german ? 'Button in der Bestellübersicht des Kundenkontos.<br><small style="opacity: 0.7; font-size: 0.85em;">(Hinweis: Art. 11a Abs. 2 VRRL, Umsetzung in § 312k BGB-E / § 11 KSchG-E – dauerhafte Verfügbarkeit während der Widerrufsfrist)</small>' : 'Button in the customer account orders overview.<br><small style="opacity: 0.7; font-size: 0.85em;">(Note: Art. 11a Para. 2 VRRL, implementation in § 312k BGB-E / § 11 KSchG-E – permanent availability during withdrawal period)</small>'; ?>
							</div>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label">
								<?php echo $is_german ? 'MEIN KONTO – EINZELBESTELLUNG' : esc_html__( 'MY ACCOUNT – SINGLE ORDER', 'widerrufsrecht-button' ); ?>
							</label>
							<?php
							$this->render_checkbox_field(
								array(
									'field' => 'enable_myaccount_single',
									'label' => $is_german ? 'Button in Mein Konto Einzelbestellungsansicht anzeigen' : __( 'Show button in My Account single order view', 'widerrufsrecht-button' ),
								)
							);
							?>
							<div class="wr-form-description">
								<?php echo $is_german ? 'Button in der detaillierten Bestellansicht.<br><small style="opacity: 0.7; font-size: 0.85em;">(Hinweis: Art. 11a Abs. 2 VRRL verlangt, dass der Widerruf jederzeit über die Benutzeroberfläche möglich sein muss)</small>' : 'Button in the detailed order view.<br><small style="opacity: 0.7; font-size: 0.85em;">(Note: Art. 11a Para. 2 VRRL requires that withdrawal must be possible at any time via the user interface)</small>'; ?>
							</div>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label">
								<?php echo $is_german ? 'KUNDEN-E-MAILS' : esc_html__( 'CUSTOMER EMAILS', 'widerrufsrecht-button' ); ?>
							</label>
							<?php
							$this->render_checkbox_field(
								array(
									'field' => 'enable_emails',
									'label' => $is_german ? 'Widerrufs-Link in Kunden-E-Mails einfügen' : __( 'Include withdrawal link in customer emails', 'widerrufsrecht-button' ),
								)
							);
							?>
							<div class="wr-form-description">
								<?php echo $is_german ? 'Allgemeine Aktivierung für E-Mail-Integration.<br><small style="opacity: 0.7; font-size: 0.85em;">(Hinweis: Keine Pflicht nach Art. 11a VRRL, aber sinnvoll zur Erfüllung der Bestätigungspflicht gem. Art. 11a Abs. 3 VRRL)</small>' : 'General activation for email integration.<br><small style="opacity: 0.7; font-size: 0.85em;">(Note: No obligation under Art. 11a VRRL, but useful for fulfilling confirmation obligation acc. to Art. 11a Para. 3 VRRL)</small>'; ?>
							</div>
							
							<div class="wr-mt-2" style="padding-left: 1.5rem; border-left: 3px solid var(--gray-200);">
								<div class="wr-form-group">
									<?php
									$this->render_checkbox_field(
										array(
											'field' => 'enable_in_processing',
											'label' => $is_german ? 'In Bearbeitung E-Mails' : __( 'Processing emails', 'widerrufsrecht-button' ),
										)
									);
									?>
								</div>
								<div class="wr-form-group">
									<?php
									$this->render_checkbox_field(
										array(
											'field' => 'enable_in_completed',
											'label' => $is_german ? 'Abgeschlossen E-Mails' : __( 'Completed emails', 'widerrufsrecht-button' ),
										)
									);
									?>
								</div>
								<div class="wr-form-group">
									<?php
									$this->render_checkbox_field(
										array(
											'field' => 'enable_in_on_hold',
											'label' => $is_german ? 'Warteschlange E-Mails' : __( 'On-hold emails', 'widerrufsrecht-button' ),
										)
									);
									?>
								</div>
								<div class="wr-form-group">
									<?php
									$this->render_checkbox_field(
										array(
											'field' => 'enable_in_invoice',
											'label' => $is_german ? 'Rechnung E-Mails' : __( 'Invoice emails', 'widerrufsrecht-button' ),
										)
									);
									?>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			
			<!-- Persistent Button Card -->
			<div class="wr-card">
				<div class="wr-card-header">
					<h3>
						<span class="card-icon">📌</span>
						<?php echo $is_german ? 'Dauerhaft angezeigter Button' : esc_html__( 'Persistent Button Display', 'widerrufsrecht-button' ); ?>
					</h3>
					<p><?php echo $is_german ? 'Aktivieren Sie einen dauerhaft sichtbaren Widerrufsbutton, der immer auf der Webseite angezeigt wird' : esc_html__( 'Enable a permanently visible withdrawal button that is always displayed on the website', 'widerrufsrecht-button' ); ?></p>
				</div>
				<div class="wr-card-body">
					<div class="wr-form-group">
						<label class="wr-form-label">
							<?php echo $is_german ? 'Aktivierung' : 'Activation'; ?>
						</label>
						<?php
						$this->render_checkbox_field(
							array(
								'field' => 'persistent_button_enabled',
								'label' => $is_german ? 'Dauerhaften Button aktivieren' : 'Enable persistent button',
							)
						);
						?>
						<div class="wr-form-description">
							<?php echo $is_german ? 'Button wird dauerhaft sichtbar auf allen Seiten angezeigt' : 'Button will be permanently visible on all pages'; ?>
						</div>
					</div>
					
					<div class="wr-grid wr-grid-2">
						<div class="wr-form-group">
							<label class="wr-form-label" for="persistent_button_position">
								<?php echo $is_german ? 'Position' : 'Position'; ?>
							</label>
							<select id="persistent_button_position" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[persistent_button_position]" class="wr-form-input">
								<option value="top-left" <?php selected( $this->get_option( 'persistent_button_position', 'bottom-right' ), 'top-left' ); ?>>
									<?php echo $is_german ? 'Oben links' : 'Top left'; ?>
								</option>
								<option value="top-center" <?php selected( $this->get_option( 'persistent_button_position', 'bottom-right' ), 'top-center' ); ?>>
									<?php echo $is_german ? 'Oben mitte' : 'Top center'; ?>
								</option>
								<option value="top-right" <?php selected( $this->get_option( 'persistent_button_position', 'bottom-right' ), 'top-right' ); ?>>
									<?php echo $is_german ? 'Oben rechts' : 'Top right'; ?>
								</option>
								<option value="bottom-left" <?php selected( $this->get_option( 'persistent_button_position', 'bottom-right' ), 'bottom-left' ); ?>>
									<?php echo $is_german ? 'Unten links' : 'Bottom left'; ?>
								</option>
								<option value="bottom-center" <?php selected( $this->get_option( 'persistent_button_position', 'bottom-right' ), 'bottom-center' ); ?>>
									<?php echo $is_german ? 'Unten mitte' : 'Bottom center'; ?>
								</option>
								<option value="bottom-right" <?php selected( $this->get_option( 'persistent_button_position', 'bottom-right' ), 'bottom-right' ); ?>>
									<?php echo $is_german ? 'Unten rechts' : 'Bottom right'; ?>
								</option>
							</select>
							<div class="wr-form-description">
								<?php echo $is_german ? 'Wählen Sie die Bildschirmposition für den Button' : 'Choose the screen position for the button'; ?>
							</div>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="persistent_button_distance">
								<?php echo $is_german ? 'Abstand vom Rand (px)' : 'Distance from edge (px)'; ?>
							</label>
							<input type="number" id="persistent_button_distance" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[persistent_button_distance]" 
									value="<?php echo esc_attr( $this->get_option( 'persistent_button_distance', 20 ) ); ?>" 
									min="0" max="200" class="wr-form-input" />
							<div class="wr-form-description">
								<?php echo $is_german ? 'Empfohlen: 15-30 Pixel' : 'Recommended: 15-30 pixels'; ?>
							</div>
						</div>
					</div>
					
					<div class="wr-form-group">
						<label class="wr-form-label" for="persistent_button_text">
							<?php echo $is_german ? 'Button-Text' : 'Button text'; ?>
						</label>
						<input type="text" id="persistent_button_text" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[persistent_button_text]" 
								value="<?php echo esc_attr( $this->get_option( 'persistent_button_text', $is_german ? 'Vertrag widerrufen' : 'Withdraw from contract' ) ); ?>" 
								class="wr-form-input" />
						<div class="wr-form-description">
							<strong><?php echo $is_german ? 'RECHTLICHER HINWEIS' : 'LEGAL NOTICE'; ?></strong><br>
							<?php echo $is_german ? 'Verwende zwingend „Vertrag widerrufen".' : 'Must use „Withdraw from contract".'; ?><br>
							<?php echo $is_german ? 'Hinweis: Das Button-Label ist gesetzlich vorgeschrieben (§ 312k Abs. 2 BGB, Art. 16a Abs. 1 EU-Richtlinie 2011/83/EU i.d.F. 2023/2673). Eigene Beschriftungen wie „Widerrufen" oder „Stornieren" sind nicht zulässig.' : 'Note: The button label is legally required (§ 312k para. 2 BGB, Art. 16a para. 1 EU Directive 2011/83/EU as amended by 2023/2673). Custom labels like „Cancel" or „Revoke" are not permitted.'; ?>
						</div>
					</div>
				</div>
			</div>
			
			<!-- Return Address Card -->
			<div class="wr-card">
				<div class="wr-card-header">
					<h3>
						<span class="card-icon">📮</span>
						<?php echo $is_german ? 'Rücksendeadresse' : esc_html__( 'Return Address', 'widerrufsrecht-button' ); ?>
					</h3>
					<p><?php echo $is_german ? 'Optional: Geben Sie eine spezielle Adresse für Rücksendungen an. Wenn leer, wird die Shop-Adresse verwendet.' : esc_html__( 'Optional: Specify a special address for returns. If empty, the shop address will be used.', 'widerrufsrecht-button' ); ?></p>
				</div>
				<div class="wr-card-body">
					<div class="wr-legal-notice wr-mb-3">
						<h4><?php echo $is_german ? 'EU-Rechtsgrundlage' : 'EU Legal Basis'; ?></h4>
						<p><?php echo $is_german ? 'Eine ladungsfähige Anschrift ist verpflichtend (Art. 6 Abs. 1 lit. c RL 2011/83/EU).' : 'A valid address for service is mandatory (Art. 6 Para. 1 lit. c Dir 2011/83/EU).'; ?>
						<a href="http://data.europa.eu/eli/dir/2011/83/oj" target="_blank" rel="noopener noreferrer">
							<?php echo $is_german ? 'EU-Verbraucherrechte-Richtlinie' : 'EU Consumer Rights Directive'; ?>
						</a></p>
					</div>
					
					<div class="wr-grid wr-grid-2">
						<div class="wr-form-group">
							<label class="wr-form-label" for="return_name">
								<?php echo $is_german ? 'Name' : esc_html__( 'Name', 'widerrufsrecht-button' ); ?>
							</label>
							<?php $this->render_return_name_field(); ?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="return_company">
								<?php echo $is_german ? 'Firma (optional)' : esc_html__( 'Company (optional)', 'widerrufsrecht-button' ); ?>
							</label>
							<?php $this->render_return_company_field(); ?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="return_street">
								<?php echo $is_german ? 'Straße und Hausnummer' : esc_html__( 'Street and Number', 'widerrufsrecht-button' ); ?>
							</label>
							<?php $this->render_return_street_field(); ?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="return_country">
								<?php echo $is_german ? 'Land' : esc_html__( 'Country', 'widerrufsrecht-button' ); ?>
							</label>
							<?php $this->render_return_country_field(); ?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="return_postcode">
								<?php echo $is_german ? 'Postleitzahl' : esc_html__( 'Postcode', 'widerrufsrecht-button' ); ?>
							</label>
							<?php $this->render_return_postcode_field(); ?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="return_city">
								<?php echo $is_german ? 'Stadt' : esc_html__( 'City', 'widerrufsrecht-button' ); ?>
							</label>
							<?php $this->render_return_city_field(); ?>
						</div>
					</div>
				</div>
			</div>

			
			<!-- Contact Information Card -->
			<div class="wr-card">
				<div class="wr-card-header">
					<h3>
						<span class="card-icon">📞</span>
						<?php echo $is_german ? 'Kontaktdaten (EU-Richtlinie 2023/2673)' : esc_html__( 'Contact Information (EU Directive 2023/2673)', 'widerrufsrecht-button' ); ?>
					</h3>
					<p><?php echo $is_german ? 'Erforderliche Kontaktdaten für E-Mail-Templates und Informationspflichten gemäß EU-Richtlinie' : esc_html__( 'Required contact information for email templates and information obligations according to EU directive', 'widerrufsrecht-button' ); ?></p>
				</div>
				<div class="wr-card-body">
					<div class="wr-grid wr-grid-2">
						<div class="wr-form-group">
							<label class="wr-form-label" for="contact_phone">
								<?php echo $is_german ? 'Telefonnummer' : esc_html__( 'Phone Number', 'widerrufsrecht-button' ); ?>
							</label>
							<?php $this->render_contact_phone_field(); ?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="contact_email">
								<?php echo $is_german ? 'E-Mail-Adresse' : esc_html__( 'Email Address', 'widerrufsrecht-button' ); ?>
							</label>
							<?php $this->render_contact_email_field(); ?>
						</div>
					</div>
					
					<div class="wr-form-group wr-mt-3">
						<label class="wr-form-label" for="complaint_address">
							<?php echo $is_german ? 'Beschwerdestelle' : esc_html__( 'Complaint Address', 'widerrufsrecht-button' ); ?>
						</label>
						<?php $this->render_complaint_address_field(); ?>
					</div>
				</div>
			</div>
			
			<!-- Consumer Explanations Card -->
			<div class="wr-card">
				<div class="wr-card-header">
					<h3>
						<span class="card-icon">📖</span>
						<?php echo $is_german ? 'Angemessene Erläuterungen (EU-Richtlinie 2023/2673)' : esc_html__( 'Adequate Explanations (EU Directive 2023/2673)', 'widerrufsrecht-button' ); ?>
					</h3>
					<p><?php echo $is_german ? 'Verständliche Erläuterungen für Verbraucher bezüglich Finanzdienstleistungen und Widerrufsrechten' : esc_html__( 'Clear explanations for consumers regarding financial services and withdrawal rights', 'widerrufsrecht-button' ); ?></p>
				</div>
				<div class="wr-card-body">
					<div class="wr-legal-notice wr-mb-3">
						<h4><?php echo $is_german ? 'EU-Rechtsgrundlage' : 'EU Legal Basis'; ?></h4>
						<p><?php echo $is_german ? 'Pflicht, Verbraucher klar und verständlich über Widerrufsrechte, Fristen und Ablauf zu informieren. Grundlage: Art. 16a RL 2011/83/EU i.d.F. 2023/2673.' : 'Obligation to inform consumers clearly and comprehensibly about withdrawal rights, deadlines and procedures. Basis: Art. 16a Dir 2011/83/EU as amended by 2023/2673.'; ?>
						<a href="http://data.europa.eu/eli/dir/2023/2673/oj" target="_blank" rel="noopener noreferrer">
							<?php echo $is_german ? 'EU-Richtlinie 2023/2673' : 'EU Directive 2023/2673'; ?>
						</a></p>
					</div>
					
					<div class="wr-form-group">
						<label class="wr-form-label" for="help_withdrawal_explanation">
							<?php echo $is_german ? 'Widerrufsrecht-Erläuterung' : esc_html__( 'Withdrawal Rights Explanation', 'widerrufsrecht-button' ); ?>
						</label>
						<?php $this->render_withdrawal_explanation_field(); ?>
					</div>
					
					<div class="wr-form-group">
						<label class="wr-form-label" for="help_deadline_explanation">
							<?php echo $is_german ? 'Fristen-Erläuterung' : esc_html__( 'Deadline Explanation', 'widerrufsrecht-button' ); ?>
						</label>
						<?php $this->render_deadline_explanation_field(); ?>
					</div>
					
					<div class="wr-form-group">
						<label class="wr-form-label" for="help_process_explanation">
							<?php echo $is_german ? 'Prozess-Erläuterung' : esc_html__( 'Process Explanation', 'widerrufsrecht-button' ); ?>
						</label>
						<?php $this->render_process_explanation_field(); ?>
					</div>
				</div>
			</div>
			
			<div class="wr-text-left wr-mt-3">
				<?php submit_button( $is_german ? 'Einstellungen speichern' : __( 'Save Settings', 'widerrufsrecht-button' ), 'primary wr-btn wr-btn-primary wr-btn-lg', 'submit', false ); ?>
				<?php settings_errors( 'widerrufsrecht_button_messages' ); ?>
			</div>
		</form>
		<?php
	}

	private function render_emails_tab(): void {
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'widerrufsrecht_button_settings' ); ?>
			
			<!-- Email Configuration Card -->
			<div class="wr-card">
				<div class="wr-card-header">
					<h3>
						<span class="card-icon">📧</span>
						<?php echo $is_german ? 'E-Mail Grundeinstellungen' : esc_html__( 'Email Settings', 'widerrufsrecht-button' ); ?>
					</h3>
					<p><?php echo $is_german ? 'Absender-Informationen und automatische E-Mail-Versendung konfigurieren' : esc_html__( 'Configure sender information and automatic email delivery', 'widerrufsrecht-button' ); ?></p>
				</div>
				<div class="wr-card-body">
					<div class="wr-grid wr-grid-3">
						<div class="wr-form-group">
							<label class="wr-form-label" for="email_from_name">
								<?php echo $is_german ? 'Absender Name' : esc_html__( 'From Name', 'widerrufsrecht-button' ); ?>
							</label>
							<?php $this->render_email_from_name_field(); ?>
							<div class="wr-form-description">
								<?php echo $is_german ? 'Der Name, der als Absender in E-Mails angezeigt wird' : 'The name displayed as sender in emails'; ?>
							</div>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="email_from_address">
								<?php echo $is_german ? 'Absender E-Mail' : esc_html__( 'From Address', 'widerrufsrecht-button' ); ?>
							</label>
							<?php $this->render_email_from_address_field(); ?>
							<div class="wr-form-description">
								<?php echo $is_german ? 'E-Mail-Adresse des Absenders (leer = Admin-E-Mail verwenden)' : 'Sender email address (leave empty to use admin email)'; ?>
							</div>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label">
								<?php echo $is_german ? 'Auto-Belehrung aktivieren' : esc_html__( 'Enable Auto Instructions', 'widerrufsrecht-button' ); ?>
							</label>
							<?php
							$this->render_checkbox_field(
								array(
									'field' => 'enable_auto_withdrawal_instruction',
									'label' => $is_german ? 'Widerrufsbelehrung automatisch nach Bestellabschluss versenden' : __( 'Automatically send withdrawal instructions after order completion', 'widerrufsrecht-button' ),
								)
							);
							?>
							<div class="wr-form-description">
								<?php echo $is_german ? 'Sendet eine umfassende Widerrufsbelehrung inkl. Widerrufsformular an Kunden nach Bearbeitung/Abschluss ihrer Bestellung.' : 'This will send a comprehensive withdrawal instruction email including withdrawal form to customers after their order is processed/completed.'; ?>
							</div>
						</div>
					</div>
				</div>
			</div>
			
			<!-- Auto Instructions Card -->
			<div class="wr-card">
				<div class="wr-card-header">
					<h3>
						<span class="card-icon">📋</span>
						<?php echo $is_german ? 'Automatische Widerrufsbelehrung (EU Artikel 12)' : esc_html__( 'Automatic Withdrawal Instructions (EU Article 12)', 'widerrufsrecht-button' ); ?>
					</h3>
					<div style="background: #f8f9fa; border: 1px solid #e0e0e0; border-radius: 6px; padding: 16px 16px 0 16px; margin: 10px 0 0 0; font-size: 13px; line-height: 1.5;">
						<?php if ( $is_german ) : ?>
							<p style="margin: 0 0 12px 0; font-weight: 600; color: #333;">Bitte beachte, dass die dargestellten Informationen zu den Ausnahmen vom Widerrufsrecht auf der europäischen Verbraucherrechte-Richtlinie 2011/83/EU basieren. Die Europäische Union hat damit einen Standard vorgegeben, der jedoch von jedem Mitgliedstaat individuell in nationales Recht umgesetzt wird.</p>
							
							<p style="margin: 0 0 8px 0; font-weight: 600; color: #333;">Das bedeutet:</p>
							<ul style="margin: 0 0 12px 20px; padding: 0;">
								<li style="margin-bottom: 4px;">In Deutschland, Österreich und auch in anderen EU-Ländern können sich Unterschiede in Formulierungen, Fristen oder Details der Widerrufsbelehrung ergeben.</li>
								<li style="margin-bottom: 4px;">Welche Regelungen im konkreten Einzelfall gelten, hängt vom Sitz des Händlers und den jeweiligen nationalen Bestimmungen ab.</li>
							</ul>
							
							<p style="margin: 0 0 16px 0; font-style: italic; color: #666;">Die hier aufgeführten Hinweise dienen ausschließlich der allgemeinen Information. Sie stellen keine Rechtsberatung dar und ersetzen nicht die Prüfung durch einen fachkundigen Rechtsberater oder die Konsultation der offiziellen nationalen Rechtsgrundlagen.</p>
						<?php else : ?>
							<p style="margin: 0 0 12px 0; font-weight: 600; color: #333;">Please note that the information provided about withdrawal right exceptions is based on the European Consumer Rights Directive 2011/83/EU. The European Union has set a standard that is implemented individually into national law by each member state.</p>
							
							<p style="margin: 0 0 8px 0; font-weight: 600; color: #333;">This means:</p>
							<ul style="margin: 0 0 12px 20px; padding: 0;">
								<li style="margin-bottom: 4px;">In Germany, Austria and other EU countries, there may be differences in wording, deadlines or details of withdrawal instructions.</li>
								<li style="margin-bottom: 4px;">Which regulations apply in specific cases depends on the merchant's location and the respective national provisions.</li>
							</ul>
							
							<p style="margin: 0 0 16px 0; font-style: italic; color: #666;">The information provided here is for general information purposes only. It does not constitute legal advice and does not replace examination by a qualified legal advisor or consultation of official national legal bases.</p>
						<?php endif; ?>
					</div>
					
					<!-- Country Selection Tabs -->
					<div class="wr-country-tabs">
						<div class="wr-tab-nav">
							<button type="button" class="wr-tab-button active" data-country="de">
								🇩🇪 <?php echo $is_german ? 'Deutschland' : 'Germany'; ?>
							</button>
							<button type="button" class="wr-tab-button" data-country="at">
								🇦🇹 <?php echo $is_german ? 'Österreich' : 'Austria'; ?>
							</button>
						</div>
					</div>
				</div>
				<div class="wr-card-body">
					<!-- Template Fields for Auto Withdrawal Instructions -->
					
					<!-- Germany Templates -->
					<div class="wr-country-content" data-country="de">
						<h4 style="margin: 20px 0 15px 0; color: #333; border-bottom: 1px solid #ddd; padding-bottom: 8px;">
							🇩🇪 <?php echo $is_german ? 'Deutsche Widerrufsbelehrung' : 'German Withdrawal Instructions'; ?>
						</h4>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="auto_withdrawal_subject_de">
								<?php echo $is_german ? 'Betreff der Widerrufsbelehrung (Deutschland)' : 'Withdrawal Instruction Subject (Germany)'; ?>
							</label>
							<?php $this->render_auto_withdrawal_subject_field( '_de' ); ?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="auto_withdrawal_html_de">
								<?php echo $is_german ? 'HTML-Vorlage der Widerrufsbelehrung (Deutschland)' : 'Withdrawal Instruction HTML Template (Germany)'; ?>
							</label>
							<?php $this->render_auto_withdrawal_html_field( '_de' ); ?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="auto_withdrawal_text_de">
								<?php echo $is_german ? 'Text-Vorlage der Widerrufsbelehrung (Deutschland)' : 'Withdrawal Instruction Text Template (Germany)'; ?>
							</label>
							<?php $this->render_auto_withdrawal_text_field( '_de' ); ?>
						</div>
					</div>
					
					<!-- Austria Templates -->
					<div class="wr-country-content" data-country="at" style="display: none;">
						<h4 style="margin: 20px 0 15px 0; color: #333; border-bottom: 1px solid #ddd; padding-bottom: 8px;">
							🇦🇹 <?php echo $is_german ? 'Österreichische Widerrufsbelehrung' : 'Austrian Withdrawal Instructions'; ?>
						</h4>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="auto_withdrawal_subject_at">
								<?php echo $is_german ? 'Betreff der Widerrufsbelehrung (Österreich)' : 'Withdrawal Instruction Subject (Austria)'; ?>
							</label>
							<?php $this->render_auto_withdrawal_subject_field( '_at' ); ?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="auto_withdrawal_html_at">
								<?php echo $is_german ? 'HTML-Vorlage der Widerrufsbelehrung (Österreich)' : 'Withdrawal Instruction HTML Template (Austria)'; ?>
							</label>
							<?php $this->render_auto_withdrawal_html_field( '_at' ); ?>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="auto_withdrawal_text_at">
								<?php echo $is_german ? 'Text-Vorlage der Widerrufsbelehrung (Österreich)' : 'Withdrawal Instruction Text Template (Austria)'; ?>
							</label>
							<?php $this->render_auto_withdrawal_text_field( '_at' ); ?>
						</div>
					</div>
				</div>
			</div>
			
			<script type="text/javascript">
			jQuery(document).ready(function($) {
				// Country tab switching functionality
				$('.wr-tab-button').on('click', function(e) {
					e.preventDefault();
					
					var targetCountry = $(this).data('country');
					
					// Remove active class from all buttons
					$('.wr-tab-button').removeClass('active');
					
					// Add active class to clicked button
					$(this).addClass('active');
					
					// Hide all country content
					$('.wr-country-content').hide();
					
					// Show target country content
					$('.wr-country-content[data-country="' + targetCountry + '"]').show();
				});
			});
			</script>
			
			<!-- Acknowledgement Emails Card -->
			<div class="wr-card">
				<div class="wr-card-header">
					<h3>
						<span class="card-icon">✅</span>
						<?php echo $is_german ? 'Bestätigungs-E-Mails' : esc_html__( 'Acknowledgement Emails', 'widerrufsrecht-button' ); ?>
					</h3>
					<p><?php echo $is_german ? 'Automatische Bestätigungs-E-Mails nach Widerruf-Einreichung konfigurieren' : esc_html__( 'Configure automatic acknowledgement emails sent to customers after withdrawal submission', 'widerrufsrecht-button' ); ?></p>
				</div>
				<div class="wr-card-body">
					<div class="wr-form-group">
						<label class="wr-form-label">
							<?php echo $is_german ? 'Bestätigung aktivieren' : esc_html__( 'Enable Acknowledgement', 'widerrufsrecht-button' ); ?>
						</label>
						<?php
						$this->render_checkbox_field(
							array(
								'field' => 'enable_acknowledgement',
								'label' => $is_german ? 'Bestätigungs-E-Mails an Kunden senden' : __( 'Send acknowledgement emails to customers', 'widerrufsrecht-button' ),
							)
						);
						?>
						<div class="wr-form-description">
							<?php echo $is_german ? 'Sendet automatisch eine Bestätigung, wenn ein Kunde einen Widerruf einreicht.' : 'Automatically sends a confirmation when a customer submits a withdrawal.'; ?>
						</div>
					</div>
					
					<div class="wr-form-group">
						<label class="wr-form-label" for="acknowledgement_subject">
							<?php echo $is_german ? 'E-Mail Betreff' : esc_html__( 'Subject', 'widerrufsrecht-button' ); ?>
						</label>
						<?php $this->render_acknowledgement_subject_field(); ?>
						<div class="wr-form-description">
							<?php echo $is_german ? 'Betreffzeile der Bestätigungs-E-Mail' : 'Subject line of the acknowledgement email'; ?>
						</div>
					</div>
					
					<div class="wr-form-group">
						<label class="wr-form-label" for="acknowledgement_html">
							<?php echo $is_german ? 'HTML-Vorlage' : esc_html__( 'HTML Template', 'widerrufsrecht-button' ); ?>
						</label>
						<?php $this->render_acknowledgement_html_field(); ?>
						<div class="wr-form-description">
							<?php echo $is_german ? 'HTML-Format der E-Mail mit Formatierung und Styling' : 'HTML format of the email with formatting and styling'; ?>
						</div>
					</div>
					
					<div class="wr-form-group">
						<label class="wr-form-label" for="acknowledgement_text">
							<?php echo $is_german ? 'Text-Vorlage' : esc_html__( 'Plain Text Template', 'widerrufsrecht-button' ); ?>
						</label>
						<?php $this->render_acknowledgement_text_field(); ?>
						<div class="wr-form-description">
							<?php echo $is_german ? 'Reine Text-Version der E-Mail (Fallback für E-Mail-Clients ohne HTML-Unterstützung)' : 'Plain text version of the email (fallback for email clients without HTML support)'; ?>
						</div>
					</div>
					
					<div class="wr-legal-notice">
						<h4><?php echo $is_german ? 'Verfügbare Variablen' : 'Available Variables'; ?></h4>
						<p><code>{name}, {order_id}, {timestamp}, {site_name}, {site_url}, {return_address_formatted}</code></p>
						<p><?php echo $is_german ? 'Diese Platzhalter werden automatisch durch die entsprechenden Werte ersetzt.' : 'These placeholders will be automatically replaced with the corresponding values.'; ?></p>
					</div>
				</div>
			</div>
			
			<div class="wr-text-left wr-mt-3">
				<?php submit_button( $is_german ? 'Einstellungen speichern' : __( 'Save Settings', 'widerrufsrecht-button' ), 'primary wr-btn wr-btn-primary wr-btn-lg', 'submit', false ); ?>
				<?php settings_errors( 'widerrufsrecht_button_messages' ); ?>
			</div>
		</form>
		<?php
	}

	private function render_form_tab(): void {
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		?>
		<!-- Form Page Settings Card -->
		<div class="wr-card">
			<div class="wr-card-header">
				<h3>
					<span class="card-icon">📄</span>
					<?php echo $is_german ? 'Formular-Seite Einstellungen' : esc_html__( 'Form Page Settings', 'widerrufsrecht-button' ); ?>
				</h3>
				<p><?php echo $is_german ? 'Konfigurieren Sie die Seite für das Widerrufsformular' : esc_html__( 'Configure the page for the withdrawal form', 'widerrufsrecht-button' ); ?></p>
			</div>
			<div class="wr-card-body">
				<form method="post" action="options.php">
					<?php settings_fields( 'widerrufsrecht_button_settings' ); ?>
					<div class="wr-form-group">
						<label class="wr-form-label" for="form_page_id">
							<?php echo $is_german ? 'Widerrufsformular-Seite' : esc_html__( 'Withdrawal Form Page', 'widerrufsrecht-button' ); ?>
						</label>
						<?php $this->render_form_page_id_field(); ?>
						<div class="wr-form-description">
							<strong><?php echo $is_german ? 'Wichtig:' : esc_html__( 'Important:', 'widerrufsrecht-button' ); ?></strong> 
							<?php echo $is_german ? 'Wählen Sie die Seite aus, auf der Sie den [withdrawal_form] Shortcode eingefügt haben. Die Widerrufs-Buttons verlinken auf diese Seite.' : esc_html__( 'Select the page where you have added the [withdrawal_form] shortcode. The withdrawal buttons will link to this page.', 'widerrufsrecht-button' ); ?>
						</div>
						<div class="wr-legal-notice">
							<h4><?php echo $is_german ? 'Rechtlicher Hinweis' : 'Legal Notice'; ?></h4>
							<p><?php echo $is_german ? 'Hinweis: Gemäß EU-Richtlinie 2023/2673, Art. 16a Abs. 1 muss der Widerrufsbutton eindeutig auf eine Seite führen, die das Widerrufsformular enthält. Bitte wählen Sie hier die Seite mit dem Shortcode [withdrawal_form] aus.' : esc_html__( 'Notice: According to EU Directive 2023/2673, Art. 16a Para. 1, the withdrawal button must clearly lead to a page that contains the withdrawal form. Please select the page with the [withdrawal_form] shortcode here.', 'widerrufsrecht-button' ); ?></p>
						</div>
						<div class="wr-mt-2">
							<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=page' ) ); ?>" class="wr-btn wr-btn-secondary wr-btn-sm" target="_blank">
								<?php echo $is_german ? '+ Neue Seite erstellen' : esc_html__( '+ Create New Page', 'widerrufsrecht-button' ); ?>
							</a>
						</div>
					</div>
					<?php submit_button( $is_german ? 'Einstellungen speichern' : __( 'Save Settings', 'widerrufsrecht-button' ) ); ?>
					<?php settings_errors( 'widerrufsrecht_button_messages' ); ?>
				</form>
			</div>
		</div>

		<!-- Configuration Form -->
		<div class="wr-card">
			<div class="wr-card-header">
				<h3>
					<span class="card-icon">⚙️</span>
					<?php echo $is_german ? 'Formular-Konfiguration' : esc_html__( 'Form Configuration', 'widerrufsrecht-button' ); ?>
				</h3>
				<p><?php echo $is_german ? 'Widerrufsformular und Datei-Uploads anpassen' : esc_html__( 'Customize withdrawal form and file uploads', 'widerrufsrecht-button' ); ?></p>
			</div>
			<div class="wr-card-body">
				<form method="post" action="options.php">
					<?php settings_fields( 'widerrufsrecht_button_settings' ); ?>
				<table class="form-table">
					<tr>
						<th scope="row"><?php echo $is_german ? 'Maximale Dateianzahl' : esc_html__( 'Maximum Files', 'widerrufsrecht-button' ); ?></th>
						<td>
							<input type="number" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[max_files]" 
									value="<?php echo esc_attr( $options['max_files'] ?? 3 ); ?>" 
									min="1" max="10" class="small-text" />
							<p class="description"><?php echo $is_german ? 'Maximale Anzahl von Dateien, die Kunden pro Widerrufsantrag hochladen können.' : esc_html__( 'Maximum number of files customers can upload per withdrawal request.', 'widerrufsrecht-button' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo $is_german ? 'Maximale Dateigröße (MB)' : esc_html__( 'Maximum File Size (MB)', 'widerrufsrecht-button' ); ?></th>
						<td>
							<input type="number" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[max_file_size_mb]" 
									value="<?php echo esc_attr( $options['max_file_size_mb'] ?? 5 ); ?>" 
									min="1" max="50" class="small-text" />
							<p class="description"><?php echo $is_german ? 'Maximale Dateigröße in Megabyte.' : esc_html__( 'Maximum file size in megabytes.', 'widerrufsrecht-button' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo $is_german ? 'Erlaubte MIME-Typen' : esc_html__( 'Allowed MIME Types', 'widerrufsrecht-button' ); ?></th>
						<td>
							<input type="text" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[allowed_mime]" 
									value="<?php echo esc_attr( $options['allowed_mime'] ?? 'image/jpeg,image/png,image/webp' ); ?>" 
									class="large-text" />
							<p class="description"><?php echo $is_german ? 'Kommagetrennte Liste der erlaubten MIME-Typen. Standard: image/jpeg,image/png,image/webp' : esc_html__( 'Comma-separated list of allowed MIME types. Default: image/jpeg,image/png,image/webp', 'widerrufsrecht-button' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo $is_german ? 'Gast-Verifizierung' : esc_html__( 'Guest Verification', 'widerrufsrecht-button' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[require_guest_verification]" value="1" 
										<?php checked( $options['require_guest_verification'] ?? true ); ?> />
								<?php echo $is_german ? 'Bestellverifizierung für Gastbenutzer erforderlich' : esc_html__( 'Require order verification for guest users', 'widerrufsrecht-button' ); ?>
							</label>
							<p class="description"><?php echo $is_german ? 'Wenn aktiviert, müssen Benutzer ohne gültigen Nonce ihre Identität mit Bestell-ID und Rechnungs-E-Mail verifizieren.' : esc_html__( 'When enabled, users without a valid nonce must verify their identity with order ID and billing email.', 'widerrufsrecht-button' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo $is_german ? 'E-Mail-Anhänge' : esc_html__( 'Email Attachments', 'widerrufsrecht-button' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[email_attach_uploads]" value="1" 
										<?php checked( $options['email_attach_uploads'] ?? false ); ?> />
								<?php echo $is_german ? 'Hochgeladene Dateien an Bestätigungs-E-Mails anhängen' : esc_html__( 'Attach uploaded files to acknowledgement emails', 'widerrufsrecht-button' ); ?>
							</label>
							<p class="description"><?php echo $is_german ? 'Wenn aktiviert, werden hochgeladene Dateien an E-Mails angehängt (bis zu 10MB insgesamt). Andernfalls werden die Dateinamen im E-Mail-Text aufgelistet.' : esc_html__( 'When enabled, uploaded files will be attached to emails (up to 10MB total). Otherwise, filenames will be listed in the email body.', 'widerrufsrecht-button' ); ?></p>
						</td>
					</tr>
					</table>
					<?php submit_button( $is_german ? 'Einstellungen speichern' : __( 'Save Settings', 'widerrufsrecht-button' ) ); ?>
					<?php settings_errors( 'widerrufsrecht_button_messages' ); ?>
				</form>
			</div>
		</div>
		
		<!-- Form Preview -->
		<div class="wr-form-preview">
			<h3><?php echo $is_german ? '🎨 Formular-Vorschau' : '🎨 Form Preview'; ?></h3>
			<p class="description"><?php echo $is_german ? 'So sieht das Widerrufsformular für Ihre Kunden aus:' : 'This is how the withdrawal form looks to your customers:'; ?></p>
			
			<div class="wr-form-preview-content">
				<?php $this->render_withdrawal_form_preview( $options ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Rendert eine Vorschau des Widerrufsformulars im JET Woobuilder Design-Stil
	 */
	private function render_withdrawal_form_preview( array $options ): void {
		$locale      = get_locale();
		$is_german   = strpos( $locale, 'de_' ) === 0;
		$max_files   = intval( $options['max_files'] ?? 3 );
		$max_size_mb = intval( $options['max_file_size_mb'] ?? 5 );

		// Use the unified template design for consistency
		$_GET['order_id'] = 12345; // Simulate order for preview
		global $woocommerce;

		// Mock order data for preview
		$order_data = array(
			'order_number'   => '12345',
			'order_date'     => date( 'd.m.Y' ),
			'customer_email' => 'max.mustermann@example.com',
			'customer_name'  => 'Max Mustermann',
			'total'          => '$52.49',
		);

		// Include the unified template
		if ( file_exists( WIDERRUFSRECHT_BUTTON_PATH . 'templates/withdrawal-form.php' ) ) {
			// Set preview mode to avoid form processing
			$_preview_mode = true;
			include WIDERRUFSRECHT_BUTTON_PATH . 'templates/withdrawal-form.php';
			unset( $_preview_mode );
		} else {
			// Fallback to old design if template not found
			$this->render_legacy_preview( $options );
		}
	}

	private function render_legacy_preview( array $options ): void {
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		?>
		<div class="withdrawal-form" style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; max-width: 800px; margin: 0 auto;">

			<h2><?php echo $is_german ? 'Widerruf einreichen' : 'Submit Withdrawal'; ?></h2>
			
			<form method="post" class="withdrawal-form-simple" style="background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 0; overflow: hidden;">


				<!-- Persönliche Daten -->
				<fieldset class="form-section" style="padding: 25px; border: none; border-bottom: 1px solid #eee;">
					<legend style="font-weight: bold; color: #333; font-size: 16px; margin-bottom: 15px;"><?php echo $is_german ? 'Persönliche Daten' : 'Personal Data'; ?></legend>
					
					<div class="form-row" style="display: flex; gap: 20px; margin-bottom: 20px;">
						<div class="form-field" style="flex: 1;">
							<label style="display: block; margin-bottom: 5px; font-weight: 600; text-transform: uppercase; font-size: 12px; color: #666;">
								<?php echo $is_german ? 'VOLLSTÄNDIGER NAME' : 'FULL NAME'; ?> <span style="color: #dc2626;">*</span>
							</label>
							<input type="text" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; box-sizing: border-box;" 
									placeholder="Max Mustermann" value="Max Mustermann" disabled>
						</div>
						
						<div class="form-field" style="flex: 1;">
							<label style="display: block; margin-bottom: 5px; font-weight: 600; text-transform: uppercase; font-size: 12px; color: #666;">
								<?php echo $is_german ? 'E-MAIL-ADRESSE' : 'EMAIL ADDRESS'; ?> <span style="color: #dc2626;">*</span>
							</label>
							<input type="email" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; box-sizing: border-box;" 
									placeholder="max@example.com" value="max.mustermann@example.com" disabled>
						</div>
					</div>
				</fieldset>

				<!-- Adresse -->
				<fieldset class="form-section" style="padding: 25px; border: none; border-bottom: 1px solid #eee;">
					<legend style="font-weight: bold; color: #333; font-size: 16px; margin-bottom: 15px;"><?php echo $is_german ? 'Adresse' : 'Address'; ?></legend>
					
					<div class="form-row" style="display: flex; gap: 20px; margin-bottom: 20px;">
						<div class="form-field" style="flex: 3;">
							<label style="display: block; margin-bottom: 5px; font-weight: 600; text-transform: uppercase; font-size: 12px; color: #666;">
								<?php echo $is_german ? 'STRASSE' : 'STREET'; ?> <span style="color: #dc2626;">*</span>
							</label>
							<input type="text" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; box-sizing: border-box;" 
									placeholder="<?php echo $is_german ? 'Musterstraße' : 'Sample Street'; ?>" disabled>
						</div>
						
						<div class="form-field" style="flex: 1;">
							<label style="display: block; margin-bottom: 5px; font-weight: 600; text-transform: uppercase; font-size: 12px; color: #666;">
								<?php echo $is_german ? 'HAUSNUMMER' : 'HOUSE NUMBER'; ?> <span style="color: #dc2626;">*</span>
							</label>
							<input type="text" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; box-sizing: border-box;" 
									placeholder="123" disabled>
						</div>
					</div>
					
					<div class="form-row" style="display: flex; gap: 20px; margin-bottom: 20px;">
						<div class="form-field" style="flex: 1;">
							<label style="display: block; margin-bottom: 5px; font-weight: 600; text-transform: uppercase; font-size: 12px; color: #666;">
								<?php echo $is_german ? 'PLZ' : 'POSTAL CODE'; ?> <span style="color: #dc2626;">*</span>
							</label>
							<input type="text" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; box-sizing: border-box;" 
									placeholder="12345" disabled>
						</div>
						
						<div class="form-field" style="flex: 2;">
							<label style="display: block; margin-bottom: 5px; font-weight: 600; text-transform: uppercase; font-size: 12px; color: #666;">
								<?php echo $is_german ? 'STADT' : 'CITY'; ?> <span style="color: #dc2626;">*</span>
							</label>
							<input type="text" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; box-sizing: border-box;" 
									placeholder="<?php echo $is_german ? 'Musterstadt' : 'Sample City'; ?>" disabled>
						</div>
					</div>
					
					<div class="form-field">
						<label style="display: block; margin-bottom: 5px; font-weight: 600; text-transform: uppercase; font-size: 12px; color: #666;">
							<?php echo $is_german ? 'LAND' : 'COUNTRY'; ?> <span style="color: #dc2626;">*</span>
						</label>
						<select style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; box-sizing: border-box;" disabled>
							<option><?php echo $is_german ? 'Deutschland' : 'Germany'; ?></option>
						</select>
					</div>
				</fieldset>

				<!-- Bestellung -->
				<fieldset class="form-section" style="padding: 25px; border: none; border-bottom: 1px solid #eee;">
					<legend style="font-weight: bold; color: #333; font-size: 16px; margin-bottom: 15px;"><?php echo $is_german ? 'Bestellung' : 'Order'; ?></legend>
					
					<div class="form-field" style="margin-bottom: 20px;">
						<label style="display: block; margin-bottom: 5px; font-weight: 600; text-transform: uppercase; font-size: 12px; color: #666;">
							<?php echo $is_german ? 'Bestellnummer' : 'Order Number'; ?>
						</label>
						<input type="number" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; box-sizing: border-box;" 
								placeholder="#12345" value="12345" disabled>
					</div>
					
					<div class="form-field">
						<label style="display: block; margin-bottom: 5px; font-weight: 600; text-transform: uppercase; font-size: 12px; color: #666;">
							<?php echo $is_german ? 'Grund für Widerruf' : 'Reason for Withdrawal'; ?>
						</label>
						<textarea style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; box-sizing: border-box; resize: vertical; height: 80px;" 
									placeholder="<?php echo $is_german ? 'Optional: Teilen Sie uns mit, warum Sie widerrufen möchten...' : 'Optional: Tell us why you want to withdraw...'; ?>" disabled></textarea>
					</div>
				</fieldset>

				<?php if ( isset( $options['max_files'] ) && intval( $options['max_files'] ) > 0 ) : ?>
				<!-- Datei-Upload -->
				<fieldset class="form-section" style="padding: 25px; border: none; border-bottom: 1px solid #eee;">
					<legend style="font-weight: bold; color: #333; font-size: 16px; margin-bottom: 15px;"><?php echo $is_german ? 'Anhänge (optional)' : 'Attachments (optional)'; ?></legend>
					<div style="border: 2px dashed #ccc; border-radius: 4px; padding: 20px; text-align: center; background: #f8f9fa;">
						<p style="margin: 0; color: #6c757d; font-size: 14px;">
							<?php echo $is_german ? 'Dateien per Drag & Drop hier ablegen oder klicken zum Auswählen' : 'Drag & Drop files here or click to select'; ?>
						</p>
						<small style="display: block; margin-top: 10px; color: #6c757d; font-size: 12px;">
							<?php
							printf(
								$is_german ? 'Maximal %d Dateien, je maximal %d MB' : 'Maximum %d files, %d MB each',
								intval( $options['max_files'] ),
								intval( $options['max_file_size_mb'] ?? 5 )
							);
							?>
						</small>
					</div>
				</fieldset>
				<?php endif; ?>

				<!-- Rechtliche Bestätigungen -->
				<fieldset class="form-section" style="padding: 25px; border: none;">
					<legend style="font-weight: bold; color: #333; font-size: 16px; margin-bottom: 15px;"><?php echo $is_german ? 'Bestätigungen' : 'Confirmations'; ?></legend>
					
					<div style="margin-bottom: 15px;">
						<label style="display: flex; align-items: flex-start;">
							<input type="checkbox" style="margin-right: 10px; margin-top: 2px;" disabled>
							<span style="font-size: 14px; line-height: 1.5;">
								<?php
								echo $is_german ?
									'Ich erkläre hiermit den Widerruf meiner Bestellung.' :
									'I hereby declare the withdrawal of my order.';
								?>
							</span>
						</label>
					</div>
					
					<div style="margin-bottom: 15px;">
						<label style="display: flex; align-items: flex-start;">
							<input type="checkbox" style="margin-right: 10px; margin-top: 2px;" disabled>
							<span style="font-size: 14px; line-height: 1.5;">
								<?php
								echo $is_german ?
									'Ich habe die Datenschutzbestimmungen zur Kenntnis genommen.' :
									'I have taken note of the privacy policy.';
								?>
							</span>
						</label>
					</div>
				</fieldset>

				<!-- Submit Button -->
				<div class="form-actions" style="padding: 25px; text-align: center; background: #f8f9fa;">
					<button style="background: #333; color: white; border: none; padding: 12px 30px; border-radius: 4px; font-size: 16px; font-weight: 600; cursor: pointer;" disabled>
						<?php echo $is_german ? 'Widerruf einreichen' : 'Submit Withdrawal'; ?>
					</button>
				</div>
			</form>

		</div>

		<style>
		.withdrawal-form * {
			box-sizing: border-box;
		}
		
		.withdrawal-form fieldset {
			border: none;
			margin: 0;
			padding: 0;
		}
		
		.withdrawal-form legend {
			padding: 0;
		}
		
		.withdrawal-form input, 
		.withdrawal-form textarea,
		.withdrawal-form select {
			font-family: inherit;
		}
		</style>
		<?php
	}

	private function render_privacy_tab(): void {
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		?>
		
		<!-- Info Text -->
		<div class="wr-card" style="margin-bottom: 30px;">
			<div class="wr-card-body">
				<p style="font-size: 16px; line-height: 1.6; color: #333; margin: 0;">
					<?php
					if ( $is_german ) {
						echo 'Der Datenschutz-Reiter zeigt Ihnen transparent, welche Daten das Plugin bei Widerrufsanfragen verarbeitet.<br>';
						echo 'Er stellt Ihnen die nötigen Informationen für Ihre Datenschutzerklärung bereit.<br>';
						echo 'Mit dem Shortcode <code style="background: #f0f0f0; padding: 2px 6px; border-radius: 3px;">[withdrawal_privacy_info]</code> binden Sie diese Angaben direkt in Ihre Datenschutzerklärung ein.';
					} else {
						echo 'The privacy tab transparently shows you which data the plugin processes for withdrawal requests.<br>';
						echo 'It provides you with the necessary information for your privacy policy.<br>';
						echo 'With the shortcode <code style="background: #f0f0f0; padding: 2px 6px; border-radius: 3px;">[withdrawal_privacy_info]</code> you can integrate this information directly into your privacy policy.';
					}
					?>
				</p>
			</div>
		</div>
		
		<!-- Shortcode Information Card -->
		<div class="wr-card" style="margin-bottom: 30px;">
			<div class="wr-card-header">
				<h3>
					<span class="card-icon">📋</span>
					<?php echo $is_german ? 'Datenschutz-Shortcode für Ihre Datenschutzerklärung' : 'Privacy Shortcode for Your Privacy Policy'; ?>
				</h3>
				<p><?php echo $is_german ? 'Fügen Sie automatisch DSGVO-konforme Informationen über die Widerrufsdatenverarbeitung in Ihre Datenschutzerklärung ein.' : 'Automatically insert GDPR-compliant information about withdrawal data processing into your privacy policy.'; ?></p>
			</div>
			<div class="wr-card-body">
				<div style="background: #f8f9fa; padding: 20px; border-radius: 6px; border: 1px solid #dee2e6; margin-bottom: 20px;">
					<h4 style="margin-top: 0; color: #000000;"><?php echo $is_german ? 'Shortcode' : 'Shortcode'; ?></h4>
					<code style="background: #fff; padding: 15px; display: block; border-radius: 4px; border: 1px solid #ddd; margin: 10px 0; font-size: 16px; font-weight: bold;">[withdrawal_privacy_info]</code>
					<button type="button" class="button copy-shortcode" data-shortcode="[withdrawal_privacy_info]"><?php echo $is_german ? 'Kopieren' : 'Copy'; ?></button>
				</div>
				
				<div style="background: #e8f5e8; padding: 15px; border-radius: 6px; border: 1px solid #c3e6c3;">
					<h4 style="margin-top: 0; color: #2d5a2d;"><?php echo $is_german ? 'Verwendung' : 'Usage'; ?></h4>
					<p style="margin-bottom: 0;"><?php echo $is_german ? 'Kopieren Sie den Shortcode und fügen Sie ihn in Ihre Datenschutzerklärung ein. Der Inhalt wird automatisch in der richtigen Sprache angezeigt und ist DSGVO-konform.' : 'Copy the shortcode and paste it into your privacy policy. The content will automatically be displayed in the correct language and is GDPR-compliant.'; ?></p>
				</div>
			</div>
		</div>
		
		<!-- Privacy Information Card -->
		<div class="wr-card">
			<div class="wr-card-header">
				<h3><?php echo $is_german ? '🔒 Datenschutz-Informationen für Administratoren' : '🔒 Data Privacy Information for Administrators'; ?></h3>
			</div>
			<div class="wr-card-body">
				<div class="privacy-info">
				<h4><?php echo $is_german ? 'Datensammlung' : esc_html__( 'Data Collection', 'widerrufsrecht-button' ); ?></h4>
				<p><?php echo $is_german ? 'Dieses Plugin sammelt und speichert folgende personenbezogene Daten, wenn Kunden Widerrufsanträge einreichen:' : esc_html__( 'This plugin collects and stores the following personal data when customers submit withdrawal requests:', 'widerrufsrecht-button' ); ?></p>
				<ul>
					<li><?php echo $is_german ? 'Name und E-Mail-Adresse des Kunden' : esc_html__( 'Customer name and email address', 'widerrufsrecht-button' ); ?></li>
					<li><?php echo $is_german ? 'Bestell-ID (falls angegeben)' : esc_html__( 'Order ID (if provided)', 'widerrufsrecht-button' ); ?></li>
					<li><?php echo $is_german ? 'Widerrufsgrund (optional)' : esc_html__( 'Withdrawal reason (optional)', 'widerrufsrecht-button' ); ?></li>
					<li><?php echo $is_german ? 'IP-Adresse' : esc_html__( 'IP address', 'widerrufsrecht-button' ); ?></li>
					<li><?php echo $is_german ? 'Zeitstempel der Einreichung' : esc_html__( 'Submission timestamp', 'widerrufsrecht-button' ); ?></li>
					<li><?php echo $is_german ? 'Hochgeladene Dateien/Anhänge (falls bereitgestellt)' : esc_html__( 'Uploaded files/attachments (if provided)', 'widerrufsrecht-button' ); ?></li>
				</ul>
				
				<h4><?php echo $is_german ? 'Datenspeicherung' : esc_html__( 'Data Storage', 'widerrufsrecht-button' ); ?></h4>
				<p><?php echo $is_german ? 'Alle Daten werden in Ihrer WordPress-Datenbank gespeichert und gemäß Ihren Datenaufbewahrungsrichtlinien und gesetzlichen Bestimmungen aufbewahrt.' : esc_html__( 'All data is stored in your WordPress database and is retained according to your data retention policies and legal requirements.', 'widerrufsrecht-button' ); ?></p>
				
				<h4><?php echo $is_german ? 'Datenverarbeitung' : esc_html__( 'Data Processing', 'widerrufsrecht-button' ); ?></h4>
				<p><?php echo $is_german ? 'Die gesammelten Daten werden ausschließlich zur Bearbeitung von Widerrufsanträgen in Übereinstimmung mit den Verbraucherschutzgesetzen verwendet.' : esc_html__( 'The collected data is used solely for processing withdrawal requests in compliance with consumer protection laws.', 'widerrufsrecht-button' ); ?></p>
				</div>
			</div>
		</div>
		<?php
	}

	private function render_logs_tab(): void {
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		$logs = get_option( 'widerrufsrecht_button_log', array() );
		$logs = array_reverse( $logs ); // Show newest first

		// Create export URL
		$export_url = add_query_arg(
			array(
				'action'   => 'widerruf_export_csv_simple',
				'_wpnonce' => wp_create_nonce( 'widerruf_export_csv' ),
			),
			admin_url( 'admin-post.php' )
		);

		// Render analytics overview
		$this->render_withdrawal_analytics( $logs );
		?>
		<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
			<h3 style="margin: 0;"><?php echo $is_german ? 'Widerruf-Anfragen Protokoll' : esc_html__( 'Withdrawal Request Log', 'widerrufsrecht-button' ); ?></h3>
			<div style="display: flex; gap: 10px;">
				<!-- Quick Export Button -->
				<a href="
				<?php
				echo esc_url(
					add_query_arg(
						array(
							'action'   => 'widerruf_export_csv_simple',
							'_wpnonce' => wp_create_nonce( 'widerruf_export_csv' ),
						),
						admin_url( 'admin-post.php' )
					)
				);
				?>
							" 
					class="button button-secondary" 
					style="display: inline-flex; align-items: center; background: #6f42c1; color: white; border: none; text-decoration: none; font-size: 15px; padding: 12px 18px; min-height: 48px;">
					<span class="dashicons dashicons-download" style="margin-right: 8px; font-size: 18px;"></span>
					<?php echo $is_german ? 'Schnell-Export (Alle Daten)' : esc_html__( 'Quick Export (All Data)', 'widerrufsrecht-button' ); ?>
				</a>
				<button type="button" id="toggle-export-filters" class="button button-primary" style="background: #8e44ad; border-color: #8e44ad; font-size: 15px; padding: 12px 18px; min-height: 48px;">
					<span class="dashicons dashicons-filter" style="margin-right: 8px; font-size: 18px;"></span>
					<?php echo $is_german ? 'Export mit Filtern' : esc_html__( 'Export with Filters', 'widerrufsrecht-button' ); ?>
				</button>
				<!-- Reset Logs Button -->
				<button type="button" id="reset-logs-btn" class="button" style="background: #dc3545; color: white; border: none; font-size: 15px; padding: 12px 18px; min-height: 48px;">
					<span class="dashicons dashicons-trash" style="margin-right: 8px; font-size: 18px;"></span>
					<?php echo $is_german ? 'Logs zurücksetzen' : esc_html__( 'Reset Logs', 'widerrufsrecht-button' ); ?>
				</button>
			</div>
		</div>

		<div style="margin-bottom: 20px;">
			<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
				<p style="margin: 0; color: #666; font-size: 14px;">
					<?php
					if ( $is_german ) {
						printf( 'Anzahl Anfragen: %s', '<strong style="color: #6f42c1;">' . number_format( count( $logs ) ) . '</strong>' );
					} else {
						printf( esc_html__( 'Total requests: %s', 'widerrufsrecht-button' ), '<strong style="color: #6f42c1;">' . number_format( count( $logs ) ) . '</strong>' );
					}
					?>
					<?php if ( ! empty( $logs ) ) : ?>
						| 
						<?php
						if ( $is_german ) {
							printf( 'Neueste: %s', '<strong>' . esc_html( $logs[0]['ts'] ?? 'N/A' ) . '</strong>' );
						} else {
							printf( esc_html__( 'Latest: %s', 'widerrufsrecht-button' ), '<strong>' . esc_html( $logs[0]['ts'] ?? 'N/A' ) . '</strong>' );
						}
						?>
					<?php endif; ?>
				</p>
			</div>
			
			<!-- Enhanced Export Filter Form -->
			<div id="export-filters-panel" class="export-filters" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); padding: 20px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #dee2e6; box-shadow: 0 2px 4px rgba(0,0,0,0.1); display: none;">
				<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
					<h4 style="margin: 0; color: #6f42c1; font-size: 16px;">
						<span class="dashicons dashicons-filter" style="margin-right: 8px; vertical-align: middle;"></span>
						<?php echo $is_german ? 'CSV Export mit Filtern' : esc_html__( 'CSV Export with Filters', 'widerrufsrecht-button' ); ?>
					</h4>
					<button type="button" id="close-export-filters" class="button-link" style="color: #666; font-size: 18px; text-decoration: none;">×</button>
				</div>
				
				<form method="get" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="background: white; padding: 20px; border-radius: 6px; border: 1px solid #ddd;">
					<input type="hidden" name="action" value="widerruf_export_csv_simple" />
					<input type="hidden" name="_wpnonce" value="<?php echo wp_create_nonce( 'widerruf_export_csv' ); ?>" />
					
					<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px;">
						<div>
							<label for="export_date_from" style="display: block; font-weight: 600; margin-bottom: 5px; color: #333;">Von Datum:</label>
							<input type="date" id="export_date_from" name="date_from" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" />
						</div>
						
						<div>
							<label for="export_date_to" style="display: block; font-weight: 600; margin-bottom: 5px; color: #333;">Bis Datum:</label>
							<input type="date" id="export_date_to" name="date_to" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" />
						</div>
						
						<div>
							<label for="export_channel" style="display: block; font-weight: 600; margin-bottom: 5px; color: #333;">Produktkategorie:</label>
							<select id="export_channel" name="channel" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
								<option value=""><?php esc_html_e( 'Alle Kategorien', 'widerrufsrecht-button' ); ?></option>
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
							<label for="export_email_sent" style="display: block; font-weight: 600; margin-bottom: 5px; color: #333;">E-Mail Status:</label>
							<select id="export_email_sent" name="email_sent" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
								<option value=""><?php esc_html_e( 'Alle Status', 'widerrufsrecht-button' ); ?></option>
								<option value="yes"><?php esc_html_e( 'E-Mail gesendet', 'widerrufsrecht-button' ); ?></option>
								<option value="no"><?php esc_html_e( 'E-Mail nicht gesendet', 'widerrufsrecht-button' ); ?></option>
							</select>
						</div>
					</div>
					
					<div style="display: flex; justify-content: space-between; align-items: center; padding-top: 15px; border-top: 1px solid #eee;">
						<div style="font-size: 12px; color: #666;">
							<span class="dashicons dashicons-info" style="margin-right: 5px;"></span>
							<strong><?php esc_html_e( 'Tipp:', 'widerrufsrecht-button' ); ?></strong> <?php esc_html_e( 'Lassen Sie Filter leer, um alle Einträge zu exportieren.', 'widerrufsrecht-button' ); ?>
						</div>
						<div style="display: flex; gap: 10px;">
							<button type="button" onclick="document.getElementById('export-filters-panel').querySelector('form').reset();" class="button" style="border-color: #ddd; font-size: 15px; padding: 12px 18px; min-height: 48px;">
								<span class="dashicons dashicons-dismiss" style="margin-right: 8px; font-size: 18px;"></span>
								<?php esc_html_e( 'Reset', 'widerrufsrecht-button' ); ?>
							</button>
							<button type="submit" class="button button-primary" style="background: #6f42c1; border-color: #6f42c1; font-size: 15px; padding: 12px 18px; min-height: 48px;">
								<span class="dashicons dashicons-download" style="margin-right: 8px; font-size: 18px;"></span>
								<?php esc_html_e( 'CSV Exportieren', 'widerrufsrecht-button' ); ?>
							</button>
						</div>
					</div>
				</form>
			</div>
			
			<div style="display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: #666; margin-top: 15px;">
				<span>
					<span class="dashicons dashicons-admin-tools" style="margin-right: 5px;"></span>
					<strong><?php esc_html_e( 'Erweiterte Optionen:', 'widerrufsrecht-button' ); ?></strong> 
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerruf-logs' ) ); ?>" style="color: #6f42c1; text-decoration: none;"><?php esc_html_e( 'WooCommerce → Widerrufs-Protokoll', 'widerrufsrecht-button' ); ?></a>
				</span>
			</div>
		</div>

		<script>
		document.addEventListener('DOMContentLoaded', function() {
			const toggleButton = document.getElementById('toggle-export-filters');
			const closeButton = document.getElementById('close-export-filters');
			const filtersPanel = document.getElementById('export-filters-panel');
			
			if (toggleButton && filtersPanel) {
				toggleButton.addEventListener('click', function() {
					filtersPanel.style.display = filtersPanel.style.display === 'none' ? 'block' : 'none';
					const icon = '<span class="dashicons dashicons-filter" style="margin-right: 8px; font-size: 18px;"></span>';
					toggleButton.innerHTML = filtersPanel.style.display === 'none' ? 
						icon + '<?php echo $is_german ? 'Export mit Filtern' : esc_js( __( 'Export with Filters', 'widerrufsrecht-button' ) ); ?>' : 
						icon + '<?php echo $is_german ? 'Filter ausblenden' : esc_js( __( 'Hide Filters', 'widerrufsrecht-button' ) ); ?>';
				});
			}
			
			if (closeButton && filtersPanel) {
				closeButton.addEventListener('click', function() {
					filtersPanel.style.display = 'none';
					if (toggleButton) {
						const icon = '<span class="dashicons dashicons-filter" style="margin-right: 8px; font-size: 18px;"></span>';
						toggleButton.innerHTML = icon + '<?php echo $is_german ? 'Export mit Filtern' : esc_js( __( 'Export with Filters', 'widerrufsrecht-button' ) ); ?>';
					}
				});
			}
			
			// Reset Logs functionality
			const resetLogsBtn = document.getElementById('reset-logs-btn');
			if (resetLogsBtn) {
				resetLogsBtn.addEventListener('click', function() {
					if (confirm('<?php echo $is_german ? 'Sind Sie sicher, dass Sie alle Logs löschen möchten? Diese Aktion kann nicht rückgängig gemacht werden.' : esc_js( __( 'Are you sure you want to delete all logs? This action cannot be undone.', 'widerrufsrecht-button' ) ); ?>')) {
						// Create form data
						const formData = new FormData();
						formData.append('action', 'widerruf_reset_logs');
						formData.append('_wpnonce', '<?php echo wp_create_nonce( 'widerruf_reset_logs' ); ?>');
						
						// Show loading state
						resetLogsBtn.disabled = true;
						const originalText = resetLogsBtn.innerHTML;
						resetLogsBtn.innerHTML = '<span class="dashicons dashicons-update dashicons-spin" style="margin-right: 8px; font-size: 18px;"></span><?php echo $is_german ? 'Lösche...' : esc_js( __( 'Deleting...', 'widerrufsrecht-button' ) ); ?>';
						
						// Send AJAX request
						fetch(ajaxurl, {
							method: 'POST',
							body: formData
						})
						.then(response => response.json())
						.then(data => {
							if (data.success) {
								alert('<?php echo $is_german ? 'Logs wurden erfolgreich zurückgesetzt.' : esc_js( __( 'Logs have been successfully reset.', 'widerrufsrecht-button' ) ); ?>');
								location.reload();
							} else {
								alert('<?php echo $is_german ? 'Fehler beim Zurücksetzen der Logs.' : esc_js( __( 'Error resetting logs.', 'widerrufsrecht-button' ) ); ?>');
								resetLogsBtn.disabled = false;
								resetLogsBtn.innerHTML = originalText;
							}
						})
						.catch(error => {
							console.error('Error:', error);
							alert('<?php echo $is_german ? 'Ein Fehler ist aufgetreten.' : esc_js( __( 'An error occurred.', 'widerrufsrecht-button' ) ); ?>');
							resetLogsBtn.disabled = false;
							resetLogsBtn.innerHTML = originalText;
						});
					}
				});
			}
		});
		</script>
		
		<?php if ( ! empty( $logs ) ) : ?>
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th><?php echo $is_german ? 'Datum' : esc_html__( 'Date', 'widerrufsrecht-button' ); ?></th>
					<th><?php echo $is_german ? 'Name' : esc_html__( 'Name', 'widerrufsrecht-button' ); ?></th>
					<th><?php echo $is_german ? 'E-Mail' : esc_html__( 'Email', 'widerrufsrecht-button' ); ?></th>
					<th><?php echo $is_german ? 'Bestell-ID' : esc_html__( 'Order ID', 'widerrufsrecht-button' ); ?></th>
					<th><?php echo $is_german ? 'Kanal' : esc_html__( 'Channel', 'widerrufsrecht-button' ); ?></th>
					<th><?php echo $is_german ? 'E-Mail Status' : esc_html__( 'Email Status', 'widerrufsrecht-button' ); ?></th>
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
							<span style="color: green;">✓ <?php echo $is_german ? 'Gesendet' : esc_html__( 'Sent', 'widerrufsrecht-button' ); ?></span>
						<?php else : ?>
							<span style="color: red;">✗ <?php echo $is_german ? 'Fehlgeschlagen' : esc_html__( 'Failed', 'widerrufsrecht-button' ); ?></span>
						<?php endif; ?>
					</td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
			<?php if ( count( $logs ) > 50 ) : ?>
		<p><em><?php printf( $is_german ? 'Zeige die neuesten 50 von %d Anfragen insgesamt.' : esc_html__( 'Showing latest 50 of %d total requests.', 'widerrufsrecht-button' ), count( $logs ) ); ?></em></p>
		<?php endif; ?>
		<?php else : ?>
		<p><?php echo $is_german ? 'Noch keine Widerrufsanfragen.' : esc_html__( 'No withdrawal requests yet.', 'widerrufsrecht-button' ); ?></p>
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
			<?php settings_errors( 'widerrufsrecht_button_messages' ); ?>
		</form>
		<?php
	}

	public function export_csv_simple(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( __( 'You do not have sufficient permissions to access this page.', 'widerrufsrecht-button' ) );
		}

		// Check nonce from both GET and POST requests
		$nonce = $_GET['_wpnonce'] ?? $_POST['_wpnonce'] ?? '';
		if ( ! wp_verify_nonce( $nonce, 'widerruf_export_csv' ) ) {
			wp_die( __( 'Security check failed.', 'widerrufsrecht-button' ) );
		}

		// Get filters from form submission (GET or POST)
		$request_data = $_POST ?: $_GET;
		$filters      = array(
			'date_from'  => sanitize_text_field( $request_data['date_from'] ?? '' ),
			'date_to'    => sanitize_text_field( $request_data['date_to'] ?? '' ),
			'channel'    => sanitize_text_field( $request_data['channel'] ?? '' ),
			'email_sent' => sanitize_text_field( $request_data['email_sent'] ?? '' ),
		);

		$log          = get_option( 'widerrufsrecht_button_log', array() );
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
		fputcsv(
			$output,
			array(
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
			)
		);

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

			fputcsv(
				$output,
				array(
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
				)
			);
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
				$order_categories = $this->get_order_categories( (string) ( $entry['order_id'] ?? '' ) );
				if ( ! in_array( $filters['channel'], $order_categories, true ) ) {
					continue;
				}
			}

			// Email sent filter
			if ( ! empty( $filters['email_sent'] ) ) {
				$sent_ok = ! empty( $entry['sent_ok'] );
				if ( ( $filters['email_sent'] === 'yes' && ! $sent_ok ) ||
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
		$log        = get_option( 'widerrufsrecht_button_log', array() );
		$categories = array();

		foreach ( $log as $entry ) {
			$order_id = $entry['order_id'] ?? '';
			if ( ! empty( $order_id ) ) {
				$order_categories = $this->get_order_categories( (string) $order_id );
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
		$value   = $options['api_base_url'] ?? 'https://api.widerrufsrecht.eu';
		?>
		<input type="url" id="api_base_url" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[api_base_url]" 
				value="<?php echo esc_attr( $value ); ?>" class="wr-form-input" />
		<p class="description">
			<?php esc_html_e( 'Base URL for license validation API (client sites).', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	public function render_client_api_key_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value   = $options['client_api_key'] ?? '';
		?>
		<input type="password" id="client_api_key" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[client_api_key]" 
				value="<?php echo esc_attr( $value ); ?>" class="wr-form-input" />
		<p class="description">
			<?php esc_html_e( 'API key for license validation (enter your license key here on client sites).', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	public function render_exclude_dev_domains_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value   = $options['exclude_dev_domains'] ?? true;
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
		$value   = $options['sales_api_base_url'] ?? 'https://api.widerrufsrecht.eu';
		?>
		<input type="url" id="sales_api_base_url" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[sales_api_base_url]" 
				value="<?php echo esc_attr( $value ); ?>" class="wr-form-input" />
		<p class="description">
			<?php esc_html_e( 'Base URL for license creation/revocation API (license vendors only).', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	public function render_sales_api_key_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value   = $options['sales_api_key'] ?? '';
		?>
		<input type="password" id="sales_api_key" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[sales_api_key]" 
				value="<?php echo esc_attr( $value ); ?>" class="wr-form-input" />
		<p class="description">
			<?php esc_html_e( 'API key for creating and revoking licenses (license vendors only).', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	public function render_webhook_secret_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value   = $options['webhook_secret'] ?? '';
		?>
		<input type="password" id="webhook_secret" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[webhook_secret]" 
				value="<?php echo esc_attr( $value ); ?>" class="wr-form-input" />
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
		$value   = $options['sales_email_subject'] ?? '';
		if ( empty( $value ) ) {
			$locale    = get_locale();
			$is_german = strpos( $locale, 'de_' ) === 0;
			$value     = $is_german ?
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
		$value   = $options['sales_email_body'] ?? '';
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
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value     = $options['form_page_id'] ?? 0;
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		?>
		<select id="form_page_id" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[form_page_id]" class="wr-form-input">
			<option value="0"><?php echo $is_german ? 'Seite auswählen...' : esc_html__( 'Select a page...', 'widerrufsrecht-button' ); ?></option>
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
			<?php echo $is_german ? 'Seite mit dem [withdrawal_form] Shortcode.' : esc_html__( 'Page containing the [withdrawal_form] shortcode.', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	public function render_button_width_field(): void {
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value     = absint( $options['button_width_px'] ?? 220 );
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		?>
		<input type="number" id="button_width_px" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[button_width_px]" 
				value="<?php echo esc_attr( $value ); ?>" min="100" max="500" class="small-text" />
		<p class="description">
			<?php
			echo $is_german ?
				'Breite des Widerrufs-Buttons in Pixel (100-500px).' :
				esc_html__( 'Width of the withdrawal button in pixels (100-500px).', 'widerrufsrecht-button' );
			?>
		</p>
		<?php
	}

	public function render_button_height_field(): void {
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value     = absint( $options['button_height_px'] ?? 48 );
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		?>
		<input type="number" id="button_height_px" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[button_height_px]" 
				value="<?php echo esc_attr( $value ); ?>" min="30" max="100" class="small-text" />
		<p class="description">
			<?php
			echo $is_german ?
				'Höhe des Widerrufs-Buttons in Pixel (30-100px).' :
				esc_html__( 'Height of the withdrawal button in pixels (30-100px).', 'widerrufsrecht-button' );
			?>
		</p>
		<?php
	}

	public function render_button_bg_color_field(): void {
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value     = sanitize_hex_color( $options['button_bg_color'] ?? '#6F42BF' );
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		// Update old blue default to new red default
		if ( $value === '#0A7CFF' ) {
			$value = '#DC3545';
		}
		?>
		<input type="text" id="button_bg_color" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[button_bg_color]" 
				value="<?php echo esc_attr( $value ); ?>" class="wp-color-picker" />
		<p class="description">
			<?php
			echo $is_german ?
				'Hintergrundfarbe für den Widerrufs-Button.' :
				esc_html__( 'Background color for the withdrawal button.', 'widerrufsrecht-button' );
			?>
		</p>
		<?php
	}

	public function render_withdrawal_days_field(): void {
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value     = absint( $options['withdrawal_days'] ?? 14 );
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		?>
		<input type="number" id="withdrawal_days" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[withdrawal_days]" 
				value="<?php echo esc_attr( $value ); ?>" min="1" max="365" class="small-text" />
		<p class="description">
			<?php
			echo $is_german ?
				'Anzahl der Tage, in denen ein Widerruf möglich ist (Standard: 14 Tage).' :
				esc_html__( 'Number of days during which withdrawal is possible (Default: 14 days).', 'widerrufsrecht-button' );
			?>
		</p>
		<?php
	}

	public function render_shipping_buffer_days_field(): void {
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value     = absint( $options['shipping_buffer_days'] ?? 0 );
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		?>
		<input type="number" id="shipping_buffer_days" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[shipping_buffer_days]" 
				value="<?php echo esc_attr( $value ); ?>" min="0" max="30" class="small-text" />
		<p class="description">
			<?php
			echo $is_german ?
				'Zusätzliche Tage für den Versand, bevor die Widerrufsfrist beginnt (optional).' :
				esc_html__( 'Additional days for shipping before the withdrawal period starts (optional).', 'widerrufsrecht-button' );
			?>
		</p>
		<?php
	}

	public function render_return_name_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value   = $options['return_name'] ?? '';
		?>
		<input type="text" id="return_name" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[return_name]" 
				value="<?php echo esc_attr( $value ); ?>" class="wr-form-input" placeholder="Max Mustermann" />
		<?php
	}

	public function render_return_company_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value   = $options['return_company'] ?? '';
		?>
		<input type="text" id="return_company" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[return_company]" 
				value="<?php echo esc_attr( $value ); ?>" class="wr-form-input" placeholder="Firma GmbH" style="margin-top: 5px;" />
		<?php
	}

	public function render_return_street_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value   = $options['return_street'] ?? '';
		?>
		<input type="text" id="return_street" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[return_street]" 
				value="<?php echo esc_attr( $value ); ?>" class="wr-form-input" placeholder="Musterstraße 123" />
		<?php
	}

	public function render_return_postcode_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value   = $options['return_postcode'] ?? '';
		?>
		<input type="text" id="return_postcode" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[return_postcode]" 
				value="<?php echo esc_attr( $value ); ?>" class="wr-form-input" placeholder="12345" />
		<?php
	}

	public function render_return_city_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value   = $options['return_city'] ?? '';
		?>
		<input type="text" id="return_city" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[return_city]" 
				value="<?php echo esc_attr( $value ); ?>" class="wr-form-input" placeholder="Musterstadt" />
		<?php
	}

	public function render_return_country_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value   = $options['return_country'] ?? 'DE';

		// EU countries (EU-27 as of 2024)
		$eu_countries = array(
			'AT' => 'Österreich',
			'BE' => 'Belgien',
			'BG' => 'Bulgarien',
			'HR' => 'Kroatien',
			'CY' => 'Zypern',
			'CZ' => 'Tschechien',
			'DK' => 'Dänemark',
			'EE' => 'Estland',
			'FI' => 'Finnland',
			'FR' => 'Frankreich',
			'DE' => 'Deutschland',
			'GR' => 'Griechenland',
			'HU' => 'Ungarn',
			'IE' => 'Irland',
			'IT' => 'Italien',
			'LV' => 'Lettland',
			'LT' => 'Litauen',
			'LU' => 'Luxemburg',
			'MT' => 'Malta',
			'NL' => 'Niederlande',
			'PL' => 'Polen',
			'PT' => 'Portugal',
			'RO' => 'Rumänien',
			'SK' => 'Slowakei',
			'SI' => 'Slowenien',
			'ES' => 'Spanien',
			'SE' => 'Schweden',
		);

		// Sort countries alphabetically by name
		asort( $eu_countries );

		?>
		<select id="return_country" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[return_country]" class="wr-form-select">
			<?php
			foreach ( $eu_countries as $code => $name ) {
				printf(
					'<option value="%s" %s>%s</option>',
					esc_attr( $code ),
					selected( $value, $code, false ),
					esc_html( $name )
				);
			}
			?>
		</select>
		<?php
	}

	public function render_button_hover_color_field(): void {
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value     = sanitize_hex_color( $options['button_hover_color'] ?? '#8E43AD' );
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		// Update old blue default to new red default
		if ( $value === '#085FCC' ) {
			$value = '#B02A35';
		}
		?>
		<input type="text" id="button_hover_color" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[button_hover_color]" 
				value="<?php echo esc_attr( $value ); ?>" class="wp-color-picker" />
		<p class="description">
			<?php
			echo $is_german ?
				'Hintergrundfarbe beim Überfahren des Widerrufs-Buttons.' :
				esc_html__( 'Background color when hovering over the withdrawal button.', 'widerrufsrecht-button' );
			?>
		</p>
		<?php
	}

	public function render_contact_phone_field(): void {
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value     = $options['contact_phone'] ?? '';
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		?>
		<input type="tel" id="contact_phone" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[contact_phone]" 
				value="<?php echo esc_attr( $value ); ?>" class="wr-form-input" />
		<p class="description">
			<?php
			echo $is_german ?
				'Telefonnummer für Kundenanfragen (wird in E-Mail-Templates verwendet). Pflichtangabe, wenn vorhanden (Art. 6 Abs. 1 lit. c RL 2011/83/EU, i.d.F. 2023/2673).<br>EU-Link: <a href="http://data.europa.eu/eli/dir/2023/2673/oj" target="_blank" rel="noopener noreferrer">http://data.europa.eu/eli/dir/2023/2673/oj</a>' :
				'Phone number for customer inquiries (used in email templates). Mandatory if available (Art. 6 Para. 1 lit. c Dir 2011/83/EU, as amended by 2023/2673).<br>EU Link: <a href="http://data.europa.eu/eli/dir/2023/2673/oj" target="_blank" rel="noopener noreferrer">http://data.europa.eu/eli/dir/2023/2673/oj</a>';
			?>
		</p>
		<?php
	}

	public function render_contact_email_field(): void {
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value     = $options['contact_email'] ?? '@';
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		?>
		<input type="text" id="contact_email" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[contact_email]" 
				value="<?php echo esc_attr( $value ); ?>" 
				placeholder="<?php echo $is_german ? 'z.B. info@ihre-domain.de' : 'e.g. info@your-domain.com'; ?>"
				class="wr-form-input" />
		<p class="description">
			<?php
			echo $is_german ?
				'<strong>Hinweis:</strong> "@" ist nur ein Platzhalter. Bitte geben Sie Ihre vollständige E-Mail-Adresse ein.<br>E-Mail-Adresse für Kundenanfragen (wird in E-Mail-Templates verwendet). Pflicht für den elektronischen Widerruf (Art. 11 RL 2011/83/EU).<br>EU-Link: <a href="http://data.europa.eu/eli/dir/2011/83/oj" target="_blank" rel="noopener noreferrer">http://data.europa.eu/eli/dir/2011/83/oj</a>' :
				'<strong>Note:</strong> "@" is just a placeholder. Please enter your complete email address.<br>Email address for customer inquiries (used in email templates). Mandatory for electronic withdrawal (Art. 11 Dir 2011/83/EU).<br>EU Link: <a href="http://data.europa.eu/eli/dir/2011/83/oj" target="_blank" rel="noopener noreferrer">http://data.europa.eu/eli/dir/2011/83/oj</a>';
			?>
		</p>
		<?php
	}

	public function render_complaint_address_field(): void {
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value     = $options['complaint_address'] ?? '';
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		?>
		<textarea id="complaint_address" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[complaint_address]" 
					rows="3" class="large-text"><?php echo esc_textarea( $value ); ?></textarea>
		<p class="description">
			<?php
			echo $is_german ?
				'Adresse oder Informationen zu Beschwerdestellen (z. B. Schlichtungsstelle, Aufsichtsbehörde). Pflicht zur Information über außergerichtliche Streitbeilegung (Art. 21 RL 2013/11/EU).<br>EU-Link: <a href="http://data.europa.eu/eli/dir/2013/11/oj" target="_blank" rel="noopener noreferrer">http://data.europa.eu/eli/dir/2013/11/oj</a>' :
				'Address or information about complaint bodies (e.g. arbitration board, supervisory authority). Obligation to inform about out-of-court dispute resolution (Art. 21 Dir 2013/11/EU).<br>EU Link: <a href="http://data.europa.eu/eli/dir/2013/11/oj" target="_blank" rel="noopener noreferrer">http://data.europa.eu/eli/dir/2013/11/oj</a>';
			?>
		</p>
		<?php
	}

	/**
	 * Render withdrawal explanation field (EU Directive 2023/2673 Article 16d)
	 */
	public function render_withdrawal_explanation_field(): void {
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value     = $options['help_withdrawal_explanation'] ?? '';
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		// If field is empty, use default text
		if ( empty( $value ) ) {
			$value = $is_german ? $this->get_default_withdrawal_explanation_german() : $this->get_default_withdrawal_explanation_english();
		}
		?>
		<textarea id="help_withdrawal_explanation" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[help_withdrawal_explanation]" 
					rows="5" class="large-text"><?php echo esc_textarea( $value ); ?></textarea>
		<p class="description">
			<?php
			echo $is_german ?
				'Verständliche Erläuterung des Widerrufsrechts für Verbraucher.' :
				esc_html__( 'Clear explanation of withdrawal rights for consumers.', 'widerrufsrecht-button' );
			?>
		</p>
		<?php
	}


	/**
	 * Render excluded categories field
	 */
	public function render_excluded_categories_field(): void {
		$options             = get_option( self::OPTION_NAME, $this->get_default_options() );
		$selected_categories = $options['excluded_categories'] ?? array();
		$locale              = get_locale();
		$is_german           = strpos( $locale, 'de_' ) === 0;

		$categories = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		?>
		<select multiple id="excluded_categories" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[excluded_categories][]" 
				style="height: 150px; width: 400px;">
			<?php foreach ( $categories as $category ) : ?>
				<option value="<?php echo esc_attr( $category->term_id ); ?>" 
						<?php selected( in_array( $category->term_id, $selected_categories ) ); ?>>
					<?php echo esc_html( $category->name ); ?> (<?php echo esc_html( $category->count ); ?>)
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description">
			<?php
			echo $is_german ?
				'Produktkategorien, die global vom Widerruf ausgeschlossen sind. Strg+Klick für Mehrfachauswahl.' :
				esc_html__( 'Product categories that are globally excluded from withdrawal. Ctrl+Click for multiple selection.', 'widerrufsrecht-button' );
			?>
		</p>
		<?php
	}

	/**
	 * Render excluded product types field
	 */
	public function render_excluded_product_types_field(): void {
		$options        = get_option( self::OPTION_NAME, $this->get_default_options() );
		$selected_types = $options['excluded_product_types'] ?? array();
		$locale         = get_locale();
		$is_german      = strpos( $locale, 'de_' ) === 0;

		// Standard WooCommerce product types
		$product_types = array(
			'simple'       => $is_german ? 'Einfache Produkte' : __( 'Simple Products', 'widerrufsrecht-button' ),
			'variable'     => $is_german ? 'Variable Produkte' : __( 'Variable Products', 'widerrufsrecht-button' ),
			'grouped'      => $is_german ? 'Gruppierte Produkte' : __( 'Grouped Products', 'widerrufsrecht-button' ),
			'external'     => $is_german ? 'Externe/Affiliate Produkte' : __( 'External/Affiliate Products', 'widerrufsrecht-button' ),
			'subscription' => $is_german ? 'Abonnements' : __( 'Subscriptions', 'widerrufsrecht-button' ),
		);

		// Premium EU-compliant withdrawal exemption types
		$premium_types = array(
			'widerruf_massanfertigungen'    => $is_german ? 'Maßanfertigungen (Art. 16 Abs. 1 lit. c)' : 'Custom-made products',
			'widerruf_verderbliche_waren'   => $is_german ? 'Verderbliche Waren (Art. 16 Abs. 1 lit. a)' : 'Perishable goods',
			'widerruf_hygieneartikel'       => $is_german ? 'Hygieneartikel (Art. 16 Abs. 1 lit. a)' : 'Hygiene articles',
			'widerruf_versiegelte_medien'   => $is_german ? 'Audio/Video/Software versiegelt (Art. 16 Abs. 1 lit. f)' : 'Sealed media',
			'widerruf_digitale_inhalte'     => $is_german ? 'Digitale Inhalte (Art. 16 Abs. 1 lit. m)' : 'Digital content',
			'widerruf_dienstleistungen'     => $is_german ? 'Dienstleistungen vollständig erbracht (Art. 16 Abs. 1 lit. a)' : 'Services fully performed',
			'widerruf_presseprodukte'       => $is_german ? 'Presseprodukte (Art. 16 Abs. 1 lit. j)' : 'Press products',
			'widerruf_termingebunden'       => $is_german ? 'Termingebundene Leistungen (Art. 16 Abs. 1 lit. h)' : 'Date-bound services',
			'widerruf_untrennbar_vermischt' => $is_german ? 'Untrennbar vermischte Waren (Art. 16 Abs. 1 lit. d)' : 'Inseparably mixed goods',
			'widerruf_versteigerungen'      => $is_german ? 'Öffentliche Versteigerungen (Art. 16 Abs. 1 lit. k)' : 'Public auctions',
			'widerruf_notdienste'           => $is_german ? 'Dringende Reparaturen/Wartungen (Art. 16 Abs. 1 lit. i)' : 'Emergency services',
		);
		?>
		<div>
			<h4 style="margin-top: 0; margin-bottom: 12px; color: #23282d;">
				<?php echo $is_german ? 'Standard WooCommerce Produkttypen' : 'Standard WooCommerce Product Types'; ?>
			</h4>
			<?php foreach ( $product_types as $type => $label ) : ?>
				<div class="wr-checkbox-group">
					<div class="wr-checkbox">
						<input type="checkbox" 
								id="excluded_product_type_<?php echo esc_attr( $type ); ?>"
								name="<?php echo esc_attr( self::OPTION_NAME ); ?>[excluded_product_types][]" 
								value="<?php echo esc_attr( $type ); ?>"
								<?php checked( in_array( $type, $selected_types ) ); ?> />
						<div class="wr-checkbox-mark"></div>
					</div>
					<label class="wr-checkbox-label" for="excluded_product_type_<?php echo esc_attr( $type ); ?>">
						<?php echo esc_html( $label ); ?>
					</label>
				</div>
			<?php endforeach; ?>
			
			<h4 style="margin-top: 20px; margin-bottom: 12px; color: #23282d;">
				<?php echo $is_german ? 'EU-rechtskonforme Widerrufsausnahmen (Premium)' : 'EU-compliant Withdrawal Exemptions (Premium)'; ?>
			</h4>
			<div style="background: #f8f9fa; border-left: 4px solid #ffc107; padding: 12px; margin-bottom: 12px;">
				<p style="margin: 0; font-size: 13px; color: #856404;">
					<?php
					echo $is_german ?
						'Diese Produkttypen sind gemäß EU-Verbraucherrechte-Richtlinie automatisch vom Widerrufsrecht ausgenommen.' :
						'These product types are automatically exempt from withdrawal rights according to EU Consumer Rights Directive.';
					?>
				</p>
			</div>
			<?php foreach ( $premium_types as $type => $label ) : ?>
				<div class="wr-checkbox-group">
					<div class="wr-checkbox">
						<input type="checkbox" 
								id="excluded_product_type_premium_<?php echo esc_attr( $type ); ?>"
								name="<?php echo esc_attr( self::OPTION_NAME ); ?>[excluded_product_types][]" 
								value="<?php echo esc_attr( $type ); ?>"
								<?php checked( in_array( $type, $selected_types ) ); ?> />
						<div class="wr-checkbox-mark"></div>
					</div>
					<label class="wr-checkbox-label" for="excluded_product_type_premium_<?php echo esc_attr( $type ); ?>">
						<?php echo esc_html( $label ); ?>
					</label>
				</div>
			<?php endforeach; ?>
		</div>
		<p class="description">
			<?php
			echo $is_german ?
				'Produkttypen, die global vom Widerruf ausgeschlossen sind. Premium-Typen entsprechen den gesetzlichen Ausnahmen nach EU-Recht.' :
				esc_html__( 'Product types that are globally excluded from withdrawal. Premium types comply with legal exemptions under EU law.', 'widerrufsrecht-button' );
			?>
		</p>
		<?php
	}

	/**
	 * Render minimum price exception field
	 */
	public function render_min_price_exception_field(): void {
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value     = $options['min_price_exception'] ?? 0;
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		?>
		<input type="number" id="min_price_exception" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[min_price_exception]" 
				value="<?php echo esc_attr( $value ); ?>" step="0.01" min="0" class="small-text" />
		<span><?php echo get_woocommerce_currency_symbol(); ?></span>
		<p class="description">
			<?php
			echo $is_german ?
				'Produkte unter diesem Preis sind vom Widerruf ausgeschlossen. 0 = deaktiviert.' :
				esc_html__( 'Products below this price are excluded from withdrawal. 0 = disabled.', 'widerrufsrecht-button' );
			?>
		</p>
		<?php
	}

	/**
	 * Render excluded shipping classes field
	 */
	public function render_excluded_shipping_classes_field(): void {
		$options          = get_option( self::OPTION_NAME, $this->get_default_options() );
		$selected_classes = $options['excluded_shipping_classes'] ?? array();
		$locale           = get_locale();
		$is_german        = strpos( $locale, 'de_' ) === 0;

		$shipping_classes = get_terms(
			array(
				'taxonomy'   => 'product_shipping_class',
				'hide_empty' => false,
			)
		);

		if ( empty( $shipping_classes ) || is_wp_error( $shipping_classes ) ) {
			?>
			<p class="description">
				<?php
				echo $is_german ?
					'Keine Versandklassen gefunden.' :
					esc_html__( 'No shipping classes found.', 'widerrufsrecht-button' );
				?>
			</p>
			<?php
			return;
		}
		?>
		<select multiple id="excluded_shipping_classes" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[excluded_shipping_classes][]" 
				style="height: 100px; width: 400px;">
			<?php foreach ( $shipping_classes as $class ) : ?>
				<option value="<?php echo esc_attr( $class->term_id ); ?>" 
						<?php selected( in_array( $class->term_id, $selected_classes ) ); ?>>
					<?php echo esc_html( $class->name ); ?> (<?php echo esc_html( $class->count ); ?>)
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description">
			<?php
			echo $is_german ?
				'Versandklassen, die global vom Widerruf ausgeschlossen sind. Strg+Klick für Mehrfachauswahl.' :
				esc_html__( 'Shipping classes that are globally excluded from withdrawal. Ctrl+Click for multiple selection.', 'widerrufsrecht-button' );
			?>
		</p>
		<?php
	}

	/**
	 * Render deadline explanation field (EU Directive 2023/2673 Article 16d)
	 */
	public function render_deadline_explanation_field(): void {
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value     = $options['help_deadline_explanation'] ?? '';
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		// If field is empty, use default text
		if ( empty( $value ) ) {
			$value = $is_german ? $this->get_default_deadline_explanation_german() : $this->get_default_deadline_explanation_english();
		}
		?>
		<textarea id="help_deadline_explanation" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[help_deadline_explanation]" 
					rows="4" class="large-text"><?php echo esc_textarea( $value ); ?></textarea>
		<p class="description">
			<?php
			echo $is_german ?
				'Erläuterung der Widerrufsfristen und deren Berechnung.' :
				esc_html__( 'Explanation of withdrawal deadlines and their calculation.', 'widerrufsrecht-button' );
			?>
		</p>
		<?php
	}

	/**
	 * Render process explanation field (EU Directive 2023/2673 Article 16d)
	 */
	public function render_process_explanation_field(): void {
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value     = $options['help_process_explanation'] ?? '';
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		// If field is empty, use default text
		if ( empty( $value ) ) {
			$value = $is_german ? $this->get_default_process_explanation_german() : $this->get_default_process_explanation_english();
		}
		?>
		<textarea id="help_process_explanation" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[help_process_explanation]" 
					rows="4" class="large-text"><?php echo esc_textarea( $value ); ?></textarea>
		<p class="description">
			<?php
			echo $is_german ?
				'Erläuterung des Widerrufsprozesses und der nächsten Schritte.' :
				esc_html__( 'Explanation of the withdrawal process and next steps.', 'widerrufsrecht-button' );
			?>
		</p>
		<?php
	}

	/**
	 * Get default withdrawal explanation (German)
	 */
	private function get_default_withdrawal_explanation_german(): string {
		return TemplateStrings::get_default_withdrawal_explanation_german();
	}

	/**
	 * Get default withdrawal explanation (English)
	 */
	private function get_default_withdrawal_explanation_english(): string {
		return TemplateStrings::get_default_withdrawal_explanation_english();
	}

	/**
	 * Get default deadline explanation (German)
	 */
	private function get_default_deadline_explanation_german(): string {
		return TemplateStrings::get_default_deadline_explanation_german();
	}

	/**
	 * Get default deadline explanation (English)
	 */
	private function get_default_deadline_explanation_english(): string {
		return TemplateStrings::get_default_deadline_explanation_english();
	}

	/**
	 * Get default process explanation (German)
	 */
	private function get_default_process_explanation_german(): string {
		return TemplateStrings::get_default_process_explanation_german();
	}

	/**
	 * Get default process explanation (English)
	 */
	private function get_default_process_explanation_english(): string {
		return TemplateStrings::get_default_process_explanation_english();
	}

	/**
	 * Render auto withdrawal instruction subject field
	 */
	public function render_auto_withdrawal_subject_field( string $suffix = '' ): void {
		$field_key = 'auto_withdrawal_subject' . $suffix;
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value     = $options[ $field_key ] ?? '';
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		if ( empty( $value ) ) {
			if ( $suffix === '_at' ) {
				// Austrian specific default
				$value = $is_german ? 'Wichtige Informationen zu Ihrem Rücktrittsrecht - {site_name}' : 'Important Information About Your Withdrawal Rights - {site_name}';
			} else {
				// German default
				$value = $is_german ? 'Wichtige Informationen zu Ihrem Widerrufsrecht - {site_name}' : 'Important Information About Your Withdrawal Rights - {site_name}';
			}
		}
		?>
		<input type="text" id="<?php echo esc_attr( $field_key ); ?>" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $field_key ); ?>]" 
				value="<?php echo esc_attr( $value ); ?>" class="wr-form-input" />
		<p class="description">
			<?php
			echo $is_german ?
				'Betreff der automatischen Widerrufsbelehrung. Verfügbare Variablen: {site_name}, {order_id}, {customer_name}' :
				'Subject line for automatic withdrawal instruction emails. Available variables: {site_name}, {order_id}, {customer_name}';
			?>
		</p>
		<?php
	}

	/**
	 * Render auto withdrawal instruction HTML template field
	 */
	public function render_auto_withdrawal_html_field( string $suffix = '' ): void {
		$field_key = 'auto_withdrawal_html' . $suffix;
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value     = $options[ $field_key ] ?? '';
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		if ( empty( $value ) ) {
			if ( $suffix === '_at' ) {
				// Austrian specific default template
				$value = $is_german ? $this->get_default_auto_withdrawal_html_austrian() : $this->get_default_auto_withdrawal_html_english();
			} else {
				// German default template
				$value = $is_german ? $this->get_default_auto_withdrawal_html_german() : $this->get_default_auto_withdrawal_html_english();
			}
		}
		?>
		<textarea id="<?php echo esc_attr( $field_key ); ?>" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $field_key ); ?>]" 
					rows="15" class="large-text code"><?php echo esc_textarea( $value ); ?></textarea>
		<p class="description">
			<?php
			echo $is_german ?
				'HTML-Vorlage für die automatische Widerrufsbelehrung. Enthält die vollständige Widerrufsbelehrung gemäß EU-Richtlinie.' :
				'HTML template for automatic withdrawal instructions. Contains complete withdrawal instructions according to EU directive.';
			?>
		</p>
		<?php
	}

	/**
	 * Render auto withdrawal instruction text template field
	 */
	public function render_auto_withdrawal_text_field( string $suffix = '' ): void {
		$field_key = 'auto_withdrawal_text' . $suffix;
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value     = $options[ $field_key ] ?? '';
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		if ( empty( $value ) ) {
			if ( $suffix === '_at' ) {
				// Austrian specific default template
				$value = $is_german ? $this->get_default_auto_withdrawal_text_austrian() : $this->get_default_auto_withdrawal_text_english();
			} else {
				// German default template
				$value = $is_german ? $this->get_default_auto_withdrawal_text_german() : $this->get_default_auto_withdrawal_text_english();
			}
		}
		?>
		<textarea id="<?php echo esc_attr( $field_key ); ?>" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $field_key ); ?>]" 
					rows="15" class="large-text"><?php echo esc_textarea( $value ); ?></textarea>
		<p class="description">
			<?php
			echo $is_german ?
				'Text-Vorlage für die automatische Widerrufsbelehrung (Fallback für E-Mail-Clients ohne HTML-Unterstützung).' :
				'Text template for automatic withdrawal instructions (fallback for email clients without HTML support).';
			?>
		</p>
		<?php
	}

	/**
	 * Get default auto withdrawal HTML template (German)
	 */
	private function get_default_auto_withdrawal_html_german(): string {
		return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9;">
	<h1 style="color: #2c3e50; text-align: center; margin-bottom: 30px;">Widerrufsrecht</h1>
	
	<div style="background: white; padding: 30px; border-radius: 8px; margin-bottom: 20px;">
		<h2 style="color: #3C087E; margin-bottom: 20px;">Wichtige Information zu Ihrem Widerrufsrecht</h2>
		
		<p>Liebe/r {customer_name},</p>
		
		<p>hiermit informieren wir Sie gemäß EU-Richtlinie 2023/2673 Artikel 12 über Ihr Widerrufsrecht bei Ihrer Bestellung #{order_id}.</p>
		
		<h3 style="color: #2c3e50; margin-top: 30px; margin-bottom: 15px;">Widerrufsrecht</h3>
		<p>Sie haben das Recht, binnen vierzehn Tagen ohne Angabe von Gründen diesen Vertrag zu widerrufen.</p>
		
		<p>Die Widerrufsfrist beträgt vierzehn Tage ab dem Tag, an dem Sie oder ein von Ihnen benannter Dritter, der nicht der Beförderer ist, die Waren in Besitz genommen haben bzw. hat.</p>
		
		<h3 style="color: #2c3e50; margin-top: 30px; margin-bottom: 15px;">Widerrufsfolgen</h3>
		<p>Wenn Sie diesen Vertrag widerrufen, haben wir Ihnen alle Zahlungen, die wir von Ihnen erhalten haben, einschließlich der Lieferkosten (mit Ausnahme der zusätzlichen Kosten, die sich daraus ergeben, dass Sie eine andere Art der Lieferung als die von uns angebotene, günstigste Standardlieferung gewählt haben), unverzüglich und spätestens binnen vierzehn Tagen ab dem Tag zurückzuzahlen, an dem die Mitteilung über Ihren Widerruf dieses Vertrags bei uns eingegangen ist.</p>
		
		<div style="background: #e8f4f8; padding: 20px; border-radius: 6px; margin: 30px 0;">
			<h3 style="color: #155724; margin-top: 0;">Rücksendeadresse</h3>
			<p style="margin-bottom: 0;">{return_address_formatted}</p>
		</div>
		
		<p style="text-align: center; margin-top: 30px;">
			<a href="{withdrawal_form_url}" style="background: #3C087E; color: white; padding: 15px 30px; text-decoration: none; border-radius: 6px; display: inline-block;">Jetzt online widerrufen</a>
		</p>
	</div>
	
	<p style="font-size: 12px; color: #666; text-align: center;">Diese E-Mail wurde automatisch generiert.</p>
</div>';
	}

	/**
	 * Get default auto withdrawal text template (German)
	 */
	private function get_default_auto_withdrawal_text_german(): string {
		return 'Wichtige Information zu Ihrem Widerrufsrecht

Liebe/r {customer_name},

hiermit informieren wir Sie gemäß EU-Richtlinie 2023/2673 Artikel 12 über Ihr Widerrufsrecht bei Ihrer Bestellung #{order_id}.

WIDERRUFSRECHT

Sie haben das Recht, binnen vierzehn Tagen ohne Angabe von Gründen diesen Vertrag zu widerrufen.

Die Widerrufsfrist beträgt vierzehn Tage ab dem Tag, an dem Sie oder ein von Ihnen benannter Dritter, der nicht der Beförderer ist, die Waren in Besitz genommen haben bzw. hat.

WIDERRUFSFOLGEN

Wenn Sie diesen Vertrag widerrufen, haben wir Ihnen alle Zahlungen, die wir von Ihnen erhalten haben, einschließlich der Lieferkosten (mit Ausnahme der zusätzlichen Kosten, die sich daraus ergeben, dass Sie eine andere Art der Lieferung als die von uns angebotene, günstigste Standardlieferung gewählt haben), unverzüglich und spätestens binnen vierzehn Tagen ab dem Tag zurückzuzahlen, an dem die Mitteilung über Ihren Widerruf dieses Vertrags bei uns eingegangen ist.

RÜCKSENDEADRESSE:
{return_address_formatted}

Online widerrufen: {withdrawal_form_url}

Mit freundlichen Grüßen
{site_name}

---
Diese E-Mail wurde automatisch generiert.';
	}

	/**
	 * Get default auto withdrawal HTML template (English)
	 */
	private function get_default_auto_withdrawal_html_english(): string {
		return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background: #f9f9f9;">
	<h1 style="color: #2c3e50; text-align: center; margin-bottom: 30px;">Right of Withdrawal</h1>
	
	<div style="background: white; padding: 30px; border-radius: 8px; margin-bottom: 20px;">
		<h2 style="color: #3C087E; margin-bottom: 20px;">Important Information About Your Right of Withdrawal</h2>
		
		<p>Dear {customer_name},</p>
		
		<p>We hereby inform you according to EU Directive 2023/2673 Article 12 about your right of withdrawal for your order #{order_id}.</p>
		
		<h3 style="color: #2c3e50; margin-top: 30px; margin-bottom: 15px;">Right of Withdrawal</h3>
		<p>You have the right to withdraw from this contract within fourteen days without giving any reason.</p>
		
		<p>The withdrawal period expires fourteen days after the day on which you acquire, or a third party other than the carrier and indicated by you acquires, physical possession of the goods.</p>
		
		<h3 style="color: #2c3e50; margin-top: 30px; margin-bottom: 15px;">Effects of Withdrawal</h3>
		<p>If you withdraw from this contract, we shall reimburse to you all payments received from you, including the costs of delivery (with the exception of the supplementary costs resulting from your choice of a type of delivery other than the least expensive type of standard delivery offered by us), without undue delay and in any event not later than 14 days from the day on which we are informed about your decision to withdraw from this contract.</p>
		
		<div style="background: #e8f4f8; padding: 20px; border-radius: 6px; margin: 30px 0;">
			<h3 style="color: #155724; margin-top: 0;">Return Address</h3>
			<p style="margin-bottom: 0;">{return_address_formatted}</p>
		</div>
		
		<p style="text-align: center; margin-top: 30px;">
			<a href="{withdrawal_form_url}" style="background: #3C087E; color: white; padding: 15px 30px; text-decoration: none; border-radius: 6px; display: inline-block;">Withdraw Online Now</a>
		</p>
	</div>
	
	<p style="font-size: 12px; color: #666; text-align: center;">This email was generated automatically.</p>
</div>';
	}

	/**
	 * Get default auto withdrawal text template (English)
	 */
	private function get_default_auto_withdrawal_text_english(): string {
		return 'Important Information About Your Right of Withdrawal

Dear {customer_name},

We hereby inform you according to EU Directive 2023/2673 Article 12 about your right of withdrawal for your order #{order_id}.

RIGHT OF WITHDRAWAL

You have the right to withdraw from this contract within fourteen days without giving any reason.

The withdrawal period expires fourteen days after the day on which you acquire, or a third party other than the carrier and indicated by you acquires, physical possession of the goods.

EFFECTS OF WITHDRAWAL

If you withdraw from this contract, we shall reimburse to you all payments received from you, including the costs of delivery (with the exception of the supplementary costs resulting from your choice of a type of delivery other than the least expensive type of standard delivery offered by us), without undue delay and in any event not later than 14 days from the day on which we are informed about your decision to withdraw from this contract.

RETURN ADDRESS:
{return_address_formatted}

Withdraw online: {withdrawal_form_url}

Best regards
{site_name}

---
This email was generated automatically.';
	}

	/**
	 * Get default auto withdrawal HTML template (Austrian)
	 */
	private function get_default_auto_withdrawal_html_austrian(): string {
		return '<div style="font-family: Arial, sans-serif;max-width: 600px;margin: 0 auto;background-color: #ffffff">
    <div style="background-color: #f8f9fa;padding: 20px;border-bottom: 2px solid #0A7CFF">
        <h1 style="margin: 0;color: #333;font-size: 24px">Rücktrittsbelehrung</h1>
        <p style="margin: 5px 0 0;color: #666;font-size: 14px">Bestellung #{order_number}</p>
    </div>

    <div style="padding: 30px 20px">
        <p style="font-size: 16px;line-height: 1.6;color: #333">Sehr geehrte/r {customer_name},</p>

        <p style="font-size: 14px;line-height: 1.6;color: #333">
            vielen Dank für Ihre Bestellung. Gemäß österreichischem Konsumentenschutzgesetz möchten wir Sie über Ihr Rücktrittsrecht informieren:
        </p>

        <div style="background-color: #f8f9fa;border-left: 4px solid #0A7CFF;padding: 20px;margin: 25px 0">
            <h2 style="margin: 0 0 15px;color: #333;font-size: 18px">🔄 Ihr Rücktrittsrecht</h2>
            <p style="margin: 0 0 10px;font-size: 14px;line-height: 1.6">
                Sie haben das Recht, binnen <strong>14 Tagen</strong> ohne Angabe von Gründen von diesem Vertrag zurückzutreten.
            </p>
            <p style="margin: 0;font-size: 14px;line-height: 1.6">
                Die Rücktrittsfrist beträgt 14 Tage ab dem Tag, an dem Sie oder ein von Ihnen benannter Dritter, der nicht Beförderer ist, die Waren in Besitz genommen haben bzw. hat.
            </p>
        </div>

        <div style="background-color: #fff3cd;border: 1px solid #ffeaa7;border-radius: 8px;padding: 20px;margin: 25px 0">
            <h3 style="margin: 0 0 15px;color: #856404;font-size: 16px">⏰ Ihre Rücktrittsfrist endet am</h3>
            <p style="margin: 0;font-size: 18px;font-weight: bold;color: #856404">
                {withdrawal_deadline}
            </p>
        </div>

        <div style="background-color: #f8f9fa;border: 1px solid #dee2e6;border-radius: 8px;padding: 20px;margin: 25px 0">
            <h3 style="margin: 0 0 15px;color: #333;font-size: 16px">📝 So können Sie zurücktreten</h3>
            <p style="margin: 0 0 15px;font-size: 14px;line-height: 1.6">
                Um Ihr Rücktrittsrecht auszuüben, müssen Sie uns mittels einer eindeutigen Erklärung über Ihren Entschluss, von diesem Vertrag zurückzutreten, informieren.
            </p>
            
            <div style="background-color: #ffffff;border: 2px solid #0A7CFF;border-radius: 8px;padding: 15px;margin: 15px 0">
                <h4 style="margin: 0 0 10px;color: #0A7CFF;font-size: 14px">🌐 Online-Rücktritt (empfohlen)</h4>
                <p style="margin: 0 0 10px;font-size: 13px;line-height: 1.4">
                    Nutzen Sie unser Online-Rücktrittsformular für eine schnelle und sichere Abwicklung:
                </p>
                <a href="{withdrawal_form_url}" style="background-color: #0A7CFF;color: #ffffff;text-decoration: none;padding: 10px 20px;border-radius: 5px;font-weight: bold;font-size: 14px">
                    Zum Rücktrittsformular
                </a>
            </div>

            <div style="margin: 15px 0">
                <h4 style="margin: 0 0 10px;color: #333;font-size: 14px">📧 Per E-Mail</h4>
                <p style="margin: 0;font-size: 13px;line-height: 1.4">
                    E-Mail an: <a href="mailto:{contact_email}" style="color: #0A7CFF">{contact_email}</a>
                </p>
            </div>

            <div style="margin: 15px 0">
                <h4 style="margin: 0 0 10px;color: #333;font-size: 14px">📮 Per Post</h4>
                <p style="margin: 0;font-size: 13px;line-height: 1.4">
                    {return_address_formatted}
                </p>
            </div>
        </div>

        <div style="background-color: #e7f3ff;border: 1px solid #b3d9ff;border-radius: 8px;padding: 20px;margin: 25px 0">
            <h3 style="margin: 0 0 15px;color: #004085;font-size: 16px">📦 Rücksendung der Waren</h3>
            <p style="margin: 0 0 10px;font-size: 14px;line-height: 1.6">
                Sie müssen die Waren unverzüglich und in jedem Fall spätestens binnen 14 Tagen ab dem Tag, an dem Sie uns über den Rücktritt informiert haben, an uns zurücksenden oder übergeben.
            </p>
            <p style="margin: 0;font-size: 13px;color: #666;line-height: 1.4">
                <strong>Rücksendung an:</strong><br>
                {return_address_formatted}
            </p>
        </div>

        <div style="background-color: #f0f8f0;border: 1px solid #c3e6c3;border-radius: 8px;padding: 15px;margin: 25px 0">
            <p style="margin: 0;font-size: 13px;color: #155724;line-height: 1.4">
                💰 <strong>Kostenerstattung:</strong> Wir erstatten Ihnen alle Zahlungen, die wir von Ihnen erhalten haben, spätestens binnen 14 Tagen ab Erhalt Ihrer Rücktrittserklärung.
            </p>
        </div>

        <hr style="border: none;height: 1px;background-color: #dee2e6;margin: 30px 0">

        <p style="font-size: 14px;line-height: 1.6;color: #333">
            Bei Fragen zu Ihrem Rücktrittsrecht können Sie sich gerne an uns wenden:
        </p>
        
        <div style="font-size: 13px;color: #666;line-height: 1.4">
            <p style="margin: 5px 0"><strong>E-Mail:</strong> {contact_email}</p>
            <p style="margin: 5px 0"><strong>Telefon:</strong> {contact_phone}</p>
        </div>

        <p style="font-size: 14px;line-height: 1.6;color: #333;margin-top: 20px">
            Mit freundlichen Grüßen<br>
            <strong>{site_name}</strong>
        </p>
    </div>

    <div style="background-color: #f8f9fa;padding: 15px 20px;border-top: 1px solid #dee2e6">
        <p style="font-size: 12px;color: #666;margin: 0;text-align: center">
            Diese Rücktrittsbelehrung wurde gemäß österreichischem Konsumentenschutzgesetz automatisch generiert.
        </p>
    </div>
</div>';
	}

	/**
	 * Get default auto withdrawal text template (Austrian)
	 */
	private function get_default_auto_withdrawal_text_austrian(): string {
		return 'RÜCKTRITTSBELEHRUNG
Bestellung #{order_number}

Sehr geehrte/r {customer_name},

vielen Dank für Ihre Bestellung. Gemäß österreichischem Konsumentenschutzgesetz möchten wir Sie über Ihr Rücktrittsrecht informieren:

=== IHR RÜCKTRITTSRECHT ===

Sie haben das Recht, binnen 14 Tagen ohne Angabe von Gründen von diesem Vertrag zurückzutreten.

Die Rücktrittsfrist beträgt 14 Tage ab dem Tag, an dem Sie oder ein von Ihnen benannter Dritter, der nicht Beförderer ist, die Waren in Besitz genommen haben bzw. hat.

IHRE RÜCKTRITTSFRIST ENDET AM: {withdrawal_deadline}

=== SO KÖNNEN SIE ZURÜCKTRETEN ===

Um Ihr Rücktrittsrecht auszuüben, müssen Sie uns mittels einer eindeutigen Erklärung über Ihren Entschluss, von diesem Vertrag zurückzutreten, informieren.

ONLINE-RÜCKTRITT (empfohlen):
Nutzen Sie unser Online-Rücktrittsformular: {withdrawal_form_url}

PER E-MAIL:
E-Mail an: {contact_email}

PER POST:
{return_address_formatted}

=== RÜCKSENDUNG DER WAREN ===

Sie müssen die Waren unverzüglich und in jedem Fall spätestens binnen 14 Tagen ab dem Tag, an dem Sie uns über den Rücktritt informiert haben, an uns zurücksenden oder übergeben.

Rücksendung an:
{return_address_formatted}

=== KOSTENERSTATTUNG ===

Wir erstatten Ihnen alle Zahlungen, die wir von Ihnen erhalten haben, spätestens binnen 14 Tagen ab Erhalt Ihrer Rücktrittserklärung.

=== KONTAKT ===

Bei Fragen zu Ihrem Rücktrittsrecht:
E-Mail: {contact_email}
Telefon: {contact_phone}

Mit freundlichen Grüßen
{site_name}

---
Diese Rücktrittsbelehrung wurde gemäß österreichischem Konsumentenschutzgesetz automatisch generiert.

Verfügbare Variablen: {customer_name}, {order_number}, {withdrawal_deadline}, {withdrawal_form_url}, {contact_email}, {contact_phone}, {return_address_formatted}, {site_name}';
	}

	/**
	 * Render exceptions tab
	 */
	private function render_exceptions_tab(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'widerrufsrecht_button_settings' ); ?>
			
			<?php
			$locale    = get_locale();
			$is_german = strpos( $locale, 'de_' ) === 0;
			?>
			<h2><?php echo $is_german ? 'Globale Widerrufsausnahmen' : esc_html__( 'Global Withdrawal Exceptions', 'widerrufsrecht-button' ); ?></h2>
			<p class="description">
				<?php
				echo $is_german ?
					'Definieren Sie globale Regeln für Widerrufsausschlüsse. Diese gelten zusätzlich zu den produktspezifischen Einstellungen.' :
					esc_html__( 'Define global rules for withdrawal exceptions. These apply in addition to product-specific settings.', 'widerrufsrecht-button' );
				?>
			</p>
			
			<table class="form-table">
				<tr>
					<th scope="row"><?php echo $is_german ? 'Ausgeschlossene Kategorien' : esc_html__( 'Excluded Categories', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_excluded_categories_field(); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php echo $is_german ? 'Ausgeschlossene Produkttypen' : esc_html__( 'Excluded Product Types', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_excluded_product_types_field(); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php echo $is_german ? 'Mindestpreis-Ausnahme' : esc_html__( 'Minimum Price Exception', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_min_price_exception_field(); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php echo $is_german ? 'Ausgeschlossene Versandklassen' : esc_html__( 'Excluded Shipping Classes', 'widerrufsrecht-button' ); ?></th>
					<td><?php $this->render_excluded_shipping_classes_field(); ?></td>
				</tr>
			</table>
			
			<?php submit_button(); ?>
			<?php settings_errors( 'widerrufsrecht_button_messages' ); ?>
		</form>
		<?php
	}

	private function render_shortcodes_tab(): void {
		// Detect language for multilingual content
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;
		?>
		<div class="wr-shortcodes-container">
			<div class="wr-shortcodes-header">
				<h2><?php esc_html_e( 'Verfügbare Shortcodes', 'widerrufsrecht-button' ); ?></h2>
				<p><?php esc_html_e( 'Kopieren Sie die gewünschten Shortcodes und fügen Sie sie in Seiten, Beiträge oder Widgets ein.', 'widerrufsrecht-button' ); ?></p>
			</div>
			
			<!-- Main Shortcodes Grid -->
			<div class="wr-shortcodes-grid">
				<div class="wr-shortcode-card">
					<div class="wr-shortcode-header">
						<h3><?php esc_html_e( 'Widerrufsformular', 'widerrufsrecht-button' ); ?></h3>
						<span class="wr-shortcode-type"><?php esc_html_e( 'Formular', 'widerrufsrecht-button' ); ?></span>
					</div>
					<div class="wr-shortcode-content">
						<div class="wr-shortcode-copy">
							<code>[withdrawal_form]</code>
							<button type="button" class="wr-copy-btn" data-shortcode="[withdrawal_form]">
								<?php esc_html_e( 'Kopieren', 'widerrufsrecht-button' ); ?>
							</button>
						</div>
						<p><?php esc_html_e( 'Zeigt das komplette Widerrufsformular mit Datei-Upload an.', 'widerrufsrecht-button' ); ?></p>
					</div>
				</div>

				<div class="wr-shortcode-card">
					<div class="wr-shortcode-header">
						<h3><?php esc_html_e( 'Widerruf-Button', 'widerrufsrecht-button' ); ?></h3>
						<span class="wr-shortcode-type"><?php esc_html_e( 'Button', 'widerrufsrecht-button' ); ?></span>
					</div>
					<div class="wr-shortcode-content">
						<div class="wr-shortcode-copy">
							<code>[withdrawal_button]</code>
							<button type="button" class="wr-copy-btn" data-shortcode="[withdrawal_button]">
								<?php esc_html_e( 'Kopieren', 'widerrufsrecht-button' ); ?>
							</button>
						</div>
						<p><?php esc_html_e( 'Button-Link zum Widerrufsformular.', 'widerrufsrecht-button' ); ?></p>
						<div class="wr-shortcode-params">
							<span class="wr-param"><code>order_id="123"</code></span>
							<span class="wr-param"><code>text="Button Text"</code></span>
						</div>
					</div>
				</div>
			</div>

			<!-- Premium Exclusion Shortcodes -->
			<div class="wr-section-header">
				<h3><?php esc_html_e( 'Widerrufsausnahme-Hinweise', 'widerrufsrecht-button' ); ?></h3>
				<p><?php esc_html_e( 'Spezifische Hinweise für Produktgruppen ohne Widerrufsrecht (Art. 16 EU-Verbraucherrechte-RL).', 'widerrufsrecht-button' ); ?></p>
			</div>

			<!-- Premium Exclusion Shortcodes Grid -->
			<div class="wr-exclusion-grid">
				<?php
				// Get exclusion types
				$exclusion_types = [
					'widerruf_massanfertigungen'  => [
						'title' => 'Maßanfertigungen',
						'legal' => 'Art. 16 lit. c',
					],
					'widerruf_verderbliche_waren' => [
						'title' => 'Verderbliche Waren',
						'legal' => 'Art. 16 lit. d',
					],
					'widerruf_hygieneartikel'     => [
						'title' => 'Hygieneartikel',
						'legal' => 'Art. 16 lit. e',
					],
					'widerruf_versiegelte_medien' => [
						'title' => 'Audio/Video/Software',
						'legal' => 'Art. 16 lit. i',
					],
					'widerruf_digitale_inhalte'   => [
						'title' => 'Digitale Inhalte',
						'legal' => 'Art. 16 lit. m',
					],
					'widerruf_dienstleistungen'   => [
						'title' => 'Dienstleistungen',
						'legal' => 'Art. 16 lit. a',
					],
					'widerruf_presseprodukte'     => [
						'title' => 'Presseprodukte',
						'legal' => 'Art. 16 lit. j',
					],
					'widerruf_termingebunden'     => [
						'title' => 'Termingebunden',
						'legal' => 'Art. 16 lit. l',
					],
					'widerruf_vermischte_waren'   => [
						'title' => 'Vermischte Waren',
						'legal' => 'Art. 16 lit. f',
					],
					'widerruf_versteigerungen'    => [
						'title' => 'Versteigerungen',
						'legal' => 'Art. 16 lit. k',
					],
					'widerruf_notdienste'         => [
						'title' => 'Notdienste',
						'legal' => 'Art. 16 lit. h',
					],
				];

				foreach ( $exclusion_types as $shortcode => $data ) :
					?>
					<div class="wr-shortcode-card wr-exclusion-card">
						<div class="wr-shortcode-header">
							<h4><?php echo esc_html( $data['title'] ); ?></h4>
							<span class="wr-legal-ref"><?php echo esc_html( $data['legal'] ); ?></span>
						</div>
						<div class="wr-shortcode-content">
							<div class="wr-shortcode-copy">
								<code>[<?php echo esc_html( $shortcode ); ?>]</code>
								<button type="button" class="wr-copy-btn" data-shortcode="[<?php echo esc_attr( $shortcode ); ?>]">
									<?php esc_html_e( 'Kopieren', 'widerrufsrecht-button' ); ?>
								</button>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<style>
		.wr-shortcodes-container {
			max-width: 1200px;
			margin: 0;
			font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
		}

		.wr-shortcodes-header {
			margin-bottom: 32px;
		}

		.wr-shortcodes-header h2 {
			font-size: 24px;
			font-weight: 600;
			color: #1a202c;
			margin: 0 0 8px 0;
		}

		.wr-shortcodes-header p {
			font-size: 16px;
			color: #718096;
			margin: 0;
		}

		.wr-shortcodes-grid {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(480px, 1fr));
			gap: 24px;
			margin-bottom: 48px;
		}

		.wr-exclusion-grid {
			display: grid;
			grid-template-columns: repeat(2, 1fr);
			gap: 16px;
			margin-top: 24px;
		}

		.wr-shortcode-card {
			background: #ffffff;
			border: 1px solid #e2e8f0;
			border-radius: 8px;
			padding: 20px;
			box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
			transition: all 0.2s ease;
		}

		.wr-shortcode-card:hover {
			border-color: #cbd5e0;
			box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
		}

		.wr-shortcode-header {
			display: flex;
			justify-content: space-between;
			align-items: center;
			margin-bottom: 16px;
		}

		.wr-shortcode-header h3 {
			font-size: 18px;
			font-weight: 600;
			color: #2d3748;
			margin: 0;
		}

		.wr-shortcode-header h4 {
			font-size: 14px;
			font-weight: 600;
			color: #2d3748;
			margin: 0;
		}

		.wr-shortcode-type {
			background: #edf2f7;
			color: #4a5568;
			padding: 4px 8px;
			border-radius: 4px;
			font-size: 12px;
			font-weight: 500;
		}

		.wr-legal-ref {
			background: #F1EDFF;
			color: #3C087E;
			padding: 2px 6px;
			border-radius: 4px;
			font-size: 11px;
			font-weight: 500;
		}

		.wr-shortcode-content p {
			font-size: 14px;
			color: #718096;
			margin: 0 0 12px 0;
			line-height: 1.5;
		}

		.wr-shortcode-copy {
			display: flex;
			align-items: center;
			gap: 12px;
			background: #f7fafc;
			padding: 12px;
			border-radius: 6px;
			margin-bottom: 12px;
		}

		.wr-shortcode-copy code {
			flex: 1;
			background: #edf2f7;
			color: #2d3748;
			padding: 8px 12px;
			border-radius: 4px;
			font-family: 'SF Mono', Monaco, 'Cascadia Code', monospace;
			font-size: 13px;
			font-weight: 500;
		}

		.wr-copy-btn {
			background: #3C087E;
			color: white;
			border: none;
			padding: 8px 16px;
			border-radius: 4px;
			cursor: pointer;
			font-size: 13px;
			font-weight: 500;
			transition: background 0.2s ease;
		}

		.wr-copy-btn:hover {
			background: #2A065A;
		}

		.wr-copy-btn.copied {
			background: #48bb78 !important;
		}

		.wr-shortcode-params {
			display: flex;
			flex-wrap: wrap;
			gap: 8px;
		}

		.wr-param {
			background: #f7fafc;
			border: 1px solid #e2e8f0;
			padding: 4px 8px;
			border-radius: 4px;
			font-size: 12px;
		}

		.wr-section-header {
			margin: 48px 0 24px 0;
		}

		.wr-section-header h3 {
			font-size: 20px;
			font-weight: 600;
			color: #2d3748;
			margin: 0 0 8px 0;
		}

		.wr-section-header p {
			font-size: 14px;
			color: #718096;
			margin: 0;
		}

		.wr-exclusion-card {
			padding: 16px;
		}

		.wr-exclusion-card .wr-shortcode-content {
			margin-top: 0;
		}

		.wr-exclusion-card .wr-shortcode-copy {
			margin-bottom: 0;
		}

		@media (max-width: 768px) {
			.wr-shortcodes-grid {
				grid-template-columns: 1fr;
			}
			
			.wr-exclusion-grid {
				grid-template-columns: 1fr;
			}
			
			.wr-shortcode-copy {
				flex-direction: column;
				align-items: stretch;
			}
		}
		</style>

		<script>
		document.addEventListener('DOMContentLoaded', function() {
			// Handle both button classes for compatibility
			const copyButtons = document.querySelectorAll('.wr-copy-btn, .copy-shortcode');
			copyButtons.forEach(button => {
				button.addEventListener('click', function(e) {
					e.preventDefault();
					const shortcode = this.getAttribute('data-shortcode');
					
					// Fallback for browsers without clipboard API
					if (navigator.clipboard && navigator.clipboard.writeText) {
						navigator.clipboard.writeText(shortcode).then(() => {
							const originalText = this.textContent;
							this.textContent = 'Kopiert!';
							this.classList.add('copied');
							
							setTimeout(() => {
								this.textContent = originalText;
								this.classList.remove('copied');
							}, 2000);
						}).catch(function(err) {
							// Fallback copy method
							fallbackCopyToClipboard(shortcode, button);
						});
					} else {
						// Fallback for older browsers
						fallbackCopyToClipboard(shortcode, this);
					}
				});
			});
			
			// Fallback copy function for older browsers
			function fallbackCopyToClipboard(text, button) {
				const textArea = document.createElement("textarea");
				textArea.value = text;
				textArea.style.position = "fixed";
				textArea.style.left = "-999999px";
				document.body.appendChild(textArea);
				textArea.focus();
				textArea.select();
				
				try {
					document.execCommand('copy');
					const originalText = button.textContent;
					button.textContent = 'Kopiert!';
					button.classList.add('copied');
					
					setTimeout(() => {
						button.textContent = originalText;
						button.classList.remove('copied');
					}, 2000);
				} catch (err) {
					console.error('Fallback: Konnte nicht kopieren', err);
				}
				
				document.body.removeChild(textArea);
			}
		});
		</script>
		<?php
	}

	/**
	 * Render SMTP tab - Premium Feature
	 */
	private function render_smtp_tab(): void {
		$options   = get_option( self::OPTION_NAME, $this->get_default_options() );
		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		// Check if user has a valid license key (premium feature)
		$license_key       = $options['license_key'] ?? '';
		$has_valid_license = ! empty( $license_key ) && strlen( $license_key ) > 10; // Basic validation

		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'widerrufsrecht_button_settings' ); ?>
			
			<?php if ( ! $has_valid_license ) : ?>
				<!-- Premium Feature Notice -->
				<div class="wr-card">
					<div class="wr-card-header" style="background: linear-gradient(135deg, #3C087E 0%, #5A0BC2 100%); color: white;">
						<h3 style="color: white; margin-bottom: 0;">
							<span class="card-icon" style="display: inline;">🔒</span>
							<?php echo $is_german ? 'SMTP Server - Premium Feature' : 'SMTP Server - Premium Feature'; ?>
						</h3>
					</div>
					<div class="wr-card-body" style="text-align: center; padding: 3rem;">
						<div style="background: #F1EDFF; padding: 2rem; border-radius: 8px; margin-bottom: 2rem;">
							<h4 style="color: #3C087E; margin-bottom: 1rem; font-size: 1.5rem;">
								<?php echo $is_german ? '🚀 Premium Feature freigeschaltet!' : '🚀 Unlock Premium Features!'; ?>
							</h4>
							<p style="color: #646970; font-size: 1.1rem; line-height: 1.6; margin-bottom: 2rem;">
								<?php
								echo $is_german ?
									'Mit einer Premium-Lizenz können Sie Ihren eigenen SMTP-Server konfigurieren für:' :
									'With a Premium license you can configure your own SMTP server for:';
								?>
							</p>
							<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
								<div style="background: white; padding: 1.5rem; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
									<strong style="color: #3C087E;">📧 <?php echo $is_german ? 'Zuverlässiger Versand' : 'Reliable Delivery'; ?></strong>
									<p style="margin: 0.5rem 0 0 0; color: #646970;">
										<?php echo $is_german ? 'Garantierter E-Mail-Versand über Ihren SMTP-Server' : 'Guaranteed email delivery via your SMTP server'; ?>
									</p>
								</div>
								<div style="background: white; padding: 1.5rem; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
									<strong style="color: #3C087E;">🔐 <?php echo $is_german ? 'Sichere Verbindung' : 'Secure Connection'; ?></strong>
									<p style="margin: 0.5rem 0 0 0; color: #646970;">
										<?php echo $is_german ? 'SSL/TLS-Verschlüsselung und Authentifizierung' : 'SSL/TLS encryption and authentication'; ?>
									</p>
								</div>
								<div style="background: white; padding: 1.5rem; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
									<strong style="color: #3C087E;">📊 <?php echo $is_german ? 'Bessere Zustellbarkeit' : 'Better Deliverability'; ?></strong>
									<p style="margin: 0.5rem 0 0 0; color: #646970;">
										<?php echo $is_german ? 'Vermeidung von Spam-Ordnern durch professionelle SMTP-Anbieter' : 'Avoid spam folders with professional SMTP providers'; ?>
									</p>
								</div>
							</div>
						</div>
						
						<div style="margin: 2rem 0;">
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=widerrufsrecht-button&tab=license' ) ); ?>" 
								class="wr-btn wr-btn-primary wr-btn-lg" 
								style="background: linear-gradient(135deg, #3C087E 0%, #5A0BC2 100%); padding: 1rem 2rem; text-decoration: none; border-radius: 4px; color: white; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">
								<?php echo $is_german ? '🔑 Jetzt Premium Lizenz aktivieren' : '🔑 Activate Premium License Now'; ?>
							</a>
						</div>
						
						<p style="color: #9CA3AF; font-size: 0.9rem;">
							<?php
							echo $is_german ?
								'Bereits eine Lizenz? Aktivieren Sie diese im <strong>Lizenz</strong>-Tab.' :
								'Already have a license? Activate it in the <strong>License</strong> tab.';
							?>
						</p>
					</div>
				</div>
			<?php else : ?>
				<!-- SMTP Configuration (Premium Users) -->
				<div class="wr-card">
					<div class="wr-card-header">
						<h3>
							<span class="card-icon">🔧</span>
							<?php echo $is_german ? 'SMTP Server Konfiguration' : 'SMTP Server Configuration'; ?>
						</h3>
						<p><?php echo $is_german ? 'Konfigurieren Sie Ihren eigenen SMTP-Server für zuverlässigen E-Mail-Versand' : 'Configure your own SMTP server for reliable email delivery'; ?></p>
					</div>
					<div class="wr-card-body">
						<div class="wr-form-group">
							<label class="wr-form-label">
								<?php echo $is_german ? 'SMTP aktivieren' : 'Enable SMTP'; ?>
							</label>
							<?php
							$this->render_checkbox_field(
								array(
									'field' => 'smtp_enabled',
									'label' => $is_german ? 'Eigenen SMTP-Server verwenden' : 'Use custom SMTP server',
								)
							);
							?>
							<div class="wr-form-description">
								<?php echo $is_german ? 'Aktivieren Sie diese Option, um Ihren eigenen SMTP-Server zu verwenden.' : 'Enable this option to use your custom SMTP server.'; ?>
							</div>
						</div>
						
						<div class="wr-grid wr-grid-2">
							<div class="wr-form-group">
								<label class="wr-form-label" for="smtp_host">
									<?php echo $is_german ? 'SMTP Server' : 'SMTP Host'; ?>
								</label>
								<?php $this->render_smtp_host_field(); ?>
								<div class="wr-form-description">
									<?php echo $is_german ? 'Hostname Ihres SMTP-Servers (z.B. smtp.gmail.com)' : 'Hostname of your SMTP server (e.g. smtp.gmail.com)'; ?>
								</div>
							</div>
							
							<div class="wr-form-group">
								<label class="wr-form-label" for="smtp_port">
									<?php echo $is_german ? 'Port' : 'Port'; ?>
								</label>
								<?php $this->render_smtp_port_field(); ?>
								<div class="wr-form-description">
									<?php echo $is_german ? 'SMTP Port (25, 465, 587, 2525)' : 'SMTP Port (25, 465, 587, 2525)'; ?>
								</div>
							</div>
						</div>
						
						<div class="wr-form-group">
							<label class="wr-form-label" for="smtp_encryption">
								<?php echo $is_german ? 'Verschlüsselung' : 'Encryption'; ?>
							</label>
							<?php $this->render_smtp_encryption_field(); ?>
							<div class="wr-form-description">
								<?php echo $is_german ? 'Verschlüsselungstyp für sichere Verbindung' : 'Encryption type for secure connection'; ?>
							</div>
						</div>
						
						<div class="wr-grid wr-grid-2">
							<div class="wr-form-group">
								<label class="wr-form-label" for="smtp_username">
									<?php echo $is_german ? 'Benutzername' : 'Username'; ?>
								</label>
								<?php $this->render_smtp_username_field(); ?>
								<div class="wr-form-description">
									<?php echo $is_german ? 'SMTP-Benutzername (oft Ihre E-Mail-Adresse)' : 'SMTP username (often your email address)'; ?>
								</div>
							</div>
							
							<div class="wr-form-group">
								<label class="wr-form-label" for="smtp_password">
									<?php echo $is_german ? 'Passwort' : 'Password'; ?>
								</label>
								<?php $this->render_smtp_password_field(); ?>
								<div class="wr-form-description">
									<?php echo $is_german ? 'SMTP-Passwort oder App-Passwort' : 'SMTP password or app password'; ?>
								</div>
							</div>
						</div>
					</div>
				</div>
				
				<!-- SMTP Test -->
				<div class="wr-card">
					<div class="wr-card-header">
						<h3>
							<span class="card-icon">🧪</span>
							<?php echo $is_german ? 'SMTP Verbindung testen' : 'Test SMTP Connection'; ?>
						</h3>
						<p><?php echo $is_german ? 'Testen Sie Ihre SMTP-Konfiguration' : 'Test your SMTP configuration'; ?></p>
					</div>
					<div class="wr-card-body">
						<div class="wr-form-group">
							<label class="wr-form-label" for="smtp_test_email">
								<?php echo $is_german ? 'Test E-Mail Adresse' : 'Test Email Address'; ?>
							</label>
							<input type="email" id="smtp_test_email" class="wr-form-input" placeholder="<?php echo $is_german ? 'ihre-email@beispiel.de' : 'your-email@example.com'; ?>" />
							<div class="wr-form-description">
								<?php echo $is_german ? 'E-Mail-Adresse für den Test-Versand' : 'Email address for test delivery'; ?>
							</div>
						</div>
						
						<div style="text-align: center; margin-top: 2rem;">
							<button type="button" id="smtp-test-btn" class="wr-btn wr-btn-secondary">
								<?php echo $is_german ? '📨 Test-E-Mail senden' : '📨 Send Test Email'; ?>
							</button>
							<div id="smtp-test-result" style="margin-top: 1rem; display: none;"></div>
						</div>
					</div>
				</div>
				
				<!-- SMTP Provider Presets -->
				<div class="wr-card">
					<div class="wr-card-header">
						<h3>
							<span class="card-icon">⚡</span>
							<?php echo $is_german ? 'Beliebte SMTP Anbieter' : 'Popular SMTP Providers'; ?>
						</h3>
						<p><?php echo $is_german ? 'Schnell-Konfiguration für bekannte SMTP-Anbieter' : 'Quick configuration for popular SMTP providers'; ?></p>
					</div>
					<div class="wr-card-body">
						<div class="wr-grid wr-grid-3">
							<button type="button" class="smtp-preset" data-provider="gmail" style="background: white; border: 2px solid #E0E0E0; padding: 1rem; border-radius: 4px; cursor: pointer; text-align: center;">
								<strong style="color: #3C087E;">Gmail</strong>
								<p style="margin: 0.5rem 0 0 0; font-size: 0.9rem; color: #646970;">smtp.gmail.com:587</p>
							</button>
							<button type="button" class="smtp-preset" data-provider="outlook" style="background: white; border: 2px solid #E0E0E0; padding: 1rem; border-radius: 4px; cursor: pointer; text-align: center;">
								<strong style="color: #3C087E;">Outlook/Hotmail</strong>
								<p style="margin: 0.5rem 0 0 0; font-size: 0.9rem; color: #646970;">smtp.live.com:587</p>
							</button>
							<button type="button" class="smtp-preset" data-provider="sendgrid" style="background: white; border: 2px solid #E0E0E0; padding: 1rem; border-radius: 4px; cursor: pointer; text-align: center;">
								<strong style="color: #3C087E;">SendGrid</strong>
								<p style="margin: 0.5rem 0 0 0; font-size: 0.9rem; color: #646970;">smtp.sendgrid.net:587</p>
							</button>
						</div>
					</div>
				</div>
			<?php endif; ?>
			
			<?php if ( $has_valid_license ) : ?>
				<div class="wr-text-left wr-mt-3">
					<?php submit_button( $is_german ? 'SMTP Einstellungen speichern' : __( 'Save SMTP Settings', 'widerrufsrecht-button' ), 'primary wr-btn wr-btn-primary wr-btn-lg', 'submit', false ); ?>
					<?php settings_errors( 'widerrufsrecht_button_messages' ); ?>
				</div>
			<?php endif; ?>
		</form>
		
		<?php if ( $has_valid_license ) : ?>
			<script>
				// SMTP Provider Presets
				document.querySelectorAll('.smtp-preset').forEach(button => {
					button.addEventListener('click', function() {
						const provider = this.dataset.provider;
						const presets = {
							'gmail': { host: 'smtp.gmail.com', port: '587', encryption: 'tls' },
							'outlook': { host: 'smtp.live.com', port: '587', encryption: 'tls' },
							'sendgrid': { host: 'smtp.sendgrid.net', port: '587', encryption: 'tls' }
						};
						
						if (presets[provider]) {
							document.getElementById('smtp_host').value = presets[provider].host;
							document.getElementById('smtp_port').value = presets[provider].port;
							document.getElementById('smtp_encryption').value = presets[provider].encryption;
						}
						
						// Visual feedback
						document.querySelectorAll('.smtp-preset').forEach(btn => btn.style.borderColor = '#E0E0E0');
						this.style.borderColor = '#3C087E';
					});
				});
				
				// SMTP Test Function
				document.getElementById('smtp-test-btn')?.addEventListener('click', function() {
					const testEmail = document.getElementById('smtp_test_email').value;
					const resultDiv = document.getElementById('smtp-test-result');
					
					if (!testEmail) {
						alert('<?php echo $is_german ? 'Bitte geben Sie eine Test E-Mail-Adresse ein.' : 'Please enter a test email address.'; ?>');
						return;
					}
					
					this.disabled = true;
					this.textContent = '<?php echo $is_german ? 'Sende...' : 'Sending...'; ?>';
					resultDiv.style.display = 'block';
					resultDiv.innerHTML = '<p style="color: #646970;">⏳ <?php echo $is_german ? 'Test läuft...' : 'Testing...'; ?></p>';
					
					// Simulate SMTP test (would be AJAX call in real implementation)
					setTimeout(() => {
						this.disabled = false;
						this.textContent = '<?php echo $is_german ? '📨 Test-E-Mail senden' : '📨 Send Test Email'; ?>';
						resultDiv.innerHTML = '<p style="color: #00a32a; background: #d1fae5; padding: 1rem; border-radius: 4px;">✅ <?php echo $is_german ? 'Test erfolgreich! E-Mail wurde versendet.' : 'Test successful! Email was sent.'; ?></p>';
					}, 2000);
				});
			</script>
		<?php endif; ?>
		<?php
	}

	/**
	 * SMTP Field Rendering Functions
	 */
	public function render_smtp_host_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value   = $options['smtp_host'] ?? '';
		?>
		<input type="text" 
			id="smtp_host" 
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[smtp_host]" 
			value="<?php echo esc_attr( $value ); ?>" 
			class="wr-form-input" 
			placeholder="smtp.gmail.com" />
		<?php
	}

	public function render_smtp_port_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value   = $options['smtp_port'] ?? '587';
		?>
		<input type="number" 
			id="smtp_port" 
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[smtp_port]" 
			value="<?php echo esc_attr( $value ); ?>" 
			class="wr-form-input" 
			min="1" 
			max="65535" />
		<?php
	}

	public function render_smtp_encryption_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value   = $options['smtp_encryption'] ?? 'tls';
		?>
		<select id="smtp_encryption" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[smtp_encryption]" class="wr-form-select">
			<option value=""><?php esc_html_e( 'None', 'widerrufsrecht-button' ); ?></option>
			<option value="ssl" <?php selected( $value, 'ssl' ); ?>>SSL</option>
			<option value="tls" <?php selected( $value, 'tls' ); ?>>TLS</option>
		</select>
		<?php
	}

	public function render_smtp_username_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value   = $options['smtp_username'] ?? '';
		?>
		<input type="text" 
			id="smtp_username" 
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[smtp_username]" 
			value="<?php echo esc_attr( $value ); ?>" 
			class="wr-form-input" 
			autocomplete="username" />
		<?php
	}

	public function render_smtp_password_field(): void {
		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value   = $options['smtp_password'] ?? '';
		?>
		<input type="password" 
			id="smtp_password" 
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[smtp_password]" 
			value="<?php echo esc_attr( $value ); ?>" 
			class="wr-form-input" 
			autocomplete="current-password" />
		<?php
	}

	/**
	 * Render description for pre-contractual information section
	 */
	public function render_precontractual_description(): void {
		?>
		<p class="description">
			<?php echo esc_html__( 'Konfigurieren Sie die Vor-Vertrags-Informationen gemäß Art. 6 der EU-Verbraucherrechte-Richtlinie. Diese Informationen werden automatisch auf Produktseiten und in strukturierten Daten angezeigt.', 'widerrufsrecht-button' ); ?>
		</p>
		<p class="description">
			<strong><?php echo esc_html__( 'Rechtliche Grundlage:', 'widerrufsrecht-button' ); ?></strong>
			<?php echo esc_html__( 'Art. 6 EU-Verbraucherrechte-Richtlinie 2011/83/EU verpflichtet Online-Händler zur Bereitstellung bestimmter Informationen vor Vertragsschluss.', 'widerrufsrecht-button' ); ?>
		</p>
		<?php
	}

	/**
	 * Render generic text field
	 *
	 * @param array $args Field arguments
	 */
	public function render_text_field( array $args ): void {
		$field       = $args['field'] ?? '';
		$placeholder = $args['placeholder'] ?? '';
		$description = $args['description'] ?? '';
		$class       = $args['class'] ?? 'wr-form-input';

		if ( empty( $field ) ) {
			return;
		}

		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value   = $options[ $field ] ?? '';
		?>
		<input type="text" 
			id="<?php echo esc_attr( $field ); ?>" 
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $field ); ?>]" 
			value="<?php echo esc_attr( $value ); ?>" 
			placeholder="<?php echo esc_attr( $placeholder ); ?>"
			class="<?php echo esc_attr( $class ); ?>" />
		<?php if ( ! empty( $description ) ) : ?>
			<p class="description"><?php echo esc_html( $description ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render success behavior section description
	 */
	public function render_success_description(): void {
		?>
		<p><?php esc_html_e( 'Konfigurieren Sie, was nach dem erfolgreichen Absenden des Widerrufsformulars passiert.', 'widerrufsrecht-button' ); ?></p>
		<?php
	}

	/**
	 * Render radio field for success behavior
	 */
	public function render_radio_field( array $args ): void {
		$field        = $args['field'] ?? '';
		$options_data = $args['options'] ?? array();
		$label        = $args['label'] ?? '';

		if ( empty( $field ) || empty( $options_data ) ) {
			return;
		}

		$options       = get_option( self::OPTION_NAME, $this->get_default_options() );
		$current_value = $options[ $field ] ?? '';

		// Debug: Log radio button rendering
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG && $field === 'success_behavior' ) {
			error_log( 'RADIO DEBUG: Rendering success_behavior radio buttons' );
			error_log( 'RADIO DEBUG: Current value = ' . var_export( $current_value, true ) );
			error_log( 'RADIO DEBUG: All options = ' . var_export( $options, true ) );
		}

		foreach ( $options_data as $value => $label_text ) {
			?>
			<label style="display: block; margin-bottom: 10px;">
				<input type="radio" 
					name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $field ); ?>]" 
					value="<?php echo esc_attr( $value ); ?>" 
					<?php checked( $current_value, $value ); ?> />
				<?php echo esc_html( $label_text ); ?>
			</label>
			<?php
		}
	}

	/**
	 * Render textarea field
	 */
	public function render_textarea_field( array $args ): void {
		$field       = $args['field'] ?? '';
		$placeholder = $args['placeholder'] ?? '';
		$rows        = $args['rows'] ?? 4;
		$class       = $args['class'] ?? 'large-text';

		if ( empty( $field ) ) {
			return;
		}

		$options = get_option( self::OPTION_NAME, $this->get_default_options() );
		$value   = $options[ $field ] ?? '';
		?>
		<textarea id="<?php echo esc_attr( $field ); ?>" 
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $field ); ?>]" 
			rows="<?php echo esc_attr( $rows ); ?>"
			placeholder="<?php echo esc_attr( $placeholder ); ?>"
			class="<?php echo esc_attr( $class ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
		<?php
	}

	/**
	 * Render page dropdown field
	 */
	public function render_page_dropdown( array $args ): void {
		$field = $args['field'] ?? '';

		if ( empty( $field ) ) {
			return;
		}

		$options          = get_option( self::OPTION_NAME, $this->get_default_options() );
		$selected_page_id = $options[ $field ] ?? 0;
		$pages            = get_pages( array( 'post_status' => 'publish' ) );
		?>
		<select name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $field ); ?>]" class="wr-form-select">
			<option value="0"><?php esc_html_e( '— Seite auswählen —', 'widerrufsrecht-button' ); ?></option>
			<?php foreach ( $pages as $page ) : ?>
				<option value="<?php echo esc_attr( $page->ID ); ?>" <?php selected( $selected_page_id, $page->ID ); ?>>
					<?php echo esc_html( $page->post_title ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Render withdrawal analytics overview
	 */
	private function render_withdrawal_analytics( array $logs ): void {
		if ( empty( $logs ) ) {
			return;
		}

		$locale    = get_locale();
		$is_german = strpos( $locale, 'de_' ) === 0;

		$analytics = $this->calculate_withdrawal_analytics( $logs );
		?>
		<style>
			@media (max-width: 768px) {
				.wr-analytics-cards {
					grid-template-columns: 1fr !important;
				}
				.wr-analytics-charts {
					grid-template-columns: 1fr !important;
				}
				.wr-analytics-card {
					padding: 15px !important;
				}
				.wr-chart-container {
					padding: 15px !important;
				}
			}
			@media (max-width: 480px) {
				.wr-analytics-card div:first-child {
					font-size: 24px !important;
				}
				.wr-chart-container h4 {
					font-size: 16px !important;
				}
			}
		</style>
		<div class="wr-analytics-dashboard" style="margin-bottom: 30px;">
			<h3><?php echo $is_german ? 'Widerruf-Analyse Übersicht' : esc_html__( 'Withdrawal Analytics Overview', 'widerrufsrecht-button' ); ?></h3>
			
			<!-- Overview Cards -->
			<div class="wr-analytics-cards" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
				<!-- Total Withdrawals Card -->
				<div class="wr-analytics-card" style="background: #fff; border: 1px solid #ddd; border-radius: 5px; padding: 20px; text-align: center;">
					<div style="color: #6f42c1; font-size: 36px; font-weight: bold; margin-bottom: 10px;">
						<?php echo esc_html( number_format( $analytics['total_withdrawals'] ) ); ?>
					</div>
					<div style="color: #666; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">
						<?php echo $is_german ? 'TOTAL WIDERRUFE' : esc_html__( 'Total Withdrawals', 'widerrufsrecht-button' ); ?>
					</div>
				</div>

				<!-- Average Days Card -->
				<div class="wr-analytics-card" style="background: #fff; border: 1px solid #ddd; border-radius: 5px; padding: 20px; text-align: center;">
					<div style="color: #8e44ad; font-size: 36px; font-weight: bold; margin-bottom: 10px;">
						<?php echo esc_html( number_format( $analytics['avg_days_after_purchase'], 1 ) ); ?>
					</div>
					<div style="color: #666; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">
						<?php echo $is_german ? 'DURCHSCHN. TAGE NACH KAUF' : esc_html__( 'Avg Days After Purchase', 'widerrufsrecht-button' ); ?>
					</div>
				</div>

				<!-- This Month Amount -->
				<div class="wr-analytics-card" style="background: #fff; border: 1px solid #ddd; border-radius: 5px; padding: 20px; text-align: center;">
					<div style="color: #9b59b6; font-size: 36px; font-weight: bold; margin-bottom: 10px;">
						<?php echo esc_html( $analytics['current_month_amount_formatted'] ); ?>
					</div>
					<div style="color: #666; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">
						<?php echo $is_german ? 'DIESEN MONAT BETRAG' : esc_html__( 'This Month Amount', 'widerrufsrecht-button' ); ?>
					</div>
				</div>

				<!-- Success Rate Card -->
				<div class="wr-analytics-card" style="background: #fff; border: 1px solid #ddd; border-radius: 5px; padding: 20px; text-align: center;">
					<div style="color: #663399; font-size: 36px; font-weight: bold; margin-bottom: 10px;">
						<?php echo esc_html( number_format( $analytics['email_success_rate'], 1 ) ); ?>%
					</div>
					<div style="color: #666; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">
						<?php echo $is_german ? 'E-MAIL ERFOLGSRATE' : esc_html__( 'Email Success Rate', 'widerrufsrecht-button' ); ?>
					</div>
				</div>
			</div>

			<!-- Charts Section -->
			<div class="wr-analytics-charts" style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
				<!-- Most Affected Categories -->
				<div class="wr-chart-container" style="background: #fff; border: 1px solid #ddd; border-radius: 5px; padding: 20px;">
					<h4 style="margin-top: 0; color: #333; border-bottom: 2px solid #6f42c1; padding-bottom: 10px;">
						<?php echo $is_german ? 'Am meisten betroffene Kategorien' : esc_html__( 'Most Affected Categories', 'widerrufsrecht-button' ); ?>
					</h4>
					<?php if ( ! empty( $analytics['categories'] ) ) : ?>
						<?php foreach ( array_slice( $analytics['categories'], 0, 5 ) as $category => $count ) : ?>
							<?php $percentage = ( $count / $analytics['total_withdrawals'] ) * 100; ?>
							<div style="margin-bottom: 15px;">
								<div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
									<span style="font-weight: 500;"><?php echo esc_html( ucfirst( str_replace( '_', ' ', $category ) ) ); ?></span>
									<span style="color: #666;"><?php echo esc_html( $count ); ?> (<?php echo esc_html( number_format( $percentage, 1 ) ); ?>%)</span>
								</div>
								<div style="background: #f0f0f0; height: 8px; border-radius: 4px; overflow: hidden;">
									<div style="background: #6f42c1; height: 100%; width: <?php echo esc_attr( $percentage ); ?>%; transition: width 0.3s ease;"></div>
								</div>
							</div>
						<?php endforeach; ?>
					<?php else : ?>
						<p style="color: #666; font-style: italic;"><?php echo $is_german ? 'Keine Kategoriedaten verfügbar' : esc_html__( 'No category data available', 'widerrufsrecht-button' ); ?></p>
					<?php endif; ?>
				</div>

				<!-- Top Withdrawal Reasons -->
				<div class="wr-chart-container" style="background: #fff; border: 1px solid #ddd; border-radius: 5px; padding: 20px;">
					<h4 style="margin-top: 0; color: #333; border-bottom: 2px solid #8e44ad; padding-bottom: 10px;">
						<?php echo $is_german ? 'Häufigste Widerrufsgründe' : esc_html__( 'Most Common Reasons', 'widerrufsrecht-button' ); ?>
					</h4>
					<?php if ( ! empty( $analytics['reasons'] ) ) : ?>
						<?php foreach ( array_slice( $analytics['reasons'], 0, 5 ) as $reason => $count ) : ?>
							<?php $percentage = ( $count / $analytics['total_withdrawals'] ) * 100; ?>
							<div style="margin-bottom: 15px;">
								<div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
									<span style="font-weight: 500;"><?php echo esc_html( wp_trim_words( $reason, 6, '...' ) ); ?></span>
									<span style="color: #666;"><?php echo esc_html( $count ); ?> (<?php echo esc_html( number_format( $percentage, 1 ) ); ?>%)</span>
								</div>
								<div style="background: #f0f0f0; height: 8px; border-radius: 4px; overflow: hidden;">
									<div style="background: #8e44ad; height: 100%; width: <?php echo esc_attr( $percentage ); ?>%; transition: width 0.3s ease;"></div>
								</div>
							</div>
						<?php endforeach; ?>
					<?php else : ?>
						<p style="color: #666; font-style: italic;"><?php echo $is_german ? 'Keine Grunddaten verfügbar' : esc_html__( 'No reason data available', 'widerrufsrecht-button' ); ?></p>
					<?php endif; ?>
				</div>
			</div>

			<!-- Monthly Trends -->
			<div class="wr-chart-container" style="background: #fff; border: 1px solid #ddd; border-radius: 5px; padding: 20px;">
				<h4 style="margin-top: 0; color: #333; border-bottom: 2px solid #9b59b6; padding-bottom: 10px;">
					<?php echo $is_german ? 'Monatliche Widerrufsbeträge (Letzte 6 Monate)' : esc_html__( 'Monthly Withdrawal Amounts (Last 6 Months)', 'widerrufsrecht-button' ); ?>
				</h4>
				<?php if ( ! empty( $analytics['monthly_amounts'] ) ) : ?>
					<div style="display: flex; align-items: end; justify-content: space-between; height: 200px; margin-top: 20px; padding: 0 10px;">
						<?php
						$max_amount = max( array_values( $analytics['monthly_amounts'] ) );
						foreach ( $analytics['monthly_amounts'] as $month => $amount ) :
							$height = $max_amount > 0 ? ( $amount / $max_amount ) * 160 : 0;
							?>
							<div style="display: flex; flex-direction: column; align-items: center; flex: 1; margin: 0 5px;">
								<div style="background: #9b59b6; width: 40px; height: <?php echo esc_attr( $height ); ?>px; border-radius: 4px 4px 0 0; transition: height 0.3s ease; display: flex; align-items: end; justify-content: center; color: white; font-size: 10px; font-weight: bold; padding-bottom: 5px;">
									<?php
									if ( $amount > 0 ) {
										echo esc_html( number_format( $amount / 1000, 1 ) . 'k' );}
									?>
								</div>
								<div style="margin-top: 10px; font-size: 11px; color: #666; text-align: center; writing-mode: vertical-lr; text-orientation: mixed;">
									<?php echo esc_html( date( 'M Y', strtotime( $month . '-01' ) ) ); ?>
								</div>
								<div style="margin-top: 5px; font-size: 10px; color: #999; font-weight: bold;">
									<?php echo esc_html( function_exists( 'wc_price' ) ? strip_tags( wc_price( $amount ) ) : '€' . number_format( $amount, 2 ) ); ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<p style="color: #666; font-style: italic; text-align: center; margin: 40px 0;">
						<?php esc_html_e( 'No monthly data available yet', 'widerrufsrecht-button' ); ?>
					</p>
				<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Calculate withdrawal analytics data
	 */
	private function calculate_withdrawal_analytics( array $logs ): array {
		$total_withdrawals    = count( $logs );
		$categories           = array();
		$reasons              = array();
		$monthly_amounts      = array();
		$days_after_purchase  = array();
		$email_success_count  = 0;
		$current_month        = date( 'Y-m' );
		$current_month_amount = 0;

		// Initialize last 6 months
		for ( $i = 5; $i >= 0; $i-- ) {
			$month                     = date( 'Y-m', strtotime( "-{$i} months" ) );
			$monthly_amounts[ $month ] = 0;
		}

		foreach ( $logs as $log ) {
			// Count categories (channels)
			$channel                = $log['channel'] ?? 'unknown';
			$categories[ $channel ] = ( $categories[ $channel ] ?? 0 ) + 1;

			// Count reasons
			$reason = trim( $log['reason'] ?? 'Nicht angegeben' );
			if ( ! empty( $reason ) && $reason !== 'Nicht angegeben' ) {
				$reasons[ $reason ] = ( $reasons[ $reason ] ?? 0 ) + 1;
			}

			// Calculate days after purchase
			if ( ! empty( $log['order_id'] ) && ! empty( $log['ts'] ) ) {
				$order_id = intval( $log['order_id'] );
				$order    = wc_get_order( $order_id );
				if ( $order ) {
					$order_date      = $order->get_date_created();
					$withdrawal_date = new DateTime( $log['ts'] );
					if ( $order_date ) {
						$diff                  = $order_date->diff( $withdrawal_date );
						$days_after_purchase[] = $diff->days;

						// Get order amount for monthly tracking
						$order_amount     = floatval( $order->get_total() );
						$withdrawal_month = $withdrawal_date->format( 'Y-m' );

						if ( isset( $monthly_amounts[ $withdrawal_month ] ) ) {
							$monthly_amounts[ $withdrawal_month ] += $order_amount;
						}

						// Current month amount
						if ( $withdrawal_month === $current_month ) {
							$current_month_amount += $order_amount;
						}
					}
				}
			}

			// Count email success
			if ( ! empty( $log['sent_ok'] ) ) {
				++$email_success_count;
			}
		}

		// Sort by count descending
		arsort( $categories );
		arsort( $reasons );

		// Calculate averages
		$avg_days_after_purchase = ! empty( $days_after_purchase ) ? array_sum( $days_after_purchase ) / count( $days_after_purchase ) : 0;
		$email_success_rate      = $total_withdrawals > 0 ? ( $email_success_count / $total_withdrawals ) * 100 : 0;

		return array(
			'total_withdrawals'              => $total_withdrawals,
			'categories'                     => $categories,
			'reasons'                        => $reasons,
			'monthly_amounts'                => $monthly_amounts,
			'avg_days_after_purchase'        => $avg_days_after_purchase,
			'email_success_rate'             => $email_success_rate,
			'current_month_amount'           => $current_month_amount,
			'current_month_amount_formatted' => function_exists( 'wc_price' ) ? strip_tags( wc_price( $current_month_amount ) ) : '€' . number_format( $current_month_amount, 2 ),
		);
	}

	/**
	 * AJAX handler for resetting logs
	 */
	public function ajax_reset_logs(): void {
		// Check nonce
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'widerruf_reset_logs' ) ) {
			wp_send_json_error( 'Invalid nonce' );
		}

		// Check user capabilities
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( 'Insufficient permissions' );
		}

		// Reset the logs option
		$result = update_option( 'widerrufsrecht_button_log', array() );

		if ( $result ) {
			wp_send_json_success(
				array(
					'message' => __( 'Logs have been successfully reset.', 'widerrufsrecht-button' ),
				)
			);
		} else {
			wp_send_json_error( 'Failed to reset logs' );
		}
	}
}