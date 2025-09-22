<?php
/**
 * Modal Withdrawal Form
 * Widerrufsformular als Modal/Overlay-Dialog
 * Kann durch Button-Klick aktiviert werden
 */

// WordPress laden
require_once __DIR__ . '/../../../wp-load.php';

// AJAX-Handler für Formular-Verarbeitung
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_withdrawal'])) {
    // JSON-Antwort für AJAX
    header('Content-Type: application/json');
    
    // Nonce-Verifizierung
    if (!wp_verify_nonce($_POST['withdrawal_nonce'], 'modal_withdrawal_action')) {
        echo json_encode(['success' => false, 'message' => 'Sicherheitsfehler']);
        exit;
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
        'timestamp' => current_time('mysql')
    );
    
    // Log speichern
    $logs = get_option('modal_withdrawal_logs', array());
    $logs[] = $data;
    update_option('modal_withdrawal_logs', $logs);
    
    // Bestätigungs-E-Mail senden
    $subject = 'Widerruf eingereicht - Bestätigung';
    $message = "Hallo {$data['customer_name']},\n\n";
    $message .= "Ihr Widerruf wurde erfolgreich eingereicht.\n\n";
    $message .= "Bestellnummer: {$data['order_id']}\n";
    $message .= "Grund: {$data['withdrawal_reason']}\n\n";
    $message .= "Mit freundlichen Grüßen\nIhr Team";
    
    wp_mail($data['customer_email'], $subject, $message);
    
    echo json_encode(['success' => true, 'message' => 'Widerruf erfolgreich eingereicht!']);
    exit;
}

