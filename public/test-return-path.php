<?php
/**
 * Test PHPMailer Return-Path Configuration
 */

require_once __DIR__ . '/wp-load.php';

echo "<h1>Test PHPMailer Return-Path Konfiguration</h1>\n";

// Test the PHPMailer hook
echo "<h2>PHPMailer Hook Test</h2>\n";
echo "<p>Der PHPMailer Hook 'phpmailer_init' ist jetzt aktiv und setzt den Return-Path automatisch.</p>\n";

// Check if the hook is registered
global $wp_filter;
$hook_registered = false;
if (isset($wp_filter['phpmailer_init'])) {
    foreach ($wp_filter['phpmailer_init'] as $priority => $callbacks) {
        foreach ($callbacks as $callback) {
            if (is_array($callback['function']) && 
                is_object($callback['function'][0]) && 
                get_class($callback['function'][0]) === 'DKT\Widerrufsrecht\Plugin' &&
                $callback['function'][1] === 'set_phpmailer_return_path') {
                $hook_registered = true;
                break 2;
            }
        }
    }
}

if ($hook_registered) {
    echo "<p style='color: green; font-weight: bold;'>✅ PHPMailer Hook ist registriert!</p>\n";
} else {
    echo "<p style='color: red; font-weight: bold;'>❌ PHPMailer Hook ist NICHT registriert!</p>\n";
}

echo "<h2>Return-Path Konfiguration:</h2>\n";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
echo "<tr><th style='padding: 8px; background: #f0f0f0;'>Einstellung</th><th style='padding: 8px; background: #f0f0f0;'>Wert</th></tr>\n";
echo "<tr><td style='padding: 8px;'>Standard Return-Path (Sender)</td><td style='padding: 8px;'>reply@widerrufsrecht.eu</td></tr>\n";
echo "<tr><td style='padding: 8px;'>Wird gesetzt wenn</td><td style='padding: 8px;'>Kein SMTP-Plugin oder eigene Konfiguration vorhanden</td></tr>\n";
echo "<tr><td style='padding: 8px;'>Hook</td><td style='padding: 8px;'>phpmailer_init</td></tr>\n";
echo "</table>\n";

// Send test email to verify Return-Path
echo "<h2>Sende Test-E-Mail mit Return-Path...</h2>\n";

$test_email = 'office@torben.at';
$subject = 'Test: Return-Path Konfiguration';
$message = "Dies ist ein Test der Return-Path Konfiguration.\n\n" .
           "Der Return-Path sollte auf 'reply@widerrufsrecht.eu' gesetzt sein.\n\n" .
           "Zeitpunkt: " . current_time('d.m.Y H:i:s');

// Set headers as before
$headers = array(
    'From: Widerruf.eu <noreply@widerrufsrecht.eu>',
    'Reply-To: noreply@widerrufsrecht.eu',
    'Content-Type: text/plain; charset=UTF-8'
);

echo "<p><strong>An:</strong> $test_email</p>\n";
echo "<p><strong>Betreff:</strong> $subject</p>\n";
echo "<p><strong>Erwartete Header:</strong></p>\n";
echo "<ul>\n";
echo "<li>From: Widerruf.eu &lt;noreply@widerrufsrecht.eu&gt;</li>\n";
echo "<li>Reply-To: noreply@widerrufsrecht.eu</li>\n";
echo "<li><strong style='color: #3C087E;'>Return-Path: reply@widerrufsrecht.eu (automatisch durch PHPMailer Hook)</strong></li>\n";
echo "</ul>\n";

$result = wp_mail($test_email, $subject, $message, $headers);

if ($result) {
    echo "<p style='color: green; font-weight: bold;'>✅ E-Mail erfolgreich gesendet!</p>\n";
} else {
    echo "<p style='color: red; font-weight: bold;'>❌ E-Mail konnte nicht gesendet werden.</p>\n";
}

echo "<hr>\n";
echo "<h2>Prüfung in Mailpit:</h2>\n";
echo "<p>📧 <strong>Mailpit öffnen:</strong> <a href='http://widerrufsrecht.ddev.site:8025' target='_blank'>http://widerrufsrecht.ddev.site:8025</a></p>\n";
echo "<p>🔍 Suchen Sie nach der E-Mail mit dem Betreff: <strong>\"Test: Return-Path Konfiguration\"</strong></p>\n";
echo "<p>📋 Die E-Mail sollte folgende Header haben:</p>\n";
echo "<ul>\n";
echo "<li><strong>Von:</strong> Widerruf.eu &lt;noreply@widerrufsrecht.eu&gt;</li>\n";
echo "<li><strong>Reply-To:</strong> noreply@widerrufsrecht.eu</li>\n";
echo "<li><strong style='color: #3C087E;'>Return-Path:</strong> &lt;reply@widerrufsrecht.eu&gt;</li>\n";
echo "</ul>\n";

echo "<h2>Zusammenfassung:</h2>\n";
echo "<p>Der PHPMailer Hook ist jetzt aktiv und setzt automatisch den Return-Path auf <strong>reply@widerrufsrecht.eu</strong>,<br>\n";
echo "falls kein SMTP-Plugin oder keine eigene Konfiguration vorhanden ist.</p>\n";
echo "<p>Dies stellt sicher, dass Bounce-Nachrichten an die korrekte Adresse geleitet werden.</p>\n";

?>