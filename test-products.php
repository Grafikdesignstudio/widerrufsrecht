<?php
// Load WordPress
require_once('public/wp-config.php');

echo "=== Available Products ===\n";

$products = wc_get_products(array('limit' => 10, 'status' => 'publish'));

if (empty($products)) {
    echo "No products found!\n";
} else {
    echo "Found " . count($products) . " products:\n";
    foreach ($products as $product) {
        echo "- ID: " . $product->get_id() . " | Name: " . $product->get_name() . " | Type: " . $product->get_type() . "\n";
    }
}

// Test with first available product
if (!empty($products)) {
    $product_id = $products[0]->get_id();
    echo "\nTesting shortcode with product ID $product_id:\n";
    
    $output = do_shortcode("[pre_contractual_info product_id=\"$product_id\"]");
    echo "Output length: " . strlen($output) . "\n";
    if (strlen($output) > 100) {
        echo "First 200 chars: " . substr($output, 0, 200) . "...\n";
    } else {
        echo "Full output: '$output'\n";
    }
}
?>