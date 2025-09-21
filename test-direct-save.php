<?php
require_once 'public/wp-config.php';

echo "🔧 Direct Save Test\n";
echo "===================\n\n";

$product_id = 173;

// Set user context for permissions
wp_set_current_user(1); // Admin user

echo "📋 Initial state:\n";
$initial = get_post_meta($product_id, '_withdrawal_excluded', true);
echo "  withdrawal_excluded: '$initial'\n\n";

// Test 1: Directly set to 'no'
echo "Test 1: Directly setting to 'no'...\n";
update_post_meta($product_id, '_withdrawal_excluded', 'no');
$result = get_post_meta($product_id, '_withdrawal_excluded', true);
echo "  Result: '$result' (should be 'no')\n\n";

// Test 2: Simulate proper form submission with unchecked checkbox
echo "Test 2: Simulating proper form submission (unchecked)...\n";

// Set up POST data
$_POST['withdrawal_exclusion_nonce'] = wp_create_nonce('withdrawal_exclusion_meta');
// withdrawal_excluded NOT set (unchecked)
unset($_POST['withdrawal_excluded']);

// Check if the conditions are met
$nonce_valid = isset($_POST['withdrawal_exclusion_nonce']) && 
               wp_verify_nonce($_POST['withdrawal_exclusion_nonce'], 'withdrawal_exclusion_meta');
$can_edit = current_user_can('edit_post', $product_id);
$is_product = get_post_type($product_id) === 'product';

echo "  Checks:\n";
echo "    - Nonce valid: " . ($nonce_valid ? 'YES' : 'NO') . "\n";
echo "    - Can edit: " . ($can_edit ? 'YES' : 'NO') . "\n";
echo "    - Is product: " . ($is_product ? 'YES' : 'NO') . "\n";

// Manually run the save logic
if ($nonce_valid && $can_edit && $is_product) {
    $excluded = isset($_POST['withdrawal_excluded']) ? 'yes' : 'no';
    echo "  Will save: '$excluded'\n";
    update_post_meta($product_id, '_withdrawal_excluded', $excluded);
    echo "  Saved!\n";
}

$result = get_post_meta($product_id, '_withdrawal_excluded', true);
echo "  Result: '$result' (should be 'no')\n\n";

// Test 3: Now test with checkbox checked
echo "Test 3: Simulating form submission (checked)...\n";
$_POST['withdrawal_excluded'] = 'yes';

if ($nonce_valid && $can_edit && $is_product) {
    $excluded = isset($_POST['withdrawal_excluded']) ? 'yes' : 'no';
    echo "  Will save: '$excluded'\n";
    update_post_meta($product_id, '_withdrawal_excluded', $excluded);
    echo "  Saved!\n";
}

$result = get_post_meta($product_id, '_withdrawal_excluded', true);
echo "  Result: '$result' (should be 'yes')\n\n";

// Clean up
unset($_POST['withdrawal_exclusion_nonce']);
unset($_POST['withdrawal_excluded']);

echo "✅ Test completed!\n";
?>