// AJAX-Handler für Bestelldaten laden
if (isset($_GET['action']) && $_GET['action'] === 'get_order_data') {
    header('Content-Type: application/json');
    
    $order_id = absint($_GET['order_id'] ?? 0);
    $order_data = array();
    
    if ($order_id && class_exists('WooCommerce')) {
        $order = wc_get_order($order_id);
        if ($order) {
            // Adresse aufteilen
            $address_1 = $order->get_billing_address_1();
            $street = '';
            $house_number = '';
            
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
    
    echo json_encode($order_data);
    exit;
}

?><!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modal Widerrufsformular - Demo</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            margin: 40px auto; 
            padding: 20px; 
            line-height: 1.6;
            background: #f5f5f5;
        }

        /* Demo-Container */
        .demo-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        /* Trigger-Button */
        .withdrawal-trigger-btn {
            background: #e74c3c;
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            margin: 10px;
            transition: all 0.3s ease;
        }

        .withdrawal-trigger-btn:hover {
            background: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.3);
        }

        /* Modal-Overlay */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            z-index: 1000;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .modal-overlay.active {
            display: flex;
            justify-content: center;
            align-items: center;
            opacity: 1;
        }

        /* Modal-Container */
        .modal-container {
            background: white;
            border-radius: 12px;
            max-width: 700px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            transform: scale(0.7);
            transition: transform 0.3s ease;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        .modal-overlay.active .modal-container {
            transform: scale(1);
        }

        /* Modal-Header */
        .modal-header {
            padding: 25px;
            border-bottom: 2px solid #e5e5e5;
            background: #f8f9fa;
            border-radius: 12px 12px 0 0;
            position: relative;
        }

        .modal-title {
            margin: 0;
            color: #333;
            font-size: 24px;
            font-weight: 600;
        }

        .modal-close {
            position: absolute;
            top: 20px;
            right: 25px;
            background: none;
            border: none;
            font-size: 28px;
            cursor: pointer;
            color: #999;
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-close:hover {
            color: #e74c3c;
        }

        /* Modal-Body */
        .modal-body {
            padding: 30px;
        }

        /* Form-Styling */
        .form-group { 
            margin-bottom: 20px; 
        }

        .form-row {
            display: flex;
            gap: 15px;
        }

        .form-row .form-group {
            flex: 1;
        }

        label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: 600;
            color: #333;
        }

        input, textarea, select { 
            width: 100%; 
            padding: 12px; 
            border: 1px solid #ddd; 
            border-radius: 6px; 
            box-sizing: border-box;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: #e74c3c;
            box-shadow: 0 0 0 3px rgba(231, 76, 60, 0.1);
        }

        textarea { 
            height: 80px;
            resize: vertical; 
        }

        .required { 
            color: #e74c3c; 
            font-weight: bold;
        }

        .prefilled {
            background: #f8f9fa;
            border-color: #28a745;
        }

        /* Signature Canvas */
        .signature-container {
            border: 2px dashed #ddd;
            border-radius: 6px;
            padding: 15px;
            text-align: center;
        }

        #signature-canvas {
            border: 1px solid #ddd;
            border-radius: 4px;
            cursor: crosshair;
            display: block;
            margin: 0 auto;
        }

        .signature-buttons {
            margin-top: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .clear-signature-btn {
            background: #dc3545;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }

        .clear-signature-btn:hover {
            background: #c82333;
        }

        /* Upload-Bereich */
        .upload-area {
            border: 2px dashed #ddd;
            border-radius: 8px;
            padding: 25px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #fafafa;
            margin-bottom: 15px;
        }
        
        .upload-area:hover,
        .upload-area.dragover {
            border-color: #e74c3c;
            background: #fff5f5;
        }
        
        .upload-text strong {
            color: #333;
            font-size: 14px;
        }
        
        .upload-text small {
            color: #666;
            font-size: 12px;
        }
        
        .file-preview {
            max-height: 200px;
            overflow-y: auto;
        }
        
        .file-item {
            display: flex;
            align-items: center;
            padding: 8px;
            background: #f8f9fa;
            border: 1px solid #ddd;
            border-radius: 6px;
            margin-bottom: 6px;
            font-size: 12px;
        }
        
        .file-info {
            flex: 1;
            margin-left: 8px;
        }
        
        .file-name {
            font-weight: 600;
            color: #333;
        }
        
        .file-size {
            font-size: 11px;
            color: #666;
        }
        
        .file-remove {
            background: #dc3545;
            color: white;
            border: none;
            padding: 4px 8px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 10px;
        }
        
        .file-remove:hover {
            background: #c82333;
        }
        
        .file-icon {
            width: 20px;
            height: 20px;
            background: #28a745;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            font-size: 10px;
        }

        /* Submit Button */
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
            transition: all 0.3s ease;
        }

        .submit-btn:hover { 
            background: #218838;
            transform: translateY(-1px);
        }

        .submit-btn:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
        }

        /* Loading Spinner */
        .loading {
            display: none;
            margin: 20px auto;
            text-align: center;
        }

        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #e74c3c;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            animation: spin 1s linear infinite;
            margin: 0 auto 10px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Success/Error Messages */
        .alert {
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
            display: none;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .modal-container {
                width: 95%;
                margin: 20px;
            }
            
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            #signature-canvas {
                width: 100%;
                max-width: 350px;
            }
        }
    </style>
</head>
<body>

<div class="demo-container">
    <h1>🎯 Modal Widerrufsformular Demo</h1>
    
    <p>Klicken Sie auf einen der Buttons, um das Widerrufsformular in einer Platzierungsbox zu öffnen:</p>
    
    <h3>📋 Test-Szenarien:</h3>
    
    <button class="withdrawal-trigger-btn" data-order-id="">
        🔧 Leeres Formular (Gast-Kunde)
    </button>
    
    <button class="withdrawal-trigger-btn" data-order-id="256">
        👤 Bestellung #256 (Torben Kania)
    </button>
    
    <button class="withdrawal-trigger-btn" data-order-id="263">
        👤 Bestellung #263 (Max Mustermann)
    </button>
    
    <div style="margin-top: 30px; padding: 20px; background: #e9ecef; border-radius: 6px;">
        <h4>💡 Features:</h4>
        <ul>
            <li>✅ Automatische Datenvorausfüllung aus WooCommerce-Bestellungen</li>
            <li>✅ Canvas-Signatur mit Maus- und Touch-Unterstützung</li>
            <li>✅ AJAX-Formularübermittlung (kein Seitenneuaufbau)</li>
            <li>✅ Responsive Modal-Design</li>
            <li>✅ Vollständige Validierung und Fehlerbehandlung</li>
        </ul>
    </div>
