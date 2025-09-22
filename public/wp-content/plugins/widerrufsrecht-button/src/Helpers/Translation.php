<?php
/**
 * Translation helper for consistent German texts
 *
 * @package DKT\Widerrufsrecht\Helpers
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Helpers;

class Translation {

	/**
	 * Get German translation for common terms
	 *
	 * @param string $key Translation key.
	 * @param string $fallback Optional fallback text.
	 * @return string Translated text.
	 */
	public static function get( string $key, string $fallback = '' ): string {
		$translations = array(
			// Admin Menu
			'widerrufsrecht_button_settings' => 'Widerrufsrecht Button Einstellungen',
			'widerrufsrecht_button'          => 'Widerrufsrecht Button',

			// Tabs
			'general'                        => 'Allgemein',
			'placements'                     => 'Platzierungen',
			'emails'                         => 'E-Mails',
			'form'                           => 'Formular',
			'privacy'                        => 'Datenschutz',
			'logs'                           => 'Protokolle',
			'exceptions'                     => 'Ausschlüsse',
			'license'                        => 'Lizenz',

			// General Settings
			'general_settings'               => 'Allgemeine Einstellungen',
			'license_key'                    => 'Lizenz-Schlüssel',
			'api_base_url'                   => 'API Basis-URL',
			'client_api_key'                 => 'Client API-Schlüssel',
			'sales_api_key'                  => 'Sales API-Schlüssel',
			'form_page'                      => 'Widerrufsformular-Seite',

			// Product Meta
			'license_product'                => 'Lizenz-Produkt',
			'license_plan'                   => 'Lizenz-Plan',
			'license_duration'               => 'Lizenz-Laufzeit (Monate)',
			'auto_renewal'                   => 'Automatische Verlängerung',
			'withdrawal_exceptions'          => 'Widerrufsausschlüsse (EU-Artikel 18-20)',
			'auto_detected_exceptions'       => 'Automatisch erkannte Ausschlüsse',
			'manual_exceptions'              => 'Manuelle Ausschlüsse',

			// Withdrawal Exceptions
			'excluded_categories'            => 'Ausgeschlossene Kategorien',
			'excluded_product_types'         => 'Ausgeschlossene Produkttypen',
			'min_price_exception'            => 'Mindestpreis-Ausschluss',
			'excluded_shipping_classes'      => 'Ausgeschlossene Versandklassen',
			'global_withdrawal_exceptions'   => 'Globale Widerrufsausschlüsse',

			// Common Actions
			'save_changes'                   => 'Änderungen speichern',
			'select_plan'                    => 'Plan auswählen...',
			'yes'                            => 'Ja',
			'no'                             => 'Nein',
			'active'                         => 'Aktiv',
			'revoked'                        => 'Widerrufen',
			'expired'                        => 'Abgelaufen',

			// License Plans
			'starter_plan'                   => 'Starter (1 Domain)',
			'business_plan'                  => 'Business (5 Domains)',
			'unlimited_plan'                 => 'Unbegrenzte Domains',
			'developer_plan'                 => 'Developer Unlimited (intern)',

			// Descriptions
			'license_product_desc'           => 'Aktivieren Sie diese Option, wenn dieses Produkt eine Lizenz für das Widerrufsrecht Button Plugin gewährt.',
			'license_plan_desc'              => 'Wählen Sie den Lizenz-Plan aus, den dieses Produkt bereitstellt.',
			'license_duration_desc'          => 'Anzahl der Monate, für die die Lizenz gültig ist.',
			'auto_renewal_desc'              => 'Automatische Verlängerung der Lizenz aktivieren.',
			'withdrawal_exceptions_desc'     => 'Konfigurieren Sie Widerrufsausschlüsse für dieses Produkt gemäß EU-Richtlinie 2023/2673.',
			'auto_detected_desc'             => 'Basierend auf Produkttyp und Kategorien wurden folgende Ausschlüsse automatisch erkannt:',
			'manual_exceptions_desc'         => 'Wählen Sie manuelle Ausschlüsse aus, die automatisch erkannte überschreiben oder ergänzen. Manuelle Ausschlüsse haben Vorrang.',
			'global_exceptions_desc'         => 'Definieren Sie globale Regeln für Widerrufsausschlüsse. Diese gelten zusätzlich zu den produktspezifischen Einstellungen.',
			'excluded_categories_desc'       => 'Produktkategorien, die global vom Widerruf ausgeschlossen sind. Strg+Klick für Mehrfachauswahl.',
			'excluded_product_types_desc'    => 'Produkttypen, die global vom Widerruf ausgeschlossen sind.',
			'min_price_exception_desc'       => 'Produkte unter diesem Preis sind vom Widerruf ausgeschlossen. 0 = deaktiviert.',
			'excluded_shipping_classes_desc' => 'Versandklassen, die global vom Widerruf ausgeschlossen sind. Strg+Klick für Mehrfachauswahl.',
			'no_shipping_classes'            => 'Keine Versandklassen gefunden.',
		);

		return $translations[ $key ] ?? $fallback ?? $key;
	}

	/**
	 * Echo translated text
	 *
	 * @param string $key Translation key.
	 * @param string $fallback Optional fallback text.
	 */
	public static function e( string $key, string $fallback = '' ): void {
		echo esc_html( self::get( $key, $fallback ) );
	}

	/**
	 * Return translated and escaped text for attributes
	 *
	 * @param string $key Translation key.
	 * @param string $fallback Optional fallback text.
	 * @return string Escaped translated text.
	 */
	public static function attr( string $key, string $fallback = '' ): string {
		return esc_attr( self::get( $key, $fallback ) );
	}
}
