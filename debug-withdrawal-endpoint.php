<?php
// Load WordPress
require_once('public/wp-config.php');

echo "=== Withdrawal Endpoint Debug ===\n";

// Check WooCommerce settings
echo "WooCommerce My Account page ID: " . get_option('woocommerce_myaccount_page_id') . "\n";

// Check if my-account page exists
$myaccount_page_id = get_option('woocommerce_myaccount_page_id');
if ($myaccount_page_id) {
    $page = get_post($myaccount_page_id);
    if ($page) {
        echo "My Account page: " . $page->post_title . " (/" . $page->post_name . "/)\n";
        echo "My Account URL: " . get_permalink($myaccount_page_id) . "\n";
    } else {
        echo "My Account page not found!\n";
    }
}

// Check WooCommerce endpoints
$endpoints = WC()->query->get_query_vars();
echo "\nWooCommerce endpoints:\n";
foreach ($endpoints as $endpoint => $var) {
    echo "- $endpoint => $var\n";
}

// Check if withdrawal endpoint is registered
if (isset($endpoints['withdrawal'])) {
    echo "\n✓ withdrawal endpoint is registered: " . $endpoints['withdrawal'] . "\n";
} else {
    echo "\n✗ withdrawal endpoint is NOT registered\n";
    
    // Check plugin options for endpoint configuration
    $options = get_option('widerrufsrecht_button_options', array());
    if (isset($options['withdrawal_endpoint'])) {
        echo "Plugin withdrawal endpoint setting: " . $options['withdrawal_endpoint'] . "\n";
    } else {
        echo "No withdrawal endpoint setting found in plugin options\n";
    }
}

// Check global $wp_rewrite
global $wp_rewrite;
echo "\nRewrite structure: " . $wp_rewrite->permalink_structure . "\n";

// Test URL parsing for withdrawal endpoint
$test_url = home_url('/my-account/withdrawal/');
echo "\nTesting URL: $test_url\n";

// Parse URL
$parsed = parse_url($test_url);
$path = isset($parsed['path']) ? trim($parsed['path'], '/') : '';
echo "Path: /$path/\n";

// Check if the URL would match any rewrite rules
if (function_exists('url_to_postid')) {
    $post_id = url_to_postid($test_url);
    echo "URL to Post ID result: $post_id\n";
}

echo "\n=== End Debug ===\n";
?>