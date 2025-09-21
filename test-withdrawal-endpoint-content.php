<?php
// Load WordPress
require_once('public/wp-config.php');

echo "=== Testing Withdrawal Endpoint Content ===\n";

// Simulate being on the withdrawal endpoint
$_SERVER['REQUEST_URI'] = '/my-account/withdrawal/';
global $wp_query;

// Set up query vars to simulate withdrawal endpoint
set_query_var('withdrawal', '');
set_query_var('pagename', 'my-account');

// Check if we're on withdrawal endpoint
if (is_wc_endpoint_url('withdrawal')) {
    echo "✓ is_wc_endpoint_url('withdrawal') returns true\n";
} else {
    echo "✗ is_wc_endpoint_url('withdrawal') returns false\n";
}

// Check if we can get the withdrawal endpoint value
$withdrawal_value = get_query_var('withdrawal');
echo "Withdrawal query var: '$withdrawal_value'\n";

// Test WooCommerce endpoint detection
if (function_exists('is_account_page') && is_account_page()) {
    echo "✓ is_account_page() returns true\n";
} else {
    echo "✗ is_account_page() returns false\n";
}

// Check what our plugin would do
$plugin = \DKT\Widerrufsrecht\Plugin::get_instance();
if ($plugin && method_exists($plugin, 'get_form_renderer')) {
    $form_renderer = $plugin->get_form_renderer();
    if ($form_renderer && method_exists($form_renderer, 'handle_withdrawal_endpoint')) {
        echo "✓ Plugin form renderer can handle withdrawal endpoint\n";
    }
}

echo "\n=== End Test ===\n";
?>