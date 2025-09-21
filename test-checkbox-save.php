<?php
require_once 'public/wp-config.php';

echo "🔧 Testing Checkbox Save Functionality\n";
echo "======================================\n\n";

$product_id = 173; // Test product

echo "Testing product ID: $product_id\n\n";

// Get current state
echo "📋 Current state:\n";
$current_excluded = get_post_meta($product_id, '_withdrawal_excluded', true);
$current_type = get_post_meta($product_id, '_product_type', true);
$current_exclusion_type = get_post_meta($product_id, '_withdrawal_exclusion_type', true);

echo "  - Product type: '$current_type'\n";
echo "  - Withdrawal excluded: '$current_excluded'\n";
echo "  - Exclusion type: '$current_exclusion_type'\n";

// Test 1: Set checkbox to 'no' (unchecked)
echo "\n🔄 Test 1: Simulating unchecked checkbox...\n";

$_POST['withdrawal_exclusion_nonce'] = wp_create_nonce('withdrawal_exclusion_meta');
$_POST['product-type'] = 'widerruf_versiegelte_medien'; // Premium type
// withdrawal_excluded is NOT set (checkbox unchecked)
unset($_POST['withdrawal_excluded']);

// Trigger save
$meta_instance = new DKT\Widerrufsrecht\Admin\ProductWithdrawalMeta();
$meta_instance->save_withdrawal_meta($product_id);

$premium_instance = new DKT\Widerrufsrecht\Legal\PremiumProductTypes();
$premium_instance->save_premium_product_type($product_id);

// Check result
$new_excluded = get_post_meta($product_id, '_withdrawal_excluded', true);
echo "  Result: withdrawal_excluded = '$new_excluded' (should be 'no')\n";

// Test 2: Set checkbox to 'yes' (checked)
echo "\n🔄 Test 2: Simulating checked checkbox...\n";

$_POST['withdrawal_excluded'] = 'yes';
$_POST['withdrawal_exclusion_type'] = 'audio_video_software';

// Trigger save
$meta_instance->save_withdrawal_meta($product_id);
$premium_instance->save_premium_product_type($product_id);

// Check result
$new_excluded = get_post_meta($product_id, '_withdrawal_excluded', true);
$new_exclusion_type = get_post_meta($product_id, '_withdrawal_exclusion_type', true);
echo "  Result: withdrawal_excluded = '$new_excluded' (should be 'yes')\n";
echo "  Result: exclusion_type = '$new_exclusion_type'\n";

// Test 3: Uncheck again
echo "\n🔄 Test 3: Unchecking checkbox again...\n";

unset($_POST['withdrawal_excluded']);

// Trigger save
$meta_instance->save_withdrawal_meta($product_id);
$premium_instance->save_premium_product_type($product_id);

// Check final result
$final_excluded = get_post_meta($product_id, '_withdrawal_excluded', true);
echo "  Final result: withdrawal_excluded = '$final_excluded' (should be 'no')\n";

// Clean up
unset($_POST['withdrawal_exclusion_nonce']);
unset($_POST['product-type']);
unset($_POST['withdrawal_excluded']);
unset($_POST['withdrawal_exclusion_type']);

echo "\n✅ Test completed!\n";
?>