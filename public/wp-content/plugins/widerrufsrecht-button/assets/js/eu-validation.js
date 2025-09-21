/**
 * EU-konforme Client-Side Validierung
 * Unterstützt die server-seitige Validierung
 */

(function($) {
    'use strict';

    class EUValidation {
        constructor() {
            this.validationRules = {
                consumer_name: {
                    required: true,
                    minLength: 2,
                    maxLength: 100,
                    pattern: /^[a-zA-ZäöüÄÖÜß\s\-\.]+$/
                },
                customer_name: {
                    required: true,
                    minLength: 2,
                    maxLength: 100,
                    pattern: /^[a-zA-ZäöüÄÖÜß\s\-\.]+$/
                },
                consumer_email: {
                    required: true,
                    pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/
                },
                customer_email: {
                    required: true,
                    pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/
                },
                withdrawal_declaration: {
                    required: true,
                    mustBeConfirmed: true
                },
                legal_information_confirmed: {
                    required: true,
                    mustBeConfirmed: true
                },
                consequences_understood: {
                    required: true,
                    mustBeConfirmed: true
                },
                final_confirmation: {
                    required: true,
                    mustBeConfirmed: true
                }
            };

            this.euCompliantErrors = [];
            this.init();
        }

        init() {
            this.setupFormValidation();
            this.setupRealTimeValidation();
        }

        /**
         * Validiert Formular vor Absendung
         */
        setupFormValidation() {
            $(document).on('submit', '.widerrufsrecht-form, .withdrawal-form', (e) => {
                e.preventDefault();
                
                const $form = $(e.currentTarget);
                const formData = this.extractFormData($form);
                
                const validation = this.validateEUCompliance(formData);
                
                if (!validation.valid) {
                    this.showValidationErrors(validation.errors);
                    return false;
                }
                
                // Form ist EU-konform, weiterleiten
                this.submitEUValidatedForm($form, formData);
            });
        }

        /**
         * Echtzeit-Validierung während Eingabe
         */
        setupRealTimeValidation() {
            $(document).on('input change', '.widerrufsrecht-form input, .withdrawal-form input', (e) => {
                const $field = $(e.currentTarget);
                const fieldName = $field.attr('name');
                
                if (this.validationRules[fieldName]) {
                    this.validateField($field, fieldName);
                }
            });
        }

        /**
         * Extrahiert Formulardaten
         */
        extractFormData($form) {
            const data = {};
            
            $form.find('input, select, textarea').each(function() {
                const $field = $(this);
                const name = $field.attr('name');
                
                if (name) {
                    if ($field.attr('type') === 'checkbox' || $field.attr('type') === 'radio') {
                        data[name] = $field.is(':checked') ? 'confirmed' : '';
                    } else {
                        data[name] = $field.val();
                    }
                }
            });

            return data;
        }

        /**
         * Haupt-EU-Validierung
         */
        validateEUCompliance(data) {
            this.euCompliantErrors = [];

            // 1. Pflichtfelder nach EU-Recht
            this.validateMandatoryFields(data);

            // 2. Eindeutige Widerrufserklärung
            this.validateWithdrawalDeclaration(data);

            // 3. Format-Validierungen
            this.validateFormats(data);

            // 4. EU-spezifische Bestätigungen
            this.validateEUConfirmations(data);

            return {
                valid: this.euCompliantErrors.length === 0,
                errors: this.euCompliantErrors
            };
        }

        /**
         * Validiert EU-Pflichtfelder
         */
        validateMandatoryFields(data) {
            // Support both field name variants for compatibility
            const consumerName = data.customer_name || data.consumer_name || '';
            const consumerEmail = data.customer_email || data.consumer_email || '';
            
            if (!consumerName || consumerName.trim().length < 2) {
                this.euCompliantErrors.push({
                    field: 'consumer_name',
                    code: 'missing_consumer_name',
                    message: 'Name des Verbrauchers ist gemäß Art. 11 EU-Verbraucherrechte-RL erforderlich',
                    euReference: 'Art. 11 Abs. 1 EU-Verbraucherrechte-RL 2011/83/EU'
                });
            }

            if (!consumerEmail) {
                this.euCompliantErrors.push({
                    field: 'consumer_email',
                    code: 'missing_consumer_email',
                    message: 'E-Mail-Adresse für Widerrufsbestätigung erforderlich',
                    euReference: 'Art. 11 Abs. 2 EU-Verbraucherrechte-RL 2011/83/EU'
                });
            }
        }

        /**
         * Validiert eindeutige Widerrufserklärung
         */
        validateWithdrawalDeclaration(data) {
            const requiredConfirmations = [
                'legal_information_confirmed',
                'consequences_understood',
                'final_confirmation'
            ];

            const missingConfirmations = requiredConfirmations.filter(field => {
                return !data[field] || data[field] !== 'confirmed';
            });

            if (missingConfirmations.length > 0) {
                this.euCompliantErrors.push({
                    field: 'withdrawal_confirmations',
                    code: 'incomplete_withdrawal_declaration',
                    message: 'Unvollständige Widerrufserklärung - alle Bestätigungsschritte erforderlich',
                    missingConfirmations: missingConfirmations,
                    euReference: 'Art. 11 Abs. 1 EU-Verbraucherrechte-RL 2011/83/EU'
                });
            }
        }

        /**
         * Format-Validierungen
         */
        validateFormats(data) {
            // Support both field name variants
            const consumerEmail = data.customer_email || data.consumer_email || '';
            const consumerName = data.customer_name || data.consumer_name || '';
            
            // E-Mail-Format
            if (consumerEmail && !this.validationRules.consumer_email.pattern.test(consumerEmail)) {
                this.euCompliantErrors.push({
                    field: 'consumer_email',
                    code: 'invalid_email_format',
                    message: 'E-Mail-Adresse muss gültiges Format haben'
                });
            }

            // Name-Format (nur Buchstaben, Umlaute, Bindestriche, Punkte)
            if (consumerName && !this.validationRules.consumer_name.pattern.test(consumerName)) {
                this.euCompliantErrors.push({
                    field: 'consumer_name',
                    code: 'invalid_name_format',
                    message: 'Name darf nur Buchstaben, Umlaute, Bindestriche und Punkte enthalten'
                });
            }
        }

        /**
         * EU-spezifische Bestätigungen
         */
        validateEUConfirmations(data) {
            // Prüfe ob alle Modal-Schritte durchlaufen wurden
            const modalSteps = ['legal_information_confirmed', 'consequences_understood', 'final_confirmation'];
            const completedSteps = modalSteps.filter(step => data[step] === 'confirmed').length;

            if (completedSteps < modalSteps.length) {
                this.euCompliantErrors.push({
                    field: 'modal_completion',
                    code: 'incomplete_modal_process',
                    message: 'Der EU-konforme Bestätigungsprozess muss vollständig durchlaufen werden',
                    euReference: 'Art. 11 EU-Verbraucherrechte-RL 2011/83/EU'
                });
            }
        }

        /**
         * Einzelfeld-Validierung
         */
        validateField($field, fieldName) {
            const rule = this.validationRules[fieldName];
            const value = $field.val();
            const $errorContainer = $field.siblings('.validation-error');

            // Entferne vorherige Fehler
            $errorContainer.remove();
            $field.removeClass('validation-error');

            let isValid = true;
            let errorMessage = '';

            // Required-Validierung
            if (rule.required && (!value || value.trim() === '')) {
                isValid = false;
                errorMessage = 'Dieses Feld ist erforderlich';
            }

            // Längen-Validierung
            if (isValid && value && rule.minLength && value.length < rule.minLength) {
                isValid = false;
                errorMessage = `Mindestens ${rule.minLength} Zeichen erforderlich`;
            }

            if (isValid && value && rule.maxLength && value.length > rule.maxLength) {
                isValid = false;
                errorMessage = `Maximal ${rule.maxLength} Zeichen erlaubt`;
            }

            // Pattern-Validierung
            if (isValid && value && rule.pattern && !rule.pattern.test(value)) {
                isValid = false;
                switch (fieldName) {
                    case 'consumer_email':
                        errorMessage = 'Bitte geben Sie eine gültige E-Mail-Adresse ein';
                        break;
                    case 'consumer_name':
                        errorMessage = 'Name darf nur Buchstaben, Umlaute und Bindestriche enthalten';
                        break;
                    default:
                        errorMessage = 'Ungültiges Format';
                }
            }

            // Checkbox-Validierung
            if (rule.mustBeConfirmed && !$field.is(':checked')) {
                isValid = false;
                errorMessage = 'Diese Bestätigung ist erforderlich';
            }

            // Zeige Fehler an
            if (!isValid) {
                this.showFieldError($field, errorMessage);
            }

            return isValid;
        }

        /**
         * Zeigt Feld-spezifischen Fehler
         */
        showFieldError($field, message) {
            $field.addClass('validation-error');
            
            const errorHtml = `<div class="validation-error" style="
                color: #dc3545;
                font-size: 12px;
                margin-top: 5px;
                display: flex;
                align-items: center;
                gap: 5px;
            ">
                <span style="color: #dc3545;">⚠</span>
                ${message}
            </div>`;
            
            $field.after(errorHtml);
        }

        /**
         * Zeigt alle Validierungsfehler - DEAKTIVIERT
         */
        showValidationErrors(errors) {
            // Modal deaktiviert - keine EU-Compliance Popups mehr
            return;
            const errorModal = `
                <div class="eu-validation-error-modal" style="
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: rgba(0,0,0,0.8);
                    z-index: 1000000;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                ">
                    <div style="
                        background: white;
                        border-radius: 12px;
                        max-width: 600px;
                        width: 90%;
                        max-height: 80vh;
                        overflow-y: auto;
                        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
                    ">
                        <div style="
                            background: #dc3545;
                            color: white;
                            padding: 20px 25px;
                            border-radius: 12px 12px 0 0;
                        ">
                            <h3 style="margin: 0; font-size: 20px;">
                                ⚠️ EU-Compliance Fehler
                            </h3>
                            <p style="margin: 10px 0 0 0; font-size: 14px; opacity: 0.9;">
                                Der Widerruf entspricht nicht den EU-rechtlichen Anforderungen
                            </p>
                        </div>
                        
                        <div style="padding: 25px;">
                            <div style="margin-bottom: 20px;">
                                <strong>Folgende Probleme müssen behoben werden:</strong>
                            </div>
                            
                            <ul style="list-style: none; padding: 0; margin: 0;">
                                ${errors.map(error => `
                                    <li style="
                                        background: #f8d7da;
                                        border: 1px solid #f5c6cb;
                                        border-radius: 6px;
                                        padding: 12px 15px;
                                        margin-bottom: 10px;
                                        color: #721c24;
                                    ">
                                        <div style="font-weight: 600; margin-bottom: 5px;">
                                            ${error.message}
                                        </div>
                                        ${error.euReference ? `
                                            <div style="font-size: 12px; opacity: 0.8;">
                                                Rechtsgrundlage: ${error.euReference}
                                            </div>
                                        ` : ''}
                                    </li>
                                `).join('')}
                            </ul>
                            
                            <div style="
                                margin-top: 25px;
                                padding-top: 20px;
                                border-top: 1px solid #dee2e6;
                                text-align: center;
                            ">
                                <button class="close-validation-errors" style="
                                    background: #007cba;
                                    color: white;
                                    border: none;
                                    padding: 12px 30px;
                                    border-radius: 6px;
                                    cursor: pointer;
                                    font-size: 16px;
                                    font-weight: 600;
                                ">
                                    Verstanden
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            $('body').append(errorModal);

            // Close handler
            $(document).on('click', '.close-validation-errors, .eu-validation-error-modal', function(e) {
                if (e.target === this) {
                    $('.eu-validation-error-modal').remove();
                }
            });
        }

        /**
         * Sendet EU-validiertes Formular
         */
        submitEUValidatedForm($form, formData) {
            // Füge EU-Compliance Flags hinzu und mappe Feldnamen für API-Kompatibilität
            const euCompliantData = {
                ...formData,
                // Map field names for API compatibility
                name: formData.customer_name || formData.consumer_name || '',
                email: formData.customer_email || formData.consumer_email || '',
                order_id: formData.order_id || 0,
                reason: formData.withdrawal_reason || '',
                // EU compliance flags
                eu_validated: true,
                withdrawal_confirmed: 'confirmed',
                legal_info_confirmed: formData.legal_information_confirmed,
                consequences_confirmed: formData.consequences_understood,
                final_confirmed: formData.final_confirmation,
                client_validation_timestamp: new Date().toISOString(),
                compliance_version: '1.0.0'
            };

            // Sende über AJAX
            $.ajax({
                url: widerrufsrechtData.apiUrl,
                method: 'POST',
                data: euCompliantData,
                headers: {
                    'X-WP-Nonce': widerrufsrechtData.nonce
                },
                success: (response) => {
                    this.handleSuccessfulSubmission(response);
                },
                error: (xhr) => {
                    this.handleSubmissionError(xhr);
                }
            });
        }

        /**
         * Behandelt erfolgreiche EU-konforme Einreichung
         */
        handleSuccessfulSubmission(response) {
            // Zeige Erfolg mit EU-Compliance Hinweis
            const successModal = `
                <div class="widerruf-success-modal" style="
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: rgba(0,0,0,0.8);
                    z-index: 1000000;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                ">
                    <div style="
                        background: white;
                        border-radius: 12px;
                        max-width: 500px;
                        width: 90%;
                        text-align: center;
                        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
                    ">
                        <div style="
                            background: #28a745;
                            color: white;
                            padding: 25px;
                            border-radius: 12px 12px 0 0;
                        ">
                            <div style="font-size: 48px; margin-bottom: 15px;">✅</div>
                            <h3 style="margin: 0; font-size: 22px;">
                                Widerruf erfolgreich eingereicht
                            </h3>
                        </div>
                        
                        <div style="padding: 30px;">
                            <p style="margin-bottom: 20px; line-height: 1.5;">
                                Ihr Widerruf wurde erfolgreich und <strong>EU-rechtskonform</strong> entgegengenommen.
                            </p>
                            
                            <div style="
                                background: #e7f3ff;
                                border: 1px solid #b8daff;
                                border-radius: 6px;
                                padding: 15px;
                                margin-bottom: 20px;
                                font-size: 14px;
                            ">
                                <strong>🏛️ EU-Compliance bestätigt</strong><br>
                                Referenz: ${response.compliance_ref}<br>
                                Request-ID: ${response.request_id}
                            </div>
                            
                            <p style="font-size: 14px; color: #666; margin-bottom: 25px;">
                                Sie erhalten in Kürze eine Bestätigung per E-Mail mit allen rechtlich relevanten Details.
                            </p>
                            
                            <button onclick="location.reload()" style="
                                background: #007cba;
                                color: white;
                                border: none;
                                padding: 12px 30px;
                                border-radius: 6px;
                                cursor: pointer;
                                font-size: 16px;
                                font-weight: 600;
                            ">
                                Schließen
                            </button>
                        </div>
                    </div>
                </div>
            `;
            
            $('body').append(successModal);
        }

        /**
         * Behandelt Übermittlungsfehler
         */
        handleSubmissionError(xhr) {
            let errorMessage = 'Ein unerwarteter Fehler ist aufgetreten.';
            
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            }

            alert('Fehler beim Einreichen des Widerrufs:\n' + errorMessage);
        }
    }

    // Initialisierung
    $(document).ready(function() {
        // Nur initialisieren wenn Widerrufselemente vorhanden
        if ($('.widerruf-btn, .widerrufsrecht-form, .withdrawal-form').length > 0) {
            new EUValidation();
        }
    });

})(jQuery);