</div>

<!-- Modal-Overlay -->
<div id="withdrawalModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h2 class="modal-title">Widerruf einreichen</h2>
            <button class="modal-close" id="closeModal">&times;</button>
        </div>
        <div class="modal-body">
            <div id="loadingIndicator" class="loading">
                <div class="spinner"></div>
                <p>Bestelldaten werden geladen...</p>
            </div>

            <div id="alertContainer"></div>

            <form id="withdrawalForm" style="display: none;">
                <?php wp_nonce_field('modal_withdrawal_action', 'withdrawal_nonce'); ?>
                <input type="hidden" name="ajax_withdrawal" value="1">
                <input type="hidden" id="modal_order_id" name="order_id" value="">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="modal_customer_name">Vollständiger Name <span class="required">*</span></label>
                        <input type="text" id="modal_customer_name" name="customer_name" required>
                    </div>
                    <div class="form-group">
                        <label for="modal_customer_email">E-Mail-Adresse <span class="required">*</span></label>
                        <input type="email" id="modal_customer_email" name="customer_email" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="modal_street">Straße <span class="required">*</span></label>
                        <input type="text" id="modal_street" name="street" required>
                    </div>
                    <div class="form-group">
                        <label for="modal_house_number">Hausnummer <span class="required">*</span></label>
                        <input type="text" id="modal_house_number" name="house_number" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="modal_postal_code">Postleitzahl <span class="required">*</span></label>
                        <input type="text" id="modal_postal_code" name="postal_code" required>
                    </div>
                    <div class="form-group">
                        <label for="modal_city">Stadt <span class="required">*</span></label>
                        <input type="text" id="modal_city" name="city" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="modal_country">Land <span class="required">*</span></label>
                    <select id="modal_country" name="country" required>
                        <option value="">Bitte wählen</option>
                        <option value="AT">Österreich</option>
                        <option value="BE">Belgien</option>
                        <option value="DE">Deutschland</option>
                        <option value="CH">Schweiz</option>
                        <option value="FR">Frankreich</option>
                        <option value="IT">Italien</option>
                        <option value="NL">Niederlande</option>
                        <option value="ES">Spanien</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="modal_withdrawal_reason">Grund für den Widerruf (optional)</label>
                    <textarea id="modal_withdrawal_reason" name="withdrawal_reason" 
                              placeholder="Bitte teilen Sie uns mit, warum Sie widerrufen möchten..."></textarea>
                </div>

                <div class="form-group">
                    <label>Belege hochladen (optional)</label>
                    <div class="upload-area" id="modalUploadArea">
                        <div class="upload-text">
                            <strong>📎 Dateien hier hinziehen oder klicken zum Auswählen</strong><br>
                            <small>Erlaubt: JPG, PNG, GIF, PDF (max. 5MB pro Datei, max. 5 Dateien)</small>
                        </div>
                        <input type="file" id="modal_withdrawal_images" name="withdrawal_images[]" 
                               accept=".jpg,.jpeg,.png,.gif,.pdf" multiple style="display: none;">
                    </div>
                    <div id="modalFilePreview" class="file-preview"></div>
                </div>

                <div class="form-group">
                    <label>Digitale Unterschrift <span class="required">*</span></label>
                    <div class="signature-container">
                        <canvas id="modal-signature-canvas" width="400" height="120"></canvas>
                        <div class="signature-buttons">
                            <button type="button" id="clearModalSignature" class="clear-signature-btn">Löschen</button>
                            <small style="color: #666;">Zeichnen Sie Ihre Unterschrift mit der Maus oder dem Finger</small>
                        </div>
                        <input type="hidden" id="modal_signature" name="signature" required>
                    </div>
                </div>

                <div class="form-group">
                    <label style="display: flex; align-items: center; cursor: pointer;">
                        <input type="checkbox" id="modal_confirmation" required style="margin-right: 10px; width: auto;"> 
                        Ich bestätige hiermit den Widerruf des Vertrags <span class="required">*</span>
                    </label>
                </div>

                <button type="submit" class="submit-btn" id="submitModalForm">
                    Widerruf einreichen
                </button>
            </form>
        </div>
    </div>
