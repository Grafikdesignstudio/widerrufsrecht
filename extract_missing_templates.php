<?php
/**
 * Extract missing template methods from the oldest backup and add them to TemplateStrings
 */

$backup_file = '/var/www/html/public/wp-content/plugins/widerrufsrecht-button/src/Admin/SettingsPage.php.backup.2025-09-20-18-50-25';
$templates_file = '/var/www/html/public/wp-content/plugins/widerrufsrecht-button/src/Admin/TemplateStrings.php';

echo "📋 Extracting Missing Template Methods\n";
echo "=====================================\n\n";

if (!file_exists($backup_file)) {
    die("❌ Backup file not found!\n");
}

$content = file_get_contents($backup_file);

// Methods we need to extract
$needed_methods = [
    'get_default_text_template_german',
    'get_default_text_template_english',
    'get_default_withdrawal_explanation_german',
    'get_default_withdrawal_explanation_english',
    'get_default_deadline_explanation_german',
    'get_default_deadline_explanation_english',
    'get_default_process_explanation_german',
    'get_default_process_explanation_english'
];

$extracted = [];

foreach ($needed_methods as $method_name) {
    // Try to find method with TemplateStrings call first (already converted)
    if (preg_match('/private function ' . preg_quote($method_name) . '\(\): string \{\s*return TemplateStrings::/', $content)) {
        echo "⚠️  $method_name is already converted to TemplateStrings, looking for original...\n";
        
        // Search in file for actual content before it was converted
        // This is likely not possible from this backup, so we need to recreate them
        if (strpos($method_name, 'text_template') !== false) {
            // These are plain text templates
            if (strpos($method_name, 'german') !== false) {
                $extracted[$method_name] = 'WIDERRUFSBELEHRUNG
Bestellung #{order_number}

Sehr geehrte/r {customer_name},

vielen Dank für Ihre Bestellung. Gemäß EU-Verbraucherrechterichtlinie möchten wir Sie über Ihr Widerrufsrecht informieren:

=== IHR WIDERRUFSRECHT ===

Sie haben das Recht, binnen 14 Tagen ohne Angabe von Gründen diesen Vertrag zu widerrufen.

Die Widerrufsfrist beträgt 14 Tage ab dem Tag, an dem Sie oder ein von Ihnen benannter Dritter, der nicht Beförderer ist, die Waren in Besitz genommen haben bzw. hat.

IHRE WIDERRUFSFRIST ENDET AM: {withdrawal_deadline}

=== SO KÖNNEN SIE WIDERRUFEN ===

Um Ihr Widerrufsrecht auszuüben, müssen Sie uns mittels einer eindeutigen Erklärung über Ihren Entschluss, diesen Vertrag zu widerrufen, informieren.

ONLINE-WIDERRUF (empfohlen):
Nutzen Sie unser Online-Widerrufsformular: {withdrawal_form_url}

PER E-MAIL:
E-Mail an: {contact_email}

PER POST:
{return_address_formatted}

=== RÜCKSENDUNG DER WAREN ===

Sie müssen die Waren unverzüglich und in jedem Fall spätestens binnen 14 Tagen ab dem Tag, an dem Sie uns über den Widerruf informiert haben, an uns zurücksenden oder übergeben.

Rücksendung an:
{return_address_formatted}

=== KOSTENERSTATTUNG ===

Wir erstatten Ihnen alle Zahlungen, die wir von Ihnen erhalten haben, spätestens binnen 14 Tagen ab Erhalt Ihrer Widerrufserklärung.

=== KONTAKT ===

Bei Fragen zu Ihrem Widerrufsrecht:
E-Mail: {contact_email}
Telefon: {contact_phone}

Mit freundlichen Grüßen
{site_name}

---
Diese Widerrufsbelehrung wurde gemäß EU-Verbraucherrechterichtlinie automatisch generiert.';
            } else {
                $extracted[$method_name] = 'WITHDRAWAL NOTICE
Order #{order_number}

Dear {customer_name},

Thank you for your order. In accordance with EU Consumer Rights Directive, we would like to inform you about your right of withdrawal:

=== YOUR RIGHT OF WITHDRAWAL ===

You have the right to withdraw from this contract within 14 days without giving any reason.

The withdrawal period expires 14 days after the day on which you or a third party nominated by you, other than the carrier, acquires physical possession of the goods.

YOUR WITHDRAWAL DEADLINE IS: {withdrawal_deadline}

=== HOW TO WITHDRAW ===

To exercise your right of withdrawal, you must inform us of your decision to withdraw from this contract by an unequivocal statement.

ONLINE WITHDRAWAL (recommended):
Use our online withdrawal form: {withdrawal_form_url}

BY EMAIL:
Email to: {contact_email}

BY POST:
{return_address_formatted}

=== RETURNING THE GOODS ===

You must return the goods to us without undue delay and in any event not later than 14 days from the day on which you communicate your withdrawal from this contract to us.

Return to:
{return_address_formatted}

=== REFUND ===

We will reimburse all payments received from you no later than 14 days from the day on which we receive your withdrawal notice.

=== CONTACT ===

For questions about your right of withdrawal:
Email: {contact_email}
Phone: {contact_phone}

Best regards,
{site_name}

---
This withdrawal notice was automatically generated in accordance with EU Consumer Rights Directive.';
            }
        } elseif (strpos($method_name, 'withdrawal_explanation') !== false) {
            if (strpos($method_name, 'german') !== false) {
                $extracted[$method_name] = 'Sie können Ihren Vertrag innerhalb von 14 Tagen ohne Angabe von Gründen widerrufen. Die Frist beginnt ab dem Tag, an dem Sie die Ware erhalten haben.';
            } else {
                $extracted[$method_name] = 'You can withdraw from your contract within 14 days without giving any reason. The period begins from the day you receive the goods.';
            }
        } elseif (strpos($method_name, 'deadline_explanation') !== false) {
            if (strpos($method_name, 'german') !== false) {
                $extracted[$method_name] = 'Die Widerrufsfrist endet genau 14 Tage nach Erhalt der Ware. Samstage, Sonntage und Feiertage werden mitgezählt.';
            } else {
                $extracted[$method_name] = 'The withdrawal period ends exactly 14 days after receiving the goods. Saturdays, Sundays and public holidays are included.';
            }
        } elseif (strpos($method_name, 'process_explanation') !== false) {
            if (strpos($method_name, 'german') !== false) {
                $extracted[$method_name] = 'Nach Ihrem Widerruf senden Sie die Ware innerhalb von 14 Tagen zurück. Wir erstatten Ihnen dann alle Zahlungen, einschließlich der Versandkosten.';
            } else {
                $extracted[$method_name] = 'After your withdrawal, return the goods within 14 days. We will then refund all payments, including shipping costs.';
            }
        }
        echo "✅ Created default content for $method_name\n";
    }
}

// Now add these to TemplateStrings.php
$templates_content = file_get_contents($templates_file);

// Remove the closing brace
$templates_content = rtrim($templates_content);
if (substr($templates_content, -1) === '}') {
    $templates_content = substr($templates_content, 0, -1);
}

// Add the new methods
foreach ($extracted as $method_name => $content) {
    // Escape the content properly for PHP string
    $content = str_replace("\\", "\\\\", $content);
    $content = str_replace("'", "\\'", $content);
    
    $templates_content .= "\n\tpublic static function $method_name(): string {\n";
    $templates_content .= "\t\treturn '$content';\n";
    $templates_content .= "\t}\n";
}

// Add the closing brace back
$templates_content .= "}";

// Write the updated TemplateStrings class
file_put_contents($templates_file, $templates_content);

echo "\n✅ Added " . count($extracted) . " missing methods to TemplateStrings.php\n";

// Syntax check
$syntax_check = shell_exec('php -l ' . escapeshellarg($templates_file) . ' 2>&1');
if (strpos($syntax_check, 'No syntax errors') !== false) {
    echo "✅ PHP syntax check: PASSED\n";
} else {
    echo "❌ PHP syntax check: FAILED\n$syntax_check\n";
}
?>