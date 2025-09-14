/**
 * Enhanced Form Validation für Widerrufsformular
 * Robuste Validierung mit Fehlerbehandlung und Accessibility
 * 
 * @package DKT\Widerrufsrecht\Assets
 */

(function($) {
    'use strict';
    
    // Namespace für Plugin-Funktionen
    window.WiderrufsrechtForm = window.WiderrufsrechtForm || {};
    
    // Konfiguration
    const config = {
        selectors: {
            form: '.widerrufsrecht-form, .withdrawal-form',
            submitButton: '.withdrawal-submit-btn, .submit-button',
            legalCheckboxes: '.legal-checkbox',
            requiredFields: 'input[required], textarea[required], select[required]',
            emailFields: 'input[type="email"]',
            fileInputs: 'input[type="file"]'
        },
        classes: {
            error: 'validation-error',
            errorMessage: 'error-message',
            success: 'validation-success'
        },
        messages: {
            required: 'Dieses Feld ist erforderlich.',
            email: 'Bitte geben Sie eine gültige E-Mail-Adresse ein.',
            minLength: 'Mindestens {min} Zeichen erforderlich.',
            maxLength: 'Maximal {max} Zeichen erlaubt.',
            fileSize: 'Datei zu groß (max {max} MB).',
            fileType: 'Dateityp nicht erlaubt.',
            honeypot: 'Bot erkannt - Formular gesperrt.'
        }
    };
    
    // Überprüfe ob jQuery geladen ist
    if (typeof $ === 'undefined') {
        console.error('WiderrufsrechtForm: jQuery ist nicht geladen');
        return;
    }
    
    /**
     * Haupt-Validator-Klasse
     */
    class FormValidator {
        constructor(form) {
            this.form = $(form);
            this.errors = new Map();
            this.isSubmitting = false;
            
            this.init();
        }
        
        init() {
            if (!this.form.length) {
                console.warn('WiderrufsrechtForm: Formular nicht gefunden');
                return;
            }
            
            this.bindEvents();
            this.setupAccessibility();
            this.updateSubmitButtonState();
        }
        
        bindEvents() {
            // Form-Submit
            this.form.on('submit', (e) => this.handleSubmit(e));
            
            // Live-Validierung
            this.form.on('input change', 'input, textarea, select', (e) => {
                this.validateField(e.target);
                this.updateSubmitButtonState();
            });
            
            // Legal Checkbox Changes
            this.form.on('change', config.selectors.legalCheckboxes, () => {
                this.updateSubmitButtonState();
            });
            
            // File Upload Validierung
            this.form.on('change', config.selectors.fileInputs, (e) => {
                this.validateFileUpload(e.target);
            });
            
            // Honeypot-Schutz
            this.form.on('input', 'input[name="website_url"]', (e) => {
                if (e.target.value.trim() !== '') {
                    this.showError(e.target, config.messages.honeypot);
                    this.disableForm();
                }
            });
        }
        
        setupAccessibility() {
            // ARIA-Labels für required Fields
            this.form.find(config.selectors.requiredFields).each((i, field) => {
                const $field = $(field);
                if (!$field.attr('aria-required')) {
                    $field.attr('aria-required', 'true');
                }
            });
            
            // Error Container für Screen Reader
            if (!this.form.find('.sr-error-summary').length) {
                this.form.prepend('<div class="sr-error-summary" aria-live="polite" aria-atomic="true" style="position: absolute; left: -9999px;"></div>');
            }
        }
        
        handleSubmit(e) {
            e.preventDefault();
            
            if (this.isSubmitting) {
                return false;
            }
            
            this.clearAllErrors();
            
            if (!this.validateForm()) {
                this.focusFirstError();
                this.announceErrors();
                return false;
            }
            
            this.isSubmitting = true;
            this.updateSubmitButton(true);
            
            // Formular absenden nach kurzer Verzögerung für UX
            setTimeout(() => {
                this.form.off('submit').submit();
            }, 100);
            
            return true;
        }
        
        validateForm() {
            let isValid = true;
            
            // Required Fields validieren
            this.form.find(config.selectors.requiredFields).each((i, field) => {
                if (!this.validateField(field)) {
                    isValid = false;
                }
            });
            
            // Legal Checkboxes prüfen
            const legalCheckboxes = this.form.find(config.selectors.legalCheckboxes);
            if (legalCheckboxes.length > 0) {
                const allChecked = legalCheckboxes.toArray().every(cb => cb.checked);
                if (!allChecked) {
                    this.showError(legalCheckboxes.first()[0], 'Alle rechtlichen Bestätigungen sind erforderlich.');
                    isValid = false;
                }
            }
            
            // File Upload validieren
            this.form.find(config.selectors.fileInputs).each((i, field) => {
                if (!this.validateFileUpload(field)) {
                    isValid = false;
                }
            });
            
            return isValid;
        }
        
        validateField(field) {
            const $field = $(field);
            const value = $field.val().trim();
            const fieldType = $field.attr('type') || 'text';
            const isRequired = $field.prop('required');
            
            this.clearError(field);
            
            // Required Check
            if (isRequired && !value) {
                this.showError(field, config.messages.required);
                return false;
            }
            
            if (!value) {
                return true; // Leere optionale Felder sind OK
            }
            
            // Type-specific validation
            switch (fieldType) {
                case 'email':
                    return this.validateEmail(field, value);
                case 'text':
                case 'textarea':
                    return this.validateText(field, value);
                default:
                    return true;
            }
        }
        
        validateEmail(field, value) {
            const emailRegex = /^[a-zA-Z0-9.!#$%&'*+/=?^_`{|}~-]+@[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(?:\.[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)*$/;
            
            if (!emailRegex.test(value)) {
                this.showError(field, config.messages.email);
                return false;
            }
            
            return true;
        }
        
        validateText(field, value) {
            const $field = $(field);
            const minLength = parseInt($field.attr('minlength')) || 0;
            const maxLength = parseInt($field.attr('maxlength')) || 0;
            const pattern = $field.attr('pattern');
            
            // Länge prüfen
            if (minLength > 0 && value.length < minLength) {
                this.showError(field, config.messages.minLength.replace('{min}', minLength));
                return false;
            }
            
            if (maxLength > 0 && value.length > maxLength) {
                this.showError(field, config.messages.maxLength.replace('{max}', maxLength));
                return false;
            }
            
            // Pattern prüfen
            if (pattern) {
                const regex = new RegExp(pattern);
                if (!regex.test(value)) {
                    this.showError(field, 'Ungültiges Format.');
                    return false;
                }
            }
            
            return true;
        }
        
        validateFileUpload(field) {
            const files = field.files;
            
            if (!files || files.length === 0) {
                return true; // Keine Dateien = OK
            }
            
            // Globale Limits aus withdrawalFormData wenn verfügbar
            const maxFiles = window.withdrawalFormData?.maxFiles || 3;
            const maxSizeMB = window.withdrawalFormData?.maxFileSizeMB || 5;
            const allowedMimes = window.withdrawalFormData?.allowedMimes || ['image/jpeg', 'image/png', 'application/pdf'];
            
            // Anzahl prüfen
            if (files.length > maxFiles) {
                this.showError(field, `Maximal ${maxFiles} Dateien erlaubt.`);
                return false;
            }
            
            // Jede Datei prüfen
            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                
                // Größe prüfen
                if (file.size > maxSizeMB * 1024 * 1024) {
                    this.showError(field, config.messages.fileSize.replace('{max}', maxSizeMB));
                    return false;
                }
                
                // MIME-Type prüfen
                if (allowedMimes.length > 0 && !allowedMimes.includes(file.type)) {
                    this.showError(field, config.messages.fileType);
                    return false;
                }
            }
            
            return true;
        }
        
        showError(field, message) {
            const $field = $(field);
            const fieldId = $field.attr('id') || 'field_' + Math.random().toString(36).substr(2, 9);
            
            if (!$field.attr('id')) {
                $field.attr('id', fieldId);
            }
            
            $field.addClass(config.classes.error);
            $field.attr('aria-invalid', 'true');
            
            // Error Message Element
            const errorId = fieldId + '_error';
            let $errorMsg = $('#' + errorId);
            
            if (!$errorMsg.length) {
                $errorMsg = $('<span>', {
                    id: errorId,
                    class: config.classes.errorMessage,
                    'aria-live': 'polite'
                });
                
                // Platzierung nach dem Feld oder nach dem Label
                const $parent = $field.closest('.wr-field, .form-row, .form-field');
                if ($parent.length) {
                    $parent.append($errorMsg);
                } else {
                    $field.after($errorMsg);
                }
            }
            
            $errorMsg.text(message);
            $field.attr('aria-describedby', errorId);
            
            this.errors.set(fieldId, message);
        }
        
        clearError(field) {
            const $field = $(field);
            const fieldId = $field.attr('id');
            
            $field.removeClass(config.classes.error);
            $field.removeAttr('aria-invalid');
            
            if (fieldId) {
                $('#' + fieldId + '_error').remove();
                $field.removeAttr('aria-describedby');
                this.errors.delete(fieldId);
            }
        }
        
        clearAllErrors() {
            this.form.find('.' + config.classes.error).each((i, field) => {
                this.clearError(field);
            });
            this.errors.clear();
        }
        
        updateSubmitButtonState() {
            const submitButton = this.form.find(config.selectors.submitButton);
            const legalCheckboxes = this.form.find(config.selectors.legalCheckboxes);
            
            if (legalCheckboxes.length > 0) {
                const allChecked = legalCheckboxes.toArray().every(cb => cb.checked);
                submitButton.prop('disabled', !allChecked);
                
                // Button-Text und Icon
                if (allChecked) {
                    submitButton.removeClass('disabled');
                    const currentText = submitButton.text();
                    if (currentText.includes('📤')) {
                        submitButton.text(currentText.replace('📤', '✅'));
                    }
                } else {
                    submitButton.addClass('disabled');
                    const currentText = submitButton.text();
                    if (currentText.includes('✅')) {
                        submitButton.text(currentText.replace('✅', '📤'));
                    }
                }
            }
        }
        
        updateSubmitButton(isSubmitting) {
            const submitButton = this.form.find(config.selectors.submitButton);
            
            if (isSubmitting) {
                submitButton.prop('disabled', true);
                submitButton.addClass('submitting');
                
                const originalText = submitButton.data('original-text') || submitButton.text();
                if (!submitButton.data('original-text')) {
                    submitButton.data('original-text', originalText);
                }
                
                submitButton.text('⏳ Wird eingereicht...');
            } else {
                submitButton.prop('disabled', false);
                submitButton.removeClass('submitting');
                
                const originalText = submitButton.data('original-text');
                if (originalText) {
                    submitButton.text(originalText);
                }
            }
        }
        
        focusFirstError() {
            const firstErrorField = this.form.find('.' + config.classes.error).first();
            if (firstErrorField.length) {
                firstErrorField.focus();
            }
        }
        
        announceErrors() {
            const errorSummary = this.form.find('.sr-error-summary');
            const errorCount = this.errors.size;
            
            if (errorCount > 0) {
                const message = errorCount === 1 ? 
                    'Es gibt einen Validierungsfehler im Formular.' : 
                    `Es gibt ${errorCount} Validierungsfehler im Formular.`;
                
                errorSummary.text(message);
            }
        }
        
        disableForm() {
            this.form.find('input, textarea, select, button').prop('disabled', true);
            this.form.addClass('form-disabled');
        }
    }
    
    /**
     * Utility-Funktionen
     */
    WiderrufsrechtForm.utils = {
        // Debounce-Funktion für Performance
        debounce: function(func, wait, immediate) {
            let timeout;
            return function executedFunction() {
                const context = this;
                const args = arguments;
                const later = function() {
                    timeout = null;
                    if (!immediate) func.apply(context, args);
                };
                const callNow = immediate && !timeout;
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
                if (callNow) func.apply(context, args);
            };
        },
        
        // Feature Detection
        supportsHTML5Validation: function() {
            const input = document.createElement('input');
            return typeof input.checkValidity === 'function';
        },
        
        // Browser Detection für spezifische Fixes
        getBrowserInfo: function() {
            const ua = navigator.userAgent;
            return {
                isIE: ua.indexOf('MSIE') !== -1 || ua.indexOf('Trident/') !== -1,
                isEdge: ua.indexOf('Edge/') !== -1,
                isSafari: ua.indexOf('Safari/') !== -1 && ua.indexOf('Chrome/') === -1,
                isMobile: /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(ua)
            };
        }
    };
    
    /**
     * Plugin-Initialisierung
     */
    WiderrufsrechtForm.init = function() {
        // Warte auf DOM-Ready
        $(document).ready(function() {
            // Suche nach Widerrufs-Formularen
            const forms = $(config.selectors.form);
            
            if (forms.length === 0) {
                console.log('WiderrufsrechtForm: Keine Formulare gefunden');
                return;
            }
            
            console.log(`WiderrufsrechtForm: ${forms.length} Formular(e) gefunden`);
            
            // Initialisiere jeden Form-Validator
            forms.each(function() {
                try {
                    new FormValidator(this);
                } catch (error) {
                    console.error('WiderrufsrechtForm: Fehler bei Formular-Initialisierung:', error);
                }
            });
        });
    };
    
    // Fehlerbehandlung für unbehandelte JavaScript-Fehler
    window.addEventListener('error', function(e) {
        if (e.message && e.message.includes('WiderrufsrechtForm')) {
            console.error('WiderrufsrechtForm JavaScript-Fehler:', e.message, e.filename, e.lineno);
        }
    });
    
    // Auto-Initialisierung
    WiderrufsrechtForm.init();
    
    // Öffentliche API
    window.WiderrufsrechtForm.FormValidator = FormValidator;
    window.WiderrufsrechtForm.config = config;
    
})(jQuery || window.jQuery || $);