/**
 * Deadline Validator für Widerrufsfrist
 * Client-side Validierung und dynamische Button-Updates
 */

(function($) {
    'use strict';

    class WithdrawalDeadlineValidator {
        constructor() {
            this.init();
        }

        init() {
            this.checkDeadlinesOnLoad();
            this.setupPeriodicCheck();
            this.setupButtonInterception();
        }

        /**
         * Prüft alle Widerrufsfristen beim Laden der Seite
         */
        checkDeadlinesOnLoad() {
            $('.widerruf-btn').each((index, button) => {
                this.validateButtonDeadline($(button));
            });
        }

        /**
         * Regelmäßige Prüfung alle 30 Sekunden
         */
        setupPeriodicCheck() {
            setInterval(() => {
                this.checkDeadlinesOnLoad();
            }, 30000); // 30 Sekunden
        }

        /**
         * Fängt Button-Klicks ab um Fristen zu validieren
         */
        setupButtonInterception() {
            $(document).on('click', '.widerruf-btn', (e) => {
                const $button = $(e.currentTarget);
                const orderId = $button.data('order_id') || this.extractOrderIdFromUrl($button.attr('href'));
                
                if (orderId && !this.isWithdrawalStillAllowed(orderId)) {
                    e.preventDefault();
                    this.showExpiredModal();
                    return false;
                }
            });
        }

        /**
         * Validiert einen einzelnen Button
         */
        validateButtonDeadline($button) {
            const orderId = $button.data('order_id') || this.extractOrderIdFromUrl($button.attr('href'));
            
            if (!orderId) {
                return;
            }

            // AJAX-Anfrage an Server für aktuelle Deadline-Prüfung
            $.ajax({
                url: widerrufsrechtData.apiUrl.replace('/request', '/validate-deadline'),
                method: 'POST',
                data: {
                    order_id: orderId,
                    _wpnonce: widerrufsrechtData.nonce
                },
                success: (response) => {
                    if (response.success) {
                        this.updateButtonState($button, response.data);
                    } else {
                        this.disableButton($button, response.data.message || 'Widerruf nicht mehr möglich');
                    }
                },
                error: () => {
                    // Bei Fehler Button erstmal aktiviert lassen
                    console.warn('Deadline validation failed for order:', orderId);
                }
            });
        }

        /**
         * Aktualisiert Button basierend auf Deadline-Status
         */
        updateButtonState($button, data) {
            const $container = $button.closest('.widerrufsrecht-thankyou-section, .widerrufsrecht-myaccount-section');
            
            // Entferne alle Urgency-Klassen
            $container.removeClass('widerruf-urgency-normal widerruf-urgency-warning widerruf-urgency-urgent widerruf-urgency-critical widerruf-urgency-expired');
            
            // Füge neue Urgency-Klasse hinzu
            if (data.urgency_level) {
                $container.addClass('widerruf-urgency-' + data.urgency_level);
            }

            // Update Button Text bei kritischen Fällen
            if (data.urgency_level === 'critical' || data.urgency_level === 'urgent') {
                const originalText = $button.data('original-text') || $button.text().replace(/^[🚨⚠️]\s*/, '').replace(/\s*\([^)]*\)$/, '');
                $button.data('original-text', originalText);
                
                const urgencyIcon = data.urgency_level === 'critical' ? '🚨' : '⚠️';
                const newText = `${urgencyIcon} ${originalText}`;
                
                if (data.remaining_time) {
                    $button.text(`${newText} (${data.remaining_time})`);
                } else {
                    $button.text(newText);
                }
            }

            // Update Countdown wenn vorhanden
            if (data.deadline && $('.countdown-display').length > 0) {
                $('.countdown-display').attr('data-deadline', data.deadline);
                $('.countdown-display').trigger('refresh-countdown');
            }
        }

        /**
         * Deaktiviert Button wenn Frist abgelaufen
         */
        disableButton($button, message) {
            const $container = $button.closest('.widerrufsrecht-thankyou-section, .widerrufsrecht-myaccount-section');
            
            $container.removeClass('widerruf-urgency-normal widerruf-urgency-warning widerruf-urgency-urgent widerruf-urgency-critical');
            $container.addClass('widerruf-urgency-expired');
            
            $button.prop('disabled', true);
            $button.addClass('disabled');
            $button.text('Widerrufsfrist abgelaufen');
            $button.attr('title', message);
            $button.css('cursor', 'not-allowed');
            
            // Entferne href um Link zu deaktivieren
            $button.removeAttr('href');
        }

        /**
         * Extrahiert Order ID aus URL
         */
        extractOrderIdFromUrl(url) {
            if (!url) return null;
            
            const match = url.match(/[?&]order_id=(\d+)/);
            return match ? parseInt(match[1], 10) : null;
        }

        /**
         * Client-side Check ob Widerruf noch erlaubt (Fallback)
         */
        isWithdrawalStillAllowed(orderId) {
            // Grundlegende Client-side Validierung
            // Server-side Validierung ist maßgeblich
            return true; // Immer true, da Server entscheidet
        }

        /**
         * Modal für abgelaufene Frist
         */
        showExpiredModal() {
            const modalHtml = `
                <div class="widerruf-expired-modal" style="
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: rgba(0,0,0,0.5);
                    z-index: 9999;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                ">
                    <div style="
                        background: white;
                        padding: 30px;
                        border-radius: 8px;
                        max-width: 500px;
                        margin: 20px;
                        text-align: center;
                        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
                    ">
                        <div style="font-size: 48px; margin-bottom: 20px;">⏰</div>
                        <h2 style="color: #dc3545; margin-bottom: 15px;">Widerrufsfrist abgelaufen</h2>
                        <p style="margin-bottom: 20px; line-height: 1.5;">
                            Die 14-tägige Widerrufsfrist für diese Bestellung ist leider abgelaufen.
                        </p>
                        <p style="margin-bottom: 25px; color: #666; font-size: 14px;">
                            Bei Fragen wenden Sie sich bitte an unseren Kundenservice.
                        </p>
                        <button class="widerruf-close-modal" style="
                            background: #007cba;
                            color: white;
                            border: none;
                            padding: 12px 24px;
                            border-radius: 4px;
                            cursor: pointer;
                            font-size: 16px;
                        ">
                            Verstanden
                        </button>
                    </div>
                </div>
            `;
            
            $('body').append(modalHtml);
            
            // Close Handler
            $('.widerruf-close-modal, .widerruf-expired-modal').on('click', function(e) {
                if (e.target === this) {
                    $('.widerruf-expired-modal').remove();
                }
            });
        }

        /**
         * Zeigt Warnung bei knapper Zeit
         */
        showUrgencyWarning(remainingHours) {
            if (remainingHours <= 1 && !sessionStorage.getItem('widerruf_final_warning_shown')) {
                this.showNotification(
                    '🚨 LETZTE CHANCE: Ihre Widerrufsfrist läuft in weniger als einer Stunde ab!',
                    'critical'
                );
                sessionStorage.setItem('widerruf_final_warning_shown', 'true');
            } else if (remainingHours <= 24 && !sessionStorage.getItem('widerruf_urgent_warning_shown')) {
                this.showNotification(
                    '⚠️ Ihre Widerrufsfrist läuft in weniger als 24 Stunden ab!',
                    'warning'
                );
                sessionStorage.setItem('widerruf_urgent_warning_shown', 'true');
            }
        }

        /**
         * Browser-Benachrichtigung anzeigen
         */
        showNotification(message, type = 'info') {
            // Toast Notification
            const toast = $(`
                <div class="widerruf-toast widerruf-toast-${type}" style="
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: ${type === 'critical' ? '#dc3545' : '#ffc107'};
                    color: ${type === 'critical' ? 'white' : '#212529'};
                    padding: 15px 20px;
                    border-radius: 6px;
                    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
                    z-index: 10000;
                    max-width: 350px;
                    font-weight: 600;
                ">
                    ${message}
                    <button style="
                        float: right;
                        background: none;
                        border: none;
                        color: inherit;
                        font-size: 18px;
                        cursor: pointer;
                        margin-left: 10px;
                        padding: 0;
                    ">&times;</button>
                </div>
            `);
            
            $('body').append(toast);
            
            // Auto-remove nach 10 Sekunden
            setTimeout(() => {
                toast.fadeOut(300, () => toast.remove());
            }, 10000);
            
            // Manual close
            toast.find('button').on('click', () => {
                toast.fadeOut(300, () => toast.remove());
            });

            // Browser Notification (wenn erlaubt)
            if ('Notification' in window && Notification.permission === 'granted') {
                new Notification('Widerrufsfrist läuft ab', {
                    body: message.replace(/[🚨⚠️]/g, ''),
                    icon: '/wp-content/plugins/widerrufsrecht-button/assets/images/warning-icon.png'
                });
            }
        }
    }

    // Initialisierung beim DOM-Ready
    $(document).ready(function() {
        if ($('.widerruf-btn').length > 0) {
            new WithdrawalDeadlineValidator();
        }
    });

})(jQuery);