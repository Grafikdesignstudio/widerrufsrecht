<?php
require_once 'public/wp-config.php';

echo "🔧 Debug Checkbox Save Process\n";
echo "================================\n\n";

$product_id = 173;

// Initial state
echo "📋 Initial state:\n";
$initial_excluded = get_post_meta($product_id, '_withdrawal_excluded', true);
echo "  - withdrawal_excluded: '$initial_excluded'\n\n";

// Simulate form submission with unchecked checkbox
echo "🔄 Simulating form with UNCHECKED checkbox...\n";

$_POST['withdrawal_exclusion_nonce'] = wp_create_nonce('withdrawal_exclusion_meta');
$_POST['product-type'] = 'widerruf_versiegelte_medien';
// Checkbox NOT set
unset($_POST['withdrawal_excluded']);

echo "Form data:\n";
echo "  - withdrawal_exclusion_nonce: SET\n";
echo "  - product-type: " . $_POST['product-type'] . "\n";
echo "  - withdrawal_excluded: NOT SET (checkbox unchecked)\n\n";

// Step 1: ProductWithdrawalMeta saves first
echo "Step 1: ProductWithdrawalMeta->save_withdrawal_meta()\n";
$meta_instance = new DKT\Widerrufsrecht\Admin\ProductWithdrawalMeta();
$meta_instance->save_withdrawal_meta($product_id);

$after_meta = get_post_meta($product_id, '_withdrawal_excluded', true);
echo "  After ProductWithdrawalMeta: withdrawal_excluded = '$after_meta'\n\n";

// Step 2: PremiumProductTypes saves second
echo "Step 2: PremiumProductTypes->save_premium_product_type()\n";

// Check what the function will see
$nonce_valid = isset($_POST['withdrawal_exclusion_nonce']) && wp_verify_nonce($_POST['withdrawal_exclusion_nonce'], 'withdrawal_exclusion_meta');
echo "  - Nonce present and valid: " . ($nonce_valid ? 'YES' : 'NO') . "\n";
echo "  - Will respect checkbox: " . ($nonce_valid ? 'YES' : 'NO') . "\n";

$premium_instance = new DKT\Widerrufsrecht\Legal\PremiumProductTypes();
$premium_instance->save_premium_product_type($product_id);

$after_premium = get_post_meta($product_id, '_withdrawal_excluded', true);
echo "  After PremiumProductTypes: withdrawal_excluded = '$after_premium'\n\n";

// Check if there's a third save happening
echo "🔍 Checking for additional saves...\n";

// See if woocommerce_process_product_meta is being triggered
$hooks = $GLOBALS['wp_filter']['woocommerce_process_product_meta'] ?? [];
if (!empty($hooks)) {
    echo "  woocommerce_process_product_meta hooks found:\n";
    foreach ($hooks as $priority => $callbacks) {
        foreach ($callbacks as $callback) {
            $name = is_array($callback['function']) 
                ? get_class($callback['function'][0]) . '::' . $callback['function'][1]
                : (string)$callback['function'];
            echo "    - Priority $priority: $name\n";
        }
    }
}

// Clean up
unset($_POST['withdrawal_exclusion_nonce']);
unset($_POST['product-type']);
unset($_POST['withdrawal_excluded']);

echo "\n✅ Debug completed!\n";
?>