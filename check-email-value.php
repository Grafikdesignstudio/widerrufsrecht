<?php
// Load WordPress
require_once('public/wp-config.php');

$options = get_option('widerrufsrecht_button_options');
echo "Current contact_email value: [" . ($options['contact_email'] ?? 'empty') . "]\n";

// Set it to just @ if needed
if (!empty($options['contact_email']) && $options['contact_email'] !== '@') {
    echo "Changing contact_email from '" . $options['contact_email'] . "' to '@'\n";
    $options['contact_email'] = '@';
    update_option('widerrufsrecht_button_options', $options);
    echo "Updated successfully!\n";
    
    // Verify
    $updated = get_option('widerrufsrecht_button_options');
    echo "New value: [" . ($updated['contact_email'] ?? 'empty') . "]\n";
} elseif ($options['contact_email'] === '@') {
    echo "Already set to '@'\n";
} else {
    echo "Setting contact_email to '@'\n";
    $options['contact_email'] = '@';
    update_option('widerrufsrecht_button_options', $options);
    echo "Set successfully!\n";
}
?>