<?php
/**
 * Extract all HTML template content from SettingsPage.php
 * and create complete TemplateStrings class with all templates
 */

$settings_file = '/var/www/html/public/wp-content/plugins/widerrufsrecht-button/src/Admin/SettingsPage.php';
$templates_file = '/var/www/html/public/wp-content/plugins/widerrufsrecht-button/src/Admin/TemplateStrings.php';

echo "🔄 HTML Template Extraction Script\n";
echo "===================================\n\n";

if (!file_exists($settings_file)) {
    die("❌ SettingsPage.php not found!\n");
}

$content = file_get_contents($settings_file);

// Extract template methods and their content
$template_methods = [];

// Pattern to match private function template methods
preg_match_all('/private function (get_default_[^(]+)\(\): string \{[\s]*return ([\'"])(.*?)\2;[\s]*\}/s', $content, $matches, PREG_SET_ORDER);

foreach ($matches as $match) {
    $method_name = $match[1];
    $quote_char = $match[2];
    $template_content = $match[3];
    
    // Skip methods already converted to TemplateStrings calls
    if (strpos($template_content, 'TemplateStrings::') !== false) {
        continue;
    }
    
    $template_methods[$method_name] = [
        'content' => $template_content,
        'quote_char' => $quote_char
    ];
}

echo "📋 Found " . count($template_methods) . " template methods to extract:\n";
foreach (array_keys($template_methods) as $method) {
    echo "   - $method\n";
}
echo "\n";

// Generate complete TemplateStrings class content
$template_class_content = '<?php
/**
 * Template strings for email templates and default texts
 * Extracted from SettingsPage to reduce file size
 *
 * @package DKT\Widerrufsrecht\Admin
 */

declare(strict_types=1);

namespace DKT\Widerrufsrecht\Admin;

class TemplateStrings {
';

foreach ($template_methods as $method_name => $method_data) {
    $content = $method_data['content'];
    $quote_char = $method_data['quote_char'];
    
    // Escape quotes properly for the new file
    if ($quote_char === "'") {
        $content = str_replace("'", "\\'", $content);
        $content = str_replace("\\'", "'", $content); // Fix double escaping
        $content = addslashes($content);
    } else {
        $content = str_replace('"', '\\"', $content);
    }
    
    $template_class_content .= "\n\tpublic static function $method_name(): string {\n";
    $template_class_content .= "\t\treturn '$content';\n";
    $template_class_content .= "\t}\n";
}

$template_class_content .= '}';

// Write the complete TemplateStrings class
echo "💾 Writing complete TemplateStrings.php...\n";
file_put_contents($templates_file, $template_class_content);

// Create backup of original SettingsPage
$backup_file = $settings_file . '.backup.' . date('Y-m-d-H-i-s');
copy($settings_file, $backup_file);
echo "💾 Backup created: " . basename($backup_file) . "\n\n";

// Replace template methods in SettingsPage
$updated_content = $content;
$replacements = 0;

foreach ($template_methods as $method_name => $method_data) {
    $quote_char = $method_data['quote_char'];
    
    // Create pattern to match the entire method
    $pattern = '/private function ' . preg_quote($method_name) . '\(\): string \{[\s]*return ' . preg_quote($quote_char) . '.*?' . preg_quote($quote_char) . ';[\s]*\}/s';
    
    $replacement = "private function $method_name(): string {\n\t\treturn TemplateStrings::$method_name();\n\t}";
    
    $count = 0;
    $updated_content = preg_replace($pattern, $replacement, $updated_content, 1, $count);
    
    if ($count > 0) {
        $replacements++;
        echo "✅ Replaced: $method_name\n";
    } else {
        echo "⚠️  Not found: $method_name\n";
    }
}

// Calculate size reduction
$original_lines = substr_count($content, "\n");
$new_lines = substr_count($updated_content, "\n");
$lines_saved = $original_lines - $new_lines;

echo "\n📊 Results:\n";
echo "   - Methods replaced: $replacements\n";
echo "   - Original lines: " . number_format($original_lines) . "\n";
echo "   - New lines: " . number_format($new_lines) . "\n";
echo "   - Lines saved: " . number_format($lines_saved) . " (" . round(($lines_saved / $original_lines) * 100, 1) . "%)\n\n";

// Write updated SettingsPage
file_put_contents($settings_file, $updated_content);

// Syntax check both files
echo "🔍 Syntax checks:\n";

$syntax_check_settings = shell_exec('php -l ' . escapeshellarg($settings_file) . ' 2>&1');
$syntax_check_templates = shell_exec('php -l ' . escapeshellarg($templates_file) . ' 2>&1');

if (strpos($syntax_check_settings, 'No syntax errors') !== false) {
    echo "✅ SettingsPage.php: PASSED\n";
} else {
    echo "❌ SettingsPage.php: FAILED\n$syntax_check_settings\n";
}

if (strpos($syntax_check_templates, 'No syntax errors') !== false) {
    echo "✅ TemplateStrings.php: PASSED\n";
} else {
    echo "❌ TemplateStrings.php: FAILED\n$syntax_check_templates\n";
}

if (strpos($syntax_check_settings, 'No syntax errors') !== false && 
    strpos($syntax_check_templates, 'No syntax errors') !== false) {
    echo "\n🎉 HTML Template extraction completed successfully!\n";
    echo "   SettingsPage.php: Reduced by " . number_format($lines_saved) . " lines\n";
    echo "   TemplateStrings.php: Complete template library created\n";
} else {
    echo "\n❌ Syntax errors detected. Restoring backup...\n";
    copy($backup_file, $settings_file);
    echo "   Backup restored.\n";
}
?>