<?php
/**
 * Validierung von Widerrufsfristen für Button-Sichtbarkeit
 * Gemäß EU-Verbraucherrechte-Richtlinie 2011/83/EU
 *
 * @package DKT\Widerrufsrecht\Legal
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Legal;

use DKT\Widerrufsrecht\Legal\WithdrawalExceptions;

class WithdrawalDeadlineValidator {

    /**
     * Prüft ob der Widerrufsbutton für eine Bestellung angezeigt werden soll
     */
    public static function should_show_withdrawal_button( \WC_Order $order ): bool {
        // 1. Grundlegende Validierung
        if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
            return false;
        }

        // 2. Bestellstatus prüfen
        if ( ! self::is_valid_order_status( $order ) ) {
            return false;
        }

        // 3. Ausnahmen prüfen (kundenspezifische Produkte, verderbliche Waren, etc.)
        if ( WithdrawalExceptions::has_withdrawal_exceptions( $order ) ) {
            return false;
        }

        // 4. Widerrufsfrist prüfen
        if ( ! self::is_within_withdrawal_period( $order ) ) {
            return false;
        }

        // 5. Bereits widerrufen?
        if ( self::is_already_withdrawn( $order ) ) {
            return false;
        }

        return true;
    }

    /**
     * Prüft ob Bestellstatus für Widerruf geeignet ist
     */
    public static function is_valid_order_status( \WC_Order $order ): bool {
        $valid_statuses = array(
            'processing',   // In Bearbeitung
            'completed',    // Abgeschlossen
            'on-hold',      // Wartend
        );

        $current_status = $order->get_status();

        // Option: Auch ausstehende Zahlungen erlauben?
        $options = get_option( 'widerrufsrecht_button_options', array() );
        if ( ! empty( $options['allow_withdrawal_pending_payment'] ) ) {
            $valid_statuses[] = 'pending';
        }

        return in_array( $current_status, $valid_statuses, true );
    }

    /**
     * Prüft ob Bestellung noch in der Widerrufsfrist ist
     */
    public static function is_within_withdrawal_period( \WC_Order $order ): bool {
        $deadline = self::calculate_withdrawal_deadline( $order );
        $now = new \DateTime();

        return $now <= $deadline;
    }

    /**
     * Berechnet das Ende der Widerrufsfrist
     */
    public static function calculate_withdrawal_deadline( \WC_Order $order ): \DateTime {
        $order_date = $order->get_date_created();
        
        // Get configured withdrawal days from settings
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
            // Get configured additional shipping days from settings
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
     * Prüft ob Bestellung bereits widerrufen wurde
     */
    public static function is_already_withdrawn( \WC_Order $order ): bool {
        // Meta-Feld für Widerrufsstatus prüfen
        $withdrawal_status = $order->get_meta( '_withdrawal_status' );
        
        return in_array( $withdrawal_status, array( 'withdrawn', 'processing_withdrawal' ), true );
    }

    /**
     * Berechnet verbleibende Tage bis Fristende
     */
    public static function get_remaining_days( \WC_Order $order ): int {
        if ( ! self::is_within_withdrawal_period( $order ) ) {
            return 0;
        }

        $deadline = self::calculate_withdrawal_deadline( $order );
        $now = new \DateTime();
        $remaining_seconds = $deadline->getTimestamp() - $now->getTimestamp();

        return max( 0, (int) ceil( $remaining_seconds / DAY_IN_SECONDS ) );
    }

    /**
     * Berechnet verbleibende Stunden bis Fristende
     */
    public static function get_remaining_hours( \WC_Order $order ): int {
        if ( ! self::is_within_withdrawal_period( $order ) ) {
            return 0;
        }

        $deadline = self::calculate_withdrawal_deadline( $order );
        $now = new \DateTime();
        $diff = $now->diff( $deadline );

        return max( 0, ( $diff->days * 24 ) + $diff->h );
    }

    /**
     * Gibt Urgency-Level zurück (für CSS-Klassen)
     */
    public static function get_urgency_level( \WC_Order $order ): string {
        if ( ! self::is_within_withdrawal_period( $order ) ) {
            return 'expired';
        }

        $remaining_hours = self::get_remaining_hours( $order );

        if ( $remaining_hours <= 1 ) {
            return 'critical'; // Letzte Stunde
        } elseif ( $remaining_hours <= 24 ) {
            return 'urgent';   // Letzter Tag
        } elseif ( self::get_remaining_days( $order ) <= 3 ) {
            return 'warning';  // Letzte 3 Tage
        }

        return 'normal';
    }

    /**
     * Formatiert verbleibende Zeit für Anzeige
     */
    public static function format_remaining_time( \WC_Order $order ): string {
        if ( ! self::is_within_withdrawal_period( $order ) ) {
            return 'Frist abgelaufen';
        }

        $remaining_days = self::get_remaining_days( $order );
        $remaining_hours = self::get_remaining_hours( $order );

        if ( $remaining_days > 0 ) {
            return sprintf( '%d Tag%s', $remaining_days, $remaining_days === 1 ? '' : 'e' );
        } elseif ( $remaining_hours > 0 ) {
            return sprintf( '%d Stunde%s', $remaining_hours, $remaining_hours === 1 ? '' : 'n' );
        }

        return 'Weniger als 1 Stunde';
    }

    /**
     * Prüft ob Widerruf für Produktkategorie erlaubt ist
     */
    public static function is_category_withdrawable( \WC_Order $order ): bool {
        $non_withdrawable_categories = get_option( 'widerrufsrecht_excluded_categories', array() );
        
        if ( empty( $non_withdrawable_categories ) ) {
            return true;
        }

        foreach ( $order->get_items() as $item ) {
            $product = $item->get_product();
            if ( ! $product ) {
                continue;
            }

            $product_categories = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'ids' ) );
            
            // Wenn ein Produkt in einer ausgeschlossenen Kategorie ist
            if ( array_intersect( $product_categories, $non_withdrawable_categories ) ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Erweiterte Validierung für spezielle Fälle
     */
    public static function validate_special_cases( \WC_Order $order ): array {
        $validation_result = array(
            'valid' => true,
            'reason' => '',
            'details' => array()
        );

        // 1. Prüfung auf Sonderbestellungen
        if ( $order->get_meta( '_is_special_order' ) === 'yes' ) {
            $validation_result['valid'] = false;
            $validation_result['reason'] = 'Sonderbestellung nach Kundenwunsch';
            return $validation_result;
        }

        // 2. Prüfung auf Schnelllieferung
        $shipping_methods = $order->get_shipping_methods();
        foreach ( $shipping_methods as $shipping_method ) {
            if ( strpos( $shipping_method->get_method_id(), 'express' ) !== false ) {
                // Express-Lieferungen haben verkürzte Fristen
                $validation_result['details']['express_delivery'] = true;
            }
        }

        // 3. Prüfung auf B2B-Bestellungen
        if ( $order->get_meta( '_is_b2b_order' ) === 'yes' ) {
            // B2B könnte andere Regeln haben
            $validation_result['details']['b2b_order'] = true;
        }

        return $validation_result;
    }
}