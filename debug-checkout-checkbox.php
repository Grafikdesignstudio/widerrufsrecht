<?php
require_once 'public/wp-config.php';

// Simuliere WooCommerce Warenkorb-Situation
if (!function_exists('has_term')) {
    echo "WordPress nicht geladen!\n";
    exit;
}

$exceptions_category_id = get_option('widerrufsrecht_exceptions_category_id');
echo "Widerrufsausnahmen Kategorie ID: " . $exceptions_category_id . "\n";

$test_products = [170, 171];
foreach ($test_products as $product_id) {
    echo "\n--- Produkt $product_id ---\n";
    
    $product_exists = get_post_status($product_id);
    echo "Produkt existiert: " . ($product_exists ? 'Ja' : 'Nein') . "\n";
    
    if ($product_exists) {
        $categories = wp_get_post_terms($product_id, 'product_cat', array('fields' => 'all'));
        echo "Kategorien:\n";
        foreach ($categories as $cat) {
            echo "  - ID: {$cat->term_id}, Name: {$cat->name}, Slug: {$cat->slug}\n";
        }
        
        $is_in_category = has_term($exceptions_category_id, 'product_cat', $product_id);
        echo "In Widerrufsausnahmen-Kategorie: " . ($is_in_category ? 'JA' : 'NEIN') . "\n";
        
        $withdrawal_excluded = get_post_meta($product_id, '_withdrawal_excluded', true);
        echo "Meta _withdrawal_excluded: " . $withdrawal_excluded . "\n";
        
        $exclusion_type = get_post_meta($product_id, '_withdrawal_exclusion_type', true);
        echo "Meta _withdrawal_exclusion_type: " . $exclusion_type . "\n";
    }
}

// Teste ob WooCommerce aktiv ist
if (class_exists('WooCommerce')) {
    echo "\n--- WooCommerce Status ---\n";
    echo "WooCommerce ist aktiv: JA\n";
    
    if (WC()->cart) {
        echo "WC()->cart verfügbar: JA\n";
    } else {
        echo "WC()->cart verfügbar: NEIN\n";
    }
} else {
    echo "WooCommerce ist aktiv: NEIN\n";
}
?>