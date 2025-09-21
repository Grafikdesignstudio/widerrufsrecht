<?php
// Load WordPress
require_once('public/wp-config.php');

// Get available product ID
$products = wc_get_products(array('limit' => 1, 'status' => 'publish'));
$product_id = !empty($products) ? $products[0]->get_id() : 138;

echo "Using product ID: $product_id\n";

// Find the page
$page = get_page_by_path('rrr');
if ($page) {
    echo "Found page: " . $page->post_title . "\n";
    
    // Update the page content with correct shortcodes
    $new_content = '<!-- wp:shortcode -->
[pre_contractual_info compact="true"]
<!-- /wp:shortcode -->

<!-- wp:shortcode -->
[pre_contractual_info product_id="' . $product_id . '"]
<!-- /wp:shortcode -->';
    
    // Update the page
    $result = wp_update_post(array(
        'ID' => $page->ID,
        'post_content' => $new_content
    ));
    
    if ($result && !is_wp_error($result)) {
        echo "✓ Page updated successfully!\n";
        echo "New content:\n$new_content\n";
    } else {
        echo "✗ Failed to update page\n";
        if (is_wp_error($result)) {
            echo "Error: " . $result->get_error_message() . "\n";
        }
    }
} else {
    echo "Page not found\n";
}
?>