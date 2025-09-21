<?php
/**
 * Direct test of withdrawal instruction email
 */

// Load WordPress
require_once 'public/wp-load.php';

// Check if WooCommerce is active
if (!class_exists('WooCommerce')) {
    die("WooCommerce is not active\n");
}

use DKT\Widerrufsrecht\Emails\WithdrawalInstruction;

echo "Direct Test of Withdrawal Instruction Email\n";
echo "=============================================\n\n";

// Get the latest order
$orders = wc_get_orders([
    'limit' => 1,
    'status' => ['processing', 'completed']
]);

if (empty($orders)) {
    die("No orders found\n");
}

$order = $orders[0];
echo "Using order #" . $order->get_id() . "\n";
echo "Customer: " . $order->get_billing_email() . "\n\n";

// Create withdrawal instruction instance
$withdrawal_instruction = new WithdrawalInstruction();

// Enable auto instruction in options
$options = get_option('widerrufsrecht_button_options', []);
$options['enable_auto_withdrawal_instruction'] = true;
update_option('widerrufsrecht_button_options', $options);

echo "Calling send_withdrawal_instruction directly...\n";

// Call the method directly
try {
    $withdrawal_instruction->send_withdrawal_instruction($order->get_id());
    echo "✅ Method called successfully\n";
    
    // Check if marked as sent
    $sent_time = $order->get_meta('_withdrawal_instruction_sent', true);
    echo "Sent timestamp: " . ($sent_time ? $sent_time : 'NOT SET') . "\n";
    
    if ($sent_time) {
        echo "\n✅ SUCCESS: Withdrawal instruction email was sent!\n";
        echo "📧 Check email: " . $order->get_billing_email() . "\n";
        echo "📧 Subject: Widerrufsbelehrung für Ihre Bestellung #" . $order->get_order_number() . "\n";
    } else {
        echo "\n❌ Email was not sent - possible wp_mail() issue\n";
        
        // Test basic wp_mail
        echo "\nTesting basic wp_mail...\n";
        $test_email = wp_mail(
            $order->get_billing_email(),
            'Test Email from WordPress',
            'This is a test email to verify wp_mail works.',
            ['Content-Type: text/html; charset=UTF-8']
        );
        echo "Basic wp_mail result: " . ($test_email ? 'SUCCESS' : 'FAILED') . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

echo "\nTest completed!\n";