<?php
/**
 * Force update plugin settings to include new fields
 */

// Load WordPress
require_once 'public/wp-config.php';

echo "Forcing settings update for Widerrufsrecht Button...\n\n";

// Get current options
$current_options = get_option('widerrufsrecht_button_options', []);
echo "Current options count: " . count($current_options) . "\n";

// Define new default options
$new_defaults = [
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

// Merge with existing options (don't overwrite existing values)
$updated_options = array_merge($new_defaults, $current_options);

// Update the options
$result = update_option('widerrufsrecht_button_options', $updated_options);

echo "Options update result: " . ($result ? "SUCCESS" : "FAILED") . "\n";
echo "New options count: " . count($updated_options) . "\n";

// Verify the new fields exist
echo "\nVerifying new fields:\n";
$verification_options = get_option('widerrufsrecht_button_options', []);
foreach ($new_defaults as $key => $default_value) {
    $exists = array_key_exists($key, $verification_options);
    echo "- {$key}: " . ($exists ? "✓ EXISTS" : "✗ MISSING") . "\n";
}

echo "\nForce refresh completed. Please check the admin settings page.\n";