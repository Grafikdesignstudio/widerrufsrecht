<?php
/**
 * Replace large HTML template methods with TemplateStrings calls
 */

$file_path = '/var/www/html/public/wp-content/plugins/widerrufsrecht-button/src/Admin/SettingsPage.php';

if (!file_exists($file_path)) {
    die("File not found: $file_path\n");
}

$content = file_get_contents($file_path);
$original_size = strlen($content);
$original_lines = substr_count($content, "\n");

echo "🔄 Replacing large HTML template methods\n";
echo "=======================================\n\n";
echo "Original file: " . number_format($original_lines) . " lines, " . number_format($original_size) . " bytes\n\n";

// Create backup
$backup_path = $file_path . '.backup.' . date('Y-m-d-H-i-s');
copy($file_path, $backup_path);
echo "💾 Backup created: " . basename($backup_path) . "\n\n";

// Methods that need replacement (those not already using TemplateStrings)
$methods_to_replace = [
    'get_default_license_email_template_german',
    'get_default_license_email_template_english', 
    'get_default_html_template_german',
    'get_default_html_template_english',
    'get_default_auto_withdrawal_html_template_german',
    'get_default_auto_withdrawal_text_template_german',
    'get_default_auto_withdrawal_html_template_english',
    'get_default_auto_withdrawal_text_template_english'
];

$replacements_made = 0;

foreach ($methods_to_replace as $method_name) {
    // Pattern to match the entire method with multi-line content
    $pattern = '/(\tprivate function ' . preg_quote($method_name) . '\(\): string \{\s*\n\s*return\s+)\'([^\']*(?:\'\'[^\']*)*)\';(\s*\n\s*\})/s';
    
    $replacement = '$1TemplateStrings::' . $method_name . '();$3';
    
    $count = 0;
    $content = preg_replace($pattern, $replacement, $content, 1, $count);
    
    if ($count > 0) {
        echo "✅ Replaced: $method_name\n";
        $replacements_made++;
    } else {
        // Try alternative pattern for methods with complex quote escaping
        $pattern_alt = '/(\tprivate function ' . preg_quote($method_name) . '\(\): string \{\s*\n)[\s\S]*?(\n\s*\})/';
        $replacement_alt = '$1\t\treturn TemplateStrings::' . $method_name . '();$2';
        
        $content = preg_replace($pattern_alt, $replacement_alt, $content, 1, $count);
        
        if ($count > 0) {
            echo "✅ Replaced (alternative): $method_name\n";
            $replacements_made++;
        } else {
            echo "⚠️  Not found: $method_name\n";
        }
    }
}

$new_size = strlen($content);
$new_lines = substr_count($content, "\n");
$size_reduction = $original_size - $new_size;
$lines_saved = $original_lines - $new_lines;

echo "\n📊 Results:\n";
echo "   - Methods replaced: $replacements_made\n";
echo "   - Original lines: " . number_format($original_lines) . "\n";
echo "   - New lines: " . number_format($new_lines) . "\n";
echo "   - Lines saved: " . number_format($lines_saved) . " (" . round(($lines_saved / $original_lines) * 100, 1) . "%)\n";
echo "   - Size reduction: " . number_format($size_reduction) . " bytes\n\n";

// Write updated content
file_put_contents($file_path, $content);

// Syntax check
$syntax_check = shell_exec('php -l ' . escapeshellarg($file_path) . ' 2>&1');

if (strpos($syntax_check, 'No syntax errors') !== false) {
    echo "✅ PHP syntax check: PASSED\n\n";
    echo "🎉 Template replacement completed successfully!\n";
    echo "   File: src/Admin/SettingsPage.php\n";
    echo "   Reduced by: " . number_format($lines_saved) . " lines\n";
} else {
    echo "❌ PHP syntax check: FAILED\n";
    echo "   Error: $syntax_check\n";
    echo "🔄 Restoring backup...\n";
    copy($backup_path, $file_path);
    echo "   Backup restored successfully.\n";
}
?>