</div>

<script>
// Modal-System
class WithdrawalModal {
    constructor() {
        this.modal = document.getElementById('withdrawalModal');
        this.form = document.getElementById('withdrawalForm');
        this.loading = document.getElementById('loadingIndicator');
        this.alertContainer = document.getElementById('alertContainer');
        
        this.canvas = null;
        this.ctx = null;
        this.isDrawing = false;
        this.hasSignature = false;
        
        this.init();
    }
    
    init() {
        // Trigger-Buttons
        document.querySelectorAll('.withdrawal-trigger-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const orderId = e.target.getAttribute('data-order-id');
                this.openModal(orderId);
            });
        });
        
        // Modal schließen
        document.getElementById('closeModal').addEventListener('click', () => {
            this.closeModal();
        });
        
        // Overlay-Klick zum Schließen
        this.modal.addEventListener('click', (e) => {
            if (e.target === this.modal) {
                this.closeModal();
            }
        });
        
        // ESC-Taste zum Schließen
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.modal.classList.contains('active')) {
                this.closeModal();
            }
        });
        
        // Formular-Submit
        this.form.addEventListener('submit', (e) => {
            e.preventDefault();
            this.submitForm();
        });
    }
    
    async openModal(orderId = '') {
        this.modal.classList.add('active');
        document.body.style.overflow = 'hidden';
        
        // Formular zurücksetzen
        this.form.reset();
        this.form.style.display = 'none';
        this.loading.style.display = 'block';
        this.alertContainer.innerHTML = '';
        
        // Bestelldaten laden (falls vorhanden)
        if (orderId) {
            await this.loadOrderData(orderId);
        } else {
            this.loading.style.display = 'none';
            this.form.style.display = 'block';
        }
        
        // Canvas initialisieren
        setTimeout(() => {
            this.initCanvas();
            this.initFileUpload();
        }, 100);
    }
    
    closeModal() {
        this.modal.classList.remove('active');
        document.body.style.overflow = '';
        
        // Canvas aufräumen
        if (this.canvas) {
            this.clearSignature();
        }
    }
    
    async loadOrderData(orderId) {
        try {
            const response = await fetch(`?action=get_order_data&order_id=${orderId}`);
            const data = await response.json();
            
            if (Object.keys(data).length > 0) {
                // Felder mit Daten füllen
                document.getElementById('modal_order_id').value = orderId;
                document.getElementById('modal_customer_name').value = data.customer_name || '';
                document.getElementById('modal_customer_email').value = data.customer_email || '';
                document.getElementById('modal_street').value = data.street || '';
                document.getElementById('modal_house_number').value = data.house_number || '';
                document.getElementById('modal_postal_code').value = data.postal_code || '';
                document.getElementById('modal_city').value = data.city || '';
                document.getElementById('modal_country').value = data.country || '';
                
                // Vorausgefüllte Felder markieren
                this.markPrefilledFields();
                
                this.showAlert('Bestelldaten wurden automatisch geladen!', 'success');
            } else {
                this.showAlert('Bestellung nicht gefunden. Bitte füllen Sie die Felder manuell aus.', 'error');
            }
        } catch (error) {
            console.error('Fehler beim Laden der Bestelldaten:', error);
            this.showAlert('Fehler beim Laden der Bestelldaten.', 'error');
        }
        
        this.loading.style.display = 'none';
        this.form.style.display = 'block';
    }
    
    markPrefilledFields() {
        const fields = ['modal_customer_name', 'modal_customer_email', 'modal_street', 'modal_house_number', 'modal_postal_code', 'modal_city', 'modal_country'];
        
        fields.forEach(fieldId => {
            const field = document.getElementById(fieldId);
            if (field && field.value) {
                field.classList.add('prefilled');
            }
        });
    }
    
    initCanvas() {
        this.canvas = document.getElementById('modal-signature-canvas');
        if (!this.canvas) return;
        
        this.ctx = this.canvas.getContext('2d');
        this.ctx.strokeStyle = '#000';
        this.ctx.lineWidth = 2;
        this.ctx.lineCap = 'round';
        this.ctx.lineJoin = 'round';
        
        // Event Listeners
        this.canvas.addEventListener('mousedown', (e) => this.startDrawing(e));
        this.canvas.addEventListener('mousemove', (e) => this.draw(e));
        this.canvas.addEventListener('mouseup', () => this.stopDrawing());
        this.canvas.addEventListener('mouseout', () => this.stopDrawing());
        
        // Touch-Events
        this.canvas.addEventListener('touchstart', (e) => this.handleTouch(e));
        this.canvas.addEventListener('touchmove', (e) => this.handleTouch(e));
        this.canvas.addEventListener('touchend', () => this.stopDrawing());
        
        // Clear-Button
        document.getElementById('clearModalSignature').addEventListener('click', () => {
            this.clearSignature();
        });
    }
    
    startDrawing(e) {
        this.isDrawing = true;
        const rect = this.canvas.getBoundingClientRect();
        this.ctx.beginPath();
        this.ctx.moveTo(e.clientX - rect.left, e.clientY - rect.top);
    }
    
    draw(e) {
        if (!this.isDrawing) return;
        
        const rect = this.canvas.getBoundingClientRect();
        this.ctx.lineTo(e.clientX - rect.left, e.clientY - rect.top);
        this.ctx.stroke();
        
        this.hasSignature = true;
        this.updateSignatureData();
    }
    
    stopDrawing() {
        this.isDrawing = false;
        this.ctx.beginPath();
    }
    
    handleTouch(e) {
        e.preventDefault();
        const touch = e.touches[0];
        const mouseEvent = new MouseEvent(e.type === 'touchstart' ? 'mousedown' : 'mousemove', {
            clientX: touch.clientX,
            clientY: touch.clientY
        });
        this.canvas.dispatchEvent(mouseEvent);
    }
    
    clearSignature() {
        if (this.ctx && this.canvas) {
            this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
            document.getElementById('modal_signature').value = '';
            this.hasSignature = false;
        }
    }
    
    updateSignatureData() {
        if (this.hasSignature && this.canvas) {
            document.getElementById('modal_signature').value = this.canvas.toDataURL();
        }
    }
    
    async submitForm() {
        if (!this.hasSignature) {
            this.showAlert('Bitte zeichnen Sie Ihre Unterschrift.', 'error');
            return;
        }
        
        this.updateSignatureData();
        
        const submitBtn = document.getElementById('submitModalForm');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Wird gesendet...';
        
        try {
            const formData = new FormData(this.form);
            const response = await fetch('', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showAlert(result.message, 'success');
                this.form.reset();
                this.clearSignature();
                
                // Modal nach 3 Sekunden schließen
                setTimeout(() => {
                    this.closeModal();
                }, 3000);
            } else {
                this.showAlert(result.message || 'Es ist ein Fehler aufgetreten.', 'error');
            }
        } catch (error) {
            console.error('Formular-Fehler:', error);
            this.showAlert('Es ist ein Fehler aufgetreten. Bitte versuchen Sie es erneut.', 'error');
        }
        
        submitBtn.disabled = false;
        submitBtn.textContent = 'Widerruf einreichen';
    }
    
    showAlert(message, type) {
        const alertClass = type === 'success' ? 'alert-success' : 'alert-error';
        this.alertContainer.innerHTML = `<div class="alert ${alertClass}" style="display: block;">${message}</div>`;
        
        // Alert nach 5 Sekunden ausblenden
        setTimeout(() => {
            const alert = this.alertContainer.querySelector('.alert');
            if (alert) {
                alert.style.display = 'none';
            }
        }, 5000);
    }
    
    initFileUpload() {
        const uploadArea = document.getElementById('modalUploadArea');
        const fileInput = document.getElementById('modal_withdrawal_images');
        const filePreview = document.getElementById('modalFilePreview');
        
        if (!uploadArea || !fileInput || !filePreview) return;
        
        this.selectedFiles = [];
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
            this.handleFiles(e.dataTransfer.files);
        });
        
        // File Input Change
        fileInput.addEventListener('change', (e) => {
            this.handleFiles(e.target.files);
        });
    }
    
    handleFiles(files) {
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'application/pdf'];
        const maxFiles = 5;
        const maxSize = 5 * 1024 * 1024;
        
        for (let file of files) {
            // Anzahl prüfen
            if (this.selectedFiles.length >= maxFiles) {
                this.showAlert(`Maximal ${maxFiles} Dateien erlaubt.`, 'error');
                break;
            }
            
            // Dateityp prüfen
            if (!allowedTypes.includes(file.type)) {
                this.showAlert(`Dateityp nicht erlaubt: ${file.name}`, 'error');
                continue;
            }
            
            // Dateigröße prüfen
            if (file.size > maxSize) {
                this.showAlert(`Datei zu groß: ${file.name}. Maximal 5MB erlaubt.`, 'error');
                continue;
            }
            
            // Duplikate vermeiden
            if (this.selectedFiles.find(f => f.name === file.name && f.size === file.size)) {
                continue;
            }
            
            this.selectedFiles.push(file);
        }
        
        this.updateFilePreview();
        this.updateFileInput();
    }
    
    removeFile(index) {
        this.selectedFiles.splice(index, 1);
        this.updateFilePreview();
        this.updateFileInput();
    }
    
    updateFilePreview() {
        const filePreview = document.getElementById('modalFilePreview');
        filePreview.innerHTML = '';
        
        this.selectedFiles.forEach((file, index) => {
            const fileItem = document.createElement('div');
            fileItem.className = 'file-item';
            
            const fileIcon = document.createElement('div');
            fileIcon.className = 'file-icon';
            fileIcon.textContent = this.getFileIcon(file.type);
            
            const fileInfo = document.createElement('div');
            fileInfo.className = 'file-info';
            fileInfo.innerHTML = `
                <div class="file-name">${file.name}</div>
                <div class="file-size">${this.formatFileSize(file.size)}</div>
            `;
            
            const removeBtn = document.createElement('button');
            removeBtn.className = 'file-remove';
            removeBtn.textContent = 'X';
            removeBtn.type = 'button';
            removeBtn.onclick = () => this.removeFile(index);
            
            fileItem.appendChild(fileIcon);
            fileItem.appendChild(fileInfo);
            fileItem.appendChild(removeBtn);
            filePreview.appendChild(fileItem);
        });
    }
    
    updateFileInput() {
        const fileInput = document.getElementById('modal_withdrawal_images');
        const dt = new DataTransfer();
        this.selectedFiles.forEach(file => dt.items.add(file));
        fileInput.files = dt.files;
    }
    
    getFileIcon(fileType) {
        if (fileType.startsWith('image/')) return '🖼️';
        if (fileType === 'application/pdf') return '📄';
        return '📎';
    }
    
    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
    }
}

// Modal initialisieren
document.addEventListener('DOMContentLoaded', function() {
    new WithdrawalModal();
});
</script>

</body>
</html>