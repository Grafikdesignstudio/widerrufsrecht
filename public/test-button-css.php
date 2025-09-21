<?php
/**
 * Test Button CSS Injection
 */

require_once __DIR__ . '/wp-load.php';

echo "<!DOCTYPE html>\n<html>\n<head>\n";
echo "<title>Test Button CSS</title>\n";

// Trigger wp_head to include our styles
do_action('wp_head');

echo "</head>\n<body>\n";

echo "<h1>Test CSS Injection für Widerruf Buttons</h1>\n";

// Get plugin settings
$plugin_options = get_option( 'widerrufsrecht_button_options', array() );
$button_label = $plugin_options['button_label'] ?? 'Widerruf';
$button_color = sanitize_hex_color( $plugin_options['button_color'] ?? '#3C087E' );
$button_hover_color = sanitize_hex_color( $plugin_options['button_hover_color'] ?? '#8E43AD' );

echo "<h2>Aktueller Button:</h2>\n";
echo '<div style="margin: 20px 0; padding: 20px; background: white; border: 1px solid #ddd;">';
echo '<a href="http://widerrufsrecht.ddev.site/my-account/withdrawal/?order_id=233" class="woocommerce-button button withdrawal order-actions-button" aria-label="Vertrag widerrufen Bestellung Nr. 233">' . esc_html($button_label) . '</a>';
echo '</div>';

echo "<h2>Test verschiedene Button-Varianten:</h2>\n";
echo '<div style="margin: 20px 0; padding: 20px; background: white; border: 1px solid #ddd;">';

echo '<p><strong>1. .woocommerce-button.withdrawal-button:</strong></p>';
echo '<a href="#" class="woocommerce-button withdrawal-button">Test Button 1</a><br><br>';

echo '<p><strong>2. .button.withdrawal-button:</strong></p>';
echo '<a href="#" class="button withdrawal-button">Test Button 2</a><br><br>';

echo '<p><strong>3. a.withdrawal.order-actions-button (wie im Live-Button):</strong></p>';
echo '<a href="#" class="withdrawal order-actions-button">Test Button 3</a><br><br>';

echo '<p><strong>4. .woocommerce-orders-table .withdrawal:</strong></p>';
echo '<div class="woocommerce-orders-table"><a href="#" class="withdrawal">Test Button 4</a></div><br>';

echo '<p><strong>5. .woocommerce-MyAccount-content .withdrawal:</strong></p>';
echo '<div class="woocommerce-MyAccount-content"><a href="#" class="withdrawal">Test Button 5</a></div>';

echo '</div>';

echo "<h2>Debug: Eingefügte Styles</h2>\n";
echo "<p>Prüfen Sie im Browser-Inspektor den &lt;head&gt; Bereich nach dem Element mit der ID 'widerrufsrecht-button-styles'</p>\n";

echo "<h2>Einstellungen:</h2>\n";
echo "<ul>\n";
echo "<li><strong>Button Farbe:</strong> " . esc_html($button_color) . "</li>\n";
echo "<li><strong>Hover Farbe:</strong> " . esc_html($button_hover_color) . "</li>\n";
echo "<li><strong>Button Text:</strong> " . esc_html($button_label) . "</li>\n";
echo "</ul>\n";

echo "</body>\n</html>";
?>