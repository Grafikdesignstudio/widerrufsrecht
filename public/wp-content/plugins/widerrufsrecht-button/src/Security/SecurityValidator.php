<?php
/**
 * Security Validator für sicheren Input/Output
 * Verhindert XSS, SQL-Injection und andere Angriffe
 *
 * @package DKT\Widerrufsrecht\Security
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Security;

class SecurityValidator {

    /**
     * Sichere Input-Validierung mit strengen Regeln
     */
    public static function validate_and_sanitize_input( array $input, array $rules ): array {
        $sanitized = array();
        $errors = array();

        foreach ( $rules as $field => $rule ) {
            $value = $input[$field] ?? '';

            // Required-Prüfung
            if ( ! empty( $rule['required'] ) && empty( $value ) ) {
                $errors[] = sprintf( 'Feld "%s" ist erforderlich', $field );
                continue;
            }

            // Typ-basierte Sanitization
            switch ( $rule['type'] ) {
                case 'text':
                    $sanitized[$field] = self::sanitize_text_field_strict( $value );
                    break;
                    
                case 'email':
                    $sanitized[$field] = self::validate_email_strict( $value );
                    if ( ! $sanitized[$field] && ! empty( $value ) ) {
                        $errors[] = sprintf( 'Feld "%s" muss gültige E-Mail sein', $field );
                    }
                    break;
                    
                case 'textarea':
                    $sanitized[$field] = self::sanitize_textarea_strict( $value );
                    break;
                    
                case 'int':
                    $sanitized[$field] = self::validate_int_strict( $value, $rule );
                    break;
                    
                case 'url':
                    $sanitized[$field] = self::validate_url_strict( $value );
                    break;
                    
                default:
                    $sanitized[$field] = sanitize_text_field( $value );
            }

            // Längen-Validierung
            if ( isset( $rule['max_length'] ) && strlen( $sanitized[$field] ) > $rule['max_length'] ) {
                $errors[] = sprintf( 'Feld "%s" zu lang (max %d Zeichen)', $field, $rule['max_length'] );
            }

            if ( isset( $rule['min_length'] ) && strlen( $sanitized[$field] ) < $rule['min_length'] ) {
                $errors[] = sprintf( 'Feld "%s" zu kurz (min %d Zeichen)', $field, $rule['min_length'] );
            }

            // Pattern-Validierung
            if ( isset( $rule['pattern'] ) && ! preg_match( $rule['pattern'], $sanitized[$field] ) ) {
                $errors[] = sprintf( 'Feld "%s" hat ungültiges Format', $field );
            }
        }

        return array(
            'data' => $sanitized,
            'errors' => $errors,
            'valid' => empty( $errors )
        );
    }

    /**
     * Strenge Text-Sanitization (verhindert alle HTML/JS)
     */
    private static function sanitize_text_field_strict( string $value ): string {
        // Entferne alle HTML-Tags komplett
        $value = wp_strip_all_tags( $value );
        
        // Entferne potentiell gefährliche Zeichen
        $value = str_replace( array( '<', '>', '"', "'", '`', '\\' ), '', $value );
        
        // WordPress standard sanitization
        $value = sanitize_text_field( $value );
        
        // Zusätzliche Sicherheit: Entferne Script-ähnliche Strings
        $dangerous_patterns = array(
            '/javascript:/i',
            '/vbscript:/i',
            '/data:/i',
            '/on\w+\s*=/i',
            '/<script/i',
            '/<\/script/i',
            '/eval\s*\(/i',
            '/expression\s*\(/i'
        );
        
        foreach ( $dangerous_patterns as $pattern ) {
            $value = preg_replace( $pattern, '', $value );
        }

        return trim( $value );
    }

    /**
     * Strenge E-Mail-Validierung
     */
    private static function validate_email_strict( string $email ): string {
        $email = sanitize_email( $email );
        
        if ( ! is_email( $email ) ) {
            return '';
        }

        // Zusätzliche Prüfungen
        if ( strlen( $email ) > 254 ) { // RFC 5321 Limit
            return '';
        }

        // Verhindere gefährliche Domains (optional)
        $dangerous_domains = array( 'javascript', 'data', 'vbscript', 'file' );
        $domain = substr( strrchr( $email, '@' ), 1 );
        if ( in_array( strtolower( $domain ), $dangerous_domains ) ) {
            return '';
        }

        return $email;
    }

    /**
     * Strenge Textarea-Sanitization
     */
    private static function sanitize_textarea_strict( string $value ): string {
        // Entferne alle HTML-Tags außer sicheren
        $allowed_tags = ''; // Keine Tags erlaubt für maximale Sicherheit
        $value = wp_kses( $value, $allowed_tags );
        
        // WordPress standard sanitization
        $value = sanitize_textarea_field( $value );
        
        // Entferne gefährliche Patterns
        $dangerous_patterns = array(
            '/javascript:/i',
            '/vbscript:/i',
            '/data:/i',
            '/on\w+\s*=/i',
            '/<script/i',
            '/eval\s*\(/i'
        );
        
        foreach ( $dangerous_patterns as $pattern ) {
            $value = preg_replace( $pattern, '', $value );
        }

        return trim( $value );
    }

    /**
     * Strenge Integer-Validierung
     */
    private static function validate_int_strict( $value, array $rule ): int {
        $int_value = absint( $value );

        if ( isset( $rule['min'] ) && $int_value < $rule['min'] ) {
            return $rule['min'];
        }

        if ( isset( $rule['max'] ) && $int_value > $rule['max'] ) {
            return $rule['max'];
        }

        return $int_value;
    }

    /**
     * Strenge URL-Validierung
     */
    private static function validate_url_strict( string $url ): string {
        $url = esc_url_raw( $url );
        
        if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
            return '';
        }

        // Nur HTTP/HTTPS erlauben
        $scheme = parse_url( $url, PHP_URL_SCHEME );
        if ( ! in_array( $scheme, array( 'http', 'https' ) ) ) {
            return '';
        }

        return $url;
    }

    /**
     * Sichere Nonce-Validierung mit Rate Limiting
     */
    public static function verify_nonce_with_rate_limit( string $nonce, string $action, string $ip = '' ): bool {
        // Standard Nonce-Prüfung
        if ( ! wp_verify_nonce( $nonce, $action ) ) {
            return false;
        }

        // Rate Limiting pro IP
        if ( empty( $ip ) ) {
            $ip = self::get_client_ip();
        }

        $rate_key = 'security_rate_' . md5( $ip . $action );
        $attempts = get_transient( $rate_key ) ?: 0;

        if ( $attempts >= 5 ) { // SECURITY: Max 5 Versuche pro Stunde (reduziert von 10)
            return false;
        }

        // Zähler erhöhen
        set_transient( $rate_key, $attempts + 1, HOUR_IN_SECONDS );

        return true;
    }

    /**
     * Sichere File-Upload-Validierung
     */
    public static function validate_file_upload( array $file, array $options = array() ): array {
        $max_size = $options['max_size'] ?? 5 * 1024 * 1024; // 5MB default
        $allowed_types = $options['allowed_types'] ?? array( 'image/jpeg', 'image/png', 'application/pdf' );
        $allowed_extensions = $options['allowed_extensions'] ?? array( 'jpg', 'jpeg', 'png', 'pdf' );

        if ( $file['error'] !== UPLOAD_ERR_OK ) {
            return array( 'valid' => false, 'error' => 'Upload-Fehler: ' . $file['error'] );
        }

        // Größenprüfung
        if ( $file['size'] > $max_size ) {
            return array( 'valid' => false, 'error' => 'Datei zu groß' );
        }

        // MIME-Type prüfen
        $finfo = finfo_open( FILEINFO_MIME_TYPE );
        $real_mime_type = finfo_file( $finfo, $file['tmp_name'] );
        finfo_close( $finfo );

        if ( ! in_array( $real_mime_type, $allowed_types ) ) {
            return array( 'valid' => false, 'error' => 'Dateityp nicht erlaubt: ' . $real_mime_type );
        }

        // Dateiendung prüfen
        $file_extension = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
        if ( ! in_array( $file_extension, $allowed_extensions ) ) {
            return array( 'valid' => false, 'error' => 'Dateiendung nicht erlaubt: ' . $file_extension );
        }

        // Dateiname-Sicherheit
        $safe_filename = self::generate_safe_filename( $file['name'] );

        // Zusätzliche Sicherheitsprüfungen für Bilder
        if ( strpos( $real_mime_type, 'image/' ) === 0 ) {
            $image_info = getimagesize( $file['tmp_name'] );
            if ( $image_info === false ) {
                return array( 'valid' => false, 'error' => 'Ungültige Bilddatei' );
            }

            // Maximale Bildabmessungen (gegen Zip-Bombs)
            $max_width = $options['max_width'] ?? 5000;
            $max_height = $options['max_height'] ?? 5000;
            
            if ( $image_info[0] > $max_width || $image_info[1] > $max_height ) {
                return array( 'valid' => false, 'error' => 'Bildabmessungen zu groß' );
            }
        }

        return array( 
            'valid' => true, 
            'safe_filename' => $safe_filename,
            'mime_type' => $real_mime_type,
            'size' => $file['size']
        );
    }

    /**
     * Generiert sicheren Dateinamen
     */
    private static function generate_safe_filename( string $filename ): string {
        $pathinfo = pathinfo( $filename );
        $extension = strtolower( $pathinfo['extension'] );
        
        // Sichere UUID + Timestamp + Extension
        return sprintf( 
            '%s_%s.%s',
            date( 'Y-m-d_H-i-s' ),
            wp_generate_uuid4(),
            $extension
        );
    }

    /**
     * SECURITY: Sichere Client-IP Ermittlung mit Trusted Proxy Validation
     */
    public static function get_client_ip(): string {
        // SECURITY: Define trusted proxy ranges (adjust for your infrastructure)
        $trusted_proxies = array(
            '127.0.0.1',      // Localhost
            '10.0.0.0/8',     // Private networks
            '172.16.0.0/12',  // Private networks
            '192.168.0.0/16', // Private networks
        );
        
        $remote_addr = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        
        // If request doesn't come from trusted proxy, use REMOTE_ADDR directly
        if ( ! self::is_trusted_proxy( $remote_addr, $trusted_proxies ) ) {
            return $remote_addr;
        }
        
        // Only trust forwarded headers from trusted proxies
        $headers = array(
            'HTTP_CF_CONNECTING_IP',     // Cloudflare (only if using Cloudflare)
            'HTTP_X_FORWARDED_FOR',      // Standard proxy header
            'HTTP_X_REAL_IP',           // Nginx proxy
        );

        foreach ( $headers as $header ) {
            if ( ! empty( $_SERVER[$header] ) ) {
                $ip = $_SERVER[$header];
                
                // Handle multiple IPs (comma-separated) - take the first
                if ( strpos( $ip, ',' ) !== false ) {
                    $ip = trim( explode( ',', $ip )[0] );
                }

                // Validate IP and exclude private ranges for public IPs
                if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
                    return $ip;
                }
            }
        }

        return $remote_addr;
    }
    
    /**
     * SECURITY: Check if IP is from trusted proxy
     */
    private static function is_trusted_proxy( string $ip, array $trusted_ranges ): bool {
        foreach ( $trusted_ranges as $range ) {
            if ( strpos( $range, '/' ) !== false ) {
                // CIDR notation
                if ( self::ip_in_range( $ip, $range ) ) {
                    return true;
                }
            } else {
                // Single IP
                if ( $ip === $range ) {
                    return true;
                }
            }
        }
        return false;
    }
    
    /**
     * SECURITY: Check if IP is in CIDR range
     */
    private static function ip_in_range( string $ip, string $cidr ): bool {
        list( $subnet, $bits ) = explode( '/', $cidr );
        if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
            return false;
        }
        $ip = ip2long( $ip );
        $subnet = ip2long( $subnet );
        $mask = -1 << ( 32 - $bits );
        $subnet &= $mask;
        return ( $ip & $mask ) === $subnet;
    }

    /**
     * Content Security Policy Headers setzen
     */
    public static function set_security_headers(): void {
        // Prüfe ob Header bereits gesendet wurden
        if ( headers_sent() ) {
            return;
        }

        // CSP für Frontend
        if ( ! is_admin() ) {
            header( "Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; connect-src 'self';" );
        }

        // Weitere Security Headers
        header( 'X-Content-Type-Options: nosniff' );
        header( 'X-Frame-Options: SAMEORIGIN' );
        header( 'X-XSS-Protection: 1; mode=block' );
        header( 'Referrer-Policy: strict-origin-when-cross-origin' );
        header( 'Permissions-Policy: geolocation=(), microphone=(), camera=()' );
    }

    /**
     * Verhindert Directory Traversal
     */
    public static function prevent_directory_traversal( string $path ): string {
        // Entferne gefährliche Zeichen
        $path = str_replace( array( '../', '..\\', './', '.\\' ), '', $path );
        
        // Entferne NULL-Bytes
        $path = str_replace( "\0", '', $path );
        
        // Nur alphanumerische Zeichen, Bindestriche, Punkte und Unterstriche
        $path = preg_replace( '/[^a-zA-Z0-9._-]/', '', $path );

        return $path;
    }

    /**
     * Sichere Session-Verwaltung
     */
    public static function secure_session_start(): void {
        if ( session_status() === PHP_SESSION_NONE ) {
            // Check if headers have already been sent
            if ( headers_sent() ) {
                return; // Cannot configure session after headers are sent
            }
            
            // Sichere Session-Konfiguration
            ini_set( 'session.cookie_httponly', '1' );
            ini_set( 'session.cookie_secure', is_ssl() ? '1' : '0' );
            ini_set( 'session.cookie_samesite', 'Strict' );
            ini_set( 'session.use_strict_mode', '1' );
            ini_set( 'session.entropy_length', '32' );
            
            session_start();
            
            // Session-Fixation verhindern
            if ( ! isset( $_SESSION['initiated'] ) ) {
                session_regenerate_id( true );
                $_SESSION['initiated'] = true;
            }
        }
    }

    /**
     * Honeypot-Feld für Bot-Erkennung
     */
    public static function render_honeypot_field( string $field_name = 'website_url' ): string {
        return sprintf(
            '<div style="position: absolute; left: -9999px; visibility: hidden;">
                <label for="%1$s">Website URL (leave empty)</label>
                <input type="url" id="%1$s" name="%1$s" tabindex="-1" autocomplete="new-password">
            </div>',
            esc_attr( $field_name )
        );
    }

    /**
     * Prüft Honeypot-Feld (Bot-Erkennung)
     */
    public static function validate_honeypot( array $post_data, string $field_name = 'website_url' ): bool {
        return empty( $post_data[$field_name] );
    }

    /**
     * Loggt Sicherheitsereignisse
     */
    public static function log_security_event( string $event, array $data = array() ): void {
        $log_entry = array(
            'timestamp' => current_time( 'mysql' ),
            'event' => $event,
            'ip' => self::get_client_ip(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'user_id' => get_current_user_id(),
            'data' => $data
        );

        // In Datei loggen (für kritische Events)
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
        	error_log( 
            'WIDERRUF_SECURITY: ' . json_encode( $log_entry, JSON_UNESCAPED_UNICODE ),
            3,
            WP_CONTENT_DIR . '/widerruf-security.log'
        );
        }

        // Optional: In Datenbank speichern für Dashboard
        $security_log = get_option( 'widerrufsrecht_security_log', array() );
        $security_log[] = $log_entry;

        // Nur letzte 1000 Events behalten
        if ( count( $security_log ) > 1000 ) {
            $security_log = array_slice( $security_log, -1000 );
        }

        update_option( 'widerrufsrecht_security_log', $security_log );
    }
}