<?php
// Simple debug script - place in WordPress root directory

require_once 'public/wp-config.php';

echo "<h1>Debug Widerrufsrecht Settings</h1>";

// Get options
$options = get_option('widerrufsrecht_button_options', []);
echo "<p>Found " . count($options) . " options</p>";

// Show all options
echo "<h2>All Settings:</h2>";
echo "<pre>";
foreach ($options as $key => $value) {
    echo "$key = " . var_export($value, true) . "\n";
}
echo "</pre>";

// Check for new fields specifically
$new_fields = [
    'enable_pre_contractual_info',
    'widerrufsrecht_company_registration', 
    'widerrufsrecht_vat_number'
];

echo "<h2>New Field Check:</h2>";
foreach ($new_fields as $field) {
    $exists = array_key_exists($field, $options);
    echo "<p>$field: " . ($exists ? "✓ EXISTS" : "✗ MISSING") . "</p>";
}

if (!isset($options['enable_pre_contractual_info'])) {
    echo "<h2>Adding missing fields now...</h2>";
    
    $defaults = [
        'enable_pre_contractual_info' => false,
        'widerrufsrecht_company_registration' => '',
        'widerrufsrecht_vat_number' => '',
        'widerrufsrecht_payment_terms' => 'Zahlung vor Lieferung',
        'widerrufsrecht_payment_due' => 'Sofort bei Bestellung',
        'widerrufsrecht_complaints_email' => '',
        'widerrufsrecht_complaints_phone' => '',
        'widerrufsrecht_response_time' => '48 Stunden',
        'widerrufsrecht_warranty_period' => '2 Jahre gesetzliche Gewährleistung',
        'widerrufsrecht_support_email' => '',
        'widerrufsrecht_support_hours' => 'Mo-Fr 9-17 Uhr',
    ];
    
    $updated_options = array_merge($options, $defaults);
    $result = update_option('widerrufsrecht_button_options', $updated_options);
    
    echo "<p>Update result: " . ($result ? "SUCCESS" : "FAILED") . "</p>";
    echo "<p>New count: " . count($updated_options) . "</p>";
} else {
    echo "<p>✓ All fields already exist</p>";
}
?>

<p><a href="<?php echo admin_url('admin.php?page=widerrufsrecht-button'); ?>">Go to Settings</a></p>