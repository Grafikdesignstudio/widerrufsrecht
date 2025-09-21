<?php
/**
 * Check cart products and their display settings
 */

require_once 'public/wp-load.php';

// Simulate being on checkout page
if (!is_admin()) {
    add_filter('woocommerce_is_checkout', '__return_true');
}

echo "Checking cart products and their display settings...\n";

if (!WC()->cart) {
    echo "No cart available\n";
    exit;
}

$cart_items = WC()->cart->get_cart();
echo "Cart items found: " . count($cart_items) . "\n\n";

foreach ($cart_items as $cart_item_key => $cart_item) {
    $product = $cart_item['data'];
    $product_id = $product->get_id();
    $product_name = $product->get_name();
    $quantity = $cart_item['quantity'];
    
    echo "Product: {$product_name} (ID: {$product_id}) - Quantity: {$quantity}\n";
    
    // Check display settings
    $show_on_product = get_post_meta($product_id, '_withdrawal_show_on_product', true);
    $show_on_checkout = get_post_meta($product_id, '_withdrawal_show_on_checkout', true);
    
    // Check if it's excluded
    $excluded = get_post_meta($product_id, '_withdrawal_excluded', true);
    $exclusion_type = get_post_meta($product_id, '_withdrawal_exclusion_type', true);
    $product_type = get_post_meta($product_id, '_product_type', true);
    
    echo "  Display Settings:\n";
    echo "    Product page: {$show_on_product}\n";
    echo "    Checkout: {$show_on_checkout}\n";
    echo "  Exclusion Settings:\n";
    echo "    Excluded: {$excluded}\n";
    echo "    Exclusion type: {$exclusion_type}\n";
    echo "    Product type: {$product_type}\n";
    echo "\n";
}

echo "Done.\n";