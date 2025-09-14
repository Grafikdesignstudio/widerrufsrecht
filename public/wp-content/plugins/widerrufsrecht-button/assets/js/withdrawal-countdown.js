/**
 * Withdrawal Countdown JavaScript
 * Live-Countdown für Widerrufsfrist
 */

(function($) {
    'use strict';

    class WithdrawalCountdown {
        constructor() {
            this.countdowns = [];
            this.labels = widerrufsCountdown.labels || {};
            this.init();
        }

        init() {
            this.findCountdownElements();
            this.startCountdowns();
            
            // Update alle Sekunden
            setInterval(() => {
                this.updateAllCountdowns();
            }, 1000);
        }

        findCountdownElements() {
            $('.countdown-display').each((index, element) => {
                const $element = $(element);
                const deadline = $element.data('deadline');
                const orderId = $element.data('order-id');
                
                if (deadline && orderId) {
                    this.countdowns.push({
                        element: $element,
                        deadline: new Date(deadline),
                        orderId: orderId,
                        expired: false
                    });
                }
            });
        }

        startCountdowns() {
            this.countdowns.forEach(countdown => {
                this.updateCountdown(countdown);
            });
        }

        updateAllCountdowns() {
            this.countdowns.forEach(countdown => {
                if (!countdown.expired) {
                    this.updateCountdown(countdown);
                }
            });
        }

        updateCountdown(countdown) {
            const now = new Date();
            const difference = countdown.deadline - now;

            if (difference <= 0) {
                this.handleExpiredCountdown(countdown);
                return;
            }

            const timeUnits = this.calculateTimeUnits(difference);
            this.updateDisplay(countdown, timeUnits);
            this.updateUrgencyStatus(countdown, timeUnits);
        }

        calculateTimeUnits(difference) {
            const days = Math.floor(difference / (1000 * 60 * 60 * 24));
            const hours = Math.floor((difference % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((difference % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((difference % (1000 * 60)) / 1000);

            return { days, hours, minutes, seconds };
        }

        updateDisplay(countdown, timeUnits) {
            const orderId = countdown.orderId;
            
            $('#days-' + orderId).text(timeUnits.days);
            $('#hours-' + orderId).text(timeUnits.hours);
            $('#minutes-' + orderId).text(timeUnits.minutes);
            $('#seconds-' + orderId).text(timeUnits.seconds);

            // Labels aktualisieren (Singular/Plural)
            this.updateLabels(countdown, timeUnits);
        }

        updateLabels(countdown, timeUnits) {
            const orderId = countdown.orderId;
            const $container = countdown.element.closest('.widerruf-countdown-card');
            
            // Singular/Plural für deutsche Sprache
            $container.find('.countdown-item').each(function(index) {
                const $label = $(this).find('.countdown-label');
                const value = Object.values(timeUnits)[index];
                
                switch(index) {
                    case 0: // Tage
                        $label.text(value === 1 ? 'Tag' : 'Tage');
                        break;
                    case 1: // Stunden
                        $label.text(value === 1 ? 'Stunde' : 'Stunden');
                        break;
                    case 2: // Minuten
                        $label.text(value === 1 ? 'Minute' : 'Minuten');
                        break;
                    case 3: // Sekunden
                        $label.text(value === 1 ? 'Sekunde' : 'Sekunden');
                        break;
                }
            });
        }

        updateUrgencyStatus(countdown, timeUnits) {
            const $card = countdown.element.closest('.widerruf-countdown-card');
            const totalHours = (timeUnits.days * 24) + timeUnits.hours;
            
            // Entferne alle Urgency-Klassen
            $card.removeClass('countdown-urgent countdown-critical countdown-final');
            
            if (totalHours <= 1) {
                // Letzte Stunde - kritisch
                $card.addClass('countdown-final');
                this.showFinalWarning(countdown);
            } else if (totalHours <= 24) {
                // Letzte 24 Stunden - kritisch
                $card.addClass('countdown-critical');
            } else if (timeUnits.days <= 3) {
                // Letzte 3 Tage - urgent
                $card.addClass('countdown-urgent');
            }
        }

        showFinalWarning(countdown) {
            const $warning = countdown.element.siblings('.countdown-actions').find('.countdown-warning');
            
            if ($warning.length === 0) {
                const warningHtml = `
                    <div class="countdown-warning countdown-final-warning">
                        <strong>🚨 LETZTE CHANCE:</strong> Ihre Widerrufsfrist läuft in weniger als einer Stunde ab!
                    </div>
                `;
                countdown.element.siblings('.countdown-actions').prepend(warningHtml);
            } else {
                $warning.html('<strong>🚨 LETZTE CHANCE:</strong> Ihre Widerrufsfrist läuft in weniger als einer Stunde ab!');
                $warning.addClass('countdown-final-warning');
            }
        }

        handleExpiredCountdown(countdown) {
            countdown.expired = true;
            
            const $container = countdown.element.closest('.widerruf-countdown-container');
            const expiredHtml = `
                <div class="widerruf-expired-notice">
                    <div class="expired-icon">⏰</div>
                    <h3>Widerrufsfrist abgelaufen</h3>
                    <p>Die 14-tägige Widerrufsfrist für diese Bestellung ist abgelaufen.</p>
                    <p>Bei Fragen wenden Sie sich bitte an unseren Kundenservice.</p>
                </div>
            `;
            
            $container.html(expiredHtml);
            
            // Auch kompakte Anzeigen aktualisieren
            $('.widerruf-compact-countdown').each(function() {
                $(this).html('<span class="widerruf-expired">Abgelaufen</span>');
            });
        }
    }

    // Kompakte Countdown-Updates für Tabellen
    class CompactCountdown {
        constructor() {
            this.init();
        }

        init() {
            $('.widerruf-compact-countdown').each((index, element) => {
                const $element = $(element);
                // Hier könnten wir auch kompakte Countdowns implementieren
                // Erstmal statisch lassen für Performance
            });
        }
    }

    // Animation für kritische Zustände
    function addCriticalAnimations() {
        const style = document.createElement('style');
        style.textContent = `
            .countdown-urgent {
                animation: pulse-urgent 2s infinite;
            }
            
            .countdown-critical {
                animation: pulse-critical 1s infinite;
            }
            
            .countdown-final {
                animation: blink-final 0.5s infinite;
            }
            
            @keyframes pulse-urgent {
                0%, 100% { transform: scale(1); }
                50% { transform: scale(1.02); }
            }
            
            @keyframes pulse-critical {
                0%, 100% { 
                    box-shadow: 0 8px 25px rgba(220, 53, 69, 0.3);
                }
                50% { 
                    box-shadow: 0 12px 35px rgba(220, 53, 69, 0.5);
                }
            }
            
            @keyframes blink-final {
                0%, 50% { 
                    background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
                }
                51%, 100% { 
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                }
            }
            
            .countdown-final-warning {
                background: rgba(220, 53, 69, 0.95) !important;
                color: white !important;
                animation: shake 0.5s infinite;
            }
            
            @keyframes shake {
                0%, 100% { transform: translateX(0); }
                25% { transform: translateX(-5px); }
                75% { transform: translateX(5px); }
            }
            
            .widerruf-expired-notice {
                text-align: center;
                padding: 40px 20px;
                background: #f8f9fa;
                border-radius: 12px;
                color: #6c757d;
            }
            
            .expired-icon {
                font-size: 48px;
                margin-bottom: 15px;
            }
            
            .widerruf-expired-notice h3 {
                color: #495057;
                margin-bottom: 15px;
            }
            
            .widerruf-expired-notice p {
                margin-bottom: 10px;
                line-height: 1.5;
            }
        `;
        document.head.appendChild(style);
    }

    // Browser-Benachrichtigungen (optional)
    class NotificationManager {
        constructor() {
            this.permissionGranted = false;
            this.requestPermission();
        }

        requestPermission() {
            if ('Notification' in window) {
                if (Notification.permission === 'granted') {
                    this.permissionGranted = true;
                } else if (Notification.permission !== 'denied') {
                    Notification.requestPermission().then(permission => {
                        if (permission === 'granted') {
                            this.permissionGranted = true;
                        }
                    });
                }
            }
        }

        showWarning(message) {
            if (this.permissionGranted) {
                new Notification('Widerrufsfrist läuft ab', {
                    body: message,
                    icon: '/wp-content/plugins/widerrufsrecht-button/assets/images/warning-icon.png'
                });
            }
        }
    }

    // Initialisierung beim DOM-Ready
    $(document).ready(function() {
        // Countdown nur auf relevanten Seiten starten
        if ($('.countdown-display').length > 0) {
            addCriticalAnimations();
            new WithdrawalCountdown();
            
            // Optional: Browser-Benachrichtigungen
            if (window.location.href.includes('view-order')) {
                const notificationManager = new NotificationManager();
                
                // Warnung bei weniger als 24 Stunden
                setTimeout(() => {
                    const urgentCountdowns = $('.countdown-critical, .countdown-final');
                    if (urgentCountdowns.length > 0) {
                        notificationManager.showWarning('Ihre Widerrufsfrist läuft bald ab!');
                    }
                }, 5000); // Nach 5 Sekunden prüfen
            }
        }
        
        // Kompakte Countdowns für Tabellen
        if ($('.widerruf-compact-countdown').length > 0) {
            new CompactCountdown();
        }
    });

    // Visibility API - Countdown pausieren wenn Tab nicht sichtbar
    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'visible') {
            // Tab wieder sichtbar - Countdowns neu initialisieren
            $('.countdown-display').each(function() {
                // Refresh der Anzeige
                $(this).trigger('refresh-countdown');
            });
        }
    });

})(jQuery);