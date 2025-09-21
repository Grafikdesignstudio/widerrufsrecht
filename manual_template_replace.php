<?php
/**
 * Manual template method replacement with precise patterns
 */

$file_path = '/var/www/html/public/wp-content/plugins/widerrufsrecht-button/src/Admin/SettingsPage.php';

if (!file_exists($file_path)) {
    die("File not found: $file_path\n");
}

$content = file_get_contents($file_path);
$original_lines = substr_count($content, "\n");

echo "🔄 Manual Template Method Replacement\n";
echo "====================================\n\n";
echo "Original file: " . number_format($original_lines) . " lines\n\n";

// Create backup
$backup_path = $file_path . '.backup.' . date('Y-m-d-H-i-s');
copy($file_path, $backup_path);
echo "💾 Backup created: " . basename($backup_path) . "\n\n";

$replacements_made = 0;

// Method 1: get_default_license_email_template_german
if (preg_match('/private function get_default_license_email_template_german\(\): string \{.*?^	\}/ms', $content)) {
    $pattern = '/private function get_default_license_email_template_german\(\): string \{.*?^	\}/ms';
    $replacement = 'private function get_default_license_email_template_german(): string {
		return TemplateStrings::get_default_license_email_template_german();
	}';
    $content = preg_replace($pattern, $replacement, $content, 1);
    echo "✅ Replaced: get_default_license_email_template_german\n";
    $replacements_made++;
}

// Method 2: get_default_license_email_template_english  
if (preg_match('/private function get_default_license_email_template_english\(\): string \{.*?^	\}/ms', $content)) {
    $pattern = '/private function get_default_license_email_template_english\(\): string \{.*?^	\}/ms';
    $replacement = 'private function get_default_license_email_template_english(): string {
		return TemplateStrings::get_default_license_email_template_english();
	}';
    $content = preg_replace($pattern, $replacement, $content, 1);
    echo "✅ Replaced: get_default_license_email_template_english\n";
    $replacements_made++;
}

// Method 3: get_default_html_template_german
if (preg_match('/private function get_default_html_template_german\(\): string \{.*?^	\}/ms', $content)) {
    $pattern = '/private function get_default_html_template_german\(\): string \{.*?^	\}/ms';
    $replacement = 'private function get_default_html_template_german(): string {
		return TemplateStrings::get_default_html_template_german();
	}';
    $content = preg_replace($pattern, $replacement, $content, 1);
    echo "✅ Replaced: get_default_html_template_german\n";
    $replacements_made++;
}

// Method 4: get_default_html_template_english
if (preg_match('/private function get_default_html_template_english\(\): string \{.*?^	\}/ms', $content)) {
    $pattern = '/private function get_default_html_template_english\(\): string \{.*?^	\}/ms';
    $replacement = 'private function get_default_html_template_english(): string {
		return TemplateStrings::get_default_html_template_english();
	}';
    $content = preg_replace($pattern, $replacement, $content, 1);
    echo "✅ Replaced: get_default_html_template_english\n";
    $replacements_made++;
}

// Method 5: get_default_auto_withdrawal_html_template_german
if (preg_match('/private function get_default_auto_withdrawal_html_template_german\(\): string \{.*?^	\}/ms', $content)) {
    $pattern = '/private function get_default_auto_withdrawal_html_template_german\(\): string \{.*?^	\}/ms';
    $replacement = 'private function get_default_auto_withdrawal_html_template_german(): string {
		return TemplateStrings::get_default_auto_withdrawal_html_template_german();
	}';
    $content = preg_replace($pattern, $replacement, $content, 1);
    echo "✅ Replaced: get_default_auto_withdrawal_html_template_german\n";
    $replacements_made++;
}

// Method 6: get_default_auto_withdrawal_text_template_german
if (preg_match('/private function get_default_auto_withdrawal_text_template_german\(\): string \{.*?^	\}/ms', $content)) {
    $pattern = '/private function get_default_auto_withdrawal_text_template_german\(\): string \{.*?^	\}/ms';
    $replacement = 'private function get_default_auto_withdrawal_text_template_german(): string {
		return TemplateStrings::get_default_auto_withdrawal_text_template_german();
	}';
    $content = preg_replace($pattern, $replacement, $content, 1);
    echo "✅ Replaced: get_default_auto_withdrawal_text_template_german\n";
    $replacements_made++;
}

// Method 7: get_default_auto_withdrawal_html_template_english
if (preg_match('/private function get_default_auto_withdrawal_html_template_english\(\): string \{.*?^	\}/ms', $content)) {
    $pattern = '/private function get_default_auto_withdrawal_html_template_english\(\): string \{.*?^	\}/ms';
    $replacement = 'private function get_default_auto_withdrawal_html_template_english(): string {
		return TemplateStrings::get_default_auto_withdrawal_html_template_english();
	}';
    $content = preg_replace($pattern, $replacement, $content, 1);
    echo "✅ Replaced: get_default_auto_withdrawal_html_template_english\n";
    $replacements_made++;
}

// Method 8: get_default_auto_withdrawal_text_template_english  
if (preg_match('/private function get_default_auto_withdrawal_text_template_english\(\): string \{.*?^	\}/ms', $content)) {
    $pattern = '/private function get_default_auto_withdrawal_text_template_english\(\): string \{.*?^	\}/ms';
    $replacement = 'private function get_default_auto_withdrawal_text_template_english(): string {
		return TemplateStrings::get_default_auto_withdrawal_text_template_english();
	}';
    $content = preg_replace($pattern, $replacement, $content, 1);
    echo "✅ Replaced: get_default_auto_withdrawal_text_template_english\n";
    $replacements_made++;
}

$new_lines = substr_count($content, "\n");
$lines_saved = $original_lines - $new_lines;

echo "\n📊 Results:\n";
echo "   - Methods replaced: $replacements_made\n";
echo "   - Original lines: " . number_format($original_lines) . "\n";
echo "   - New lines: " . number_format($new_lines) . "\n";
echo "   - Lines saved: " . number_format($lines_saved) . " (" . round(($lines_saved / $original_lines) * 100, 1) . "%)\n\n";

// Write updated content
file_put_contents($file_path, $content);

// Syntax check
$syntax_check = shell_exec('php -l ' . escapeshellarg($file_path) . ' 2>&1');

if (strpos($syntax_check, 'No syntax errors') !== false) {
    echo "✅ PHP syntax check: PASSED\n\n";
    echo "🎉 Manual template replacement completed successfully!\n";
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