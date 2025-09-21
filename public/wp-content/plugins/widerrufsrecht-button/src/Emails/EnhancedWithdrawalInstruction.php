<?php
/**
 * Enhanced Automatic Withdrawal Instruction Email
 * Vollständige deutsche EU-Compliance nach EU-Richtlinie 2023/2673
 *
 * @package DKT\Widerrufsrecht\Emails
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Emails;

use DKT\Widerrufsrecht\Legal\WithdrawalExceptions;
use DKT\Widerrufsrecht\Legal\WithdrawalPeriods;

class EnhancedWithdrawalInstruction {

    public function init(): void {
        // Automatischer Versand nach Bestellbestätigung
        add_action( 'woocommerce_order_status_processing', array( $this, 'send_enhanced_withdrawal_instruction' ) );
        add_action( 'woocommerce_order_status_completed', array( $this, 'send_enhanced_withdrawal_instruction' ) );
        
        // Erinnerungs-E-Mail 3 Tage vor Ablauf der Widerrufsfrist
        add_action( 'widerrufsrecht_daily_check', array( $this, 'send_withdrawal_reminder' ) );
    }

    /**
     * Verbesserte Widerrufsbelehrung per E-Mail senden
     *
     * @param int $order_id Bestell-ID
     */
    public function send_enhanced_withdrawal_instruction( int $order_id ): void {
        if ( ! function_exists( 'wc_get_order' ) ) {
            return;
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return;
        }

        // Prüfe ob bereits versendet
        if ( $order->get_meta( '_enhanced_withdrawal_instruction_sent' ) ) {
            return;
        }

        $options = get_option( 'widerrufsrecht_button_options', array() );
        if ( empty( $options['enable_auto_withdrawal_instruction'] ) ) {
            return;
        }

        // Prüfe ob Widerrufsrecht überhaupt besteht
        if ( WithdrawalExceptions::has_withdrawal_exceptions( $order ) ) {
            $order->add_order_note( 'Widerrufsbelehrung nicht versendet: Bestellung enthält ausgeschlossene Produkte' );
            return;
        }

        $this->send_comprehensive_instruction_email( $order );
        
        // Als versendet markieren
        $order->update_meta_data( '_enhanced_withdrawal_instruction_sent', current_time( 'mysql' ) );
        $order->save();
    }

    /**
     * Umfassende Widerrufsbelehrung E-Mail senden
     *
     * @param \WC_Order $order WooCommerce Bestellung
     */
    private function send_comprehensive_instruction_email( \WC_Order $order ): void {
        $customer_email = $order->get_billing_email();
        if ( ! $customer_email ) {
            return;
        }

        $customer_name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
        $order_number = $order->get_order_number();
        $order_date = $order->get_date_created()->format( 'd.m.Y' );
        
        // Berechne Widerrufsfrist
        $withdrawal_deadline = $this->calculate_withdrawal_deadline( $order );
        $days_remaining = $this->get_days_remaining( $withdrawal_deadline );
        
        // E-Mail-Betreff
        $subject = sprintf( 
            'Wichtig: Widerrufsbelehrung für Bestellung #%s - %s Tage verbleibend', 
            $order_number, 
            $days_remaining 
        );

        // Bestimme das Land für die Vorlage
        $country_code = $this->determine_country_for_template( $order );
        
        // E-Mail-Inhalt generieren mit länderspezifischer Vorlage
        $message = $this->generate_country_specific_email_content( $order, $customer_name, $withdrawal_deadline, $days_remaining, $country_code );

        // HTML-E-Mail senden
        add_filter( 'wp_mail_content_type', array( $this, 'set_html_content_type' ) );

        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_option( 'blogname' ) . ' <' . get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) ) . '>'
        );

        $sent = wp_mail( $customer_email, $subject, $message, $headers );

        remove_filter( 'wp_mail_content_type', array( $this, 'set_html_content_type' ) );

        if ( $sent ) {
            $order->add_order_note( 
                sprintf( 
                    'Erweiterte Widerrufsbelehrung automatisch versendet an %s (Frist: %s)', 
                    $customer_email, 
                    $withdrawal_deadline->format( 'd.m.Y' ) 
                ) 
            );
        } else {
            $order->add_order_note( 'Fehler beim Versand der Widerrufsbelehrung' );
        }
    }

    /**
     * Umfassenden E-Mail-Inhalt generieren
     */
    private function generate_comprehensive_email_content( \WC_Order $order, string $customer_name, \DateTime $deadline, int $days_remaining ): string {
        $shop_name = get_option( 'blogname' );
        $return_address = $this->get_return_address_formatted();
        $withdrawal_form_url = $this->get_withdrawal_form_url( $order );
        $products_list = $this->get_products_list_formatted( $order );
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Widerrufsbelehrung</title>
            <style>
                .email-container { max-width: 600px; margin: 0 auto; font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: white; padding: 30px; }
                .warning-box { background: #fff3cd; border-left: 5px solid #ffc107; padding: 20px; margin: 20px 0; border-radius: 5px; }
                .important-box { background: #f8d7da; border-left: 5px solid #dc3545; padding: 20px; margin: 20px 0; border-radius: 5px; }
                .success-box { background: #d4edda; border-left: 5px solid #28a745; padding: 20px; margin: 20px 0; border-radius: 5px; }
                .cta-button { display: inline-block; background: #007cba; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; margin: 20px 0; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; border-radius: 0 0 10px 10px; font-size: 12px; color: #666; }
                .countdown { font-size: 24px; font-weight: bold; color: #dc3545; text-align: center; margin: 20px 0; }
                .product-list { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0; }
                .legal-section { background: #e9ecef; padding: 20px; border-radius: 5px; margin: 20px 0; font-size: 13px; }
            </style>
        </head>
        <body>
            <div class="email-container">
                <div class="header">
                    <h1>📋 Wichtige Widerrufsbelehrung</h1>
                    <p>Ihre Verbraucherrechte nach EU-Richtlinie</p>
                </div>
                
                <div class="content">
                    <h2>Sehr geehrte/r <?php echo esc_html( $customer_name ); ?>,</h2>
                    
                    <p>vielen Dank für Ihre Bestellung bei <strong><?php echo esc_html( $shop_name ); ?></strong>.</p>
                    
                    <div class="important-box">
                        <h3>🚨 Wichtiger Hinweis zu Ihren Verbraucherrechten</h3>
                        <p>Gemäß EU-Verbraucherrechte-Richtlinie 2011/83/EU haben Sie das Recht, binnen <strong>14 Tagen</strong> ohne Angabe von Gründen diesen Vertrag zu widerrufen.</p>
                    </div>

                    <div class="countdown">
                        ⏰ Noch <?php echo $days_remaining; ?> Tage bis zum Ablauf Ihrer Widerrufsfrist!
                    </div>

                    <div class="warning-box">
                        <h3>📅 Ihre Widerrufsfrist endet am: <?php echo $deadline->format( 'd.m.Y' ); ?></h3>
                        <p>Die Widerrufsfrist beginnt ab dem Tag, an dem Sie oder ein von Ihnen benannter Dritter die Ware in Besitz genommen haben.</p>
                    </div>

                    <h3>📦 Bestelldetails</h3>
                    <div class="product-list">
                        <strong>Bestellung #<?php echo $order->get_order_number(); ?></strong> vom <?php echo $order->get_date_created()->format( 'd.m.Y' ); ?><br>
                        <?php echo $products_list; ?>
                        <strong>Gesamtbetrag: <?php echo $order->get_formatted_order_total(); ?></strong>
                    </div>

                    <h3>✍️ So können Sie widerrufen</h3>
                    <p>Um Ihr Widerrufsrecht auszuüben, müssen Sie uns mittels einer eindeutigen Erklärung über Ihren Entschluss, diesen Vertrag zu widerrufen, informieren.</p>
                    
                    <div class="success-box">
                        <h4>🌐 Online-Widerruf (Empfohlen)</h4>
                        <p>Nutzen Sie unser praktisches Online-Widerrufsformular:</p>
                        <a href="<?php echo esc_url( $withdrawal_form_url ); ?>" class="cta-button">
                            Jetzt online widerrufen
                        </a>
                        <p><small>Automatische Bestätigung und rechtssichere Dokumentation</small></p>
                    </div>

                    <h4>📧 Per E-Mail oder Post</h4>
                    <p>Alternativ können Sie uns Ihren Widerruf auch per E-Mail oder Brief mitteilen:</p>
                    <div class="legal-section">
                        <?php echo nl2br( esc_html( $return_address ) ); ?>
                    </div>

                    <div class="important-box">
                        <h3>⚠️ Wichtige Fristen</h3>
                        <ul>
                            <li><strong>Widerruf erklären:</strong> Bis spätestens <?php echo $deadline->format( 'd.m.Y, H:i' ); ?> Uhr</li>
                            <li><strong>Ware zurücksenden:</strong> Binnen 14 Tagen nach Widerruf</li>
                            <li><strong>Rückerstattung:</strong> Binnen 14 Tagen nach Ihrem Widerruf</li>
                        </ul>
                    </div>

                    <h3>📋 Muster-Widerrufsformular</h3>
                    <div class="legal-section">
                        <p><strong>An:</strong><br>
                        <?php echo nl2br( esc_html( $return_address ) ); ?></p>
                        
                        <p><strong>Hiermit widerrufe(n) ich/wir (*) den von mir/uns (*) abgeschlossenen Vertrag über den Kauf der folgenden Waren (*):</strong></p>
                        <p><?php echo $products_list; ?></p>
                        
                        <p><strong>Bestellt am (*):</strong> <?php echo $order->get_date_created()->format( 'd.m.Y' ); ?><br>
                        <strong>Erhalten am (*):</strong> _________________</p>
                        
                        <p><strong>Name des/der Verbraucher(s):</strong> _________________<br>
                        <strong>Anschrift des/der Verbraucher(s):</strong> _________________<br>
                        <strong>Unterschrift des/der Verbraucher(s):</strong> _________________<br>
                        <strong>Datum:</strong> _________________</p>
                        
                        <p><small>(*) Unzutreffendes streichen.</small></p>
                    </div>

                    <div class="warning-box">
                        <h3>💡 Gut zu wissen</h3>
                        <ul>
                            <li>Die Kosten der Rücksendung trägt der Verbraucher</li>
                            <li>Sie müssen für einen etwaigen Wertverlust nur aufkommen, wenn dieser auf einen unsachgemäßen Umgang zurückzuführen ist</li>
                            <li>Die Rückerstattung erfolgt über dasselbe Zahlungsmittel wie die ursprüngliche Zahlung</li>
                        </ul>
                    </div>

                    <p>Bei Fragen zu Ihrem Widerrufsrecht stehen wir Ihnen gerne zur Verfügung.</p>
                    
                    <p>Mit freundlichen Grüßen<br>
                    Ihr Team von <?php echo esc_html( $shop_name ); ?></p>
                </div>
                
                <div class="footer">
                    <p>Diese E-Mail wurde automatisch generiert gemäß EU-Verbraucherrechte-Richtlinie 2011/83/EU und EU-Richtlinie 2023/2673.</p>
                    <p><?php echo esc_html( $shop_name ); ?> | <?php echo esc_html( get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) ) ); ?></p>
                </div>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }

    /**
     * Widerrufsfrist berechnen
     */
    private function calculate_withdrawal_deadline( \WC_Order $order ): \DateTime {
        $order_date = $order->get_date_created();
        
        // Standard: 14 Tage ab Bestellung für digitale Inhalte, sonst ab Lieferung
        $days = 14;
        
        // Für physische Produkte: Geschätzte Lieferzeit hinzufügen
        $has_physical_products = false;
        foreach ( $order->get_items() as $item ) {
            $product = $item->get_product();
            if ( $product && ! $product->is_virtual() ) {
                $has_physical_products = true;
                break;
            }
        }
        
        if ( $has_physical_products ) {
            // Geschätzte Lieferzeit hinzufügen (z.B. 3-5 Tage)
            $shipping_days = intval( get_option( 'widerrufsrecht_estimated_shipping_days', 5 ) );
            $deadline = clone $order_date;
            $deadline->modify( "+{$shipping_days} days" );
            $deadline->modify( "+{$days} days" );
        } else {
            // Digitale Produkte: Ab Bestelldatum
            $deadline = clone $order_date;
            $deadline->modify( "+{$days} days" );
        }
        
        return $deadline;
    }

    /**
     * Verbleibende Tage berechnen
     */
    private function get_days_remaining( \DateTime $deadline ): int {
        $now = new \DateTime();
        $diff = $now->diff( $deadline );
        return max( 0, $diff->days );
    }

    /**
     * Formatierte Rücksendeadresse abrufen
     */
    private function get_return_address_formatted(): string {
        $options = get_option( 'widerrufsrecht_button_options', array() );
        
        $address = array_filter( array(
            $options['return_company'] ?? get_option( 'blogname' ),
            $options['return_name'] ?? '',
            $options['return_street'] ?? '',
            ( $options['return_postcode'] ?? '' ) . ' ' . ( $options['return_city'] ?? '' ),
            $options['return_country'] ?? 'Deutschland'
        ) );
        
        $email = $options['contact_email'] ?? get_option( 'admin_email' );
        if ( $email ) {
            $address[] = 'E-Mail: ' . $email;
        }
        
        return implode( "\n", $address );
    }

    /**
     * Produktliste formatiert abrufen
     */
    private function get_products_list_formatted( \WC_Order $order ): string {
        $products = array();
        
        foreach ( $order->get_items() as $item ) {
            $products[] = sprintf( 
                '%dx %s (%s)', 
                $item->get_quantity(), 
                $item->get_name(),
                wc_price( $item->get_total() )
            );
        }
        
        return implode( '<br>', $products );
    }

    /**
     * Widerrufsformular-URL abrufen
     */
    private function get_withdrawal_form_url( \WC_Order $order ): string {
        $options = get_option( 'widerrufsrecht_button_options', array() );
        $form_page_id = $options['form_page_id'] ?? 0;
        
        if ( $form_page_id && get_post_status( $form_page_id ) === 'publish' ) {
            return add_query_arg( array( 'order_id' => $order->get_id() ), get_permalink( $form_page_id ) );
        }
        
        return home_url( '/widerruf/?order_id=' . $order->get_id() );
    }

    /**
     * HTML Content-Type setzen
     */
    public function set_html_content_type(): string {
        return 'text/html';
    }

    /**
     * Erinnerungs-E-Mail 3 Tage vor Ablauf senden
     */
    public function send_withdrawal_reminder(): void {
        // Finde Bestellungen mit ablaufender Widerrufsfrist
        $orders = wc_get_orders( array(
            'status' => array( 'processing', 'completed' ),
            'date_created' => '>' . ( time() - ( 30 * DAY_IN_SECONDS ) ), // Letzte 30 Tage
            'meta_query' => array(
                array(
                    'key' => '_enhanced_withdrawal_instruction_sent',
                    'compare' => 'EXISTS'
                ),
                array(
                    'key' => '_withdrawal_reminder_sent',
                    'compare' => 'NOT EXISTS'
                )
            )
        ) );

        foreach ( $orders as $order ) {
            $deadline = $this->calculate_withdrawal_deadline( $order );
            $days_remaining = $this->get_days_remaining( $deadline );
            
            // Erinnerung 3 Tage vorher
            if ( $days_remaining === 3 ) {
                $this->send_reminder_email( $order, $deadline );
                $order->update_meta_data( '_withdrawal_reminder_sent', current_time( 'mysql' ) );
                $order->save();
            }
        }
    }

    /**
     * Erinnerungs-E-Mail senden
     */
    private function send_reminder_email( \WC_Order $order, \DateTime $deadline ): void {
        $customer_email = $order->get_billing_email();
        if ( ! $customer_email ) {
            return;
        }

        $customer_name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
        $subject = sprintf( 'Erinnerung: Widerrufsfrist für Bestellung #%s läuft in 3 Tagen ab', $order->get_order_number() );
        
        $message = sprintf( '
        <div style="max-width: 600px; margin: 0 auto; font-family: Arial, sans-serif; padding: 20px;">
            <div style="background: #fff3cd; border: 2px solid #ffc107; padding: 20px; border-radius: 8px; text-align: center;">
                <h2 style="color: #856404; margin: 0 0 15px 0;">⏰ Erinnerung: Widerrufsfrist läuft ab</h2>
                <p style="font-size: 16px; margin-bottom: 20px;">Sehr geehrte/r %s,</p>
                <p style="font-size: 14px; margin-bottom: 15px;">
                    Ihre Widerrufsfrist für Bestellung #%s endet in <strong>3 Tagen</strong> am <strong>%s</strong>.
                </p>
                <p style="margin: 20px 0;">
                    <a href="%s" style="background: #dc3545; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;">
                        Jetzt widerrufen
                    </a>
                </p>
                <p style="font-size: 12px; color: #666;">
                    Falls Sie nicht widerrufen möchten, können Sie diese E-Mail ignorieren.
                </p>
            </div>
        </div>',
            esc_html( $customer_name ),
            $order->get_order_number(),
            $deadline->format( 'd.m.Y' ),
            $this->get_withdrawal_form_url( $order )
        );

        add_filter( 'wp_mail_content_type', array( $this, 'set_html_content_type' ) );
        wp_mail( $customer_email, $subject, $message );
        remove_filter( 'wp_mail_content_type', array( $this, 'set_html_content_type' ) );

        $order->add_order_note( 'Widerrufs-Erinnerung versendet (3 Tage vor Ablauf)' );
    }

    /**
     * Bestimme das Land für die Template-Auswahl
     * Priorität: 1. Shop-Grundeinstellung (maßgeblich für geltendes Recht), 2. Kunden-Rechnungsland (nur informativ)
     */
    private function determine_country_for_template( \WC_Order $order ): string {
        // Shop-Grundeinstellung (Pflichtfeld in WooCommerce)
        // Standort des Händlers = maßgeblich für das geltende Recht
        $shop_country = get_option( 'woocommerce_default_country', '' );
        
        // Format: "DE:BY" oder "AT" - wir brauchen nur den Ländercode
        $country_code = explode( ':', $shop_country )[0];
        return strtolower( $country_code );
    }

    /**
     * Länderspezifischen E-Mail-Inhalt generieren
     */
    private function generate_country_specific_email_content( \WC_Order $order, string $customer_name, \DateTime $withdrawal_deadline, int $days_remaining, string $country_code ): string {
        $options = get_option( 'widerrufsrecht_button_options', array() );
        
        // Bestimme die Template-Felder basierend auf dem Land
        $suffix = $this->get_template_suffix_for_country( $country_code );
        
        // Lade HTML-Template
        $html_template = $options["auto_withdrawal_html{$suffix}"] ?? '';
        
        // Fallback auf deutsches Template wenn länderspezifisches nicht existiert
        if ( empty( $html_template ) ) {
            $html_template = $options['auto_withdrawal_html_de'] ?? $options['auto_withdrawal_html'] ?? '';
        }
        
        // Wenn immer noch leer, verwende Standard-Template
        if ( empty( $html_template ) ) {
            $html_template = $this->get_default_template_for_country( $country_code );
        }
        
        // Template-Variablen ersetzen
        $variables = array(
            '{customer_name}' => $customer_name,
            '{order_number}' => $order->get_order_number(),
            '{order_id}' => $order->get_id(),
            '{withdrawal_deadline}' => $withdrawal_deadline->format( 'd.m.Y' ),
            '{withdrawal_form_url}' => $this->get_withdrawal_form_url( $order ),
            '{return_address_formatted}' => $this->get_return_address_formatted(),
            '{contact_email}' => $options['contact_email'] ?? get_option( 'admin_email' ),
            '{contact_phone}' => $options['contact_phone'] ?? '',
            '{site_name}' => get_option( 'blogname' ),
            '{site_url}' => home_url(),
        );
        
        return str_replace( array_keys( $variables ), array_values( $variables ), $html_template );
    }

    /**
     * Template-Suffix basierend auf Land bestimmen
     */
    private function get_template_suffix_for_country( string $country_code ): string {
        switch ( $country_code ) {
            case 'at':
                return '_at';  // Österreich
            case 'de':
            default:
                return '_de';  // Deutschland (Standard)
        }
    }

    /**
     * Standard-Template für Land abrufen (Fallback)
     */
    private function get_default_template_for_country( string $country_code ): string {
        if ( $country_code === 'at' ) {
            // Österreichisches Standard-Template (Rücktrittsrecht)
            return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
                <h1 style="color: #3C087E;">Rücktrittsbelehrung</h1>
                <p>Sehr geehrte/r {customer_name},</p>
                <p>hiermit informieren wir Sie gemäß österreichischem Konsumentenschutzgesetz über Ihr Rücktrittsrecht bei Ihrer Bestellung #{order_number}.</p>
                <h2>Rücktrittsrecht</h2>
                <p>Sie haben das Recht, binnen vierzehn Tagen ohne Angabe von Gründen von diesem Vertrag zurückzutreten.</p>
                <p>Die Rücktrittsfrist beträgt vierzehn Tage ab dem Tag der Warenübergabe.</p>
                <p><strong>Ihre Rücktrittsfrist endet am: {withdrawal_deadline}</strong></p>
                <p><a href="{withdrawal_form_url}" style="background: #3C087E; color: white; padding: 10px 20px; text-decoration: none;">Jetzt online zurücktreten</a></p>
                <p>Rücksendung an:<br>{return_address_formatted}</p>
                <p>Mit freundlichen Grüßen<br>{site_name}</p>
            </div>';
        } else {
            // Deutsches Standard-Template (Widerrufsrecht)
            return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
                <h1 style="color: #3C087E;">Widerrufsbelehrung</h1>
                <p>Sehr geehrte/r {customer_name},</p>
                <p>hiermit informieren wir Sie gemäß EU-Richtlinie 2023/2673 Artikel 12 über Ihr Widerrufsrecht bei Ihrer Bestellung #{order_number}.</p>
                <h2>Widerrufsrecht</h2>
                <p>Sie haben das Recht, binnen vierzehn Tagen ohne Angabe von Gründen diesen Vertrag zu widerrufen.</p>
                <p>Die Widerrufsfrist beträgt vierzehn Tage ab dem Tag der Warenübergabe.</p>
                <p><strong>Ihre Widerrufsfrist endet am: {withdrawal_deadline}</strong></p>
                <p><a href="{withdrawal_form_url}" style="background: #3C087E; color: white; padding: 10px 20px; text-decoration: none;">Jetzt online widerrufen</a></p>
                <p>Rücksendung an:<br>{return_address_formatted}</p>
                <p>Mit freundlichen Grüßen<br>{site_name}</p>
            </div>';
        }
    }
}