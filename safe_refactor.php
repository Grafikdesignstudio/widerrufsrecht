<?php
/**
 * Safe template extraction script
 * This replaces ONLY template methods with calls to TemplateStrings class
 */

$settings_file = '/var/www/html/public/wp-content/plugins/widerrufsrecht-button/src/Admin/SettingsPage.php';

echo "Safe Template Refactoring Script\n";
echo "=================================\n\n";

if (!file_exists($settings_file)) {
    die("❌ SettingsPage.php not found!\n");
}

$content = file_get_contents($settings_file);
$original_lines = substr_count($content, "\n");

echo "📄 Original file: " . number_format($original_lines) . " lines\n\n";

// Create backup
$backup_file = $settings_file . '.backup.' . date('Y-m-d-H-i-s');
copy($settings_file, $backup_file);
echo "💾 Backup created: " . basename($backup_file) . "\n\n";

// Safe replacements - only method bodies, keeping method signatures
$replacements = [
    [
        'method' => 'get_default_withdrawal_explanation_german',
        'pattern' => '/(\tprivate function get_default_withdrawal_explanation_german\(\): string \{\s*\n\s*return\s+)\'[^\']*\';(\s*\n\s*\})/s',
        'replacement' => '$1TemplateStrings::get_default_withdrawal_explanation_german();$2'
    ],
    [
        'method' => 'get_default_withdrawal_explanation_english', 
        'pattern' => '/(\tprivate function get_default_withdrawal_explanation_english\(\): string \{\s*\n\s*return\s+)\'[^\']*\';(\s*\n\s*\})/s',
        'replacement' => '$1TemplateStrings::get_default_withdrawal_explanation_english();$2'
    ],
    [
        'method' => 'get_default_deadline_explanation_german',
        'pattern' => '/(\tprivate function get_default_deadline_explanation_german\(\): string \{\s*\n\s*return\s+)\'[^\']*\';(\s*\n\s*\})/s',
        'replacement' => '$1TemplateStrings::get_default_deadline_explanation_german();$2'
    ],
    [
        'method' => 'get_default_deadline_explanation_english',
        'pattern' => '/(\tprivate function get_default_deadline_explanation_english\(\): string \{\s*\n\s*return\s+)\'[^\']*\';(\s*\n\s*\})/s',
        'replacement' => '$1TemplateStrings::get_default_deadline_explanation_english();$2'
    ],
    [
        'method' => 'get_default_process_explanation_german',
        'pattern' => '/(\tprivate function get_default_process_explanation_german\(\): string \{\s*\n\s*return\s+)\'[^\']*\';(\s*\n\s*\})/s',
        'replacement' => '$1TemplateStrings::get_default_process_explanation_german();$2'
    ],
    [
        'method' => 'get_default_process_explanation_english',
        'pattern' => '/(\tprivate function get_default_process_explanation_english\(\): string \{\s*\n\s*return\s+)\'[^\']*\';(\s*\n\s*\})/s',
        'replacement' => '$1TemplateStrings::get_default_process_explanation_english();$2'
    ]
];

$total_replaced = 0;

foreach ($replacements as $replacement) {
    $matches = preg_match($replacement['pattern'], $content);
    if ($matches) {
        $content = preg_replace($replacement['pattern'], $replacement['replacement'], $content);
        echo "✅ Replaced: " . $replacement['method'] . "\n";
        $total_replaced++;
    } else {
        echo "⚠️  Not found: " . $replacement['method'] . "\n";
    }
}

echo "\n📊 Results:\n";
echo "   - Methods replaced: $total_replaced\n";

$new_lines = substr_count($content, "\n");
$lines_saved = $original_lines - $new_lines;

echo "   - Original lines: " . number_format($original_lines) . "\n";
echo "   - New lines: " . number_format($new_lines) . "\n";
echo "   - Lines saved: " . number_format($lines_saved) . " (" . round(($lines_saved / $original_lines) * 100, 1) . "%)\n\n";

// Syntax check
file_put_contents($settings_file, $content);
$syntax_check = shell_exec('php -l ' . escapeshellarg($settings_file) . ' 2>&1');

if (strpos($syntax_check, 'No syntax errors') !== false) {
    echo "✅ PHP syntax check: PASSED\n\n";
    echo "🎉 Refactoring completed successfully!\n";
    echo "   File: src/Admin/SettingsPage.php\n";
    echo "   Size reduction: " . number_format($lines_saved) . " lines\n";
} else {
    echo "❌ PHP syntax check: FAILED\n";
    echo "   Error: $syntax_check\n";
    echo "🔄 Restoring backup...\n";
    copy($backup_file, $settings_file);
    echo "   Backup restored successfully.\n";
}
?>