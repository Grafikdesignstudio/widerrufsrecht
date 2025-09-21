<?php
require_once 'public/wp-config.php';

// Set up a minimal admin context
$_GET['post'] = 170;
$_GET['action'] = 'edit';

// Create a minimal post object for testing
global $post;
$post = get_post(170);

echo "🔧 Admin UI Test for Premium Product Types\n";
echo "==========================================\n\n";

echo "Testing product ID: {$post->ID}\n";
echo "Product title: {$post->post_title}\n\n";

// Get the current product type
$saved_type = get_post_meta($post->ID, '_product_type', true);
echo "Saved product type: '$saved_type'\n";

// Check if it's a premium type
$premium_types_instance = new DKT\Widerrufsrecht\Legal\PremiumProductTypes();
$is_premium = $premium_types_instance->is_premium_exempt_type($saved_type);
echo "Is premium exempt type: " . ($is_premium ? 'YES' : 'NO') . "\n\n";

if ($is_premium) {
    echo "🎯 Premium type detected - preserve_premium_product_type() would output:\n";
    echo "----------------------------------------------------------------\n";
    
    // Capture the output of preserve_premium_product_type
    ob_start();
    $premium_types_instance->preserve_premium_product_type();
    $script_output = ob_get_clean();
    
    echo $script_output;
    echo "\n----------------------------------------------------------------\n";
    
    // Show the available premium types in selector
    $all_types = $premium_types_instance->get_premium_types();
    echo "\n📋 Available premium types that would appear in dropdown:\n";
    foreach ($all_types as $key => $data) {
        $marker = ($key === $saved_type) ? ' ← SELECTED' : '';
        echo "  - $key: {$data['label']}$marker\n";
    }
}

echo "\n✅ Admin UI test completed!\n";
?>