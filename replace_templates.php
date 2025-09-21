<?php
/**
 * Safe template replacement script
 * Replaces template method bodies with calls to TemplateStrings class
 */

$file_path = '/var/www/html/public/wp-content/plugins/widerrufsrecht-button/src/Admin/SettingsPage.php';

if (!file_exists($file_path)) {
    die("File not found: $file_path\n");
}

$content = file_get_contents($file_path);

// Template method replacements - only the method bodies, keeping signatures intact
$replacements = [
    // Find template methods and replace their bodies
    '/private function get_default_license_email_template_german\(\): string \{[\s\S]*?return \'[\s\S]*?\';[\s]*\}/' => 
        'private function get_default_license_email_template_german(): string {
		return TemplateStrings::get_default_license_email_template_german();
	}',
    
    '/private function get_default_license_email_template_english\(\): string \{[\s\S]*?return \'[\s\S]*?\';[\s]*\}/' => 
        'private function get_default_license_email_template_english(): string {
		return TemplateStrings::get_default_license_email_template_english();
	}',
    
    '/private function get_default_html_template_german\(\): string \{[\s\S]*?return \'[\s\S]*?\';[\s]*\}/' => 
        'private function get_default_html_template_german(): string {
		return TemplateStrings::get_default_html_template_german();
	}',
    
    '/private function get_default_html_template_english\(\): string \{[\s\S]*?return \'[\s\S]*?\';[\s]*\}/' => 
        'private function get_default_html_template_english(): string {
		return TemplateStrings::get_default_html_template_english();
	}',
    
    '/private function get_default_text_template_german\(\): string \{[\s\S]*?return \'[\s\S]*?\';[\s]*\}/' => 
        'private function get_default_text_template_german(): string {
		return TemplateStrings::get_default_text_template_german();
	}',
    
    '/private function get_default_text_template_english\(\): string \{[\s\S]*?return \'[\s\S]*?\';[\s]*\}/' => 
        'private function get_default_text_template_english(): string {
		return TemplateStrings::get_default_text_template_english();
	}',
    
    '/private function get_default_withdrawal_explanation_german\(\): string \{[\s\S]*?return \'[\s\S]*?\';[\s]*\}/' => 
        'private function get_default_withdrawal_explanation_german(): string {
		return TemplateStrings::get_default_withdrawal_explanation_german();
	}',
    
    '/private function get_default_withdrawal_explanation_english\(\): string \{[\s\S]*?return \'[\s\S]*?\';[\s]*\}/' => 
        'private function get_default_withdrawal_explanation_english(): string {
		return TemplateStrings::get_default_withdrawal_explanation_english();
	}',
    
    '/private function get_default_deadline_explanation_german\(\): string \{[\s\S]*?return \'[\s\S]*?\';[\s]*\}/' => 
        'private function get_default_deadline_explanation_german(): string {
		return TemplateStrings::get_default_deadline_explanation_german();
	}',
    
    '/private function get_default_deadline_explanation_english\(\): string \{[\s\S]*?return \'[\s\S]*?\';[\s]*\}/' => 
        'private function get_default_deadline_explanation_english(): string {
		return TemplateStrings::get_default_deadline_explanation_english();
	}',
    
    '/private function get_default_process_explanation_german\(\): string \{[\s\S]*?return \'[\s\S]*?\';[\s]*\}/' => 
        'private function get_default_process_explanation_german(): string {
		return TemplateStrings::get_default_process_explanation_german();
	}',
    
    '/private function get_default_process_explanation_english\(\): string \{[\s\S]*?return \'[\s\S]*?\';[\s]*\}/' => 
        'private function get_default_process_explanation_english(): string {
		return TemplateStrings::get_default_process_explanation_english();
	}',
];

echo "Starting template replacement...\n";
$original_size = strlen($content);

foreach ($replacements as $pattern => $replacement) {
    $matches = preg_match_all($pattern, $content);
    if ($matches > 0) {
        $content = preg_replace($pattern, $replacement, $content);
        echo "Replaced $matches instances of template method\n";
    }
}

$new_size = strlen($content);
$size_reduction = $original_size - $new_size;

echo "Original size: " . number_format($original_size) . " bytes\n";
echo "New size: " . number_format($new_size) . " bytes\n";
echo "Size reduction: " . number_format($size_reduction) . " bytes (" . round(($size_reduction / $original_size) * 100, 2) . "%)\n";

// Create backup
$backup_path = $file_path . '.backup.' . date('Y-m-d-H-i-s');
copy($file_path, $backup_path);
echo "Created backup at: $backup_path\n";

// Write updated content
file_put_contents($file_path, $content);
echo "Updated SettingsPage.php successfully!\n";
?>