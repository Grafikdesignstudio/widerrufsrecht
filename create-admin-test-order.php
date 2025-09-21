<?php
/**
 * Create test order for current logged-in user with date 3 weeks ago
 */

// Load WordPress
require_once 'public/wp-load.php';

// Check if WooCommerce is active
if (!class_exists('WooCommerce')) {
    die("WooCommerce is not active\n");
}

// Get admin user (ID 1)
$admin_user = get_user_by('ID', 1);
if (!$admin_user) {
    die("Admin user not found\n");
}

echo "Creating order for admin user: " . $admin_user->display_name . " (ID: " . $admin_user->ID . ")\n";
echo "Email: " . $admin_user->user_email . "\n\n";

// Create order
$order = wc_create_order([
    'customer_id' => $admin_user->ID,
    'status' => 'processing'
]);

if (!$order) {
    die("Failed to create order\n");
}

// Set order date to 3 weeks ago (21 days)
$three_weeks_ago = new DateTime();
$three_weeks_ago->modify('-21 days');

// Update order date
$order->set_date_created($three_weeks_ago->format('Y-m-d H:i:s'));

// Set billing details from user
$order->set_billing_first_name($admin_user->first_name ?: 'Test');
$order->set_billing_last_name($admin_user->last_name ?: 'Admin');
$order->set_billing_email($admin_user->user_email);
$order->set_billing_phone('0123456789');
$order->set_billing_address_1('Admin Teststraße 123');
$order->set_billing_city('Berlin');
$order->set_billing_postcode('10115');
$order->set_billing_country('DE');

// Add a dummy product (or use existing product if available)
$product_id = null;

// Try to find an existing product
$products = wc_get_products(['limit' => 1]);
if (!empty($products)) {
    $product = $products[0];
    $product_id = $product->get_id();
    echo "Using existing product: " . $product->get_name() . "\n";
} else {
    // Create a simple product
    $product = new WC_Product_Simple();
    $product->set_name('Test Product für Widerruf');
    $product->set_regular_price(199.99);
    $product->set_sku('WIDERRUF-TEST-001');
    $product->save();
    $product_id = $product->get_id();
    echo "Created test product\n";
}

// Add product to order
if ($product_id) {
    $order->add_product(wc_get_product($product_id), 1);
}

// Calculate totals
$order->calculate_totals();

// Save order
$order->save();

$order_id = $order->get_id();
$order_date = $order->get_date_created()->format('d.m.Y H:i:s');

echo "\n=== EXPIRED Test Order Created ===\n";
echo "Order ID: #$order_id\n";
echo "Order Date: $order_date (3 weeks ago)\n";
echo "Customer: " . $admin_user->display_name . "\n";
echo "Status: Processing\n";
echo "\n";
echo "🔴 The withdrawal period for this order has EXPIRED.\n";
echo "🔴 You should see a RED warning when viewing this order.\n";
echo "\n";

// Also create a recent order for comparison
$recent_order = wc_create_order([
    'customer_id' => $admin_user->ID,
    'status' => 'processing'
]);

// Set order date to 2 days ago
$two_days_ago = new DateTime();
$two_days_ago->modify('-2 days');
$recent_order->set_date_created($two_days_ago->format('Y-m-d H:i:s'));

// Copy billing details
$recent_order->set_billing_first_name($admin_user->first_name ?: 'Test');
$recent_order->set_billing_last_name($admin_user->last_name ?: 'Admin');
$recent_order->set_billing_email($admin_user->user_email);
$recent_order->set_billing_phone('0123456789');
$recent_order->set_billing_address_1('Admin Teststraße 123');
$recent_order->set_billing_city('Berlin');
$recent_order->set_billing_postcode('10115');
$recent_order->set_billing_country('DE');

// Add product
if ($product_id) {
    $recent_order->add_product(wc_get_product($product_id), 1);
}

$recent_order->calculate_totals();
$recent_order->save();

$recent_order_id = $recent_order->get_id();
$recent_order_date = $recent_order->get_date_created()->format('d.m.Y H:i:s');

echo "=== ACTIVE Test Order Created ===\n";
echo "Order ID: #$recent_order_id\n";
echo "Order Date: $recent_order_date (2 days ago)\n";
echo "Status: Processing\n";
echo "🟢 This order should still allow withdrawal (12 days remaining).\n";
echo "🟢 You should see a green countdown.\n";
echo "\n";

echo "=== Next Steps ===\n";
echo "1. Go to: My Account → Widerruf\n";
echo "2. You should now see both orders:\n";
echo "   - Order #$order_id (EXPIRED - RED)\n";
echo "   - Order #$recent_order_id (ACTIVE - GREEN COUNTDOWN)\n";
echo "\n";
echo "3. Click on Order #$order_id to see the red warning\n";
echo "4. Click on Order #$recent_order_id to see the countdown\n";
echo "\nTest completed!\n";