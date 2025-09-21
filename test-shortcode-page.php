<?php
// Load WordPress
require_once('public/wp-config.php');

echo "=== Testing Shortcode on Page ===\n";

// Get the page by slug or URL
$page = get_page_by_path('rrr');
if (!$page) {
    // Try by title
    $pages = get_posts(array(
        'post_type' => 'page',
        'title' => 'rrr',
        'post_status' => 'publish',
        'posts_per_page' => 1
    ));
    if (!empty($pages)) {
        $page = $pages[0];
    }
}

if ($page) {
    echo "Found page: " . $page->post_title . " (ID: " . $page->ID . ")\n";
    echo "Page content:\n";
    echo "---\n";
    echo $page->post_content;
    echo "\n---\n";
    
    // Process shortcodes in the content
    echo "\nProcessed content with shortcodes:\n";
    echo "---\n";
    $processed_content = do_shortcode($page->post_content);
    echo $processed_content;
    echo "\n---\n";
    
    // Check if shortcodes are present in content
    if (strpos($page->post_content, '[pre_contractual_info') !== false) {
        echo "✓ pre_contractual_info shortcode found in page content\n";
    } else {
        echo "✗ pre_contractual_info shortcode NOT found in page content\n";
    }
    
} else {
    echo "Page 'rrr' not found\n";
    
    // List all pages to see what's available
    echo "\nAvailable pages:\n";
    $pages = get_posts(array('post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1));
    foreach ($pages as $page) {
        echo "- " . $page->post_title . " (slug: " . $page->post_name . ")\n";
    }
}

echo "\n=== End Test ===\n";
?>