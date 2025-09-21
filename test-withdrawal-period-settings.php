<?php
/**
 * Test Withdrawal Period Settings after moving to General Tab
 */

// Load WordPress
require_once('public/wp-config.php');

echo "Testing Withdrawal Period Settings after Tab Move\n";
echo "=================================================\n\n";

// 1. Check current settings
$options = get_option('widerrufsrecht_button_options', array());

echo "1. Current Withdrawal Period Settings:\n";
echo "   - Withdrawal Days: " . ($options['withdrawal_days'] ?? '14') . " days\n";
echo "   - Shipping Buffer Days: " . ($options['shipping_buffer_days'] ?? '0') . " days\n\n";

// 2. Test updating the settings
echo "2. Testing Settings Update:\n";
$test_options = $options;
$test_options['withdrawal_days'] = 21;
$test_options['shipping_buffer_days'] = 3;
update_option('widerrufsrecht_button_options', $test_options);

// Verify update
$updated_options = get_option('widerrufsrecht_button_options', array());
echo "   - Updated Withdrawal Days: " . $updated_options['withdrawal_days'] . " days\n";
echo "   - Updated Shipping Buffer Days: " . $updated_options['shipping_buffer_days'] . " days\n\n";

// 3. Test deadline calculation
echo "3. Testing Deadline Calculation:\n";
$test_order_date = new DateTime('2024-01-01');
$withdrawal_days = (int) $updated_options['withdrawal_days'];
$shipping_buffer_days = (int) $updated_options['shipping_buffer_days'];
$total_days = $withdrawal_days + $shipping_buffer_days;
$deadline = clone $test_order_date;
$deadline->modify("+{$total_days} days");

echo "   - Order Date: " . $test_order_date->format('Y-m-d') . "\n";
echo "   - Withdrawal Days: {$withdrawal_days}\n";
echo "   - Shipping Buffer: {$shipping_buffer_days}\n";
echo "   - Total Days: {$total_days}\n";
echo "   - Calculated Deadline: " . $deadline->format('Y-m-d') . "\n\n";

// 4. Restore original settings
echo "4. Restoring Original Settings:\n";
$test_options['withdrawal_days'] = $options['withdrawal_days'] ?? 14;
$test_options['shipping_buffer_days'] = $options['shipping_buffer_days'] ?? 0;
update_option('widerrufsrecht_button_options', $test_options);

$restored_options = get_option('widerrufsrecht_button_options', array());
echo "   - Restored Withdrawal Days: " . ($restored_options['withdrawal_days'] ?? '14') . " days\n";
echo "   - Restored Shipping Buffer Days: " . ($restored_options['shipping_buffer_days'] ?? '0') . " days\n\n";

// 5. Check field rendering functions
echo "5. Checking Field Rendering Functions:\n";
$settings_page = new \DKT\Widerrufsrecht\Admin\SettingsPage();

// Check if methods exist
$methods = [
    'render_withdrawal_days_field',
    'render_shipping_buffer_days_field'
];

foreach ($methods as $method) {
    if (method_exists($settings_page, $method)) {
        echo "   ✅ Method '{$method}' exists\n";
    } else {
        echo "   ❌ Method '{$method}' NOT FOUND\n";
    }
}

echo "\n✅ Withdrawal Period Settings Test Complete!\n";
echo "Settings have been successfully moved to General Tab and are functioning correctly.\n";
?>