<?php
/**
 * Test New Button Color #6F42BF
 */

require_once __DIR__ . '/wp-load.php';

echo "<h1>Test Neue Button-Farbe #6F42BF</h1>\n";

// Get plugin settings
$plugin_options = get_option( 'widerrufsrecht_button_options', array() );
$button_label = $plugin_options['button_label'] ?? 'Widerruf';
$button_color = sanitize_hex_color( $plugin_options['button_color'] ?? '#6F42BF' );
$button_hover_color = sanitize_hex_color( $plugin_options['button_hover_color'] ?? '#8E43AD' );

echo "<h2>🎨 Farbvergleich:</h2>\n";
echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>\n";
echo "<tr style='background: #f5f5f5;'><th style='padding: 12px;'>Version</th><th style='padding: 12px;'>Farbe</th><th style='padding: 12px;'>Vorschau</th></tr>\n";
echo "<tr><td style='padding: 12px;'><strong>ALT (zu dunkel)</strong></td><td style='padding: 12px; text-align: center;'>#3C087E</td><td style='padding: 12px; text-align: center; background: #3C087E; color: white;'>Zu dunkel</td></tr>\n";
echo "<tr><td style='padding: 12px;'><strong>NEU (korrekt)</strong></td><td style='padding: 12px; text-align: center;'>#6F42BF</td><td style='padding: 12px; text-align: center; background: #6F42BF; color: white;'>Korrekte Farbe</td></tr>\n";
echo "<tr><td style='padding: 12px;'><strong>Hover-Farbe</strong></td><td style='padding: 12px; text-align: center;'>#8E43AD</td><td style='padding: 12px; text-align: center; background: #8E43AD; color: white;'>Hover</td></tr>\n";
echo "</table>\n";

echo "<h2>✅ Aktuelle Einstellungen:</h2>\n";
echo "<ul style='line-height: 1.8;'>\n";
echo "<li><strong>Button-Text:</strong> " . esc_html($button_label) . "</li>\n";
echo "<li><strong>Standard-Farbe:</strong> " . esc_html($button_color) . " (sollte #6F42BF sein)</li>\n";
echo "<li><strong>Hover-Farbe:</strong> " . esc_html($button_hover_color) . " (sollte #8E43AD sein)</li>\n";
echo "</ul>\n";

echo "<h2>🔘 Test-Button mit neuer Farbe:</h2>\n";
echo "<div style='background: white; padding: 20px; border: 1px solid #ddd; margin: 20px 0;'>\n";
echo '<button style="background-color: ' . esc_attr($button_color) . '; color: #ffffff; border: 2px solid ' . esc_attr($button_color) . '; padding: 12px 24px; font-size: 16px; cursor: pointer; border-radius: 4px; transition: all 0.3s ease;" onmouseover="this.style.backgroundColor=\'' . esc_attr($button_hover_color) . '\'; this.style.borderColor=\'' . esc_attr($button_hover_color) . '\';" onmouseout="this.style.backgroundColor=\'' . esc_attr($button_color) . '\'; this.style.borderColor=\'' . esc_attr($button_color) . '\';">' . esc_html($button_label) . '</button>';
echo "<p style='margin-top: 15px; color: #666;'><em>👆 Die Farbe sollte jetzt #6F42BF sein (heller als vorher)</em></p>\n";
echo "</div>\n";

// Check if button_color is set in database
echo "<h2>🔍 Backend-Status:</h2>\n";
if (isset($plugin_options['button_color']) && !empty($plugin_options['button_color'])) {
    echo "<p>✅ <strong>button_color ist gesetzt:</strong> " . esc_html($plugin_options['button_color']) . "</p>\n";
} else {
    echo "<p>⚠️ <strong>button_color ist NICHT gesetzt</strong> - verwendet Standard: #6F42BF</p>\n";
}

if (isset($plugin_options['button_hover_color']) && !empty($plugin_options['button_hover_color'])) {
    echo "<p>✅ <strong>button_hover_color ist gesetzt:</strong> " . esc_html($plugin_options['button_hover_color']) . "</p>\n";
} else {
    echo "<p>⚠️ <strong>button_hover_color ist NICHT gesetzt</strong> - verwendet Standard: #8E43AD</p>\n";
}

echo "<h2>🔗 Nächste Schritte:</h2>\n";
echo "<ol>\n";
echo "<li>🔍 <a href='http://widerrufsrecht.ddev.site/my-account/orders/' target='_blank'><strong>Live Button testen</strong></a> - Prüfen Sie die tatsächliche Farbe</li>\n";
echo "<li>⚙️ <a href='http://widerrufsrecht.ddev.site/wp-admin/admin.php?page=widerrufsrecht-button' target='_blank'><strong>Backend Einstellungen</strong></a> - Falls nötig Farbe anpassen</li>\n";
echo "</ol>\n";

echo "<div style='background: #e8f5e9; border-left: 4px solid #4caf50; padding: 15px; margin: 20px 0;'>\n";
echo "<strong>✅ Standard-Farbe wurde geändert:</strong><br>\n";
echo "Von #3C087E (zu dunkel) → #6F42BF (korrekte Helligkeit)\n";
echo "</div>\n";

?>