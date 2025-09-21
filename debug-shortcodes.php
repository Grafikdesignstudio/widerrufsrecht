<?php
// Load WordPress
require_once('public/wp-config.php');

echo "=== Shortcode Debug ===\n";
echo "Checking registered shortcodes...\n\n";

// Get all registered shortcodes
global $shortcode_tags;

echo "All registered shortcodes:\n";
foreach ($shortcode_tags as $shortcode => $callback) {
    if (strpos($shortcode, 'pre_contractual') !== false || strpos($shortcode, 'withdrawal') !== false) {
        echo "- Found: [$shortcode]\n";
        if (is_array($callback)) {
            echo "  Callback: " . get_class($callback[0]) . "::" . $callback[1] . "\n";
        } else {
            echo "  Callback: " . $callback . "\n";
        }
    }
}

// Test if our specific shortcode exists
if (shortcode_exists('pre_contractual_info')) {
    echo "\n✓ pre_contractual_info shortcode is registered\n";
    
    // Test shortcode execution with a known product
    $products = wc_get_products(array('limit' => 1));
    if (!empty($products)) {
        $product_id = $products[0]->get_id();
        echo "Testing with product ID: $product_id\n";
        
        $output = do_shortcode("[pre_contractual_info product_id=\"$product_id\"]");
        echo "Shortcode output length: " . strlen($output) . " characters\n";
        
        if (strlen($output) > 50) {
            echo "✓ Shortcode produces content\n";
        } else {
            echo "✗ Shortcode output too short: '$output'\n";
        }
    } else {
        echo "No products found for testing\n";
    }
} else {
    echo "\n✗ pre_contractual_info shortcode is NOT registered\n";
    
    // Check if our plugin's shortcode registration method is being called
    $plugin = \DKT\Widerrufsrecht\Plugin::get_instance();
    if ($plugin) {
        echo "✓ Plugin instance exists\n";
        // Check if register_shortcodes method exists
        if (method_exists($plugin, 'register_shortcodes')) {
            echo "✓ register_shortcodes method exists\n";
        } else {
            echo "✗ register_shortcodes method missing\n";
        }
    } else {
        echo "✗ Plugin instance not found\n";
    }
}

echo "\n=== End Debug ===\n";
?>