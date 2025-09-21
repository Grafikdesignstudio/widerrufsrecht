<?php
require_once 'public/wp-config.php';

echo "🔧 Premium Product Types Test\n";
echo "=============================\n\n";

// Test if PremiumProductTypes class is available
if (class_exists('DKT\\Widerrufsrecht\\Legal\\PremiumProductTypes')) {
    echo "✅ PremiumProductTypes class is available\n";
    
    // Get an instance
    $premium_types = new DKT\Widerrufsrecht\Legal\PremiumProductTypes();
    
    // Test getting premium types
    $types = $premium_types->get_premium_types();
    echo "✅ Premium types loaded: " . count($types) . " types\n";
    
    foreach ($types as $key => $data) {
        echo "  - $key: {$data['label']}\n";
    }
    
    // Test is_premium_exempt_type method
    echo "\n📋 Testing premium type detection:\n";
    $test_types = ['widerruf_digitale_inhalte', 'simple', 'variable'];
    
    foreach ($test_types as $type) {
        $is_exempt = $premium_types->is_premium_exempt_type($type);
        echo "  - $type: " . ($is_exempt ? 'EXEMPT' : 'NOT EXEMPT') . "\n";
    }
    
    // Check if created types option exists
    $created_types = get_option('widerrufsrecht_created_premium_types', array());
    echo "\n🗄️ Created types in options: " . (empty($created_types) ? 'NONE' : count($created_types)) . "\n";
    if (!empty($created_types)) {
        foreach ($created_types as $type) {
            echo "  - $type\n";
        }
    }
    
    // Test a product if any exist
    $test_products = [170, 171];
    echo "\n🛍️ Testing products:\n";
    
    foreach ($test_products as $product_id) {
        if (get_post_status($product_id)) {
            $product_type = get_post_meta($product_id, '_product_type', true);
            echo "  - Product $product_id: type = '$product_type'\n";
            
            $withdrawal_excluded = get_post_meta($product_id, '_withdrawal_excluded', true);
            echo "    Withdrawal excluded: $withdrawal_excluded\n";
            
            $exclusion_type = get_post_meta($product_id, '_withdrawal_exclusion_type', true);
            echo "    Exclusion type: $exclusion_type\n";
        } else {
            echo "  - Product $product_id: NOT FOUND\n";
        }
    }
    
} else {
    echo "❌ PremiumProductTypes class not available\n";
}

echo "\n✅ Test completed!\n";
?>