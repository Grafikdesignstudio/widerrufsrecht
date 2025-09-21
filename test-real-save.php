<?php
require_once 'public/wp-config.php';

echo "🔧 Testing Real Save Process\n";
echo "============================\n\n";

$product_id = 173;
wp_set_current_user(1); // Set admin user

echo "📋 Initial state:\n";
$initial = get_post_meta($product_id, '_withdrawal_excluded', true);
echo "  withdrawal_excluded: '$initial'\n\n";

// Test 1: Unchecked checkbox
echo "Test 1: Unchecked checkbox via save_post hook...\n";

$_POST['withdrawal_exclusion_nonce'] = wp_create_nonce('withdrawal_exclusion_meta');
$_POST['product-type'] = 'widerruf_versiegelte_medien';
unset($_POST['withdrawal_excluded']); // Checkbox unchecked

// Trigger the save_post action (this is what WordPress does)
do_action('save_post', $product_id, get_post($product_id), true);

$result = get_post_meta($product_id, '_withdrawal_excluded', true);
echo "  Result: '$result' (should be 'no')\n\n";

// Test 2: Checked checkbox
echo "Test 2: Checked checkbox via save_post hook...\n";

$_POST['withdrawal_excluded'] = 'yes';
$_POST['withdrawal_exclusion_type'] = 'audio_video_software';

// Trigger save_post again
do_action('save_post', $product_id, get_post($product_id), true);

$result = get_post_meta($product_id, '_withdrawal_excluded', true);
echo "  Result: '$result' (should be 'yes')\n\n";

// Test 3: Unchecked again
echo "Test 3: Unchecked checkbox again...\n";

unset($_POST['withdrawal_excluded']);

// Trigger save_post
do_action('save_post', $product_id, get_post($product_id), true);

$result = get_post_meta($product_id, '_withdrawal_excluded', true);
echo "  Result: '$result' (should be 'no')\n\n";

// Also test woocommerce hook
echo "Test 4: Testing with woocommerce_process_product_meta hook...\n";

unset($_POST['withdrawal_excluded']); // Unchecked

// Trigger WooCommerce hook
do_action('woocommerce_process_product_meta', $product_id);

$result = get_post_meta($product_id, '_withdrawal_excluded', true);
echo "  Result: '$result' (should be 'no')\n\n";

// Clean up
unset($_POST['withdrawal_exclusion_nonce']);
unset($_POST['product-type']);
unset($_POST['withdrawal_excluded']);
unset($_POST['withdrawal_exclusion_type']);

echo "✅ Test completed!\n";
?>