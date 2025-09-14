/**
 * EU Button Validation Script
 * Validates checkout buttons for compliance with EU Consumer Rights Directive
 */
jQuery(document).ready(function($) {
    'use strict';

    // Configuration from PHP
    var config = window.widerrufsButtonValidation || {};
    var requiredTexts = config.requiredTexts || {};
    var language = config.language || 'en';
    var warningMessage = config.warning || 'Warning: Button must indicate payment obligation!';

    /**
     * Validate button text for EU compliance
     */
    function validateButtonText(buttonText) {
        if (!buttonText) return false;
        
        var text = buttonText.toLowerCase().trim();
        var languageTexts = requiredTexts[language] || requiredTexts['en'] || [];
        
        // Check if button text contains any of the required phrases
        for (var i = 0; i < languageTexts.length; i++) {
            if (text.indexOf(languageTexts[i].toLowerCase()) !== -1) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check all checkout buttons on the page
     */
    function checkCheckoutButtons() {
        var hasInvalidButton = false;
        var checkedButtons = [];
        
        // Common checkout button selectors
        var buttonSelectors = [
            '#place_order',
            '.wc-proceed-to-checkout',
            '[name="woocommerce_checkout_place_order"]',
            '.checkout-button',
            '.place-order button',
            '.place-order input[type="submit"]',
            '[data-order-button="true"]',
            // PayPal Express
            '#woo_pp_ec_button',
            '.paypal-button',
            // Stripe
            '#stripe-payment-request-button',
            '.stripe-button-el',
            // Amazon Pay
            '#amazon_payments_advanced_button',
            // Generic payment buttons
            '.payment-method input[type="submit"]',
            '.payment-method button[type="submit"]'
        ];

        buttonSelectors.forEach(function(selector) {
            $(selector).each(function() {
                var $button = $(this);
                var buttonText = $button.text() || $button.val() || $button.attr('value') || '';
                
                // Skip if already checked
                var buttonId = $button.attr('id') || $button.attr('name') || selector;
                if (checkedButtons.indexOf(buttonId) !== -1) return;
                checkedButtons.push(buttonId);
                
                if (buttonText && !validateButtonText(buttonText)) {
                    hasInvalidButton = true;
                    markButtonAsInvalid($button, buttonText);
                } else {
                    markButtonAsValid($button);
                }
            });
        });

        return !hasInvalidButton;
    }

    /**
     * Mark button as invalid and show warning
     */
    function markButtonAsInvalid($button, buttonText) {
        $button.addClass('eu-button-invalid');
        
        // Add warning tooltip
        if (!$button.next('.eu-button-warning').length) {
            var $warning = $('<div class="eu-button-warning">' + 
                '<span class="warning-icon">⚠️</span> ' + 
                warningMessage + 
                '<br><small>Aktueller Text: "' + buttonText + '"</small>' +
                '</div>');
            $button.after($warning);
        }
        
        // Prevent form submission
        $button.on('click.eu-validation', function(e) {
            e.preventDefault();
            alert(warningMessage);
            return false;
        });
    }

    /**
     * Mark button as valid
     */
    function markButtonAsValid($button) {
        $button.removeClass('eu-button-invalid');
        $button.next('.eu-button-warning').remove();
        $button.off('click.eu-validation');
    }

    /**
     * Auto-correct button text if possible
     */
    function autoCorrectButton($button) {
        var currentText = $button.text() || $button.val() || '';
        var correctedText = '';
        
        var corrections = requiredTexts[language] || requiredTexts['en'] || [];
        if (corrections.length > 0) {
            correctedText = corrections[0]; // Use first recommended text
        }
        
        if (correctedText) {
            if ($button.is('input')) {
                $button.val(correctedText);
            } else {
                $button.text(correctedText);
            }
            
            // Trigger change event
            $button.trigger('change');
            
            // Show success message
            showNotification('Button text corrected: "' + correctedText + '"', 'success');
        }
    }

    /**
     * Show notification message
     */
    function showNotification(message, type) {
        var $notification = $('<div class="eu-button-notification eu-' + type + '">' + message + '</div>');
        
        $('body').append($notification);
        
        setTimeout(function() {
            $notification.fadeOut(500, function() {
                $(this).remove();
            });
        }, 5000);
    }

    /**
     * Add CSS styles for validation
     */
    function addValidationStyles() {
        var styles = `
            <style id="eu-button-validation-styles">
            .eu-button-invalid {
                border: 2px solid #d63638 !important;
                background-color: #fef7f7 !important;
                animation: eu-button-shake 0.5s ease-in-out;
            }
            
            .eu-button-warning {
                background: #d63638;
                color: white;
                padding: 8px 12px;
                border-radius: 4px;
                margin-top: 8px;
                font-size: 12px;
                position: relative;
                z-index: 9999;
            }
            
            .eu-button-warning::before {
                content: '';
                position: absolute;
                top: -8px;
                left: 20px;
                width: 0;
                height: 0;
                border-left: 8px solid transparent;
                border-right: 8px solid transparent;
                border-bottom: 8px solid #d63638;
            }
            
            .warning-icon {
                font-size: 14px;
                margin-right: 4px;
            }
            
            .eu-button-notification {
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 12px 16px;
                border-radius: 4px;
                color: white;
                font-weight: 500;
                z-index: 10000;
                max-width: 300px;
                box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            }
            
            .eu-success { background: #00a32a; }
            .eu-error { background: #d63638; }
            .eu-warning { background: #dba617; }
            
            @keyframes eu-button-shake {
                0%, 100% { transform: translateX(0); }
                25% { transform: translateX(-5px); }
                75% { transform: translateX(5px); }
            }
            
            .eu-admin-warning {
                background: #fff3cd;
                border: 1px solid #ffeaa7;
                padding: 12px;
                border-radius: 4px;
                margin: 10px 0;
                color: #856404;
            }
            </style>
        `;
        
        if (!$('#eu-button-validation-styles').length) {
            $('head').append(styles);
        }
    }

    /**
     * Check for admin users and show additional warnings
     */
    function checkAdminWarnings() {
        // Only show warnings to admin users
        if (!$('body').hasClass('logged-in') || !$('body').hasClass('admin-bar')) {
            return;
        }

        var invalidButtons = $('.eu-button-invalid');
        if (invalidButtons.length > 0) {
            var $adminWarning = $('<div class="eu-admin-warning">' +
                '<strong>EU Compliance Warning (nur für Admins sichtbar):</strong><br>' +
                'Es wurden ' + invalidButtons.length + ' nicht-konforme Buttons gefunden. ' +
                'Diese entsprechen nicht der EU-Verbraucherrechte-Richtlinie 2011/83/EU Art. 8(2).' +
                '</div>');
            
            $('form.checkout, .woocommerce-checkout').first().prepend($adminWarning);
        }
    }

    /**
     * Monitor dynamic content changes
     */
    function observeButtonChanges() {
        if (window.MutationObserver) {
            var observer = new MutationObserver(function(mutations) {
                var shouldRecheck = false;
                
                mutations.forEach(function(mutation) {
                    if (mutation.type === 'childList' || mutation.type === 'characterData') {
                        shouldRecheck = true;
                    }
                });
                
                if (shouldRecheck) {
                    setTimeout(checkCheckoutButtons, 100);
                }
            });
            
            observer.observe(document.body, {
                childList: true,
                subtree: true,
                characterData: true
            });
        }
    }

    /**
     * Initialize validation
     */
    function initValidation() {
        addValidationStyles();
        
        // Initial check
        setTimeout(function() {
            checkCheckoutButtons();
            checkAdminWarnings();
        }, 500);
        
        // Check when WooCommerce updates checkout
        $(document).on('updated_checkout', function() {
            setTimeout(function() {
                checkCheckoutButtons();
                checkAdminWarnings();
            }, 100);
        });
        
        // Check when payment method changes
        $(document).on('change', 'input[name="payment_method"]', function() {
            setTimeout(checkCheckoutButtons, 100);
        });
        
        // Start observing for dynamic changes
        observeButtonChanges();
        
        // Periodic recheck for heavily dynamic sites
        setInterval(function() {
            checkCheckoutButtons();
        }, 5000);
    }

    // Start validation when DOM is ready
    initValidation();
    
    // Expose functions for testing/debugging
    window.euButtonValidation = {
        check: checkCheckoutButtons,
        validate: validateButtonText,
        config: config
    };
    
    // Log initialization for debugging
    console.log('EU Button Validation initialized for language:', language);
});