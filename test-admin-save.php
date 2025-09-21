<?php
require_once 'public/wp-config.php';

echo "🔧 Simulating Admin Save Process\n";
echo "================================\n\n";

$product_id = 171; // Test with product 171

echo "Testing admin save hooks for product $product_id\n\n";

// Get current state
echo "📋 Before save:\n";
$current_type = get_post_meta($product_id, '_product_type', true);
echo "Current product type: '$current_type'\n";

// Simulate admin form submission
echo "\n🔄 Simulating admin form data...\n";
$_POST['product-type'] = 'widerruf_digitale_inhalte';
$_POST['post_ID'] = $product_id;
$_POST['action'] = 'editpost';

echo "Simulated form data:\n";
echo "  - product-type: " . $_POST['product-type'] . "\n";
echo "  - post_ID: " . $_POST['post_ID'] . "\n";

// Get the PremiumProductTypes instance
$premium_types_instance = new DKT\Widerrufsrecht\Legal\PremiumProductTypes();

echo "\n🎯 Testing save method directly...\n";

// Test the save_premium_product_type method directly
$premium_types_instance->save_premium_product_type($product_id);

// Check what was saved
echo "\n📋 After direct save method call:\n";
$saved_type = get_post_meta($product_id, '_product_type', true);
echo "Saved product type: '$saved_type'\n";

$withdrawal_excluded = get_post_meta($product_id, '_withdrawal_excluded', true);
echo "Withdrawal excluded: $withdrawal_excluded\n";

$exclusion_type = get_post_meta($product_id, '_withdrawal_exclusion_type', true);
echo "Exclusion type: $exclusion_type\n";

// Check if it's in the exception category
$exceptions_category_id = get_option('widerrufsrecht_exceptions_category_id');
$categories = wp_get_post_terms($product_id, 'product_cat', array('fields' => 'ids'));
$in_exception_category = in_array($exceptions_category_id, $categories);
echo "In withdrawal exception category: " . ($in_exception_category ? 'YES' : 'NO') . "\n";

// Test WooCommerce hooks
echo "\n🪝 Testing WooCommerce hooks...\n";

// Simulate the woocommerce_process_product_meta action
do_action('woocommerce_process_product_meta', $product_id);

// Check state after hook
echo "\n📋 After WooCommerce hook:\n";
$after_hook_type = get_post_meta($product_id, '_product_type', true);
echo "Product type after hook: '$after_hook_type'\n";

// Test if WooCommerce recognizes the product type
if (function_exists('wc_get_product')) {
    $product = wc_get_product($product_id);
    if ($product) {
        echo "WooCommerce product type: " . $product->get_type() . "\n";
        echo "WooCommerce product class: " . get_class($product) . "\n";
    }
}

// Clean up POST data
unset($_POST['product-type'], $_POST['post_ID'], $_POST['action']);

echo "\n✅ Test completed!\n";
?>