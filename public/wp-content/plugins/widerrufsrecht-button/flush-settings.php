<?php
/**
 * Flush settings and force WordPress to reload the plugin settings
 * 
 * Visit this file directly in your browser: /wp-content/plugins/widerrufsrecht-button/flush-settings.php
 * Then go back to the admin settings page.
 */

// Load WordPress
$wp_config_path = dirname(dirname(dirname(dirname(__FILE__)))) . '/wp-config.php';
if (file_exists($wp_config_path)) {
    require_once $wp_config_path;
} else {
    die('WordPress not found');
}

// Check if user is admin
if (!is_user_logged_in() || !current_user_can('manage_options')) {
    wp_die('You need to be logged in as an administrator to access this page.');
}

echo '<html><head><title>Flush Widerrufsrecht Settings</title></head><body>';
echo '<h1>Flushing Widerrufsrecht Button Settings</h1>';

// Clear WordPress caches
wp_cache_flush();
if (function_exists('w3tc_flush_all')) {
    w3tc_flush_all();
    echo '<p>✓ W3 Total Cache cleared</p>';
}

if (function_exists('wp_cache_clear_cache')) {
    wp_cache_clear_cache();
    echo '<p>✓ WP Super Cache cleared</p>';
}

// Force reload of plugin
if (function_exists('deactivate_plugins')) {
    $plugin_file = 'widerrufsrecht-button/widerrufsrecht-button.php';
    
    // Get active plugins
    $active_plugins = get_option('active_plugins', []);
    $was_active = in_array($plugin_file, $active_plugins);
    
    if ($was_active) {
        echo '<p>Deactivating plugin...</p>';
        deactivate_plugins($plugin_file);
        
        echo '<p>Reactivating plugin...</p>';
        activate_plugin($plugin_file);
        
        echo '<p>✓ Plugin reactivated</p>';
    } else {
        echo '<p>Plugin was not active</p>';
    }
}

// Update settings with new defaults
$current_options = get_option('widerrufsrecht_button_options', []);
$new_fields = [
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

// Add missing fields
$updated = false;
foreach ($new_fields as $key => $default_value) {
    if (!isset($current_options[$key])) {
        $current_options[$key] = $default_value;
        $updated = true;
    }
}

if ($updated) {
    update_option('widerrufsrecht_button_options', $current_options);
    echo '<p>✓ Settings updated with new fields</p>';
} else {
    echo '<p>→ All fields already exist</p>';
}

echo '<hr>';
echo '<h2>Status Check</h2>';

// Verify fields exist
$options = get_option('widerrufsrecht_button_options', []);
echo '<p>Total options: ' . count($options) . '</p>';

echo '<ul>';
foreach ($new_fields as $key => $default) {
    $exists = array_key_exists($key, $options);
    $color = $exists ? 'green' : 'red';
    $status = $exists ? '✓' : '✗';
    echo "<li style='color: $color;'>$status $key</li>";
}
echo '</ul>';

echo '<hr>';
echo '<h2>Next Steps</h2>';
echo '<ol>';
echo '<li><strong><a href="' . admin_url('admin.php?page=widerrufsrecht-button') . '">Go to Plugin Settings Page</a></strong></li>';
echo '<li>Look for "Vor-Vertrags-Informationen (Art. 6 EU-VRRL)" section</li>';
echo '<li>If still not visible, try clearing browser cache</li>';
echo '</ol>';

echo '</body></html>';
?>