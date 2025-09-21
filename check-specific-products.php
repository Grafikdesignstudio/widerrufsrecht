<?php
/**
 * Check specific products mentioned in the HTML
 */

require_once 'public/wp-load.php';

echo "Checking specific products from the HTML...\n";

// Find products by name
$product_names = [
    '11111111111',
    'neu_nur-Noch-Produktgruppe', 
    'ausgeschlossen'
];

foreach ($product_names as $name) {
    echo "\nSearching for product: {$name}\n";
    
    // Search by exact title
    $products = get_posts([
        'post_type' => 'product',
        'title' => $name,
        'posts_per_page' => 1,
        'post_status' => 'any'
    ]);
    
    if (!$products) {
        // Try partial search
        $products = get_posts([
            'post_type' => 'product',
            's' => $name,
            'posts_per_page' => 5,
            'post_status' => 'any'
        ]);
    }
    
    if ($products) {
        foreach ($products as $product_post) {
            $product_id = $product_post->ID;
            $product_name = $product_post->post_title;
            
            echo "  Found: {$product_name} (ID: {$product_id})\n";
            
            // Check display settings
            $show_on_product = get_post_meta($product_id, '_withdrawal_show_on_product', true);
            $show_on_checkout = get_post_meta($product_id, '_withdrawal_show_on_checkout', true);
            
            // Check if it's excluded
            $excluded = get_post_meta($product_id, '_withdrawal_excluded', true);
            $exclusion_type = get_post_meta($product_id, '_withdrawal_exclusion_type', true);
            $product_type = get_post_meta($product_id, '_product_type', true);
            
            echo "    Display Settings:\n";
            echo "      Product page: '{$show_on_product}'\n";
            echo "      Checkout: '{$show_on_checkout}'\n";
            echo "    Exclusion Settings:\n";
            echo "      Excluded: '{$excluded}'\n";
            echo "      Exclusion type: '{$exclusion_type}'\n";
            echo "      Product type: '{$product_type}'\n";
        }
    } else {
        echo "  Not found\n";
    }
}

echo "\nDone.\n";