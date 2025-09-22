<?php
/**
 * Simple Withdrawal Form
 * Einfaches Widerrufsformular ohne komplexes JavaScript
 * Automatische Übernahme der Bestelldaten
 */

// WordPress laden
require_once __DIR__ . '/../../../wp-load.php';

// Formular-Verarbeitung
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_withdrawal'])) {
    
    // Nonce-Verifizierung
    if (!wp_verify_nonce($_POST['withdrawal_nonce'], 'simple_withdrawal_action')) {
        wp_die('Sicherheitsfehler');
    }
    
    // Bildupload verarbeiten
    $uploaded_files = array();
    if (!empty($_FILES['withdrawal_images']['name'][0])) {
        $upload_dir = wp_upload_dir();
        $withdrawal_dir = $upload_dir['basedir'] . '/withdrawal-attachments/';
        
        if (!file_exists($withdrawal_dir)) {
            wp_mkdir_p($withdrawal_dir);
        }
        
        for ($i = 0; $i < count($_FILES['withdrawal_images']['name']); $i++) {
            if ($_FILES['withdrawal_images']['error'][$i] === UPLOAD_ERR_OK) {
                $file_name = sanitize_file_name($_FILES['withdrawal_images']['name'][$i]);
                $file_tmp = $_FILES['withdrawal_images']['tmp_name'][$i];
                $file_size = $_FILES['withdrawal_images']['size'][$i];
                
                // Dateigröße prüfen (max 5MB)
                if ($file_size > 5 * 1024 * 1024) {
                    continue;
                }
                
                // Dateityp prüfen
                $allowed_types = array('jpg', 'jpeg', 'png', 'gif', 'pdf');
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                if (!in_array($file_ext, $allowed_types)) {
                    continue;
                }
                
                // Eindeutigen Dateinamen generieren
                $unique_name = time() . '_' . uniqid() . '_' . $file_name;
                $file_path = $withdrawal_dir . $unique_name;
                
                if (move_uploaded_file($file_tmp, $file_path)) {
                    $uploaded_files[] = array(
                        'original_name' => $file_name,
                        'file_path' => $file_path,
                        'file_url' => $upload_dir['baseurl'] . '/withdrawal-attachments/' . $unique_name,
                        'file_size' => $file_size
                    );
                }
            }
        }
    }
    
    // Daten sanitizen
    $data = array(
        'customer_name' => sanitize_text_field($_POST['customer_name']),
        'customer_email' => sanitize_email($_POST['customer_email']),
        'street' => sanitize_text_field($_POST['street'] ?? ''),
        'house_number' => sanitize_text_field($_POST['house_number'] ?? ''),
        'postal_code' => sanitize_text_field($_POST['postal_code'] ?? ''),
        'city' => sanitize_text_field($_POST['city'] ?? ''),
        'country' => sanitize_text_field($_POST['country'] ?? ''),
        'order_id' => absint($_POST['order_id']),
        'withdrawal_reason' => sanitize_textarea_field($_POST['withdrawal_reason']),
        'signature' => sanitize_text_field($_POST['signature']),
        'uploaded_files' => $uploaded_files,
        'timestamp' => current_time('mysql')
    );
    
    // Log speichern (vereinfacht)
    $logs = get_option('simple_withdrawal_logs', array());
    $logs[] = $data;
    update_option('simple_withdrawal_logs', $logs);
    
    // Bestätigungs-E-Mail senden
    $subject = 'Widerruf eingereicht - Bestätigung';
    $message = "Hallo {$data['customer_name']},\n\n";
    $message .= "Ihr Widerruf wurde erfolgreich eingereicht.\n\n";
    $message .= "Bestellnummer: {$data['order_id']}\n";
    $message .= "Grund: {$data['withdrawal_reason']}\n\n";
    $message .= "Mit freundlichen Grüßen\nIhr Team";
    
    wp_mail($data['customer_email'], $subject, $message);
    
    // Erfolg anzeigen
    $success = true;
}

// Order-ID aus URL oder POST
$order_id = isset($_GET['order_id']) ? absint($_GET['order_id']) : 0;
if (isset($_POST['order_id'])) {
    $order_id = absint($_POST['order_id']);
}

// Bestelldaten laden
$order_data = array(
    'customer_name' => '',
    'customer_email' => '',
    'street' => '',
    'house_number' => '',
    'postal_code' => '',
    'city' => '',
    'country' => '',
    'order_number' => '',
);

