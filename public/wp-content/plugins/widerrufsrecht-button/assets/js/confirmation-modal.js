/**
 * Confirmation Modal for Withdrawal Buttons
 * Enhanced multi-step confirmation process for withdrawal requests
 * 
 * TEMPORÄR DEAKTIVIERT - Modal wird nicht geladen
 * Backup verfügbar in: confirmation-modal.js.backup
 * 
 * Um zu reaktivieren: Entferne die return-Anweisung in der init() Methode
 */

(function($) {
    'use strict';

    /**
     * Confirmation Modal Manager
     */
    class ConfirmationModal {
        constructor() {
            this.currentStep = 1;
            this.totalSteps = 3;
            this.currentOrderId = null;
            
            this.init();
        }

        init() {
            // TEMPORÄRE DEAKTIVIERUNG - Entferne diese Zeile um Modal zu reaktivieren
            return;
            
            this.interceptWithdrawalButtons();
            this.createModalHTML();
        }

        /**
         * Fängt alle Widerrufs-Button-Klicks ab
         */
        interceptWithdrawalButtons() {
            $(document).on('click', '.widerruf-btn, .wr-persistent-btn', (e) => {
                e.preventDefault();
                
                const $button = $(e.currentTarget);
                const orderId = this.extractOrderId($button);
                
                this.currentOrderId = orderId;
                this.showConfirmationModal();
            });
        }

        /**
         * Extrahiert Order ID aus Button oder URL
         */
        extractOrderId($button) {
            // Try data attribute first
            let orderId = $button.data('order-id') || $button.data('order_id');
            
            // Try href attribute
            if (!orderId && $button.attr('href')) {
                const urlMatch = $button.attr('href').match(/[?&]order_id=(\d+)/);
                if (urlMatch) {
                    orderId = parseInt(urlMatch[1], 10);
                }
            }
            
            return orderId || null;
        }

        /**
         * Zeigt das Bestätigungsmodal an
         */
        showConfirmationModal() {
            this.currentStep = 1;
            this.updateModalContent();
            $('.widerruf-confirmation-modal').fadeIn(300);
            this.focusModal();
        }

        /**
         * Erstellt die Modal HTML-Struktur
         */
        createModalHTML() {
            const modalHTML = `
                <div class="widerruf-confirmation-modal" style="display: none;">
                    <div class="widerruf-modal-overlay"></div>
                    <div class="widerruf-modal-container">
                        <div class="widerruf-modal-header">
                            <button type="button" class="widerruf-modal-close" aria-label="Schließen">&times;</button>
                        </div>
                        <div class="widerruf-modal-content">
                            <!-- Content will be dynamically updated -->
                        </div>
                        <div class="widerruf-modal-footer">
                            <div class="widerruf-progress-bar">
                                <div class="widerruf-progress-fill"></div>
                            </div>
                            <div class="widerruf-modal-actions">
                                <!-- Actions will be dynamically updated -->
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Remove existing modal if present
            $('.widerruf-confirmation-modal').remove();
            
            // Add modal to body
            $('body').append(modalHTML);
            
            // Bind events
            this.bindModalEvents();
            
            // Add styles
            this.addModalStyles();
        }

        /**
         * Bindet Modal-Events
         */
        bindModalEvents() {
            // Close button
            $(document).on('click', '.widerruf-modal-close', () => {
                this.closeModal();
            });

            // Overlay click
            $(document).on('click', '.widerruf-modal-overlay', () => {
                this.closeModal();
            });

            // Navigation buttons
            $(document).on('click', '.widerruf-btn-next', () => {
                this.nextStep();
            });

            $(document).on('click', '.widerruf-btn-back', () => {
                this.previousStep();
            });

            $(document).on('click', '.widerruf-btn-cancel', () => {
                this.closeModal();
            });

            $(document).on('click', '.widerruf-btn-confirm', () => {
                this.submitWithdrawal();
            });

            // Escape key
            $(document).on('keydown', (e) => {
                if (e.key === 'Escape' && $('.widerruf-confirmation-modal').is(':visible')) {
                    this.closeModal();
                }
            });
        }

        /**
         * Aktualisiert Modal-Inhalt basierend auf aktuellem Schritt
         */
        updateModalContent() {
            const content = this.getStepContent();
            $('.widerruf-modal-content').html(content.body);
            $('.widerruf-modal-actions').html(content.actions);
            
            // Update progress bar
            const progress = (this.currentStep / this.totalSteps) * 100;
            $('.widerruf-progress-fill').css('width', progress + '%');
        }

        /**
         * Gibt Inhalt für aktuellen Schritt zurück
         */
        getStepContent() {
            const steps = {
                1: {
                    body: `
                        <div class="widerruf-step-content">
                            <div class="widerruf-icon">⚠️</div>
                            <h2>${widerrufsrechtData.confirmHeadline || 'Widerruf bestätigen'}</h2>
                            <p>${widerrufsrechtData.confirmBody || 'Sind Sie sicher, dass Sie diesen Vertrag widerrufen möchten?'}</p>
                            <div class="widerruf-warning-box">
                                <strong>Wichtiger Hinweis:</strong><br>
                                Diese Aktion kann nicht rückgängig gemacht werden. Bitte prüfen Sie Ihre Entscheidung sorgfältig.
                            </div>
                        </div>
                    `,
                    actions: `
                        <button type="button" class="widerruf-btn widerruf-btn-cancel">Abbrechen</button>
                        <button type="button" class="widerruf-btn widerruf-btn-next widerruf-btn-primary">Weiter</button>
                    `
                },
                2: {
                    body: `
                        <div class="widerruf-step-content">
                            <div class="widerruf-icon">📋</div>
                            <h2>Ihre Rechte beim Widerruf</h2>
                            <div class="widerruf-legal-info">
                                <h3>Gesetzliche Widerrufsfrist</h3>
                                <p>Sie haben das Recht, binnen vierzehn Tagen ohne Angabe von Gründen diesen Vertrag zu widerrufen.</p>
                                
                                <h3>Rückzahlung</h3>
                                <p>Wir erstatten Ihnen alle Zahlungen, die wir von Ihnen erhalten haben, unverzüglich und spätestens binnen vierzehn Tagen.</p>
                                
                                <h3>Rückversand</h3>
                                <p>Sie tragen die unmittelbaren Kosten der Rücksendung der Waren.</p>
                            </div>
                        </div>
                    `,
                    actions: `
                        <button type="button" class="widerruf-btn widerruf-btn-back">Zurück</button>
                        <button type="button" class="widerruf-btn widerruf-btn-next widerruf-btn-primary">Verstanden</button>
                    `
                },
                3: {
                    body: `
                        <div class="widerruf-step-content">
                            <div class="widerruf-icon">✋</div>
                            <h2>Finale Bestätigung</h2>
                            <p>Hiermit bestätige ich verbindlich den Widerruf des Vertrags${this.currentOrderId ? ` für Bestellung #${this.currentOrderId}` : ''}.</p>
                            
                            <div class="widerruf-final-confirmation">
                                <label class="widerruf-checkbox-label">
                                    <input type="checkbox" id="widerruf-final-confirm" required>
                                    <span class="widerruf-checkmark"></span>
                                    Ja, ich möchte den Vertrag verbindlich widerrufen
                                </label>
                            </div>
                            
                            <div class="widerruf-warning-box widerruf-final-warning">
                                <strong>⚠️ Letzte Warnung:</strong><br>
                                Nach der Bestätigung wird Ihr Widerruf sofort bearbeitet und kann nicht mehr rückgängig gemacht werden.
                            </div>
                        </div>
                    `,
                    actions: `
                        <button type="button" class="widerruf-btn widerruf-btn-back">Zurück</button>
                        <button type="button" class="widerruf-btn widerruf-btn-confirm widerruf-btn-danger" disabled>Widerruf bestätigen</button>
                    `
                }
            };

            return steps[this.currentStep];
        }

        /**
         * Nächster Schritt
         */
        nextStep() {
            if (this.currentStep < this.totalSteps) {
                this.currentStep++;
                this.updateModalContent();
                
                // Special handling for final step
                if (this.currentStep === 3) {
                    this.setupFinalStep();
                }
            }
        }

        /**
         * Vorheriger Schritt
         */
        previousStep() {
            if (this.currentStep > 1) {
                this.currentStep--;
                this.updateModalContent();
            }
        }

        /**
         * Setup für finalen Bestätigungsschritt
         */
        setupFinalStep() {
            $(document).on('change', '#widerruf-final-confirm', function() {
                const $confirmBtn = $('.widerruf-btn-confirm');
                if ($(this).is(':checked')) {
                    $confirmBtn.prop('disabled', false);
                } else {
                    $confirmBtn.prop('disabled', true);
                }
            });
        }

        /**
         * Schließt das Modal
         */
        closeModal() {
            $('.widerruf-confirmation-modal').fadeOut(300, function() {
                $(this).remove();
            });
        }

        /**
         * Fokus für Accessibility
         */
        focusModal() {
            setTimeout(() => {
                $('.widerruf-btn-next, .widerruf-btn-confirm').first().focus();
            }, 350);
        }

        /**
         * Sendet Widerruf ab
         */
        submitWithdrawal() {
            const $confirmBtn = $('.widerruf-btn-confirm');
            $confirmBtn.prop('disabled', true).text('Wird verarbeitet...');
            
            // Build withdrawal URL with proper nonce
            let withdrawalUrl = widerrufsrechtData.formUrl;
            
            if (this.currentOrderId) {
                withdrawalUrl = this.addUrlParam(withdrawalUrl, 'order_id', this.currentOrderId);
            }
            
            // Add nonce for security
            withdrawalUrl = this.addUrlParam(withdrawalUrl, '_wpnonce', widerrufsrechtData.nonce);
            
            // Redirect to withdrawal form
            window.location.href = withdrawalUrl;
        }

        /**
         * Generic withdrawal modal for cases without specific order ID
         */
        showGenericWithdrawalModal() {
            let withdrawalUrl = widerrufsrechtData.formUrl;
            withdrawalUrl = this.addUrlParam(withdrawalUrl, '_wpnonce', widerrufsrechtData.nonce);
            window.location.href = withdrawalUrl;
        }

        /**
         * Helper: Add URL parameter
         */
        addUrlParam(url, param, value) {
            const separator = url.includes('?') ? '&' : '?';
            return `${url}${separator}${param}=${encodeURIComponent(value)}`;
        }

        /**
         * Fügt Modal-Styles hinzu
         */
        addModalStyles() {
            if ($('#widerruf-modal-styles').length > 0) return;

            const styles = `
                <style id="widerruf-modal-styles">
                .widerruf-confirmation-modal {
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    z-index: 999999;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }

                .widerruf-modal-overlay {
                    position: absolute;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: rgba(0, 0, 0, 0.75);
                    backdrop-filter: blur(4px);
                }

                .widerruf-modal-container {
                    position: relative;
                    background: white;
                    border-radius: 12px;
                    box-shadow: 0 25px 80px rgba(0, 0, 0, 0.3);
                    max-width: 600px;
                    width: 90%;
                    max-height: 90vh;
                    overflow: hidden;
                    animation: widerrufsModalSlide 0.3s ease-out;
                }

                @keyframes widerrufsModalSlide {
                    from {
                        opacity: 0;
                        transform: translateY(-50px) scale(0.95);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0) scale(1);
                    }
                }

                .widerruf-modal-header {
                    padding: 20px 25px 0;
                    text-align: right;
                }

                .widerruf-modal-close {
                    background: none;
                    border: none;
                    font-size: 24px;
                    cursor: pointer;
                    color: #666;
                    padding: 0;
                    line-height: 1;
                    transition: color 0.2s;
                }

                .widerruf-modal-close:hover {
                    color: #3C087E;
                }

                .widerruf-modal-content {
                    padding: 0 25px;
                    max-height: 60vh;
                    overflow-y: auto;
                }

                .widerruf-step-content {
                    text-align: center;
                    padding: 20px 0;
                }

                .widerruf-icon {
                    font-size: 48px;
                    margin-bottom: 20px;
                }

                .widerruf-step-content h2 {
                    color: #3C087E;
                    margin: 0 0 15px 0;
                    font-size: 24px;
                    font-weight: 600;
                }

                .widerruf-step-content p {
                    color: #555;
                    margin: 0 0 20px 0;
                    line-height: 1.6;
                    font-size: 16px;
                }

                .widerruf-warning-box {
                    background: #fff3cd;
                    border: 1px solid #ffeaa7;
                    border-radius: 8px;
                    padding: 15px;
                    margin: 20px 0;
                    text-align: left;
                    color: #856404;
                }

                .widerruf-final-warning {
                    background: #f8d7da;
                    border-color: #f5c6cb;
                    color: #721c24;
                }

                .widerruf-legal-info {
                    text-align: left;
                    background: #f8f9fa;
                    border-radius: 8px;
                    padding: 20px;
                    margin: 20px 0;
                }

                .widerruf-legal-info h3 {
                    color: #3C087E;
                    margin: 0 0 10px 0;
                    font-size: 16px;
                    font-weight: 600;
                }

                .widerruf-legal-info p {
                    margin: 0 0 15px 0;
                    font-size: 14px;
                    line-height: 1.5;
                    color: #666;
                }

                .widerruf-final-confirmation {
                    margin: 25px 0;
                }

                .widerruf-checkbox-label {
                    display: flex;
                    align-items: center;
                    cursor: pointer;
                    text-align: left;
                    font-size: 16px;
                    font-weight: 500;
                    color: #333;
                }

                .widerruf-checkbox-label input[type="checkbox"] {
                    margin-right: 12px;
                    transform: scale(1.2);
                }

                .widerruf-modal-footer {
                    padding: 20px 25px 25px;
                    border-top: 1px solid #eee;
                }

                .widerruf-progress-bar {
                    background: #e9ecef;
                    height: 4px;
                    border-radius: 2px;
                    margin-bottom: 20px;
                    overflow: hidden;
                }

                .widerruf-progress-fill {
                    background: #3C087E;
                    height: 100%;
                    border-radius: 2px;
                    transition: width 0.3s ease;
                }

                .widerruf-modal-actions {
                    display: flex;
                    gap: 12px;
                    justify-content: flex-end;
                }

                .widerruf-btn {
                    padding: 12px 24px;
                    border-radius: 6px;
                    font-size: 14px;
                    font-weight: 600;
                    cursor: pointer;
                    transition: all 0.2s;
                    text-decoration: none;
                    display: inline-flex;
                    align-items: center;
                    border: 2px solid transparent;
                    min-width: 100px;
                    justify-content: center;
                }

                .widerruf-btn-primary {
                    background: #3C087E;
                    color: white;
                    border-color: #3C087E;
                }

                .widerruf-btn-primary:hover:not(:disabled) {
                    background: #2d0660;
                    border-color: #2d0660;
                }

                .widerruf-btn-danger {
                    background: #dc3545;
                    color: white;
                    border-color: #dc3545;
                }

                .widerruf-btn-danger:hover:not(:disabled) {
                    background: #c82333;
                    border-color: #c82333;
                }

                .widerruf-btn-cancel,
                .widerruf-btn-back {
                    background: #6c757d;
                    color: white;
                    border-color: #6c757d;
                }

                .widerruf-btn-cancel:hover,
                .widerruf-btn-back:hover {
                    background: #5a6268;
                    border-color: #5a6268;
                }

                .widerruf-btn:disabled {
                    opacity: 0.6;
                    cursor: not-allowed;
                }

                @media (max-width: 768px) {
                    .widerruf-modal-container {
                        width: 95%;
                        margin: 10px;
                    }

                    .widerruf-modal-content {
                        padding: 0 20px;
                    }

                    .widerruf-modal-footer {
                        padding: 15px 20px 20px;
                    }

                    .widerruf-modal-actions {
                        flex-direction: column-reverse;
                        gap: 10px;
                    }

                    .widerruf-btn {
                        width: 100%;
                        justify-content: center;
                    }

                    .widerruf-step-content h2 {
                        font-size: 20px;
                    }

                    .widerruf-icon {
                        font-size: 40px;
                    }
                }
                </style>
            `;

            $('head').append(styles);
        }
    }

    // Initialisierung
    $(document).ready(function() {
        if ($('.widerruf-btn').length > 0 || $('.wr-persistent-btn').length > 0) {
            new ConfirmationModal();
        }
    });

})(jQuery);