<!DOCTYPE html>
<html>
<head>
    <title>Checkout Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .info-box { background: #e6f3ff; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .test-link { display: inline-block; background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 10px 5px; }
        .test-link:hover { background: #005a87; }
    </style>
</head>
<body>
    <h1>🛒 Checkout Test für Widerrufsrecht-Checkbox</h1>
    
    <div class="info-box">
        <h3>📋 So testen Sie die Checkbox:</h3>
        <ol>
            <li><strong>Fügen Sie ein Testprodukt zum Warenkorb hinzu</strong></li>
            <li><strong>Gehen Sie zum Checkout</strong></li>
            <li><strong>Schauen Sie vor dem "Bestellung aufgeben" Button</strong></li>
        </ol>
    </div>

    <h2>🛍️ Testprodukte (beide sind vom Widerrufsrecht ausgeschlossen):</h2>
    
    <a href="https://widerrufsrecht.ddev.site/?post_type=product&p=170" class="test-link" target="_blank">
        📱 Test Digital Download (ID: 170)
    </a>
    
    <a href="https://widerrufsrecht.ddev.site/?post_type=product&p=171" class="test-link" target="_blank">
        🔧 Test Custom Product (ID: 171)
    </a>

    <h2>🛒 Direkter Checkout-Link:</h2>
    
    <a href="https://widerrufsrecht.ddev.site/checkout/" class="test-link" target="_blank">
        🛒 Zur Kasse
    </a>

    <div class="info-box">
        <h3>✅ Was Sie sehen sollten im Checkout:</h3>
        <ul>
            <li><strong>Rote Debug-Box:</strong> "DEBUG: Checkout Hook funktioniert!"</li>
            <li><strong>Widerrufs-Hinweis:</strong> Gelbe Box mit Produktdetails</li>
            <li><strong>Checkbox:</strong> Weiße Box mit rotem Rand und erforderlicher Checkbox</li>
        </ul>
    </div>

    <h2>🔧 WordPress Admin:</h2>
    
    <a href="https://widerrufsrecht.ddev.site/wp-admin" class="test-link" target="_blank">
        ⚙️ WordPress Admin
    </a>
    
    <div class="info-box">
        <p><strong>Login:</strong> testadmin / admin123</p>
    </div>

    <h2>📊 Debug-Informationen:</h2>
    
    <?php
    require_once 'public/wp-config.php';
    echo "<pre>";
    echo "Plugin aktiv: " . (is_plugin_active('widerrufsrecht-button/widerrufsrecht-button.php') ? 'JA' : 'NEIN') . "\n";
    echo "WooCommerce aktiv: " . (class_exists('WooCommerce') ? 'JA' : 'NEIN') . "\n";
    echo "Widerrufsausnahmen Kategorie ID: " . get_option('widerrufsrecht_exceptions_category_id') . "\n";
    
    $products = [170, 171];
    foreach ($products as $id) {
        $excluded = get_post_meta($id, '_withdrawal_excluded', true);
        $type = get_post_meta($id, '_withdrawal_exclusion_type', true);
        echo "\nProdukt $id - Ausgeschlossen: $excluded, Typ: $type\n";
    }
    echo "</pre>";
    ?>

    <p><em>Falls die Checkbox nicht erscheint, überprüfen Sie die Debug-Logs oder kontaktieren Sie den Entwickler.</em></p>
</body>
</html>