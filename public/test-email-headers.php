<?php
/**
 * Test Email Headers for Withdrawal System
 */

require_once __DIR__ . '/wp-load.php';

echo "<h1>Test E-Mail Header - Widerruf System</h1>\n";

// Test the default header settings
$default_from_name = 'Widerruf.eu';
$default_from_email = 'noreply@widerrufsrecht.eu';

echo "<h2>Standard E-Mail Header Konfiguration:</h2>\n";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
echo "<tr><th style='padding: 8px; background: #f0f0f0;'>Header</th><th style='padding: 8px; background: #f0f0f0;'>Wert</th></tr>\n";
echo "<tr><td style='padding: 8px;'>Von (From)</td><td style='padding: 8px;'>$default_from_name &lt;$default_from_email&gt;</td></tr>\n";
echo "<tr><td style='padding: 8px;'>Antwort an (Reply-To)</td><td style='padding: 8px;'>$default_from_email</td></tr>\n";
echo "<tr><td style='padding: 8px;'>Rückgabepfad (Return-Path)</td><td style='padding: 8px;'>$default_from_email</td></tr>\n";
echo "<tr><td style='padding: 8px;'>Content-Type</td><td style='padding: 8px;'>text/plain; charset=UTF-8</td></tr>\n";
echo "</table>\n";

// Test with actual plugin options
$plugin_options = get_option( 'widerrufsrecht_button_options', array() );
$from_name = $plugin_options['email_from_name'] ?? $default_from_name;
$from_email = $plugin_options['email_from_address'] ?? $default_from_email;

if ( empty( $from_email ) || $from_email === '@' ) {
    $from_email = $default_from_email;
}

echo "<h2>Aktuelle Plugin Konfiguration:</h2>\n";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
echo "<tr><th style='padding: 8px; background: #f0f0f0;'>Einstellung</th><th style='padding: 8px; background: #f0f0f0;'>Aktueller Wert</th></tr>\n";
echo "<tr><td style='padding: 8px;'>E-Mail Absender Name</td><td style='padding: 8px;'>$from_name</td></tr>\n";
echo "<tr><td style='padding: 8px;'>E-Mail Absender Adresse</td><td style='padding: 8px;'>$from_email</td></tr>\n";
echo "</table>\n";

// Send test email with correct headers
$test_email = 'office@torben.at';
$subject = 'Test: Neuer Widerruf eingereicht - Bestellung #209';
$message = "Dies ist ein Test der neuen E-Mail Header für das Widerruf-System.\n\n" .
           "Diese E-Mail sollte folgende Header haben:\n" .
           "Von: $from_name <$from_email>\n" .
           "Return-Path: $from_email\n\n" .
           "Zeitpunkt: " . current_time('d.m.Y H:i:s');

$headers = array(
    'From: ' . $from_name . ' <' . $from_email . '>',
    'Reply-To: ' . $from_email,
    'Return-Path: ' . $from_email,
    'Content-Type: text/plain; charset=UTF-8'
);

echo "<h2>Sende Test-E-Mail mit korrekten Headern...</h2>\n";
echo "<p><strong>An:</strong> $test_email</p>\n";
echo "<p><strong>Betreff:</strong> $subject</p>\n";
echo "<p><strong>Header:</strong></p>\n";
echo "<ul>\n";
foreach ($headers as $header) {
    echo "<li>" . esc_html($header) . "</li>\n";
}
echo "</ul>\n";

$result = wp_mail($test_email, $subject, $message, $headers);

if ($result) {
    echo "<p style='color: green; font-weight: bold;'>✅ E-Mail erfolgreich mit korrekten Headern gesendet!</p>\n";
} else {
    echo "<p style='color: red; font-weight: bold;'>❌ E-Mail konnte nicht gesendet werden.</p>\n";
}

echo "<hr>\n";
echo "<h2>Prüfung in Mailpit:</h2>\n";
echo "<p>📧 <strong>Mailpit öffnen:</strong> <a href='http://widerrufsrecht.ddev.site:8025' target='_blank'>http://widerrufsrecht.ddev.site:8025</a></p>\n";
echo "<p>🔍 Suchen Sie nach der E-Mail mit dem Betreff: <strong>\"Test: Neuer Widerruf eingereicht - Bestellung #209\"</strong></p>\n";
echo "<p>📋 Die E-Mail sollte folgende Header haben:</p>\n";
echo "<ul>\n";
echo "<li><strong>Von:</strong> Widerruf.eu &lt;noreply@widerrufsrecht.eu&gt;</li>\n";
echo "<li><strong>An:</strong> &lt;office@torben.at&gt;</li>\n";
echo "<li><strong>Return-Path:</strong> &lt;noreply@widerrufsrecht.eu&gt;</li>\n";
echo "<li><strong>Betreff:</strong> Test: Neuer Widerruf eingereicht - Bestellung #209</li>\n";
echo "</ul>\n";

echo "<h2>Nächste Schritte:</h2>\n";
echo "<ol>\n";
echo "<li>Öffnen Sie Mailpit und prüfen Sie die Header der Test-E-Mail</li>\n";
echo "<li>Testen Sie das Widerruf-Formular: <a href='http://widerrufsrecht.ddev.site/my-account/withdrawal/' target='_blank'>Widerruf-Formular</a></li>\n";
echo "<li>Alle Widerruf-E-Mails sollten jetzt die korrekten Header haben</li>\n";
echo "</ol>\n";

?>