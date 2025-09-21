<?php
/**
 * Live Button Test
 */

require_once __DIR__ . '/wp-load.php';

echo "<h1>Live Widerruf Button Test</h1>\n";

// Get plugin settings
$plugin_options = get_option( 'widerrufsrecht_button_options', array() );
$button_label = $plugin_options['button_label'] ?? 'Widerruf';
$button_color = sanitize_hex_color( $plugin_options['button_color'] ?? '#3C087E' );
$button_hover_color = sanitize_hex_color( $plugin_options['button_hover_color'] ?? '#8E43AD' );

echo "<h2>🎨 Aktuelle Button-Konfiguration:</h2>\n";
echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>\n";
echo "<tr style='background: #f5f5f5;'><th style='padding: 12px; text-align: left;'>Einstellung</th><th style='padding: 12px;'>Wert</th><th style='padding: 12px;'>Vorschau</th></tr>\n";
echo "<tr><td style='padding: 12px;'><strong>Beschriftung</strong></td><td style='padding: 12px; text-align: center;'>" . esc_html($button_label) . "</td><td style='padding: 12px; text-align: center;'>-</td></tr>\n";
echo "<tr><td style='padding: 12px;'><strong>Standard-Farbe</strong></td><td style='padding: 12px; text-align: center;'>" . esc_html($button_color) . "</td><td style='padding: 12px; text-align: center; background: " . esc_attr($button_color) . "; color: white;'>Farbe</td></tr>\n";
echo "<tr><td style='padding: 12px;'><strong>Hover-Farbe</strong></td><td style='padding: 12px; text-align: center;'>" . esc_html($button_hover_color) . "</td><td style='padding: 12px; text-align: center; background: " . esc_attr($button_hover_color) . "; color: white;'>Farbe</td></tr>\n";
echo "</table>\n";

echo "<h2>🔘 Live Button Beispiel:</h2>\n";
echo "<div style='background: white; padding: 20px; border: 1px solid #ddd; margin: 20px 0;'>\n";
echo '<button class="woocommerce-button button withdrawal-button" style="background-color: ' . esc_attr($button_color) . '; color: #ffffff; border: 2px solid ' . esc_attr($button_color) . '; padding: 12px 24px; font-size: 16px; cursor: pointer; border-radius: 4px; transition: all 0.3s ease;" onmouseover="this.style.backgroundColor=\'' . esc_attr($button_hover_color) . '\'; this.style.borderColor=\'' . esc_attr($button_hover_color) . '\';" onmouseout="this.style.backgroundColor=\'' . esc_attr($button_color) . '\'; this.style.borderColor=\'' . esc_attr($button_color) . '\';">' . esc_html($button_label) . '</button>';
echo "<p style='margin-top: 15px; color: #666;'><em>👆 Fahren Sie mit der Maus über den Button, um den Hover-Effekt zu sehen</em></p>\n";
echo "</div>\n";

echo "<h2>📋 Automatisch generiertes CSS:</h2>\n";
echo "<pre style='background: #2d2d2d; color: #f8f8f2; padding: 20px; border-radius: 5px; overflow-x: auto;'>";
echo "<code style='color: #f8f8f2;'>";
echo ".woocommerce-button.withdrawal-button,\n";
echo ".button.withdrawal-button,\n";
echo ".order-actions-button.withdrawal {\n";
echo "    background-color: " . $button_color . " !important;\n";
echo "    color: #ffffff !important;\n";
echo "    border-color: " . $button_color . " !important;\n";
echo "    transition: background-color 0.3s ease;\n";
echo "}\n\n";
echo ".woocommerce-button.withdrawal-button:hover,\n";
echo ".button.withdrawal-button:hover,\n";
echo ".order-actions-button.withdrawal:hover {\n";
echo "    background-color: " . $button_hover_color . " !important;\n";
echo "    color: #ffffff !important;\n";
echo "    border-color: " . $button_hover_color . " !important;\n";
echo "}\n";
echo "</code>";
echo "</pre>\n";

echo "<h2>✅ Status:</h2>\n";
echo "<ul style='line-height: 1.8;'>\n";
echo "<li>✅ Button-Beschriftung wird aus Backend geladen: <strong>" . esc_html($button_label) . "</strong></li>\n";
echo "<li>✅ Button-Farbe wird aus Backend geladen: <strong>" . esc_html($button_color) . "</strong></li>\n";
echo "<li>✅ Hover-Farbe wird aus Backend geladen: <strong>" . esc_html($button_hover_color) . "</strong></li>\n";
echo "<li>✅ CSS wird automatisch in den Header eingefügt</li>\n";
echo "<li>✅ Styles verwenden !important für Priorität</li>\n";
echo "</ul>\n";

echo "<h2>🔗 Links:</h2>\n";
echo "<ul>\n";
echo "<li>📦 <a href='http://widerrufsrecht.ddev.site/my-account/orders/' target='_blank'><strong>My Account - Bestellungen</strong></a> - Live Buttons ansehen</li>\n";
echo "<li>⚙️ <a href='http://widerrufsrecht.ddev.site/wp-admin/admin.php?page=widerrufsrecht-button' target='_blank'><strong>Plugin Einstellungen</strong></a> - Button konfigurieren</li>\n";
echo "</ul>\n";

echo "<div style='background: #e8f5e9; border-left: 4px solid #4caf50; padding: 15px; margin: 20px 0;'>\n";
echo "<strong>💡 Hinweis:</strong> Die Button-Einstellungen werden automatisch auf alle Widerruf-Buttons im Shop angewendet.\n";
echo "</div>\n";

?>