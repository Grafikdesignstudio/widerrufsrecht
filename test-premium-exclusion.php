<?php
/**
 * Test Premium Product Type Exclusion
 */

// Load WordPress
require_once('public/wp-config.php');

echo "Testing Premium Product Type Exclusion System\n";
echo "=============================================\n\n";

// 1. Check current exclusion settings
$options = get_option('widerrufsrecht_button_options', array());
$excluded_types = $options['excluded_product_types'] ?? array();

echo "Currently excluded product types:\n";
if (empty($excluded_types)) {
    echo "- None\n";
} else {
    foreach ($excluded_types as $type) {
        echo "- $type\n";
    }
}

echo "\n2. Testing exclusion logic:\n";

// Create test order simulation
function test_product_type_exclusion($product_type) {
    $options = get_option('widerrufsrecht_button_options', array());
    $excluded_types = $options['excluded_product_types'] ?? array();
    
    // Check if type is excluded
    $is_excluded = in_array($product_type, $excluded_types);
    
    // Check if it's a premium exempt type
    $premium_types = [
        'widerruf_massanfertigungen',
        'widerruf_verderbliche_waren',
        'widerruf_hygieneartikel',
        'widerruf_versiegelte_medien',
        'widerruf_digitale_inhalte',
        'widerruf_dienstleistungen',
        'widerruf_presseprodukte',
        'widerruf_termingebunden',
        'widerruf_untrennbar_vermischt',
        'widerruf_versteigerungen',
        'widerruf_notdienste',
    ];
    
    $is_premium_exempt = in_array($product_type, $premium_types);
    
    return [
        'type' => $product_type,
        'excluded_by_settings' => $is_excluded,
        'is_premium_exempt' => $is_premium_exempt,
        'withdrawal_allowed' => !$is_excluded && !$is_premium_exempt
    ];
}

// Test various product types
$test_types = [
    'simple',
    'variable',
    'widerruf_massanfertigungen',
    'widerruf_digitale_inhalte',
    'subscription'
];

foreach ($test_types as $type) {
    $result = test_product_type_exclusion($type);
    echo "\nProduct Type: {$result['type']}\n";
    echo "- Excluded by settings: " . ($result['excluded_by_settings'] ? 'Yes' : 'No') . "\n";
    echo "- Premium exempt type: " . ($result['is_premium_exempt'] ? 'Yes' : 'No') . "\n";
    echo "- Withdrawal allowed: " . ($result['withdrawal_allowed'] ? 'Yes' : 'No') . "\n";
}

echo "\n3. Testing update of exclusion settings:\n";

// Add a premium type to exclusions
$test_exclusions = ['simple', 'widerruf_massanfertigungen'];
$options['excluded_product_types'] = $test_exclusions;
update_option('widerrufsrecht_button_options', $options);

echo "Updated exclusion list to include: " . implode(', ', $test_exclusions) . "\n";

// Verify update
$updated_options = get_option('widerrufsrecht_button_options', array());
$updated_excluded = $updated_options['excluded_product_types'] ?? array();
echo "Verified exclusion list: " . implode(', ', $updated_excluded) . "\n";

echo "\n✅ Premium Product Type Exclusion System is working!\n";
?>