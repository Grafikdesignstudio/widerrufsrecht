<?php
/**
 * Update plugin settings to include new pre-contractual information fields
 * 
 * This file should be loaded once to add the new settings fields to the database.
 * Access via: /wp-content/plugins/widerrufsrecht-button/update-settings.php
 */

// Security check
if (!defined('ABSPATH')) {
    // Load WordPress if not already loaded
    $wp_config_path = dirname(dirname(dirname(dirname(__FILE__)))) . '/wp-config.php';
    if (file_exists($wp_config_path)) {
        require_once $wp_config_path;
    } else {
        die('WordPress not found');
    }
}

// Only allow admin access
if (!current_user_can('manage_options')) {
    wp_die('Insufficient permissions');
}

echo '<h1>Widerrufsrecht Button Settings Update</h1>';

// Get current options
$current_options = get_option('widerrufsrecht_button_options', []);
echo '<p>Current options count: ' . count($current_options) . '</p>';

// Define new default options for pre-contractual information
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

// Check which fields are missing
$missing_fields = [];
foreach ($new_defaults as $key => $default_value) {
    if (!array_key_exists($key, $current_options)) {
        $missing_fields[] = $key;
    }
}

if (empty($missing_fields)) {
    echo '<div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 12px; border-radius: 4px; margin: 20px 0;">
            ✓ All pre-contractual information fields are already present in the database.
          </div>';
} else {
    echo '<div style="background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 12px; border-radius: 4px; margin: 20px 0;">
            Missing fields detected: ' . implode(', ', $missing_fields) . '
          </div>';
    
    // Merge with existing options (don't overwrite existing values)
    $updated_options = array_merge($new_defaults, $current_options);
    
    // Update the options
    $result = update_option('widerrufsrecht_button_options', $updated_options);
    
    if ($result) {
        echo '<div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 12px; border-radius: 4px; margin: 20px 0;">
                ✓ Settings successfully updated! New options count: ' . count($updated_options) . '
              </div>';
    } else {
        echo '<div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 12px; border-radius: 4px; margin: 20px 0;">
                ✗ Failed to update settings. The values might already be the same.
              </div>';
    }
}

// Verify the new fields exist
echo '<h2>Field Verification</h2>';
$verification_options = get_option('widerrufsrecht_button_options', []);
echo '<ul>';
foreach ($new_defaults as $key => $default_value) {
    $exists = array_key_exists($key, $verification_options);
    $status = $exists ? '✓' : '✗';
    $color = $exists ? 'green' : 'red';
    echo '<li style="color: ' . $color . ';">' . $status . ' ' . $key . '</li>';
}
echo '</ul>';

// Clear any caches
if (function_exists('wp_cache_flush')) {
    wp_cache_flush();
    echo '<p><em>Cache cleared.</em></p>';
}

echo '<hr>';
echo '<p><strong>Next steps:</strong></p>';
echo '<ol>';
echo '<li>Go to WooCommerce → Widerrufsrecht Button settings</li>';
echo '<li>Look for the new "Vor-Vertrags-Informationen (Art. 6 EU-VRRL)" section</li>';
echo '<li>If it\'s not visible, try deactivating and reactivating the plugin</li>';
echo '</ol>';

echo '<p><a href="' . admin_url('admin.php?page=widerrufsrecht-button') . '">→ Go to Plugin Settings</a></p>';
?>