<?php
/**
 * Debug script to check WordPress endpoints and rewrite rules
 * Run this to diagnose URL routing issues
 */

// Load WordPress
require_once 'public/wp-load.php';

echo "=== WordPress Endpoint Debug ===\n\n";

// Check if WooCommerce is active
if (function_exists('WC')) {
    echo "✅ WooCommerce is active\n";
    
    // Get WooCommerce query vars
    $query_vars = WC()->query->get_query_vars();
    echo "WooCommerce query vars: " . print_r($query_vars, true) . "\n";
    
    // Check account endpoints
    $account_endpoints = wc_get_account_menu_items();
    echo "Account menu items: " . print_r($account_endpoints, true) . "\n";
} else {
    echo "❌ WooCommerce is not active\n";
}

// Check rewrite rules
global $wp_rewrite;
echo "\n=== Rewrite Rules ===\n";
$rules = get_option('rewrite_rules');
foreach ($rules as $pattern => $rewrite) {
    if (strpos($pattern, 'withdrawal') !== false || strpos($rewrite, 'withdrawal') !== false) {
        echo "Pattern: $pattern => $rewrite\n";
    }
}

// Check if our plugin is loaded
echo "\n=== Plugin Status ===\n";
if (class_exists('DKT\\Widerrufsrecht\\Frontend\\OnlineWithdrawal')) {
    echo "✅ OnlineWithdrawal class is loaded\n";
} else {
    echo "❌ OnlineWithdrawal class is NOT loaded\n";
}

// Check current user capabilities
echo "\n=== User Info ===\n";
if (is_user_logged_in()) {
    echo "✅ User is logged in\n";
    echo "User ID: " . get_current_user_id() . "\n";
} else {
    echo "❌ User is not logged in\n";
}

echo "\n=== WordPress URLs ===\n";
echo "Home URL: " . home_url() . "\n";
echo "Account URL: " . (function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : 'N/A') . "\n";
echo "Expected withdrawal URL: " . home_url('/my-account/withdrawal/') . "\n";

echo "\nDebug completed.\n";
?>