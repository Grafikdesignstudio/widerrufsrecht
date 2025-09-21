<?php
/**
 * Test script to verify withdrawal endpoint is working
 */

// Load WordPress
require_once 'public/wp-load.php';

echo "=== Testing Withdrawal Endpoint ===\n\n";

// Check WooCommerce
if (!function_exists('WC')) {
    die("❌ WooCommerce is not active\n");
}
echo "✅ WooCommerce is active\n";

// Check if withdrawal endpoint is registered
$query_vars = WC()->query->get_query_vars();
if (isset($query_vars['withdrawal'])) {
    echo "✅ Withdrawal endpoint registered in WooCommerce query vars\n";
} else {
    echo "❌ Withdrawal endpoint NOT found in WooCommerce query vars\n";
}

// Check rewrite rules
$rules = get_option('rewrite_rules');
$withdrawal_found = false;
foreach ($rules as $pattern => $rewrite) {
    if (strpos($pattern, 'withdrawal') !== false) {
        echo "✅ Withdrawal rewrite rule found: $pattern => $rewrite\n";
        $withdrawal_found = true;
        break;
    }
}
if (!$withdrawal_found) {
    echo "❌ No withdrawal rewrite rules found\n";
}

// Check plugin class
if (class_exists('DKT\\Widerrufsrecht\\Frontend\\OnlineWithdrawal')) {
    echo "✅ OnlineWithdrawal class is loaded\n";
} else {
    echo "❌ OnlineWithdrawal class NOT found\n";
}

// Test URLs
$account_url = wc_get_page_permalink('myaccount');
$withdrawal_url = rtrim($account_url, '/') . '/withdrawal/';

echo "\n=== URLs ===\n";
echo "My Account: $account_url\n";  
echo "Withdrawal: $withdrawal_url\n";

// Check account menu items
$menu_items = wc_get_account_menu_items();
if (isset($menu_items['withdrawal'])) {
    echo "✅ Withdrawal menu item exists: " . $menu_items['withdrawal'] . "\n";
} else {
    echo "❌ Withdrawal menu item NOT found\n";
}

echo "\n=== Next Steps ===\n";
echo "1. Visit: $withdrawal_url\n";
echo "2. If 404, run: http://widerrufsrecht.ddev.site/fix-withdrawal-endpoint.php\n";
echo "3. Or go to WP Admin → Settings → Permalinks → Save Changes\n";

echo "\nTest completed.\n";
?>