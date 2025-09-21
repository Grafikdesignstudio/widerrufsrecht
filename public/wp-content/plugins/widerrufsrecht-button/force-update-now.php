<?php
/**
 * FORCE UPDATE - Run this once to add the new settings
 * 
 * Just visit this URL in your browser: /wp-content/plugins/widerrufsrecht-button/force-update-now.php
 */

// Load WordPress
$depth = 0;
$config_path = __DIR__;
while ($depth < 5) {
    $wp_config = $config_path . '/wp-config.php';
    if (file_exists($wp_config)) {
        break;
    }
    $config_path = dirname($config_path);
    $depth++;
}

if (file_exists($wp_config)) {
    require_once $wp_config;
} else {
    die("WordPress config not found. Please place this file in the plugin directory.");
}

// Security - only admins
if (!function_exists('current_user_can') || !current_user_can('manage_options')) {
    wp_die('Access denied. Please login as admin first.');
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Force Update Widerrufsrecht Settings</title>
    <style>
        body { font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif; margin: 40px; }
        .success { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 4px; margin: 15px 0; }
        .warning { background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 4px; margin: 15px 0; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 4px; margin: 15px 0; }
        .button { background: #0073aa; color: white; padding: 10px 20px; text-decoration: none; border-radius: 3px; display: inline-block; margin: 10px 5px 10px 0; }
        .button:hover { background: #005a87; color: white; }
        ul { list-style-type: none; padding: 0; }
        li { padding: 5px 0; }
        .check { color: green; }
        .cross { color: red; }
    </style>
</head>
<body>
    <h1>🔧 Widerrufsrecht Button Settings Update</h1>
    
    <?php
    echo '<p><strong>Current Time:</strong> ' . current_time('Y-m-d H:i:s') . '</p>';
    
    // Step 1: Get current options
    $current_options = get_option('widerrufsrecht_button_options', []);
    echo '<div class="warning">Current settings count: ' . count($current_options) . '</div>';
    
    // Step 2: Define what we need to add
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
    
    // Step 3: Check what's missing
    $missing = [];
    foreach ($new_defaults as $key => $default) {
        if (!array_key_exists($key, $current_options)) {
            $missing[] = $key;
            $current_options[$key] = $default; // Add it
        }
    }
    
    if (!empty($missing)) {
        echo '<div class="warning"><strong>Adding missing fields:</strong><br>' . implode('<br>', $missing) . '</div>';
        
        // Step 4: Save the updated options
        $save_result = update_option('widerrufsrecht_button_options', $current_options);
        
        if ($save_result) {
            echo '<div class="success">✅ <strong>SUCCESS!</strong> Settings have been updated.</div>';
        } else {
            echo '<div class="error">❌ Save failed or no changes needed.</div>';
        }
    } else {
        echo '<div class="success">✅ All fields already exist in database.</div>';
    }
    
    // Step 5: Verify everything is there
    echo '<h2>📋 Field Verification</h2>';
    $final_check = get_option('widerrufsrecht_button_options', []);
    
    echo '<ul>';
    foreach ($new_defaults as $key => $default) {
        $exists = array_key_exists($key, $final_check);
        $icon = $exists ? '<span class="check">✓</span>' : '<span class="cross">✗</span>';
        echo "<li>$icon <strong>$key</strong></li>";
    }
    echo '</ul>';
    
    echo '<div class="success">Total fields now: ' . count($final_check) . '</div>';
    
    // Clear caches
    if (function_exists('wp_cache_flush')) {
        wp_cache_flush();
        echo '<div class="success">🗑️ Cache cleared</div>';
    }
    
    ?>
    
    <h2>🎯 Next Steps</h2>
    <ol>
        <li><strong>Go to your WordPress admin</strong></li>
        <li><strong>Navigate to:</strong> WooCommerce → Widerrufsrecht Button</li>
        <li><strong>Scroll down - you should now see:</strong> "Vor-Vertrags-Informationen (Art. 6 EU-VRRL)"</li>
        <li><strong>If still not visible:</strong> Try refreshing the page or clearing browser cache</li>
    </ol>
    
    <p>
        <a href="<?php echo admin_url('admin.php?page=widerrufsrecht-button'); ?>" class="button">📝 Go to Plugin Settings</a>
        <a href="<?php echo admin_url(); ?>" class="button">🏠 WordPress Dashboard</a>
    </p>
    
    <hr>
    <p><em>This script can be safely run multiple times. It only adds missing fields.</em></p>
    
</body>
</html>