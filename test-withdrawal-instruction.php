<?php
/**
 * Test automatic withdrawal instruction email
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

echo "Testing Automatic Withdrawal Instruction Email\n";
echo "================================================\n\n";

// Create a test order
$order = wc_create_order([
    'customer_id' => $admin_user->ID,
    'status' => 'pending'  // Start with pending
]);

if (!$order) {
    die("Failed to create order\n");
}

// Set billing details
$order->set_billing_first_name($admin_user->first_name ?: 'Test');
$order->set_billing_last_name($admin_user->last_name ?: 'Admin');
$order->set_billing_email($admin_user->user_email);
$order->set_billing_phone('0123456789');
$order->set_billing_address_1('Teststraße 123');
$order->set_billing_city('Berlin');
$order->set_billing_postcode('10115');
$order->set_billing_country('DE');

// Add a product
$products = wc_get_products(['limit' => 1]);
if (!empty($products)) {
    $product = $products[0];
    $order->add_product($product, 1);
    echo "Added product: " . $product->get_name() . "\n";
}

// Calculate totals and save
$order->calculate_totals();
$order->save();

$order_id = $order->get_id();
echo "Created order #$order_id\n";

// Check if auto instruction is enabled
$options = get_option('widerrufsrecht_button_options', []);
$auto_enabled = $options['enable_auto_withdrawal_instruction'] ?? false;

echo "Auto withdrawal instruction enabled: " . ($auto_enabled ? 'YES' : 'NO') . "\n";

if (!$auto_enabled) {
    echo "\n⚠️  WARNING: Auto withdrawal instruction is DISABLED in settings.\n";
    echo "Go to WooCommerce → Widerrufsrecht Button Settings → Emails\n";
    echo "and enable 'Automatically send withdrawal instructions'\n\n";
}

// Now change status to processing to trigger the email
echo "\nChanging order status to 'processing' to trigger withdrawal instruction email...\n";

// This should trigger the withdrawal instruction email
$order->update_status('processing', 'Test order - triggering withdrawal instruction');

echo "\n✅ Order status changed to processing\n";

// Check if email was marked as sent
$instruction_sent = $order->get_meta('_withdrawal_instruction_sent', true);
echo "Withdrawal instruction sent: " . ($instruction_sent ? "YES at $instruction_sent" : 'NO') . "\n";

echo "\n=== Test Results ===\n";
echo "Order ID: #$order_id\n";
echo "Customer: " . $admin_user->user_email . "\n";
echo "Status: " . $order->get_status() . "\n";

if ($instruction_sent) {
    echo "✅ Withdrawal instruction email was sent automatically\n";
    echo "📧 Check your email inbox: " . $admin_user->user_email . "\n";
    echo "📧 Subject: Widerrufsbelehrung für Ihre Bestellung #" . $order->get_order_number() . "\n";
} else {
    echo "❌ Withdrawal instruction email was NOT sent\n";
    echo "Check the following:\n";
    echo "1. Is 'enable_auto_withdrawal_instruction' enabled in settings?\n";
    echo "2. Are there any PHP errors in the logs?\n";
    echo "3. Is wp_mail() working on your system?\n";
}

echo "\n=== Next Steps ===\n";
echo "1. Check your email for the withdrawal instruction\n";
echo "2. The email should contain:\n";
echo "   - Complete withdrawal rights information (EU Article 12)\n";
echo "   - Withdrawal deadline date\n";
echo "   - Online withdrawal link\n";
echo "   - Printable withdrawal form template\n";
echo "3. If no email received, check WordPress mail logs\n";
echo "\nTest completed!\n";