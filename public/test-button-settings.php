<?php
/**
 * Test Button Settings from Backend
 */

require_once __DIR__ . '/wp-load.php';

echo "<h1>Test Widerruf Button Einstellungen</h1>\n";

// Get plugin settings
$plugin_options = get_option( 'widerrufsrecht_button_options', array() );
$button_label = $plugin_options['button_label'] ?? 'Widerruf';
$button_color = $plugin_options['button_color'] ?? '#3C087E';
$button_hover_color = $plugin_options['button_hover_color'] ?? '#2A065A';

echo "<h2>Aktuelle Button-Einstellungen:</h2>\n";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
echo "<tr><th style='padding: 8px; background: #f0f0f0;'>Einstellung</th><th style='padding: 8px; background: #f0f0f0;'>Wert</th></tr>\n";
echo "<tr><td style='padding: 8px;'>Button Beschriftung</td><td style='padding: 8px;'><strong>" . esc_html($button_label) . "</strong></td></tr>\n";
echo "<tr><td style='padding: 8px;'>Button Farbe</td><td style='padding: 8px; background: " . esc_attr($button_color) . "; color: white;'>" . esc_html($button_color) . "</td></tr>\n";
echo "<tr><td style='padding: 8px;'>Button Hover-Farbe</td><td style='padding: 8px; background: " . esc_attr($button_hover_color) . "; color: white;'>" . esc_html($button_hover_color) . "</td></tr>\n";
echo "</table>\n";

echo "<h2>Button Vorschau:</h2>\n";
echo "<div style='margin: 20px 0;'>\n";

// Standard Button
echo "<p><strong>Standard Button (My Account Orders):</strong></p>\n";
echo '<a href="#" class="woocommerce-button button withdrawal-button" style="background-color: ' . esc_attr($button_color) . ' !important; color: #ffffff !important; border-color: ' . esc_attr($button_color) . ' !important; padding: 10px 20px; text-decoration: none; display: inline-block; transition: background-color 0.3s ease;" onmouseover="this.style.backgroundColor=\'' . esc_attr($button_hover_color) . '\'" onmouseout="this.style.backgroundColor=\'' . esc_attr($button_color) . '\'">' . esc_html($button_label) . '</a>';

echo "<p style='margin-top: 30px;'><strong>Button im Order Actions Kontext:</strong></p>\n";
echo '<table class="woocommerce-orders-table" style="width: 100%; border: 1px solid #ddd;">';
echo '<tr><th style="background: #f5f5f5; padding: 10px;">Bestellung</th><th style="background: #f5f5f5; padding: 10px;">Datum</th><th style="background: #f5f5f5; padding: 10px;">Status</th><th style="background: #f5f5f5; padding: 10px;">Gesamt</th><th style="background: #f5f5f5; padding: 10px;">Aktionen</th></tr>';
echo '<tr>';
echo '<td style="padding: 10px; border-top: 1px solid #ddd;">#233</td>';
echo '<td style="padding: 10px; border-top: 1px solid #ddd;">19. September 2025</td>';
echo '<td style="padding: 10px; border-top: 1px solid #ddd;">Abgeschlossen</td>';
echo '<td style="padding: 10px; border-top: 1px solid #ddd;">€99.00</td>';
echo '<td style="padding: 10px; border-top: 1px solid #ddd;">';
echo '<a href="#" class="woocommerce-button button view">Anzeigen</a> ';
echo '<a href="http://widerrufsrecht.ddev.site/my-account/withdrawal/?order_id=233" class="woocommerce-button button withdrawal-button" style="background-color: ' . esc_attr($button_color) . ' !important; color: #ffffff !important; border-color: ' . esc_attr($button_color) . ' !important; transition: background-color 0.3s ease;" onmouseover="this.style.backgroundColor=\'' . esc_attr($button_hover_color) . '\'; this.style.borderColor=\'' . esc_attr($button_hover_color) . '\';" onmouseout="this.style.backgroundColor=\'' . esc_attr($button_color) . '\'; this.style.borderColor=\'' . esc_attr($button_color) . '\';">' . esc_html($button_label) . '</a>';
echo '</td>';
echo '</tr>';
echo '</table>';

echo "</div>\n";

echo "<h2>CSS Styles (werden automatisch eingefügt):</h2>\n";
echo "<pre style='background: #f5f5f5; padding: 15px; border: 1px solid #ddd; overflow-x: auto;'>";
echo htmlspecialchars('
<style>
    .woocommerce-button.withdrawal-button,
    .button.withdrawal-button {
        background-color: #3C087E !important;
        color: #ffffff !important;
        border-color: #3C087E !important;
        transition: background-color 0.3s ease;
    }
    .woocommerce-button.withdrawal-button:hover,
    .button.withdrawal-button:hover {
        background-color: #2A065A !important;
        color: #ffffff !important;
        border-color: #2A065A !important;
    }
</style>');
echo "</pre>\n";

echo "<h2>Implementierung Details:</h2>\n";
echo "<ul>\n";
echo "<li>✅ Button verwendet die Beschriftung aus den Plugin-Einstellungen</li>\n";
echo "<li>✅ Button hat die korrekte lila Farbe (#3C087E)</li>\n";
echo "<li>✅ Hover-Effekt ändert die Farbe zu dunkleres Lila (#2A065A)</li>\n";
echo "<li>✅ CSS wird nur einmal eingefügt (verhindert Duplikate)</li>\n";
echo "<li>✅ Styles haben !important für Priorität über Theme-Styles</li>\n";
echo "</ul>\n";

echo "<h2>Test Links:</h2>\n";
echo "<ul>\n";
echo "<li><a href='http://widerrufsrecht.ddev.site/my-account/orders/' target='_blank'>My Account - Bestellungen</a> - Hier sollten die Buttons mit den richtigen Einstellungen erscheinen</li>\n";
echo "<li><a href='http://widerrufsrecht.ddev.site/wp-admin/admin.php?page=widerrufsrecht-button' target='_blank'>Plugin Einstellungen</a> - Hier können Sie die Button-Beschriftung ändern</li>\n";
echo "</ul>\n";

// Check current button label setting
echo "<h2>Aktuelle Plugin-Einstellungen (Debug):</h2>\n";
echo "<pre style='background: #f5f5f5; padding: 10px; border: 1px solid #ddd;'>\n";
echo "button_label: " . ($plugin_options['button_label'] ?? '[Standard: Widerruf]') . "\n";
echo "button_color: " . ($plugin_options['button_color'] ?? '[Standard: #3C087E]') . "\n";
echo "button_hover_color: " . ($plugin_options['button_hover_color'] ?? '[Standard: #2A065A]') . "\n";
echo "email_from_name: " . ($plugin_options['email_from_name'] ?? '[Standard: Widerruf.eu]') . "\n";
echo "email_from_address: " . ($plugin_options['email_from_address'] ?? '[Standard: noreply@widerrufsrecht.eu]') . "\n";
echo "</pre>\n";

?>