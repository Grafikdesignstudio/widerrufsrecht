/**
 * Modal-System für Widerrufsrecht-Plugin
 * Minimale Implementierung für Kompatibilität
 */

(function($) {
    'use strict';
    
    if (typeof $ === 'undefined') {
        console.warn('jQuery not loaded for modal system');
        return;
    }
    
    window.WiderrufsrechtModal = {
        show: function(content, options) {
            // Placeholder für Modal-Funktionalität
            console.log('Modal show:', content);
        },
        
        hide: function() {
            // Placeholder für Modal-Hide
            console.log('Modal hide');
        }
    };
    
})(jQuery);