if ($order_id && class_exists('WooCommerce')) {
    $order = wc_get_order($order_id);
    if ($order) {
        // Adresse aufteilen (Straße und Hausnummer)
        $address_1 = $order->get_billing_address_1();
        $street = '';
        $house_number = '';
        
        // Versuche Hausnummer am Ende zu extrahieren
        if (preg_match('/^(.+?)\s+(\d+.*)$/', $address_1, $matches)) {
            $street = trim($matches[1]);
            $house_number = trim($matches[2]);
        } else {
            $street = $address_1;
        }
        
        $order_data = array(
            'customer_name' => trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()),
            'customer_email' => $order->get_billing_email(),
            'street' => $street,
            'house_number' => $house_number,
            'postal_code' => $order->get_billing_postcode(),
            'city' => $order->get_billing_city(),
            'country' => $order->get_billing_country(),
            'order_number' => $order->get_order_number(),
        );
    }
}

?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Einfaches Widerrufsformular</title>
    <style>
        body { 
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            max-width: 1200px; 
            margin: 40px auto; 
            padding: 20px; 
            line-height: 1.6;
            background: #f5f5f5;
        }

        /* Hauptcontainer */
        .withdrawal-form {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 0;
            margin: 20px 0;
        }

        .withdrawal-form h1 {
            background: #f8f9fa;
            margin: 0;
            padding: 25px;
            border-bottom: 1px solid #e5e5e5;
            border-radius: 8px 8px 0 0;
            font-size: 24px;
            font-weight: 600;
            color: #333;
        }

        /* Fieldsets */
        .form-section {
            background: #f8f9fa;
            border: 1px solid #e5e5e5;
            border-radius: 6px;
            margin: 20px 25px;
            padding: 20px;
        }

        .form-section legend {
            background: #333;
            color: white;
            padding: 8px 15px;
            font-weight: 600;
            font-size: 14px;
            border-radius: 4px;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Form rows */
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-row .form-group {
            flex: 1;
        }

        .form-group { 
            margin-bottom: 20px; 
        }

        label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: 600;
            font-size: 12px;
            color: #333;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        input, textarea, select { 
            width: 100%; 
            padding: 12px 16px; 
            border: 1px solid #ddd; 
            border-radius: 6px; 
            box-sizing: border-box;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: #007cba;
            box-shadow: 0 0 0 2px rgba(0, 124, 186, 0.1);
        }

        textarea { 
            height: 120px; 
            resize: vertical;
        }

        .required { 
            color: #d63384; 
            font-weight: bold;
        }

        .prefilled {
            background: #e8f5e8;
            border-color: #28a745;
        }

        /* Upload area */
        .upload-area {
            background: white;
            border: 2px dashed #ccc;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }

        .upload-area:hover,
        .upload-area.dragover {
            border-color: #007cba;
            background: #f0f8ff;
        }

        .upload-text strong {
            display: block;
            font-size: 14px;
            color: #333;
            margin-bottom: 5px;
        }

        .upload-text small {
            color: #666;
            font-size: 12px;
        }

        /* Buttons */
        .submit-btn { 
            background: #28a745;
            color: white; 
            padding: 15px 30px; 
            border: none; 
            border-radius: 6px; 
            cursor: pointer; 
            font-size: 16px;
            font-weight: 600;
            width: 100%;
            margin-top: 20px;
            transition: background-color 0.3s ease;
        }

        .submit-btn:hover { 
            background: #218838; 
        }

        /* Success message */
        .success { 
            background: #d1ecf1; 
            color: #0c5460; 
            padding: 20px; 
            border-radius: 6px; 
            margin-bottom: 20px;
            border: 1px solid #bee5eb;
        }

        /* Checkbox styling */
        input[type="checkbox"] {
            width: auto;
            margin-right: 10px;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            cursor: pointer;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .form-section {
                margin: 15px;
                padding: 15px;
            }
            
            .withdrawal-form h1 {
                padding: 20px 15px;
                font-size: 20px;
            }
        }
        
        /* Upload-Bereich */
        .upload-area {
            border: 2px dashed #ddd;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #fafafa;
        }
        
        .upload-area:hover,
        .upload-area.dragover {
            border-color: #e74c3c;
            background: #fff5f5;
        }
        
        .upload-text strong {
            color: #333;
            font-size: 16px;
        }
        
        .upload-text small {
            color: #666;
            font-size: 13px;
        }
        
        .file-preview {
            margin-top: 15px;
        }
        
        .file-item {
            display: flex;
            align-items: center;
            padding: 10px;
            background: #f8f9fa;
            border: 1px solid #ddd;
            border-radius: 6px;
            margin-bottom: 8px;
        }
        
        .file-info {
            flex: 1;
            margin-left: 10px;
        }
        
        .file-name {
            font-weight: 600;
            color: #333;
        }
        
        .file-size {
            font-size: 12px;
            color: #666;
        }
        
        .file-remove {
            background: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .file-remove:hover {
            background: #c82333;
        }
        
        .file-icon {
            width: 24px;
            height: 24px;
            background: #28a745;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
    </style>
</head>
<body>

<?php if (isset($success)): ?>
    <div class="success">
        <h2>✅ Widerruf erfolgreich eingereicht!</h2>
        <p>Vielen Dank! Ihr Widerruf wurde eingereicht und Sie erhalten eine Bestätigungs-E-Mail.</p>
        <p><a href="<?php echo home_url(); ?>">Zurück zur Startseite</a></p>
    </div>
<?php else: ?>

    <div class="withdrawal-form">
        <h1>Widerruf einreichen</h1>
        
        <?php if ($order_id && !empty($order_data['customer_name'])): ?>
            <div class="success" style="margin: 25px;">
                <strong>Tipp:</strong> Sie können das Widerrufsformular auch direkt über Ihre <strong>Bestellungen</strong> aufrufen.<br>
                Dort werden Ihre Bestelldaten automatisch ausgefüllt.
            </div>
        <?php endif; ?>

        <form method="post" action="" enctype="multipart/form-data">
            <?php wp_nonce_field('simple_withdrawal_action', 'withdrawal_nonce'); ?>
            
            <!-- Persönliche Daten -->
            <fieldset class="form-section">
                <legend>Persönliche Daten</legend>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="customer_name">Vollständiger Name <span class="required">*</span></label>
                        <input type="text" id="customer_name" name="customer_name" 
                               value="<?php echo esc_attr($order_data['customer_name']); ?>" 
                               class="<?php echo !empty($order_data['customer_name']) ? 'prefilled' : ''; ?>"
                               placeholder="Max Mustermann" required>
                    </div>

                    <div class="form-group">
                        <label for="customer_email">E-Mail-Adresse <span class="required">*</span></label>
                        <input type="email" id="customer_email" name="customer_email" 
                               value="<?php echo esc_attr($order_data['customer_email']); ?>"
                               class="<?php echo !empty($order_data['customer_email']) ? 'prefilled' : ''; ?>"
                               placeholder="max@example.com" required>
                    </div>
                </div>
            </fieldset>

            <!-- Adresse -->
            <fieldset class="form-section">
                <legend>Adresse</legend>
                
                <div class="form-row">
                    <div class="form-group" style="flex: 3;">
                        <label for="street">Straße <span class="required">*</span></label>
                        <input type="text" id="street" name="street" 
                               value="<?php echo esc_attr($order_data['street']); ?>"
                               class="<?php echo !empty($order_data['street']) ? 'prefilled' : ''; ?>"
                               placeholder="Musterstraße" required>
                    </div>

                    <div class="form-group" style="flex: 1;">
                        <label for="house_number">Hausnummer <span class="required">*</span></label>
                        <input type="text" id="house_number" name="house_number" 
                               value="<?php echo esc_attr($order_data['house_number']); ?>"
                               class="<?php echo !empty($order_data['house_number']) ? 'prefilled' : ''; ?>"
                               placeholder="123" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group" style="flex: 1;">
                        <label for="postal_code">PLZ <span class="required">*</span></label>
                        <input type="text" id="postal_code" name="postal_code" 
                               value="<?php echo esc_attr($order_data['postal_code']); ?>"
                               class="<?php echo !empty($order_data['postal_code']) ? 'prefilled' : ''; ?>"
                               placeholder="12345" required>
                    </div>

                    <div class="form-group" style="flex: 2;">
                        <label for="city">Stadt <span class="required">*</span></label>
                        <input type="text" id="city" name="city" 
                               value="<?php echo esc_attr($order_data['city']); ?>"
                               class="<?php echo !empty($order_data['city']) ? 'prefilled' : ''; ?>"
                               placeholder="Musterstadt" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="country">Land <span class="required">*</span></label>
                    <select id="country" name="country" required>
                        <option value="">Bitte wählen</option>
                        <option value="AT" <?php selected($order_data['country'], 'AT'); ?>>Österreich</option>
                        <option value="BE" <?php selected($order_data['country'], 'BE'); ?>>Belgien</option>
                        <option value="DE" <?php selected($order_data['country'], 'DE'); ?>>Deutschland</option>
                        <option value="CH" <?php selected($order_data['country'], 'CH'); ?>>Schweiz</option>
                        <option value="FR" <?php selected($order_data['country'], 'FR'); ?>>Frankreich</option>
                        <option value="IT" <?php selected($order_data['country'], 'IT'); ?>>Italien</option>
                        <option value="NL" <?php selected($order_data['country'], 'NL'); ?>>Niederlande</option>
                        <option value="ES" <?php selected($order_data['country'], 'ES'); ?>>Spanien</option>
                    </select>
                </div>
            </fieldset>

            <!-- Bestellung -->
            <fieldset class="form-section">
                <legend>Bestellung</legend>
                
                <div class="form-group">
                    <label for="order_id">Bestellnummer</label>
                    <input type="number" id="order_id" name="order_id" 
                           value="<?php echo esc_attr($order_id); ?>"
                           class="<?php echo $order_id ? 'prefilled' : ''; ?>"
                           placeholder="0">
                </div>

                <div class="form-group">
                    <label for="withdrawal_reason">Grund für Widerruf</label>
                    <textarea id="withdrawal_reason" name="withdrawal_reason" 
                              placeholder="Bitte beschreiben Sie kurz den Grund für Ihren Widerruf..."></textarea>
                </div>

                <div class="form-group">
                    <label for="withdrawal_images">Belege hochladen (optional)</label>
                    <div class="upload-area" id="uploadArea">
                        <div class="upload-text">
                            <strong>📎 Dateien hier hinziehen oder klicken zum Auswählen</strong><br>
                            <small>Erlaubt: JPG, PNG, GIF, PDF (max. 5MB pro Datei, max. 5 Dateien)</small>
                        </div>
                        <input type="file" id="withdrawal_images" name="withdrawal_images[]" 
                               accept=".jpg,.jpeg,.png,.gif,.pdf" multiple style="display: none;">
                    </div>
                    <div id="filePreview" class="file-preview"></div>
                </div>
            </fieldset>

            <!-- Digitale Unterschrift -->
            <fieldset class="form-section">
                <legend>Digitale Unterschrift</legend>
                
                <div class="form-group">
                    <label for="signature">Unterschrift <span class="required">*</span></label>
                    <div class="signature-container">
                        <canvas id="signature-canvas" width="400" height="120" 
                                style="border: 1px solid #ddd; border-radius: 6px; cursor: crosshair; width: 100%; max-width: 400px;"></canvas>
                        <div class="signature-buttons" style="margin-top: 15px; display: flex; justify-content: space-between; align-items: center;">
                            <button type="button" id="clear-signature" 
                                    style="padding: 8px 16px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px;">
                                Löschen
                            </button>
                            <small style="color: #666; font-size: 11px;">
                                Bitte unterschreiben Sie mit Maus, Touchpad oder Finger
                            </small>
                        </div>
                        <input type="hidden" id="signature" name="signature" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" required> 
                        <span>Hiermit erkläre ich verbindlich den Widerruf vom Kaufvertrag. Mir ist bewusst, dass diese Erklärung unwiderruflich ist. <span class="required">*</span></span>
                    </label>
                </div>

                <button type="submit" name="submit_withdrawal" class="submit-btn">
                    Widerruf verbindlich einreichen
                </button>
            </fieldset>
        </form>
    </div>

<?php endif; ?>

<script>
// Canvas-Signatur-Funktionalität
document.addEventListener('DOMContentLoaded', function() {
    const canvas = document.getElementById('signature-canvas');
    const signatureInput = document.getElementById('signature');
    const clearButton = document.getElementById('clear-signature');
    
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    let isDrawing = false;
    let hasSignature = false;
    
    // Canvas-Stil konfigurieren
    ctx.strokeStyle = '#000';
    ctx.lineWidth = 2;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    
    // Maus-Events
    canvas.addEventListener('mousedown', startDrawing);
    canvas.addEventListener('mousemove', draw);
    canvas.addEventListener('mouseup', stopDrawing);
    canvas.addEventListener('mouseout', stopDrawing);
    
    // Touch-Events für mobile Geräte
    canvas.addEventListener('touchstart', handleTouch);
    canvas.addEventListener('touchmove', handleTouch);
    canvas.addEventListener('touchend', stopDrawing);
    
    function startDrawing(e) {
        isDrawing = true;
        const rect = canvas.getBoundingClientRect();
        ctx.beginPath();
        ctx.moveTo(e.clientX - rect.left, e.clientY - rect.top);
    }
    
    function draw(e) {
        if (!isDrawing) return;
        
        const rect = canvas.getBoundingClientRect();
        ctx.lineTo(e.clientX - rect.left, e.clientY - rect.top);
        ctx.stroke();
        
        hasSignature = true;
        updateSignatureData();
    }
    
    function stopDrawing() {
        isDrawing = false;
        ctx.beginPath();
    }
    
    function handleTouch(e) {
        e.preventDefault();
        const touch = e.touches[0];
        const mouseEvent = new MouseEvent(e.type === 'touchstart' ? 'mousedown' : 
                                         e.type === 'touchmove' ? 'mousemove' : 'mouseup', {
            clientX: touch.clientX,
            clientY: touch.clientY
        });
        canvas.dispatchEvent(mouseEvent);
    }
    
    function updateSignatureData() {
        if (hasSignature) {
            signatureInput.value = canvas.toDataURL();
        }
    }
    
    // Signatur löschen
    clearButton.addEventListener('click', function() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        signatureInput.value = '';
        hasSignature = false;
    });
    
    // Form-Validierung
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        if (!hasSignature) {
            alert('Bitte zeichnen Sie Ihre Unterschrift.');
            e.preventDefault();
            return false;
        }
        updateSignatureData();
    });
    
    // Upload-Funktionalität
    initFileUpload();
});

