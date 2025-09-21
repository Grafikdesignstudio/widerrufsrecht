<?php
/**
 * Fix script for withdrawal endpoint 404 issue
 * This will properly register the endpoint and flush rewrite rules
 */

// Load WordPress
require_once 'public/wp-load.php';

if (!current_user_can('manage_options')) {
    die('Access denied');
}

echo "=== Fixing Withdrawal Endpoint ===\n\n";

// 1. Check if WooCommerce is active
if (!function_exists('WC')) {
    die("❌ WooCommerce is not active. This plugin requires WooCommerce.\n");
}
echo "✅ WooCommerce is active\n";

// 2. Register the withdrawal endpoint manually
add_rewrite_endpoint('withdrawal', EP_ROOT | EP_PAGES);
echo "✅ Withdrawal endpoint registered\n";

// 3. Add to WooCommerce query vars
add_filter('woocommerce_get_query_vars', function($query_vars) {
    $query_vars['withdrawal'] = 'withdrawal';
    return $query_vars;
});
echo "✅ Added to WooCommerce query vars\n";

// 4. Flush rewrite rules
flush_rewrite_rules();
echo "✅ Rewrite rules flushed\n";

// 5. Test the endpoint
$account_url = wc_get_page_permalink('myaccount');
$withdrawal_url = $account_url . 'withdrawal/';

echo "\n=== URLs ===\n";
echo "My Account URL: $account_url\n";
echo "Withdrawal URL: $withdrawal_url\n";

// 6. Check if endpoint is now registered
$query_vars = WC()->query->get_query_vars();
if (isset($query_vars['withdrawal'])) {
    echo "✅ Withdrawal endpoint is now registered in WooCommerce\n";
} else {
    echo "❌ Withdrawal endpoint is still not registered\n";
}

// 7. Update .htaccess if needed (for some server configurations)
if (function_exists('save_mod_rewrite_rules')) {
    save_mod_rewrite_rules();
    echo "✅ .htaccess updated\n";
}

echo "\n=== Fix Complete ===\n";
echo "🚀 Please test the withdrawal URL now: $withdrawal_url\n";
echo "📋 If it still doesn't work, try deactivating and reactivating the plugin.\n";

// Clean up - delete this file after use
unlink(__FILE__);
echo "🗑️ Fix script deleted.\n";
?>