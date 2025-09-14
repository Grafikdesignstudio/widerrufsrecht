/**
 * Countdown-Timer für Widerrufsfristen
 * Minimale Implementierung für Kompatibilität
 */

(function($) {
    'use strict';
    
    if (typeof $ === 'undefined') {
        console.warn('jQuery not loaded for countdown');
        return;
    }
    
    window.WiderrufsrechtCountdown = {
        init: function() {
            if (typeof countdownData === 'undefined') {
                return;
            }
            
            console.log('Countdown initialized for order:', countdownData.orderId);
            // Placeholder für Countdown-Funktionalität
        }
    };
    
    // Auto-Init
    $(document).ready(function() {
        window.WiderrufsrechtCountdown.init();
    });
    
})(jQuery);