function initFileUpload() {
    const uploadArea = document.getElementById('uploadArea');
    const fileInput = document.getElementById('withdrawal_images');
    const filePreview = document.getElementById('filePreview');
    let selectedFiles = [];
    const maxFiles = 5;
    const maxSize = 5 * 1024 * 1024; // 5MB
    
    // Click-Handler für Upload-Area
    uploadArea.addEventListener('click', () => {
        fileInput.click();
    });
    
    // Drag & Drop
    uploadArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        uploadArea.classList.add('dragover');
    });
    
    uploadArea.addEventListener('dragleave', () => {
        uploadArea.classList.remove('dragover');
    });
    
    uploadArea.addEventListener('drop', (e) => {
        e.preventDefault();
        uploadArea.classList.remove('dragover');
        handleFiles(e.dataTransfer.files);
    });
    
    // File Input Change
    fileInput.addEventListener('change', (e) => {
        handleFiles(e.target.files);
    });
    
    function handleFiles(files) {
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'application/pdf'];
        
        for (let file of files) {
            // Anzahl prüfen
            if (selectedFiles.length >= maxFiles) {
                alert(`Maximal ${maxFiles} Dateien erlaubt.`);
                break;
            }
            
            // Dateityp prüfen
            if (!allowedTypes.includes(file.type)) {
                alert(`Dateityp nicht erlaubt: ${file.name}`);
                continue;
            }
            
            // Dateigröße prüfen
            if (file.size > maxSize) {
                alert(`Datei zu groß: ${file.name}. Maximal 5MB erlaubt.`);
                continue;
            }
            
            // Duplikate vermeiden
            if (selectedFiles.find(f => f.name === file.name && f.size === file.size)) {
                continue;
            }
            
            selectedFiles.push(file);
        }
        
        updateFilePreview();
        updateFileInput();
    }
    
    function removeFile(index) {
        selectedFiles.splice(index, 1);
        updateFilePreview();
        updateFileInput();
    }
    
    function updateFilePreview() {
        filePreview.innerHTML = '';
        
        selectedFiles.forEach((file, index) => {
            const fileItem = document.createElement('div');
            fileItem.className = 'file-item';
            
            const fileIcon = document.createElement('div');
            fileIcon.className = 'file-icon';
            fileIcon.textContent = getFileIcon(file.type);
            
            const fileInfo = document.createElement('div');
            fileInfo.className = 'file-info';
            fileInfo.innerHTML = `
                <div class="file-name">${file.name}</div>
                <div class="file-size">${formatFileSize(file.size)}</div>
            `;
            
            const removeBtn = document.createElement('button');
            removeBtn.className = 'file-remove';
            removeBtn.textContent = 'Entfernen';
            removeBtn.type = 'button';
            removeBtn.onclick = () => removeFile(index);
            
            fileItem.appendChild(fileIcon);
            fileItem.appendChild(fileInfo);
            fileItem.appendChild(removeBtn);
            filePreview.appendChild(fileItem);
        });
    }
    
    function updateFileInput() {
        // Create new FileList with selected files
        const dt = new DataTransfer();
        selectedFiles.forEach(file => dt.items.add(file));
        fileInput.files = dt.files;
    }
    
    function getFileIcon(fileType) {
        if (fileType.startsWith('image/')) return '🖼️';
        if (fileType === 'application/pdf') return '📄';
        return '📎';
    }
    
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
    }
}
</script>

</body>
</html>