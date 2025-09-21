<?php
/**
 * Disable checkout display for all premium products
 */

require_once 'public/wp-load.php';

echo "Disabling checkout display for all premium products...\n";

// Product IDs from the checkout box
$product_ids = [191, 225, 168];

foreach ($product_ids as $product_id) {
    $product = get_post($product_id);
    if ($product) {
        echo "Product {$product_id} ({$product->post_title})\n";
        
        // Current settings
        $show_on_product = get_post_meta($product_id, '_withdrawal_show_on_product', true);
        $show_on_checkout = get_post_meta($product_id, '_withdrawal_show_on_checkout', true);
        
        echo "  Current: product='{$show_on_product}', checkout='{$show_on_checkout}'\n";
        
        // Set checkout display to 'no'
        update_post_meta($product_id, '_withdrawal_show_on_checkout', 'no');
        
        echo "  Updated: Set checkout display to 'no'\n";
    }
}

echo "\nDone. All products should now be hidden from checkout.\n";