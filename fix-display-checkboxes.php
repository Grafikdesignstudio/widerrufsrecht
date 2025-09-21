<?php
/**
 * Fix display checkboxes for existing premium products
 */

require_once 'public/wp-load.php';

echo "Fixing display checkboxes for premium products...\n";

// Get all products
$args = array(
    'post_type' => 'product',
    'posts_per_page' => -1,
    'post_status' => 'any',
);

$products = get_posts( $args );

$premium_types = [
    'widerruf_massanfertigungen',
    'widerruf_verderbliche_waren',
    'widerruf_hygieneartikel',
    'widerruf_versiegelte_medien',
    'widerruf_digitale_inhalte',
    'widerruf_dienstleistungen',
    'widerruf_presseprodukte',
    'widerruf_termingebunden',
    'widerruf_untrennbar_vermischt',
    'widerruf_versteigerungen',
    'widerruf_notdienste',
];

$fixed = 0;

foreach ( $products as $product ) {
    $product_type = get_post_meta( $product->ID, '_product_type', true );
    
    // Check if it's a premium product type
    if ( in_array( $product_type, $premium_types ) ) {
        echo "Product {$product->ID} ({$product->post_title}) - Type: {$product_type}\n";
        
        // Check current display settings
        $show_on_product = get_post_meta( $product->ID, '_withdrawal_show_on_product', true );
        $show_on_checkout = get_post_meta( $product->ID, '_withdrawal_show_on_checkout', true );
        
        echo "  Current: product={$show_on_product}, checkout={$show_on_checkout}\n";
        
        // Set to 'yes' if not set or set to 'no' (ensure defaults are enabled)
        if ( $show_on_product === '' || $show_on_product === 'no' ) {
            update_post_meta( $product->ID, '_withdrawal_show_on_product', 'yes' );
            echo "  Fixed: Set product display to 'yes'\n";
            $fixed++;
        }
        
        if ( $show_on_checkout === '' || $show_on_checkout === 'no' ) {
            update_post_meta( $product->ID, '_withdrawal_show_on_checkout', 'yes' );
            echo "  Fixed: Set checkout display to 'yes'\n";
            $fixed++;
        }
        
        // Ensure withdrawal exclusion is set
        update_post_meta( $product->ID, '_withdrawal_excluded', 'yes' );
    }
}

echo "\nFixed {$fixed} display settings.\n";
echo "Total products checked: " . count( $products ) . "\n";