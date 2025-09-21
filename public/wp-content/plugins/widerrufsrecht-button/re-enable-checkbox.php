<?php
/**
 * Re-enable checkout display and checkbox for specific products
 */

require_once 'public/wp-load.php';

echo "Re-enabling checkout display and checkbox for products...\n";

// Find products that might be in the HTML: verderblich, presse, checkbox
$product_names = ['verderblich', 'presse', 'checkbox'];

foreach ($product_names as $name) {
    echo "\nSearching for product: {$name}\n";
    
    // Search by title
    $products = get_posts([
        'post_type' => 'product',
        's' => $name,
        'posts_per_page' => 5,
        'post_status' => 'any'
    ]);
    
    if ($products) {
        foreach ($products as $product_post) {
            $product_id = $product_post->ID;
            $product_name = $product_post->post_title;
            
            echo "  Found: {$product_name} (ID: {$product_id})\n";
            
            // Check current settings
            $show_on_checkout = get_post_meta($product_id, '_withdrawal_show_on_checkout', true);
            $require_checkbox = get_post_meta($product_id, '_withdrawal_require_checkbox', true);
            
            echo "    Current: checkout='{$show_on_checkout}', checkbox='{$require_checkbox}'\n";
            
            // Re-enable checkout display
            update_post_meta($product_id, '_withdrawal_show_on_checkout', 'yes');
            
            // Enable checkbox requirement (default is yes anyway)
            update_post_meta($product_id, '_withdrawal_require_checkbox', 'yes');
            
            echo "    Updated: Set checkout='yes', checkbox='yes'\n";
        }
    } else {
        echo "  Not found\n";
    }
}

echo "\nDone.\n";