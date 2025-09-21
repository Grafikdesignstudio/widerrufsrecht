<?php
/**
 * Countdown für Widerrufsfrist auf Produktseiten und My Account
 * Gemäß EU-Richtlinie 2023/2673 für bessere Kundeninformation
 *
 * @package DKT\Widerrufsrecht\Frontend
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Frontend;

use DKT\Widerrufsrecht\Legal\WithdrawalExceptions;
use DKT\Widerrufsrecht\Legal\WithdrawalPeriods;

class WithdrawalCountdown {

    public function init(): void {
        // DISABLED: Countdown auf einzelnen Bestelldetailseiten (verursacht doppelte Buttons)
        // add_action( 'woocommerce_view_order', array( $this, 'display_order_countdown' ), 5 );
        
        // Countdown in Bestellübersicht (My Account > Orders)
        add_action( 'woocommerce_account_orders_columns', array( $this, 'add_countdown_column' ) );
        add_action( 'woocommerce_my_account_my_orders_column_widerruf-countdown', array( $this, 'display_countdown_column' ) );
        
        // Countdown auf Produktseiten als Information
        add_action( 'woocommerce_single_product_summary', array( $this, 'display_product_withdrawal_info' ), 25 );
        
        // JavaScript und CSS laden
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_countdown_assets' ) );
    }

    /**
     * Countdown für einzelne Bestellung anzeigen
     */
    public function display_order_countdown( int $order_id ): void {
        if ( ! function_exists( 'wc_get_order' ) ) {
            return;
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return;
        }

        // Prüfe ob Widerruf möglich ist
        if ( WithdrawalExceptions::has_withdrawal_exceptions( $order ) ) {
            return;
        }

        $deadline = $this->calculate_withdrawal_deadline( $order );
        $now = new \DateTime();
        
        if ( $now > $deadline ) {
            return; // Frist abgelaufen
        }

        $days_remaining = $this->get_days_remaining( $deadline );
        $hours_remaining = $this->get_hours_remaining( $deadline );
        
        ?>
        <div class="widerruf-countdown-container" id="widerruf-countdown-<?php echo $order_id; ?>">
            <div class="widerruf-countdown-card">
                <?php 
                $withdrawal_url = $this->get_withdrawal_form_url( $order );
                $instruction_url = home_url( '/widerruf/' );
                $button_options = get_option( 'widerrufsrecht_button_options', array() );
                $button_text = $button_options['button_label'] ?? ( get_locale() === 'de_DE' ? 'Vertrag widerrufen' : 'Withdraw from contract' );
                $bg_color = $button_options['button_bg_color'] ?? '#6F42BF';
                $hover_color = $button_options['button_hover_color'] ?? '#8E43AD';
                $button_width = absint( $button_options['button_width_px'] ?? 220 );
                $button_height = absint( $button_options['button_height_px'] ?? 48 );
                ?>
                
                <div class="countdown-single-row" 
                     data-deadline="<?php echo $deadline->format( 'c' ); ?>" 
                     data-order-id="<?php echo $order_id; ?>">
                    
                    <div class="countdown-info">
                        <span class="countdown-title">Widerrufsfrist endet am <?php echo $deadline->format( 'd.m.Y' ); ?></span>
                        <span class="countdown-time">
                            <span class="countdown-number" id="days-<?php echo $order_id; ?>"><?php echo $days_remaining; ?></span> Tage, 
                            <span class="countdown-number" id="hours-<?php echo $order_id; ?>"><?php echo $hours_remaining % 24; ?></span> Stunden
                        </span>
                        <?php if ( $days_remaining <= 3 ): ?>
                            <span class="countdown-urgent">⚠️ Läuft bald ab!</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="countdown-buttons">
                        <a href="<?php echo esc_url( $withdrawal_url ); ?>" 
                           class="countdown-btn-primary" 
                           style="background-color: <?php echo esc_attr( $bg_color ); ?>; width: <?php echo $button_width; ?>px; height: <?php echo $button_height; ?>px; line-height: <?php echo $button_height - 2; ?>px;"
                           onmouseover="this.style.backgroundColor='<?php echo esc_attr( $hover_color ); ?>'"
                           onmouseout="this.style.backgroundColor='<?php echo esc_attr( $bg_color ); ?>'">
                            <?php echo esc_html( $button_text ); ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Countdown-Spalte zu Bestellungsübersicht hinzufügen
     */
    public function add_countdown_column( array $columns ): array {
        // Spalte vor "Actions" einfügen
        $new_columns = array();
        foreach ( $columns as $key => $name ) {
            $new_columns[ $key ] = $name;
            if ( $key === 'order-status' ) {
                $new_columns['widerruf-countdown'] = 'Widerrufsfrist';
            }
        }
        return $new_columns;
    }

    /**
     * Countdown-Spalten-Inhalt anzeigen
     */
    public function display_countdown_column( \WC_Order $order ): void {
        // Prüfe ob Widerruf möglich ist
        if ( WithdrawalExceptions::has_withdrawal_exceptions( $order ) ) {
            echo '<span class="widerruf-not-available">Nicht widerrufbar</span>';
            return;
        }

        $deadline = $this->calculate_withdrawal_deadline( $order );
        $now = new \DateTime();
        
        if ( $now > $deadline ) {
            echo '<span class="widerruf-expired">Abgelaufen</span>';
            return;
        }

        $days_remaining = $this->get_days_remaining( $deadline );
        $hours_remaining = $this->get_hours_remaining( $deadline );
        
        $class = $days_remaining <= 3 ? 'widerruf-urgent' : 'widerruf-active';
        
        ?>
        <div class="widerruf-compact-countdown <?php echo $class; ?>">
            <div class="compact-time">
                <?php if ( $days_remaining > 0 ): ?>
                    <strong><?php echo $days_remaining; ?></strong> Tage
                <?php else: ?>
                    <strong><?php echo $hours_remaining; ?></strong> Std.
                <?php endif; ?>
            </div>
            <div class="compact-deadline">
                bis <?php echo $deadline->format( 'd.m.Y' ); ?>
            </div>
        </div>
        <?php
    }

    /**
     * Widerrufs-Information auf Produktseiten
     */
    public function display_product_withdrawal_info(): void {
        global $product;
        
        if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
            return;
        }

        $options = get_option( 'widerrufsrecht_button_options', array() );
        if ( empty( $options['enable_product_withdrawal_info'] ) ) {
            return;
        }

        // Prüfe Produkt-spezifische Ausschlüsse
        $has_exceptions = false;
        $exception_reasons = array();
        
        // Grundlegende Ausschluss-Prüfungen
        if ( $product->get_meta( '_withdrawal_exception_custom_made' ) === 'yes' ) {
            $has_exceptions = true;
            $exception_reasons[] = 'Nach Kundenspezifikation angefertigt';
        }
        
        if ( $product->get_meta( '_withdrawal_exception_perishable' ) === 'yes' ) {
            $has_exceptions = true;
            $exception_reasons[] = 'Schnell verderbliche Ware';
        }

        ?>
        <div class="widerruf-product-info">
            <div class="withdrawal-info-card">
                <h3 class="withdrawal-info-title">
                    📋 Widerrufsrecht
                </h3>
                
                <?php if ( $has_exceptions ): ?>
                    <div class="withdrawal-excluded">
                        <div class="withdrawal-status no-right">
                            <span class="status-icon">❌</span>
                            <span class="status-text">Vom Widerrufsrecht ausgeschlossen</span>
                        </div>
                        <div class="exclusion-reasons">
                            <strong>Grund:</strong> <?php echo implode( ', ', $exception_reasons ); ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="withdrawal-allowed">
                        <div class="withdrawal-status has-right">
                            <span class="status-icon">✅</span>
                            <span class="status-text">14 Tage Widerrufsrecht</span>
                        </div>
                        <div class="withdrawal-details">
                            <div class="withdrawal-period">
                                <strong>Widerrufsfrist:</strong> 14 Tage ab Erhalt der Ware
                            </div>
                            <div class="withdrawal-example">
                                <strong>Beispiel:</strong> Bei Bestellung heute hätten Sie bis zum 
                                <strong><?php echo $this->get_example_deadline()->format( 'd.m.Y' ); ?></strong> 
                                Zeit für einen Widerruf
                            </div>
                        </div>
                        
                        <div class="withdrawal-actions">
                            <a href="<?php echo home_url( '/widerruf/' ); ?>" class="withdrawal-info-link">
                                Mehr zum Widerrufsrecht
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * JavaScript und CSS für Countdown laden
     */
    public function enqueue_countdown_assets(): void {
        if ( is_wc_endpoint_url( 'view-order' ) || is_wc_endpoint_url( 'orders' ) || is_product() ) {
            wp_enqueue_style(
                'widerruf-countdown',
                WIDERRUFSRECHT_BUTTON_URL . 'assets/css/withdrawal-countdown.css',
                array(),
                WIDERRUFSRECHT_BUTTON_VERSION
            );

            wp_enqueue_script(
                'widerruf-countdown',
                WIDERRUFSRECHT_BUTTON_URL . 'assets/js/withdrawal-countdown.js',
                array( 'jquery' ),
                WIDERRUFSRECHT_BUTTON_VERSION,
                true
            );

            wp_localize_script( 'widerruf-countdown', 'widerrufsCountdown', array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce' => wp_create_nonce( 'widerruf_countdown' ),
                'labels' => array(
                    'expired' => 'Widerrufsfrist abgelaufen',
                    'days' => 'Tage',
                    'hours' => 'Stunden', 
                    'minutes' => 'Minuten',
                    'seconds' => 'Sekunden',
                    'day' => 'Tag',
                    'hour' => 'Stunde',
                    'minute' => 'Minute',
                    'second' => 'Sekunde'
                )
            ) );
        }
    }

    /**
     * Widerrufsfrist berechnen
     */
    private function calculate_withdrawal_deadline( \WC_Order $order ): \DateTime {
        $order_date = $order->get_date_created();
        
        // Get configured settings
        $options = get_option( 'widerrufsrecht_button_options', array() );
        $withdrawal_days = intval( $options['withdrawal_days'] ?? 14 );
        
        // Für physische Produkte: Lieferzeit berücksichtigen
        $has_physical_products = false;
        foreach ( $order->get_items() as $item ) {
            $product = $item->get_product();
            if ( $product && ! $product->is_virtual() ) {
                $has_physical_products = true;
                break;
            }
        }
        
        if ( $has_physical_products ) {
            // Use configured additional shipping days from settings
            $shipping_days = intval( $options['shipping_buffer_days'] ?? 0 );
            $deadline = clone $order_date;
            $deadline->modify( "+{$shipping_days} days" );
            $deadline->modify( "+{$withdrawal_days} days" );
        } else {
            // Digitale Produkte: Ab Bestelldatum
            $deadline = clone $order_date;
            $deadline->modify( "+{$withdrawal_days} days" );
        }
        
        // Auf Tagesende setzen (23:59:59)
        $deadline->setTime( 23, 59, 59 );
        
        return $deadline;
    }

    /**
     * Verbleibende Tage berechnen
     */
    private function get_days_remaining( \DateTime $deadline ): int {
        $now = new \DateTime();
        $remaining_seconds = $deadline->getTimestamp() - $now->getTimestamp();
        return max( 0, (int) floor( $remaining_seconds / DAY_IN_SECONDS ) );
    }

    /**
     * Verbleibende Stunden berechnen
     */
    private function get_hours_remaining( \DateTime $deadline ): int {
        $now = new \DateTime();
        $diff = $now->diff( $deadline );
        return max( 0, ( $diff->days * 24 ) + $diff->h );
    }

    /**
     * Beispiel-Frist für Produktseiten
     */
    private function get_example_deadline(): \DateTime {
        $now = new \DateTime();
        
        // Get configured settings
        $options = get_option( 'widerrufsrecht_button_options', array() );
        $withdrawal_days = intval( $options['withdrawal_days'] ?? 14 );
        $shipping_days = intval( $options['shipping_buffer_days'] ?? 0 );
        
        $now->modify( "+{$shipping_days} days" );
        $now->modify( "+{$withdrawal_days} days" );
        return $now;
    }

    /**
     * Widerrufsformular-URL abrufen
     */
    private function get_withdrawal_form_url( \WC_Order $order ): string {
        // Use ButtonRenderer's URL generation for consistency
        $plugin = \DKT\Widerrufsrecht\Plugin::get_instance();
        if ( $plugin && $plugin->get_button_renderer() ) {
            return $plugin->get_button_renderer()->get_withdrawal_url( $order->get_id() );
        }
        
        // Fallback to home if plugin not available
        return home_url();
    }
}