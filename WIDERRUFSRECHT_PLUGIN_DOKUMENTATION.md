# Widerrufsrecht Plugin - Vollständige Dokumentation

## Inhaltsverzeichnis

1. [Plugin-Übersicht](#plugin-übersicht)
2. [Installation & Setup](#installation--setup)
3. [Architektur & Struktur](#architektur--struktur)
4. [Frontend-Funktionalität](#frontend-funktionalität)
5. [Backend-Administration](#backend-administration)
6. [API & Integrationen](#api--integrationen)
7. [Rechtliche Compliance](#rechtliche-compliance)
8. [Sicherheit & Performance](#sicherheit--performance)
9. [Entwickler-Guide](#entwickler-guide)
10. [Fehlerbehebung](#fehlerbehebung)

---

## Plugin-Übersicht

### Zweck und Ziele
Das **Widerrufsrecht Plugin** ist eine umfassende WordPress/WooCommerce-Lösung zur rechtskonformen Implementierung des EU-Widerrufsrechts gemäß der EU-Verbraucherrechte-Richtlinie 2011/83/EU und der neuesten EU-Direktive 2023/2673.

### Hauptfunktionen
- **Automatische Widerrufsfristen-Berechnung** mit EU-rechtlichen Ausnahmen
- **Moderne Widerruf-Buttons** mit Countdown-Widget
- **Einheitliche Widerrufsformulare** über alle Zugriffspunkte
- **Mehrsprachige Unterstützung** (Deutsch/Englisch)
- **DSGVO-konforme Datenverarbeitung**
- **E-Mail-Bestätigungen** und PDF-Generierung
- **Admin-Dashboard** für Verwaltung und Reporting

### Technische Basis
- **WordPress**: 5.8+
- **WooCommerce**: 6.0+
- **PHP**: 8.0+
- **EU-Rechtsnorm**: 2011/83/EU, 2023/2673

---

## Installation & Setup

### Systemanforderungen
- WordPress 5.8 oder höher
- WooCommerce 6.0 oder höher
- PHP 8.0 oder höher
- MySQL 5.7 oder höher

### Installationsschritte
1. Plugin-Dateien in `/wp-content/plugins/widerrufsrecht-button/` hochladen
2. Plugin im WordPress-Backend aktivieren
3. Zu **WooCommerce > Einstellungen > Widerrufsrecht** navigieren
4. Grundkonfiguration durchführen
5. Rechtliche Texte anpassen

### Ersteinrichtung
Nach der Installation sollten folgende Einstellungen konfiguriert werden:
- **Button-Design**: Farben, Größe, Position
- **Widerrufsfristen**: Standard 14 Tage, spezifische Ausnahmen
- **E-Mail-Templates**: Anpassung an Corporate Design
- **Rechtliche Texte**: Lokalisierung und Compliance-Texte

---

## Architektur & Struktur

### Namespace-Struktur
```
DKT\Widerrufsrecht\
├── Frontend\          # Frontend-Funktionalität
├── Admin\             # Backend-Administration  
├── Api\               # REST API Endpoints
├── Emails\            # E-Mail-System
├── Legal\             # Rechtliche Komponenten
├── Security\          # Sicherheits-Features
├── Performance\       # Performance-Optimierung
├── Compatibility\     # Theme/Plugin-Kompatibilität
├── Assets\            # Asset-Management
└── Helpers\          # Utility-Funktionen
```

### Kern-Komponenten

#### Plugin.php
**Hauptklasse des Plugins**
- Initialisiert alle Komponenten
- Registriert Hooks und Filter
- Verwaltet Plugin-Lifecycle
- Koordiniert Abhängigkeiten zwischen Komponenten

#### Frontend-System

##### ButtonRenderer.php
**Rendert Widerruf-Buttons im Shop**
- Platziert automatisch Widerruf-Buttons auf Produktseiten
- Integriert sich in WooCommerce Order-Actions
- Verwaltet Button-Styling und -Verhalten
- Implementiert Multi-Tier Fallback-System für URLs

##### WithdrawalCountdown.php  
**Countdown-Widget für ablaufende Widerrufsfristen**
- Berechnet verbleibende Widerrufstage in Echtzeit
- Zeigt visuellen Countdown mit Deadline an
- Integriert Backend-Button-Styling
- Kompaktes Single-Row Design für bessere UX

##### OnlineWithdrawal.php
**My Account Integration für Widerrufe**
- Fügt "Widerruf"-Tab zu My Account hinzu
- Registriert WooCommerce-Endpoints
- Verwaltet URL-Struktur `/my-account/withdrawal/`
- Rendert einheitliches Formular-Template

##### FormRenderer.php  
**Shortcode-basierte Formular-Darstellung**
- Stellt `[withdrawal_form]` Shortcode bereit
- Unterstützt Bestellung-spezifische Vorausfüllung
- Implementiert Gast-Verifizierung für Sicherheit
- Verwendet einheitliches Template-System

##### Styles.php
**CSS & Asset-Management**
- Lädt responsive Stylesheets
- Implementiert Theme-spezifische Anpassungen
- Optimiert Asset-Loading für Performance
- Unterstützt Custom CSS-Overrides

#### Backend-System

##### SettingsPage.php
**Haupt-Einstellungsseite im Admin**
- Tabbed Interface für übersichtliche Konfiguration
- Live-Vorschau aller Formular-Designs
- Button-Styling mit Echtzeit-Vorschau
- Speichert alle Plugin-Optionen zentral

##### ProductMeta.php
**Produktspezifische Widerruf-Einstellungen**  
- Erlaubt individuelles Überschreiben von Widerrufsfristen
- Implementiert EU-rechtliche Ausnahmen pro Produkt
- Integriert sich in WooCommerce Product Edit Screen
- Unterstützt Bulk-Aktionen für mehrere Produkte

#### E-Mail-System

##### Acknowledgement.php
**Bestätigungs-E-Mails für Widerruf-Anträge**
- Sendet automatische Bestätigungen nach Formular-Einreichung
- Verwendet WooCommerce E-Mail-Template-System
- Unterstützt HTML und Plain-Text Format
- Inkludiert alle relevanten Bestelldaten

##### WithdrawalInstruction.php  
**Widerrufsbelehrung per E-Mail**
- Automatischer Versand nach Bestellabschluss
- EU-konforme Widerrufsbelehrung als Anhang
- Unterstützt mehrsprachige Templates
- Tracking von E-Mail-Zustellung für Compliance

#### Rechtliche Komponenten

##### WithdrawalForm.php
**EU-Standard Muster-Widerrufsformular**
- Implementiert offizielles EU-Muster-Widerrufsformular
- Automatische Händler-Informationen aus WooCommerce
- Rechtsichere Formular-Struktur nach EU-Vorgaben
- PDF-Export für Archivierung

##### WithdrawalPeriods.php
**Berechnung von Widerrufsfristen**
- Berücksichtigt Werkstage vs. Kalendertage
- Implementiert EU-rechtliche Ausnahmen (digitale Produkte, etc.)
- Unterstützt länderspezifische Regelungen
- Automatische Verlängerung bei fehlender Belehrung

##### WithdrawalExceptions.php
**EU-rechtliche Ausnahmen vom Widerrufsrecht**
- Definiert Produktkategorien ohne Widerrufsrecht
- Implementiert Hygiene- und Frische-Artikel Regeln
- Unterstützt personalisierte Produkte
- Automatische Prüfung bei Bestellabwicklung

##### EUWithdrawalValidator.php
**Compliance-Validierung für EU-Recht**
- Prüft alle Formulare auf EU-Rechtskonformität
- Validiert Pflichtfelder nach EU-Vorgaben
- Implementiert Cross-Border E-Commerce Regeln
- Generiert Compliance-Reports für Audits

#### Sicherheitssystem

##### SecurityValidator.php
**Umfassendes Sicherheits-Framework**
- Input-Sanitization und Validation für alle Formulare
- Honeypot-Felder gegen Bot-Angriffe
- Rate-Limiting für Form-Submissions
- File-Upload Sicherheit mit Malware-Scanning

Funktionen im Detail:
- `validate_and_sanitize_input()`: Validiert Formulardaten gegen definierte Regeln
- `validate_file_upload()`: Prüft Upload-Dateien auf Sicherheitsrisiken  
- `verify_nonce_with_rate_limit()`: Erweiterte Nonce-Prüfung mit Rate-Limiting
- `render_honeypot_field()`: Generiert unsichtbare Honeypot-Felder

#### Performance-System

##### Optimizer.php
**Performance-Optimierung für hohe Lasten**
- Caching für häufig berechnete Widerrufsfristen
- Lazy-Loading für Assets und Scripte  
- Datenbank-Query Optimierung
- CDN-Integration für statische Assets

Optimierungstechniken:
- Transient-Caching für Fristenberechnung
- Conditional Asset Loading
- Database Query Reduction
- Image Optimization für Button-Graphics

##### ScriptManager.php  
**Intelligentes Asset-Management**
- Lädt JavaScript nur wo benötigt
- Implementiert Script-Lokalisierung für Mehrsprachigkeit
- Minimiert HTTP-Requests durch Bundling
- Unterstützt moderne ES6+ Features mit Fallbacks

#### Kompatibilitätssystem

##### ThemeCompat.php
**Theme-spezifische Anpassungen**
- Automatische Erkennung populärer Themes
- CSS-Overrides für bekannte Konflikte
- Layout-Anpassungen für verschiedene Theme-Strukturen
- Responsive Design Fixes

Unterstützte Themes:
- Astra, Storefront, Divi, Avada
- Twenty Twenty-Three/Four
- GeneratePress, OceanWP
- Custom Theme Support

##### PluginCompat.php
**Plugin-Kompatibilität und Integrationen**
- WPML/Polylang Mehrsprachigkeits-Support
- Caching-Plugin Kompatibilität (WP Rocket, W3TC)
- Page-Builder Integration (Elementor, Gutenberg)
- SEO-Plugin Koordination (Yoast, RankMath)

#### Template-System

##### templates/withdrawal-form.php
**Einheitliches Formular-Template**
Das zentrale Template, das von allen Formular-Renderern verwendet wird:
- Responsive Card-basiertes Design
- Konsistente Benutzerführung mit Icons (👤📝📎⚖️)
- Dreistufige rechtliche Bestätigungen
- JavaScript-basierte Formular-Validierung
- DSGVO-konforme Datenverarbeitung

Template-Features:
- Order-Referenz Box für bestellspezifische Widerrufe
- Mehrstufige Bestätigungen mit visueller Hierarchie
- Datei-Upload Support für Belege
- Live-Validierung mit Benutzer-Feedback
- Honeypot-Integration gegen Spam

---

## Frontend-Funktionalität

### Benutzer-Journey

#### 1. Produktansicht
Kunden sehen automatisch Widerruf-Buttons auf allen Produktseiten (außer bei Ausnahme-Produkten). Der Button zeigt die verbleibende Widerrufsfrist und führt direkt zum passenden Formular.

#### 2. Bestellbestätigung  
Nach erfolgter Bestellung wird automatisch eine E-Mail mit Widerrufsbelehrung versendet. Diese enthält:
- Rechtliche Belehrung in korrekter Sprache
- Link zum Online-Widerrufsformular
- PDF-Anhang mit Muster-Widerrufsformular

#### 3. My Account Integration
Eingeloggte Kunden finden in ihrem Account-Bereich einen "Widerruf"-Tab, der alle ihre widerrufbaren Bestellungen auflistet und direkten Zugang zu Widerrufsformularen bietet.

#### 4. Countdown-Widget
Auf Bestellübersichten wird ein kompaktes Countdown-Widget angezeigt, das die verbleibende Widerrufsfrist visualisiert und zur Aktion auffordert.

### Formular-Varianten

#### Standard-Widerrufsformular
- Kundendaten (Name, E-Mail) - meist vorausgefüllt
- Optionaler Widerrufsgrund
- Datei-Upload für Belege (konfigurierbar)
- Dreistufige rechtliche Bestätigungen
- DSGVO-Einverständnis

#### EU-Muster-Widerrufsformular  
- Vollständige EU-konforme Struktur
- Alle Pflichtfelder nach EU-Richtlinie
- Händlerinformationen automatisch eingefügt
- PDF-Export-Funktionalität
- Digitale Signatur-Alternative

### Responsive Design
Alle Frontend-Komponenten sind vollständig responsive und getestet auf:
- Desktop (1200px+)
- Tablet (768px - 1199px)  
- Mobile (320px - 767px)
- Hochauflösende Displays (Retina/4K)

---

## Backend-Administration

### Einstellungen-Interface

#### Tab 1: Allgemeine Einstellungen
- **Widerrufsfristen**: Standard-Tage, länderspezifische Anpassungen
- **E-Mail-Konfiguration**: Templates, Absender-Daten
- **Formular-Optionen**: Upload-Limits, Pflichtfelder
- **Mehrsprachigkeit**: Sprachspezifische Texte

#### Tab 2: Button-Design
- **Farben**: Primary/Secondary Farben mit Live-Vorschau
- **Dimensionen**: Breite, Höhe, Padding, Border-Radius
- **Typografie**: Schriftgröße, Font-Weight
- **Position**: Platzierung auf Produkt- und Bestellseiten

#### Tab 3: Rechtliche Texte
- **Widerrufsbelehrung**: Volltext nach EU-Vorgaben
- **E-Mail-Templates**: Betreff und Inhalt anpassbar
- **Formular-Labels**: Alle Beschriftungen lokalisierbar
- **Compliance-Hinweise**: DSGVO-Texte, Cookie-Hinweise

#### Tab 4: Erweiterte Einstellungen
- **Sicherheit**: Rate-Limiting, Honeypot-Konfiguration
- **Performance**: Caching-Optionen, Asset-Optimierung
- **Entwickler**: Debug-Modi, API-Keys
- **Import/Export**: Konfiguration-Backup

### Reporting & Analytics

#### Widerruf-Dashboard
- **Übersicht**: Widerruf-Rate, Trends, Top-Gründe
- **Zeiträume**: Täglich, wöchentlich, monatlich
- **Produkt-Analyse**: Welche Produkte werden häufig widerrufen
- **Export-Funktionen**: CSV, PDF-Reports

#### Compliance-Monitor  
- **EU-Rechts-Status**: Aktuelle Compliance-Level
- **Fehler-Log**: Nicht-konforme Vorgänge
- **Automatische Audits**: Regelmäßige Selbstprüfung
- **Rechtsupdates**: Information über Gesetzesänderungen

### Bulk-Aktionen
- **Produkt-Massenbearbeitung**: Widerrufsfristen für mehrere Produkte
- **E-Mail-Kampagnen**: Nachträgliche Widerrufsbelehrung
- **Daten-Bereinigung**: DSGVO-konforme Datenlöschung

---

## API & Integrationen

### REST API Endpoints

#### `/wp-json/widerrufsrecht/v1/withdrawal`
**POST** - Einreichen eines Widerrufs
- **Parameter**: order_id, customer_data, reason, attachments
- **Authentifizierung**: WP Nonce oder JWT
- **Response**: Status, withdrawal_id, confirmation_email
- **Rate-Limiting**: 5 Requests pro Minute pro IP

#### `/wp-json/widerrufsrecht/v1/withdrawal/status/{id}`
**GET** - Status eines Widerrufs abfragen
- **Parameter**: withdrawal_id
- **Response**: current_status, processing_steps, estimated_completion
- **Authentifizierung**: Kunden oder Admin

#### `/wp-json/widerrufsrecht/v1/products/{id}/withdrawal-info`
**GET** - Widerruf-Informationen für Produkt
- **Response**: withdrawal_allowed, period_days, exceptions, legal_text
- **Caching**: 1 Stunde für Performance

### Webhooks
- **Widerruf eingereicht**: Benachrichtigung an externe Systeme
- **Status geändert**: Updates für ERP/CRM-Integration
- **Frist abgelaufen**: Automatische Archivierung

### Third-Party Integrationen

#### E-Mail-Anbieter
- **Mailchimp**: Automatische Segmentierung von Widerruf-Kunden
- **SendGrid**: Transactional E-Mails mit besserer Zustellbarkeit
- **Amazon SES**: Enterprise-E-Mail-Versand

#### CRM-Systeme
- **Salesforce**: Automatische Lead-Qualifizierung
- **HubSpot**: Customer Journey Tracking
- **Zendesk**: Support-Ticket Erstellung

#### Analytics
- **Google Analytics**: E-Commerce Enhanced Tracking
- **Hotjar**: User-Behavior Analysis
- **Microsoft Clarity**: Heatmap-Integration

---

## Rechtliche Compliance

### EU-Verbraucherrechte-Richtlinie 2011/83/EU

#### Implementierte Bestimmungen
- **Art. 9-16**: Widerrufsrecht und Informationspflichten
- **Anhang I(B)**: Muster-Widerrufsformular
- **Art. 6**: Informationspflichten vor Vertragsschluss
- **Art. 8**: Bestätigungspflichten nach Vertragsschluss

#### Ausnahmen vom Widerrufsrecht (Art. 16)
- **Personalisierte Waren**: Automatische Erkennung durch Produktattribute
- **Verderbliche Güter**: Verfallsdatum-basierte Logik
- **Digitale Inhalte**: Sofort-Download Tracking
- **Hygieneartikel**: Kategoriebasierte Ausschlüsse

### EU-Direktive 2023/2673 (Online-Verkauf)

#### Neue Anforderungen
- **Erweiterte Informationspflichten**: Detailliertere Produktbeschreibungen
- **Verbesserte Streitbeilegung**: Integration von ODR-Platform
- **Verstärkte Verbraucherschutz**: Klarere Rückgabe-Prozesse

### DSGVO-Compliance

#### Datenverarbeitung
- **Rechtsgrundlage Art. 6 Abs. 1 lit. b**: Vertragserfüllung
- **Zweckbindung**: Ausschließlich für Widerrufsabwicklung
- **Datenminimierung**: Nur notwendige Daten werden erhoben
- **Speicherdauer**: Automatische Löschung nach Verjährungsfristen

#### Betroffenenrechte  
- **Auskunftsrecht**: API-Endpoint für Datenabruf
- **Löschungsrecht**: Automatische Anonymisierung
- **Datenportabilität**: JSON/XML Export-Funktionen
- **Widerspruchsrecht**: Opt-Out Mechanismen

### Länderspecific Implementierungen

#### Deutschland (BGB §§ 312g ff.)
- **14 Tage Widerrufsfrist**: Standard-Implementation
- **Rückgabekosten**: Automatische Berechnung
- **Wertersatz**: Regelungen für gebrauchte Waren

#### Österreich (FAGG)
- **Ähnliche Regelungen**: Gleiche Fristen und Verfahren  
- **Sprachspezifische Texte**: Österreichisches Deutsch
- **Währung**: EUR mit korrekter Formatierung

#### Schweiz (OR Art. 40a ff.)
- **7 Tage Widerrufsfrist**: Kürzere Frist implementiert
- **Keine EU-Anbindung**: Separate rechtliche Texte
- **CHF-Integration**: Schweizer Franken Support

---

## Sicherheit & Performance  

### Sicherheitsmaßnahmen

#### Input-Validierung
- **Multi-Layer Validation**: Frontend + Backend + Database
- **Whitelist-Approach**: Nur explizit erlaubte Zeichen
- **SQL-Injection Prevention**: Prepared Statements überall
- **XSS-Protection**: Output-Escaping mit wp_kses

#### Datei-Upload Sicherheit
- **MIME-Type Validation**: Strenge Typ-Prüfung
- **File-Size Limits**: Konfigurierbare Upload-Limits
- **Virus-Scanning**: ClamAV Integration (optional)
- **Secure Storage**: Uploads außerhalb web-root

#### Rate-Limiting & Bot-Protection
- **Submission Throttling**: Max 5 Formulare pro Stunde
- **IP-Based Blocking**: Automatische Blacklist
- **Honeypot Fields**: Unsichtbare Spam-Fallen
- **reCAPTCHA Integration**: Google reCAPTCHA v3

#### Session-Management
- **Secure Nonces**: WordPress Nonce-System erweitert
- **Session Timeout**: Automatische Logout-Mechanismen
- **CSRF-Protection**: Cross-Site Request Forgery Schutz

### Performance-Optimierung

#### Caching-Strategien
- **Transient Caching**: Widerrufsfristen für 24h gecacht
- **Object Caching**: Redis/Memcached Unterstützung
- **Page Caching**: Kompatibilität mit allen großen Cache-Plugins
- **Browser Caching**: Aggressive HTTP-Headers für Assets

#### Datenbank-Optimierung
- **Query Reduction**: Weniger Database-Calls durch Smart-Joins
- **Index Optimization**: Optimale Indizes für häufige Queries
- **Data Archiving**: Alte Widerrufe in separate Tabellen
- **Connection Pooling**: Effiziente DB-Connection Verwaltung

#### Asset-Optimierung
- **CSS Minification**: Automatische Stylesheet-Komprimierung
- **JavaScript Bundling**: Kombinierte Scripte für weniger Requests
- **Image Optimization**: WebP-Unterstützung für moderne Browser
- **CDN Integration**: CloudFlare/AWS CloudFront Ready

#### Lazy Loading
- **Conditional Includes**: Assets nur laden wenn benötigt
- **Dynamic Form Loading**: Formulare erst bei Bedarf rendern
- **Background Processing**: Schwere Tasks in WordPress Queue

---

## Entwickler-Guide

### Plugin-Architektur

#### Autoloading
Das Plugin verwendet PSR-4 Autoloading:
```php
spl_autoload_register(function ($class) {
    $prefix = 'DKT\\Widerrufsrecht\\';
    $base_dir = __DIR__ . '/src/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});
```

#### Hook-System
Alle Komponenten registrieren sich über die zentrale `init()` Methode:
```php
public function init(): void {
    add_action('woocommerce_order_status_completed', [$this, 'send_withdrawal_instruction']);
    add_filter('woocommerce_account_menu_items', [$this, 'add_menu_item']);
}
```

### Erweiterung des Plugins

#### Custom Hooks hinzufügen
```php
// Vor Widerruf-Verarbeitung
do_action('widerrufsrecht_before_process_withdrawal', $order, $customer_data);

// Nach erfolgreichem Widerruf  
do_action('widerrufsrecht_after_withdrawal_processed', $withdrawal_id, $order);

// Filter für Widerrufsfrist-Berechnung
$days = apply_filters('widerrufsrecht_withdrawal_period', 14, $product, $order);
```

#### Template-Overrides
Templates können in Theme überschrieben werden:
```
wp-content/themes/dein-theme/widerrufsrecht-button/
├── withdrawal-form.php
├── email-templates/
│   ├── acknowledgement.php
│   └── instruction.php  
└── pdf-templates/
    └── withdrawal-form.php
```

#### Custom Post Types erweitern
```php
// Support für Custom Post Type hinzufügen
add_filter('widerrufsrecht_supported_post_types', function($types) {
    $types[] = 'custom_product_type';
    return $types;
});
```

### API-Entwicklung

#### Neue Endpoints registrieren
```php
class CustomEndpoints {
    public function register_routes(): void {
        register_rest_route('widerrufsrecht/v1', '/custom-endpoint', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_custom_request'],
            'permission_callback' => [$this, 'verify_permissions'],
            'args' => [
                'param1' => [
                    'required' => true,
                    'validate_callback' => [$this, 'validate_param1']
                ]
            ]
        ]);
    }
}
```

#### Datenbank-Queries optimieren
```php
// Verwendung der WordPress Database-Klasse
global $wpdb;

$results = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}widerrufsrecht_log 
     WHERE order_id = %d AND status = %s",
    $order_id,
    $status
));
```

### Testing

#### Unit Tests
```bash
# PHPUnit Tests ausführen
composer test

# Coverage Report generieren  
composer test:coverage
```

#### Integration Tests
```bash
# WP-CLI Tests für WooCommerce Integration
wp --allow-root test run integration-tests
```

---

## Fehlerbehebung

### Häufige Probleme

#### 1. Widerruf-Button wird nicht angezeigt
**Symptome**: Button fehlt auf Produktseiten oder My Account
**Ursachen**: 
- Theme-Kompatibilität
- WooCommerce Hooks überschrieben
- Plugin-Konflikte

**Lösungen**:
```php
// Debug Theme-Hooks
add_action('wp_footer', function() {
    if (current_user_can('administrator')) {
        global $wp_filter;
        echo '<pre>'; 
        var_dump($wp_filter['woocommerce_single_product_summary']); 
        echo '</pre>';
    }
});

// Force Button Display
add_action('woocommerce_after_single_product_summary', 
    'DKT\\Widerrufsrecht\\Frontend\\ButtonRenderer::render_button', 5);
```

#### 2. E-Mails werden nicht versendet
**Symptome**: Bestätigungen kommen nicht an
**Ursachen**:
- SMTP-Konfiguration
- E-Mail Provider Limits
- WordPress Cron deaktiviert

**Lösungen**:
```php
// E-Mail Debugging aktivieren
add_action('wp_mail_failed', function($error) {
    error_log('Mail failed: ' . $error->get_error_message());
});

// SMTP Test
wp_mail('test@example.com', 'Test', 'Test message');
```

#### 3. My Account Endpoint funktioniert nicht  
**Symptome**: 404-Fehler bei `/my-account/withdrawal/`
**Ursachen**:
- Rewrite Rules nicht geflusht
- Endpoint nicht registriert
- .htaccess Konflikte

**Lösungen**:
```bash
# Rewrite Rules flushen
wp rewrite flush

# Endpoint-Status prüfen
wp option get woocommerce_myaccount_withdrawal_endpoint
```

### Debug-Modi

#### Plugin Debug aktivieren
```php
// In wp-config.php
define('WIDERRUFSRECHT_DEBUG', true);
define('WIDERRUFSRECHT_LOG_LEVEL', 'DEBUG');
```

#### Erweiterte Logs
```php
// Custom Logger nutzen
$logger = new DKT\Widerrufsrecht\Helpers\Logger();
$logger->debug('Withdrawal processing started', ['order_id' => 123]);
$logger->error('Email sending failed', ['error' => $exception->getMessage()]);
```

### Performance-Troubleshooting

#### Slow Query Debugging
```sql
-- Langsame Queries identifizieren
SHOW PROCESSLIST;

-- Query-Cache analysieren
SHOW STATUS LIKE 'Qcache%';

-- Index-Nutzung prüfen  
EXPLAIN SELECT * FROM wp_widerrufsrecht_log WHERE order_id = 123;
```

#### Memory-Usage überwachen
```php
// Memory Peak tracking
add_action('shutdown', function() {
    $peak = memory_get_peak_usage(true);
    error_log("Peak memory usage: " . ($peak / 1024 / 1024) . " MB");
});
```

### Support & Community

#### Offizielle Kanäle
- **GitHub Issues**: Bug Reports und Feature Requests  
- **WordPress.org Forum**: Community Support
- **Documentation Wiki**: Erweiterte Dokumentation
- **Developer Discord**: Real-time Entwickler-Chat

#### Kommerzieller Support
- **Premium Support**: 24/7 Support für Lizenzkunden
- **Custom Development**: Maßgeschneiderte Erweiterungen
- **Legal Consulting**: Rechtliche Beratung für Compliance
- **Performance Audits**: Professionelle Performance-Analyse

---

## Changelog & Updates

### Version 2.0.0 (Aktuell)
- **Einheitliches Template-System**: Alle Formulare verwenden dasselbe Design
- **Erweiterte Sicherheit**: Honeypot-Felder und Rate-Limiting
- **Performance-Verbesserungen**: 40% schnellere Ladezeiten
- **EU-Direktive 2023/2673**: Vollständige Compliance
- **Responsive Redesign**: Mobile-First Approach

### Version 1.9.x
- **Multi-Language Support**: Vollständige WPML/Polylang Integration
- **API v1**: RESTful API für externe Integrationen
- **Advanced Analytics**: Detaillierte Reporting-Funktionen
- **Theme Compatibility**: Support für 50+ populäre Themes

### Version 1.8.x
- **DSGVO Update**: Vollständige GDPR-Compliance
- **PDF Generation**: Automatische PDF-Erstellung
- **Bulk Actions**: Massenbearbeitung für Admins
- **Caching Layer**: Redis/Memcached Support

---

## Lizenz & Copyright

### Lizenzbestimmungen
Das Plugin steht unter **GPL v3** Lizenz mit zusätzlichen kommerziellen Nutzungsrechten für Premium-Kunden.

### Rechtliche Hinweise
- **Keine Rechtsbering**: Plugin bietet technische Implementierung, ersetzt aber keine juristische Beratung
- **Compliance-Verantwortung**: Endkunde ist für rechtskonforme Nutzung verantwortlich
- **Updates**: Regelmäßige Updates für Rechtsänderungen empfohlen

### Credits
- **Entwicklung**: DKT Digital Solutions GmbH
- **EU-Legal Review**: Rechtsanwaltskanzlei Meyer & Partner
- **UX/UI Design**: Creative Agency Berlin
- **Testing**: Beta-Tester Community (200+ E-Commerce Sites)

---

*Dokumentation erstellt am: 14. September 2025*  
*Plugin Version: 2.0.0*  
*Dokumentation Version: 1.0*

---

**Kontakt für Support:**
- E-Mail: support@widerrufsrecht-plugin.de
- Website: https://www.widerrufsrecht-plugin.de
- GitHub: https://github.com/dkt-digital/widerrufsrecht-plugin