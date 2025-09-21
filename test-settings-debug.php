<?php
/**
 * Debug script to test if new settings are loaded
 */

// Load WordPress
require_once 'public/wp-config.php';

echo "Testing Widerrufsrecht Button Settings...\n\n";

// Check if plugin is active
if (!function_exists('get_plugins')) {
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

$active_plugins = get_option('active_plugins');
$plugin_active = false;
foreach ($active_plugins as $plugin) {
    if (strpos($plugin, 'widerrufsrecht-button') !== false) {
        $plugin_active = true;
        break;
    }
}

echo "Plugin active: " . ($plugin_active ? "YES" : "NO") . "\n";

// Get current options
$options = get_option('widerrufsrecht_button_options', []);
echo "Options found: " . count($options) . " items\n";

// Check for new pre-contractual fields
$new_fields = [
    'enable_pre_contractual_info',
    'widerrufsrecht_company_registration',
    'widerrufsrecht_vat_number',
    'widerrufsrecht_payment_terms'
];

echo "\nChecking for new pre-contractual fields:\n";
foreach ($new_fields as $field) {
    $exists = array_key_exists($field, $options);
    $value = $exists ? $options[$field] : 'NOT FOUND';
    echo "- {$field}: " . ($exists ? "EXISTS" : "MISSING") . " (value: " . var_export($value, true) . ")\n";
}

// Check if classes exist
echo "\nChecking classes:\n";
echo "- PreContractualInformation: " . (class_exists('DKT\\Widerrufsrecht\\Legal\\PreContractualInformation') ? "EXISTS" : "MISSING") . "\n";
echo "- LegalIntegration: " . (class_exists('DKT\\Widerrufsrecht\\Legal\\LegalIntegration') ? "EXISTS" : "MISSING") . "\n";

// Test if methods are callable
if (class_exists('DKT\\Widerrufsrecht\\Admin\\SettingsPage')) {
    $settings = new DKT\Widerrufsrecht\Admin\SettingsPage();
    echo "- SettingsPage class: EXISTS\n";
    echo "- render_precontractual_description method: " . (method_exists($settings, 'render_precontractual_description') ? "EXISTS" : "MISSING") . "\n";
    echo "- render_text_field method: " . (method_exists($settings, 'render_text_field') ? "EXISTS" : "MISSING") . "\n";
} else {
    echo "- SettingsPage class: MISSING\n";
}

echo "\nDone.\n";