<?php
/**
 * Enable automatic withdrawal instruction and test
 */

// Load WordPress
require_once 'public/wp-load.php';

echo "Enabling Automatic Withdrawal Instructions\n";
echo "==========================================\n\n";

// Get current options
$options = get_option('widerrufsrecht_button_options', []);

// Enable auto withdrawal instruction
$options['enable_auto_withdrawal_instruction'] = true;

// Update options
$updated = update_option('widerrufsrecht_button_options', $options);

if ($updated) {
    echo "✅ Automatic withdrawal instruction is now ENABLED\n";
} else {
    echo "ℹ️  Setting was already enabled or update failed\n";
}

// Verify setting
$options = get_option('widerrufsrecht_button_options', []);
$enabled = $options['enable_auto_withdrawal_instruction'] ?? false;
echo "Current status: " . ($enabled ? 'ENABLED' : 'DISABLED') . "\n\n";

if ($enabled) {
    echo "✅ Ready to test! The system will now:\n";
    echo "1. Automatically send withdrawal instructions when orders are processed/completed\n";
    echo "2. Include comprehensive EU Article 12 compliant information\n";
    echo "3. Provide withdrawal deadline dates\n";
    echo "4. Include online withdrawal links\n";
    echo "5. Provide printable withdrawal form template\n\n";
    
    echo "🔄 Now run: php test-withdrawal-instruction.php\n";
    echo "to create a test order and see the automatic email in action!\n";
} else {
    echo "❌ Failed to enable automatic withdrawal instructions\n";
}

echo "\nConfiguration completed!\n";