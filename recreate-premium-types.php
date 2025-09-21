<?php
/**
 * Debug Script: Recreate Premium Product Types
 * Run this if the premium product types don't appear after reactivation
 */

// Load WordPress
require_once('public/wp-config.php');

// Get the premium product types instance
$plugin = \DKT\Widerrufsrecht\Plugin::get_instance();
$premium_types = new \DKT\Widerrufsrecht\Legal\PremiumProductTypes();

// Force recreation of premium product types
echo "Creating premium product types...\n";
$premium_types->create_premium_product_types();

// Check what was created
$created_types = get_option('widerrufsrecht_created_premium_types', array());
echo "Created types: " . implode(', ', $created_types) . "\n";

echo "Premium product types recreated successfully!\n";
echo "Please check WooCommerce > Products > Add Product > Product Data > Product Type dropdown\n";
?>