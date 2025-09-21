<?php
/**
 * Test Fixed CSS - Only Button Targeting
 */

require_once __DIR__ . '/wp-load.php';

echo "<!DOCTYPE html>\n<html>\n<head>\n";
echo "<title>Test CSS Fix</title>\n";

// Trigger wp_head to include our styles
do_action('wp_head');

echo "</head>\n<body>\n";

echo "<h1>CSS Fix Test - Nur Button Targeting</h1>\n";

echo "<h2>❌ Problem behoben:</h2>\n";
echo "<ul>\n";
echo "<li>✅ Entfernt: <code>[class*=\"withdrawal\"]</code> (zu breit)</li>\n";
echo "<li>✅ Nur noch spezifische Button-Selektoren</li>\n";
echo "<li>✅ Hintergrund und Formularelemente bleiben unberührt</li>\n";
echo "</ul>\n";

echo "<h2>🎯 Neue CSS-Targeting:</h2>\n";
echo "<pre style='background: #f5f5f5; padding: 15px; border: 1px solid #ddd;'>";
echo htmlspecialchars('
/* NUR für Buttons und Links */
.woocommerce-button.withdrawal-button,
.button.withdrawal-button,
a.withdrawal.order-actions-button,
.woocommerce-orders-table a.withdrawal,
.woocommerce-MyAccount-content a.withdrawal,
table.woocommerce-orders-table a.withdrawal
');
echo "</pre>\n";

echo "<h2>🔘 Test Buttons (sollten funktionieren):</h2>\n";
echo '<div style="margin: 20px 0; padding: 20px; background: white; border: 1px solid #ddd;">';

echo '<p><strong>1. Order Actions Button:</strong></p>';
echo '<a href="#" class="withdrawal order-actions-button">Vertrag widerrufen</a><br><br>';

echo '<p><strong>2. WooCommerce Orders Table Button:</strong></p>';
echo '<div class="woocommerce-orders-table"><a href="#" class="withdrawal">Vertrag widerrufen</a></div><br>';

echo '<p><strong>3. My Account Button:</strong></p>';
echo '<div class="woocommerce-MyAccount-content"><a href="#" class="withdrawal">Vertrag widerrufen</a></div>';

echo '</div>';

echo "<h2>✅ Diese Elemente sollten NICHT betroffen sein:</h2>\n";
echo '<div style="margin: 20px 0; padding: 20px; background: white; border: 1px solid #ddd;">';

echo '<p><strong>1. Div mit withdrawal class (sollte normal aussehen):</strong></p>';
echo '<div class="withdrawal-form-container" style="background: #f9f9f9; padding: 10px; border: 1px solid #ddd;">Normal aussehender Container</div><br>';

echo '<p><strong>2. Input mit withdrawal class (sollte normal aussehen):</strong></p>';
echo '<input type="text" class="withdrawal-input" placeholder="Normal aussehender Input" style="padding: 5px;"><br><br>';

echo '<p><strong>3. Checkbox (sollte rot bleiben):</strong></p>';
echo '<input type="checkbox" style="accent-color: red;"> Normal aussehende Checkbox';

echo '</div>';

echo "<h2>🔗 Test Links:</h2>\n";
echo "<ul>\n";
echo "<li>🔍 <a href='http://widerrufsrecht.ddev.site/my-account/withdrawal/' target='_blank'><strong>Widerruf-Seite testen</strong></a> - Sollte normal aussehen</li>\n";
echo "<li>📦 <a href='http://widerrufsrecht.ddev.site/my-account/orders/' target='_blank'><strong>My Account Orders</strong></a> - Buttons sollten korrekte Farbe haben</li>\n";
echo "</ul>\n";

echo "<div style='background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0;'>\n";
echo "<strong>⚠️ Das Problem:</strong><br>\n";
echo "Das CSS <code>[class*=\"withdrawal\"]</code> hat ALLE Elemente mit \"withdrawal\" im Klassennamen betroffen.<br>\n";
echo "<strong>✅ Die Lösung:</strong><br>\n";
echo "Nur noch spezifische Selektoren für <code>a</code> (Links) und <code>.button</code> Elemente.\n";
echo "</div>\n";

echo "</body>\n</html>";
?>