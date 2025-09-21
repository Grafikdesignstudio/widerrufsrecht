<?php
/**
 * Test the automatic recreation logic
 */

// Load WordPress
require_once('public/wp-config.php');

// Test the automatic recreation
$premium_types = new \DKT\Widerrufsrecht\Legal\PremiumProductTypes();

echo "Before automatic check:\n";
$types_before = get_option('widerrufsrecht_created_premium_types', array());
echo "Existing types: " . (empty($types_before) ? 'none' : implode(', ', $types_before)) . "\n\n";

// Simulate the admin_init check
echo "Running ensure_premium_product_types_exist()...\n";
$premium_types->ensure_premium_product_types_exist();

echo "\nAfter automatic check:\n";
$types_after = get_option('widerrufsrecht_created_premium_types', array());
echo "Existing types: " . (empty($types_after) ? 'none' : implode(', ', $types_after)) . "\n";

echo "\nAutomatic recreation test completed!\n";
?>