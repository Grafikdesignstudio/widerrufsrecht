<?php
require_once 'public/wp-config.php';

echo "🔧 Setting Premium Product Type Test\n";
echo "====================================\n\n";

$product_id = 170; // Test with product 170
$premium_type = 'widerruf_digitale_inhalte'; // Digital content

echo "Setting product $product_id to premium type: $premium_type\n";

// Update the product type
update_post_meta($product_id, '_product_type', $premium_type);

// Also set withdrawal exclusion meta (as done in the save method)
update_post_meta($product_id, '_withdrawal_excluded', 'yes');
update_post_meta($product_id, '_withdrawal_exclusion_type', 'digital_content');

// Add to withdrawal exceptions category
$exceptions_category_id = get_option('widerrufsrecht_exceptions_category_id');
if ($exceptions_category_id) {
    wp_set_object_terms($product_id, intval($exceptions_category_id), 'product_cat', true);
    echo "Added to withdrawal exceptions category: $exceptions_category_id\n";
} else {
    echo "No withdrawal exceptions category found\n";
}

// Verify the changes
echo "\n📋 Verification:\n";
$saved_type = get_post_meta($product_id, '_product_type', true);
echo "Product type saved as: '$saved_type'\n";

$withdrawal_excluded = get_post_meta($product_id, '_withdrawal_excluded', true);
echo "Withdrawal excluded: $withdrawal_excluded\n";

$exclusion_type = get_post_meta($product_id, '_withdrawal_exclusion_type', true);
echo "Exclusion type: $exclusion_type\n";

// Check categories
$categories = wp_get_post_terms($product_id, 'product_cat', array('fields' => 'ids'));
echo "Product categories: " . implode(', ', $categories) . "\n";

echo "\n✅ Test completed!\n";
?>