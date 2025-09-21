<?php
/**
 * Create test order with date 3 weeks ago for withdrawal testing
 */

// Load WordPress
require_once 'public/wp-load.php';

// Check if WooCommerce is active
if (!class_exists('WooCommerce')) {
    die("WooCommerce is not active\n");
}

// Get or create a test customer
$customer_email = 'test@example.com';
$user = get_user_by('email', $customer_email);

if (!$user) {
    // Create test user
    $user_id = wp_create_user('testcustomer', 'password123', $customer_email);
    $user = get_user_by('id', $user_id);
    
    // Set user details
    wp_update_user([
        'ID' => $user_id,
        'first_name' => 'Test',
        'last_name' => 'Customer',
        'display_name' => 'Test Customer'
    ]);
    
    // Add customer role
    $user->set_role('customer');
    
    echo "Created test user: $customer_email\n";
} else {
    $user_id = $user->ID;
    echo "Using existing user: $customer_email\n";
}

// Create order
$order = wc_create_order([
    'customer_id' => $user_id,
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

// Set billing details
$order->set_billing_first_name('Test');
$order->set_billing_last_name('Customer');
$order->set_billing_email($customer_email);
$order->set_billing_phone('0123456789');
$order->set_billing_address_1('Teststraße 123');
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
    $product->set_name('Test Product');
    $product->set_regular_price(99.99);
    $product->set_sku('TEST-001');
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

echo "\n=== Test Order Created ===\n";
echo "Order ID: #$order_id\n";
echo "Order Date: $order_date (3 weeks ago)\n";
echo "Customer: $customer_email\n";
echo "Status: Processing\n";
echo "\n";
echo "The withdrawal period for this order has EXPIRED.\n";
echo "You should see a red warning when viewing this order.\n";
echo "\n";
echo "View order at: " . wc_get_account_endpoint_url('withdrawal') . "?order_id=$order_id\n";
echo "\n";

// Also create a recent order for comparison
$recent_order = wc_create_order([
    'customer_id' => $user_id,
    'status' => 'processing'
]);

// Set order date to 2 days ago
$two_days_ago = new DateTime();
$two_days_ago->modify('-2 days');
$recent_order->set_date_created($two_days_ago->format('Y-m-d H:i:s'));

// Copy billing details
$recent_order->set_billing_first_name('Test');
$recent_order->set_billing_last_name('Customer');
$recent_order->set_billing_email($customer_email);
$recent_order->set_billing_phone('0123456789');
$recent_order->set_billing_address_1('Teststraße 123');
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

echo "=== Recent Order Created ===\n";
echo "Order ID: #$recent_order_id\n";
echo "Order Date: $recent_order_date (2 days ago)\n";
echo "Status: Processing\n";
echo "This order should still allow withdrawal (12 days remaining).\n";
echo "\n";
echo "View order at: " . wc_get_account_endpoint_url('withdrawal') . "?order_id=$recent_order_id\n";
echo "\n";

echo "Login credentials:\n";
echo "Username: testcustomer or $customer_email\n";
echo "Password: password123\n";