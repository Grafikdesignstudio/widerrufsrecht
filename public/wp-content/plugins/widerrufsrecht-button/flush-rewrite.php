<?php
/**
 * Temporary script to flush rewrite rules for new withdrawal endpoint
 * Run this once after plugin updates to register new endpoints
 */

// Load WordPress
require_once '../../../wp-load.php';

// Check if user is admin
if ( ! current_user_can( 'manage_options' ) ) {
	die( 'Access denied' );
}

echo "Flushing rewrite rules...\n";

// Flush rewrite rules
flush_rewrite_rules();

echo "✅ Rewrite rules flushed successfully!\n";
echo "The /my-account/withdrawal/ endpoint should now work.\n";

// Clean up - delete this file after use
unlink( __FILE__ );
echo "🗑️ Temporary script deleted.\n";
