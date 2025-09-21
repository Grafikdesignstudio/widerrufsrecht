<?php
// Load WordPress
require_once('public/wp-config.php');

$options = get_option('widerrufsrecht_button_options');
echo "Current email_from_address value: [" . ($options['email_from_address'] ?? 'empty') . "]\n";

// Clear it
if (!empty($options['email_from_address'])) {
    echo "Clearing email_from_address from '" . $options['email_from_address'] . "' to empty\n";
    $options['email_from_address'] = '';
    update_option('widerrufsrecht_button_options', $options);
    echo "Cleared successfully!\n";
    
    // Verify
    $updated = get_option('widerrufsrecht_button_options');
    echo "New value: [" . ($updated['email_from_address'] ?? 'empty') . "]\n";
} else {
    echo "Already empty\n";
}
?>