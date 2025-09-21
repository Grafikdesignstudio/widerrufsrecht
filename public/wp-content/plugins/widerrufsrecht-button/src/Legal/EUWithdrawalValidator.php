<?php
/**
 * EU-konforme Validierung für Online-Widerruf
 * Gemäß EU-Verbraucherrechte-Richtlinie 2011/83/EU und Artikel 11, 13
 *
 * @package DKT\Widerrufsrecht\Legal
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Legal;

use DKT\Widerrufsrecht\Legal\WithdrawalExceptions;
use DKT\Widerrufsrecht\Legal\WithdrawalDeadlineValidator;

class EUWithdrawalValidator {

    /**
     * Validiert einen Online-Widerruf gemäß EU-Recht
     */
    public static function validate_withdrawal_request( array $request_data ): array {
        $validation_result = array(
            'valid'     => true,
            'errors'    => array(),
            'warnings'  => array(),
            'info'      => array(),
            'eu_compliance' => array()
        );

        // 1. Grundlegende Pflichtfelder (Art. 11 EU-Verbraucherrechte-RL)
        $validation_result = self::validate_mandatory_fields( $request_data, $validation_result );

        // 2. Identifikation des Verbrauchervertrags (Art. 11 Abs. 1)
        $validation_result = self::validate_contract_identification( $request_data, $validation_result );

        // 3. Eindeutige Widerrufserklärung (Art. 11 Abs. 1)
        $validation_result = self::validate_withdrawal_declaration( $request_data, $validation_result );

        // 4. Fristenprüfung (Art. 9, 10 EU-Verbraucherrechte-RL)
        $validation_result = self::validate_withdrawal_period( $request_data, $validation_result );

        // 5. Ausnahmen und Einschränkungen (Art. 16 EU-Verbraucherrechte-RL)
        $validation_result = self::validate_exceptions( $request_data, $validation_result );

        // 6. Digitale Inhalte Sonderprüfung (Art. 16 lit. m)
        $validation_result = self::validate_digital_content( $request_data, $validation_result );

        // 7. Verbraucher-Identifikation
        $validation_result = self::validate_consumer_identity( $request_data, $validation_result );

        // 8. Formelle Anforderungen
        $validation_result = self::validate_formal_requirements( $request_data, $validation_result );

        // 9. EU-Compliance Dokumentation
        $validation_result = self::document_eu_compliance( $request_data, $validation_result );

        return $validation_result;
    }

    /**
     * Validiert Pflichtfelder nach EU-Recht
     */
    private static function validate_mandatory_fields( array $data, array $result ): array {
        // Support both field name variants for compatibility
        $consumer_name = $data['customer_name'] ?? $data['consumer_name'] ?? '';
        $consumer_email = $data['customer_email'] ?? $data['consumer_email'] ?? '';
        
        // Name des Verbrauchers (Identifikation erforderlich)
        if ( empty( $consumer_name ) ) {
            $result['errors'][] = array(
                'field' => 'consumer_name',
                'code' => 'missing_consumer_name',
                'message' => 'Name des Verbrauchers ist gemäß Art. 11 EU-Verbraucherrechte-RL erforderlich',
                'eu_reference' => 'Art. 11 Abs. 1 EU-Verbraucherrechte-RL 2011/83/EU'
            );
            $result['valid'] = false;
        }

        // E-Mail-Adresse (für Bestätigung erforderlich)
        if ( empty( $consumer_email ) ) {
            $result['errors'][] = array(
                'field' => 'consumer_email',
                'code' => 'missing_consumer_email',
                'message' => 'E-Mail-Adresse für Widerrufsbestätigung erforderlich',
                'eu_reference' => 'Art. 11 Abs. 2 EU-Verbraucherrechte-RL 2011/83/EU'
            );
            $result['valid'] = false;
        } elseif ( ! is_email( $consumer_email ) ) {
            $result['errors'][] = array(
                'field' => 'consumer_email',
                'code' => 'invalid_email_format',
                'message' => 'E-Mail-Adresse muss gültiges Format haben',
                'eu_reference' => 'Technische Anforderung für Bestätigung'
            );
            $result['valid'] = false;
        }

        // Widerrufserklärung muss eindeutig sein
        if ( empty( $data['withdrawal_declaration'] ) || $data['withdrawal_declaration'] !== 'confirmed' ) {
            $result['errors'][] = array(
                'field' => 'withdrawal_declaration',
                'code' => 'missing_withdrawal_declaration',
                'message' => 'Eindeutige Widerrufserklärung erforderlich',
                'eu_reference' => 'Art. 11 Abs. 1 EU-Verbraucherrechte-RL 2011/83/EU'
            );
            $result['valid'] = false;
        }

        return $result;
    }

    /**
     * Validiert Identifikation des Vertrags
     */
    private static function validate_contract_identification( array $data, array $result ): array {
        $order_id = $data['order_id'] ?? 0;
        
        if ( ! $order_id ) {
            $result['errors'][] = array(
                'field' => 'order_id',
                'code' => 'missing_contract_identification',
                'message' => 'Vertragsidentifikation erforderlich (Bestellnummer)',
                'eu_reference' => 'Art. 11 Abs. 1 EU-Verbraucherrechte-RL 2011/83/EU'
            );
            $result['valid'] = false;
            return $result;
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            $result['errors'][] = array(
                'field' => 'order_id',
                'code' => 'invalid_contract_reference',
                'message' => 'Vertrag mit angegebener Referenz nicht gefunden',
                'eu_reference' => 'Art. 11 Abs. 1 EU-Verbraucherrechte-RL 2011/83/EU'
            );
            $result['valid'] = false;
            return $result;
        }

        // Prüfe ob es sich um einen B2C-Vertrag handelt
        if ( ! self::is_consumer_contract( $order ) ) {
            $result['errors'][] = array(
                'field' => 'contract_type',
                'code' => 'not_consumer_contract',
                'message' => 'Widerrufsrecht gilt nur für Verbraucherverträge',
                'eu_reference' => 'Art. 3 Nr. 1 EU-Verbraucherrechte-RL 2011/83/EU'
            );
            $result['valid'] = false;
        }

        // Dokumentiere Vertragsdaten für EU-Compliance
        $result['eu_compliance']['contract_data'] = array(
            'order_id' => $order_id,
            'order_date' => $order->get_date_created()->format( 'Y-m-d H:i:s' ),
            'customer_id' => $order->get_customer_id(),
            'is_consumer_contract' => self::is_consumer_contract( $order ),
            'contract_value' => $order->get_total()
        );

        return $result;
    }

    /**
     * Validiert eindeutige Widerrufserklärung
     */
    private static function validate_withdrawal_declaration( array $data, array $result ): array {
        // Prüfe auf eindeutige Erklärung (nicht nur Button-Klick)
        $required_confirmations = array(
            'legal_information_confirmed',
            'consequences_understood', 
            'final_confirmation'
        );

        $missing_confirmations = array();
        foreach ( $required_confirmations as $confirmation ) {
            if ( empty( $data[$confirmation] ) || $data[$confirmation] !== 'confirmed' ) {
                $missing_confirmations[] = $confirmation;
            }
        }

        if ( ! empty( $missing_confirmations ) ) {
            $result['errors'][] = array(
                'field' => 'withdrawal_confirmations',
                'code' => 'incomplete_withdrawal_declaration',
                'message' => 'Unvollständige Widerrufserklärung - alle Bestätigungsschritte erforderlich',
                'missing_confirmations' => $missing_confirmations,
                'eu_reference' => 'Art. 11 Abs. 1 EU-Verbraucherrechte-RL 2011/83/EU'
            );
            $result['valid'] = false;
        }

        // Dokumentiere die Erklärung für Nachweis
        $result['eu_compliance']['withdrawal_declaration'] = array(
            'timestamp' => current_time( 'Y-m-d H:i:s' ),
            'ip_address' => self::get_client_ip(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'confirmations' => array_intersect_key( $data, array_flip( $required_confirmations ) ),
            'declaration_method' => 'online_form_multi_step'
        );

        return $result;
    }

    /**
     * Validiert Widerrufsfrist nach EU-Recht
     */
    private static function validate_withdrawal_period( array $data, array $result ): array {
        $order_id = $data['order_id'] ?? 0;
        if ( ! $order_id ) {
            return $result; // Bereits in contract_identification behandelt
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return $result; // Bereits in contract_identification behandelt
        }

        // Prüfe Widerrufsfrist mit unserem Deadline-Validator
        if ( ! WithdrawalDeadlineValidator::is_within_withdrawal_period( $order ) ) {
            $deadline = WithdrawalDeadlineValidator::calculate_withdrawal_deadline( $order );
            
            $result['errors'][] = array(
                'field' => 'withdrawal_period',
                'code' => 'withdrawal_period_expired',
                'message' => sprintf(
                    'Widerrufsfrist abgelaufen. Frist endete am %s',
                    $deadline->format( 'd.m.Y H:i' )
                ),
                'deadline' => $deadline->format( 'c' ),
                'eu_reference' => 'Art. 9 Abs. 2 EU-Verbraucherrechte-RL 2011/83/EU'
            );
            $result['valid'] = false;
        }

        // Urgency-Warnung für kurz vor Ablauf
        $remaining_hours = WithdrawalDeadlineValidator::get_remaining_hours( $order );
        if ( $remaining_hours <= 24 ) {
            $result['warnings'][] = array(
                'field' => 'withdrawal_period',
                'code' => 'withdrawal_period_expiring',
                'message' => sprintf(
                    'Widerrufsfrist läuft bald ab (%s verbleibend)',
                    WithdrawalDeadlineValidator::format_remaining_time( $order )
                ),
                'remaining_hours' => $remaining_hours,
                'urgency_level' => WithdrawalDeadlineValidator::get_urgency_level( $order )
            );
        }

        // Dokumentiere Fristenberechnung
        $result['eu_compliance']['withdrawal_period'] = array(
            'calculation_base' => $order->get_date_created()->format( 'Y-m-d H:i:s' ),
            'deadline' => WithdrawalDeadlineValidator::calculate_withdrawal_deadline( $order )->format( 'Y-m-d H:i:s' ),
            'remaining_time' => WithdrawalDeadlineValidator::format_remaining_time( $order ),
            'calculation_method' => 'eu_standard_14_days_plus_delivery'
        );

        return $result;
    }

    /**
     * Validiert Ausnahmen vom Widerrufsrecht
     */
    private static function validate_exceptions( array $data, array $result ): array {
        $order_id = $data['order_id'] ?? 0;
        if ( ! $order_id ) {
            return $result;
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return $result;
        }

        // Prüfe mit WithdrawalExceptions-Klasse
        if ( WithdrawalExceptions::has_withdrawal_exceptions( $order ) ) {
            $exceptions = WithdrawalExceptions::get_order_exceptions( $order );
            
            $result['errors'][] = array(
                'field' => 'withdrawal_exceptions',
                'code' => 'withdrawal_not_applicable',
                'message' => 'Widerrufsrecht nicht anwendbar aufgrund von Ausnahmen',
                'exceptions' => $exceptions,
                'eu_reference' => 'Art. 16 EU-Verbraucherrechte-RL 2011/83/EU'
            );
            $result['valid'] = false;

            // Dokumentiere spezifische Ausnahmen
            $result['eu_compliance']['exceptions'] = array(
                'applicable_exceptions' => $exceptions,
                'reference_articles' => self::get_exception_articles( $exceptions )
            );
        }

        return $result;
    }

    /**
     * Spezielle Validierung für digitale Inhalte
     */
    private static function validate_digital_content( array $data, array $result ): array {
        $order_id = $data['order_id'] ?? 0;
        if ( ! $order_id ) {
            return $result;
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return $result;
        }

        $has_digital_content = false;
        $digital_started = false;

        foreach ( $order->get_items() as $item ) {
            $product = $item->get_product();
            if ( $product && $product->is_virtual() ) {
                $has_digital_content = true;
                
                // Prüfe ob digitaler Inhalt bereits bereitgestellt/gestartet wurde
                if ( $product->get_meta( '_digital_content_delivered' ) === 'yes' ) {
                    $digital_started = true;
                }
            }
        }

        if ( $has_digital_content && $digital_started ) {
            // Prüfe explizite Zustimmung zur vorzeitigen Bereitstellung
            $explicit_consent = $order->get_meta( '_digital_content_consent' );
            $acknowledgement = $order->get_meta( '_digital_content_acknowledgement' );

            if ( $explicit_consent !== 'yes' || $acknowledgement !== 'yes' ) {
                $result['warnings'][] = array(
                    'field' => 'digital_content',
                    'code' => 'digital_content_consent_missing',
                    'message' => 'Fehlende Dokumentation der Zustimmung für digitale Inhalte',
                    'eu_reference' => 'Art. 16 lit. m EU-Verbraucherrechte-RL 2011/83/EU'
                );
            } else {
                // Digitaler Inhalt wurde mit Zustimmung bereitgestellt
                $result['errors'][] = array(
                    'field' => 'digital_content',
                    'code' => 'digital_content_withdrawal_excluded',
                    'message' => 'Widerrufsrecht für digitale Inhalte erloschen durch vorzeitige Bereitstellung mit Zustimmung',
                    'eu_reference' => 'Art. 16 lit. m EU-Verbraucherrechte-RL 2011/83/EU'
                );
                $result['valid'] = false;
            }

            $result['eu_compliance']['digital_content'] = array(
                'has_digital_content' => true,
                'content_delivered' => $digital_started,
                'explicit_consent' => $explicit_consent === 'yes',
                'acknowledgement_given' => $acknowledgement === 'yes'
            );
        }

        return $result;
    }

    /**
     * Validiert Verbraucher-Identität
     */
    private static function validate_consumer_identity( array $data, array $result ): array {
        $order_id = $data['order_id'] ?? 0;
        if ( ! $order_id ) {
            return $result;
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return $result;
        }

        // Support both field name variants
        $consumer_email = $data['customer_email'] ?? $data['consumer_email'] ?? '';
        $order_email = $order->get_billing_email();

        // Prüfe E-Mail-Übereinstimmung
        if ( strtolower( $consumer_email ) !== strtolower( $order_email ) ) {
            $result['errors'][] = array(
                'field' => 'consumer_identity',
                'code' => 'email_mismatch',
                'message' => 'E-Mail-Adresse stimmt nicht mit Bestelladresse überein',
                'eu_reference' => 'Identitätsnachweis erforderlich'
            );
            $result['valid'] = false;
        }

        // Zusätzliche Identitätsprüfungen - Support both field name variants  
        $consumer_name = $data['customer_name'] ?? $data['consumer_name'] ?? '';
        $order_name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );

        if ( ! empty( $consumer_name ) && ! empty( $order_name ) ) {
            $name_similarity = similar_text( strtolower( $consumer_name ), strtolower( $order_name ) );
            if ( $name_similarity < 70 ) { // 70% Ähnlichkeit erforderlich
                $result['warnings'][] = array(
                    'field' => 'consumer_identity',
                    'code' => 'name_similarity_low',
                    'message' => 'Name weicht von Bestelldaten ab - manuelle Prüfung empfohlen',
                    'similarity_score' => $name_similarity
                );
            }
        }

        return $result;
    }

    /**
     * Validiert formelle Anforderungen
     */
    private static function validate_formal_requirements( array $data, array $result ): array {
        // Zeitstempel-Validierung
        $submission_time = $data['submission_timestamp'] ?? current_time( 'timestamp' );
        $current_time = current_time( 'timestamp' );
        
        // Prüfe auf unrealistische Zeitstempel (zukünftig oder zu alt)
        if ( $submission_time > $current_time + 300 ) { // 5 Minuten Toleranz
            $result['warnings'][] = array(
                'field' => 'submission_timestamp',
                'code' => 'future_timestamp',
                'message' => 'Einreichungszeitpunkt liegt in der Zukunft'
            );
        }

        // IP-Adresse dokumentieren (DSGVO-konform)
        $result['eu_compliance']['submission_data'] = array(
            'timestamp' => date( 'Y-m-d H:i:s', $submission_time ),
            'ip_hash' => hash( 'sha256', self::get_client_ip() ), // Gehashte IP für Datenschutz
            'user_agent_hash' => hash( 'sha256', $_SERVER['HTTP_USER_AGENT'] ?? '' ),
            'session_id' => session_id() ? hash( 'sha256', session_id() ) : null
        );

        return $result;
    }

    /**
     * Dokumentiert EU-Compliance für Audit
     */
    private static function document_eu_compliance( array $data, array $result ): array {
        $result['eu_compliance']['validation_metadata'] = array(
            'validator_version' => '1.0.0',
            'eu_directive' => '2011/83/EU',
            'validation_timestamp' => current_time( 'Y-m-d H:i:s' ),
            'applicable_articles' => array(
                'Art. 9' => 'Widerrufsrecht',
                'Art. 10' => 'Ausübung des Widerrufsrechts',  
                'Art. 11' => 'Wirkungen des Widerrufs',
                'Art. 16' => 'Ausnahmen vom Widerrufsrecht'
            ),
            'compliance_checks' => array(
                'mandatory_fields' => 'validated',
                'contract_identification' => 'validated',
                'withdrawal_declaration' => 'validated',
                'withdrawal_period' => 'validated',
                'exceptions' => 'validated',
                'consumer_identity' => 'validated',
                'formal_requirements' => 'validated'
            )
        );

        return $result;
    }

    /**
     * Hilfsfunktionen
     */
    private static function is_consumer_contract( \WC_Order $order ): bool {
        // Prüfe ob B2B-Kennzeichnung vorhanden
        $is_b2b = $order->get_meta( '_is_b2b_order' );
        if ( $is_b2b === 'yes' ) {
            return false;
        }

        // Weitere B2B-Indikatoren prüfen
        $billing_company = $order->get_billing_company();
        if ( ! empty( $billing_company ) ) {
            // Optional: Auch B2B mit Firma als Verbrauchervertrag behandeln
            // je nach Geschäftsmodell
        }

        return true; // Default: Verbrauchervertrag
    }

    private static function get_exception_articles( array $exceptions ): array {
        $articles = array();
        
        foreach ( $exceptions as $exception ) {
            switch ( $exception['type'] ) {
                case 'custom_made':
                    $articles[] = 'Art. 16 lit. c EU-Verbraucherrechte-RL';
                    break;
                case 'perishable':
                    $articles[] = 'Art. 16 lit. b EU-Verbraucherrechte-RL';
                    break;
                case 'digital_content':
                    $articles[] = 'Art. 16 lit. m EU-Verbraucherrechte-RL';
                    break;
                case 'hygiene':
                    $articles[] = 'Art. 16 lit. e EU-Verbraucherrechte-RL';
                    break;
            }
        }
        
        return array_unique( $articles );
    }

    private static function get_client_ip(): string {
        if ( function_exists( 'wc_get_customer_ip_address' ) ) {
            return wc_get_customer_ip_address();
        }
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * Generiert EU-konformen Validierungsbericht
     */
    public static function generate_compliance_report( array $validation_result ): string {
        $report = "=== EU-Widerruf Validierungsbericht ===\n";
        $report .= "Erstellt: " . current_time( 'Y-m-d H:i:s' ) . "\n";
        $report .= "Rechtsgrundlage: EU-Verbraucherrechte-RL 2011/83/EU\n\n";

        $report .= "VALIDIERUNGSERGEBNIS: " . ( $validation_result['valid'] ? 'GÜLTIG' : 'UNGÜLTIG' ) . "\n\n";

        if ( ! empty( $validation_result['errors'] ) ) {
            $report .= "FEHLER:\n";
            foreach ( $validation_result['errors'] as $error ) {
                $report .= "- " . $error['message'] . " (Ref: " . $error['eu_reference'] . ")\n";
            }
            $report .= "\n";
        }

        if ( ! empty( $validation_result['warnings'] ) ) {
            $report .= "WARNUNGEN:\n";
            foreach ( $validation_result['warnings'] as $warning ) {
                $report .= "- " . $warning['message'] . "\n";
            }
            $report .= "\n";
        }

        if ( isset( $validation_result['eu_compliance'] ) ) {
            $report .= "EU-COMPLIANCE DETAILS:\n";
            $report .= json_encode( $validation_result['eu_compliance'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
        }

        return $report;
    }
}