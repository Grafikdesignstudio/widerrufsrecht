<?php
/**
 * Test Withdrawal Email Functionality
 */

require_once __DIR__ . '/wp-load.php';

echo "<h1>Test Withdrawal Email System</h1>\n";

// Test email sending
$test_email = 'test@example.com';
$subject = 'Test Widerruf E-Mail';
$message = "Dies ist eine Test-E-Mail für das Widerruf-System.\n\nZeitpunkt: " . current_time('d.m.Y H:i:s');

echo "<h2>Sende Test-E-Mail...</h2>\n";
echo "<p><strong>An:</strong> $test_email</p>\n";
echo "<p><strong>Betreff:</strong> $subject</p>\n";

$result = wp_mail($test_email, $subject, $message);

if ($result) {
    echo "<p style='color: green;'>✅ E-Mail erfolgreich gesendet!</p>\n";
} else {
    echo "<p style='color: red;'>❌ E-Mail konnte nicht gesendet werden.</p>\n";
}

echo "<hr>\n";
echo "<h2>E-Mail Überwachung:</h2>\n";
echo "<p>📧 <strong>Mailpit Interface:</strong> <a href='http://widerrufsrecht.ddev.site:8025' target='_blank'>http://widerrufsrecht.ddev.site:8025</a></p>\n";
echo "<p>💡 Öffnen Sie Mailpit, um alle gesendeten E-Mails zu sehen.</p>\n";

echo "<h2>Nächste Schritte:</h2>\n";
echo "<ol>\n";
echo "<li>Öffnen Sie Mailpit: <a href='http://widerrufsrecht.ddev.site:8025' target='_blank'>http://widerrufsrecht.ddev.site:8025</a></li>\n";
echo "<li>Gehen Sie zum Widerruf-Formular: <a href='http://widerrufsrecht.ddev.site/my-account/withdrawal/' target='_blank'>Widerruf-Formular</a></li>\n";
echo "<li>Füllen Sie das Formular aus und senden es ab</li>\n";
echo "<li>Checken Sie Mailpit - dort sollten 2 E-Mails ankommen</li>\n";
echo "</ol>\n";

?>