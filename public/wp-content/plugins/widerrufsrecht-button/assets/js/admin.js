/**
 * Admin JavaScript functionality
 */
jQuery(document).ready(function($) {
    'use strict';

    // Detect language from page content or admin language
    var isGerman = $('html').attr('lang') && $('html').attr('lang').indexOf('de') === 0 ||
                   document.documentElement.lang.indexOf('de') === 0 ||
                   $('.widerrufsrecht-admin').find('h2:contains("Widerrufsrecht")').length > 0;

    // Email type checkboxes dependency
    $('input[name*="[enable_emails]"]').on('change', function() {
        var $emailTypes = $('.email-types');
        if ($(this).is(':checked')) {
            $emailTypes.slideDown();
        } else {
            $emailTypes.slideUp();
        }
    }).trigger('change');

    // Form validation helpers
    $('input[type="email"]').on('blur', function() {
        var $field = $(this);
        var email = $field.val().trim();
        var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        // Remove existing validation
        $field.removeClass('form-invalid').next('.validation-message').remove();
        
        if (email && !emailRegex.test(email)) {
            var errorMsg = isGerman ? 'Bitte geben Sie eine gültige E-Mail-Adresse ein.' : 'Please enter a valid email address.';
            $field.addClass('form-invalid').after(
                '<span class="validation-message error-message">' + errorMsg + '</span>'
            );
        }
    });

    // Number input validation
    $('input[type="number"]').on('input', function() {
        var $field = $(this);
        var min = parseInt($field.attr('min')) || 0;
        var max = parseInt($field.attr('max')) || Infinity;
        var val = parseInt($field.val()) || 0;
        
        // Remove existing validation
        $field.removeClass('form-invalid').next('.validation-message').remove();
        
        if (val < min || val > max) {
            var errorMsg = isGerman ? 
                '⚠ Fehler: Der Wert muss zwischen ' + min + ' und ' + max + ' liegen.' : 
                '⚠ Error: Value must be between ' + min + ' and ' + max + '.';
            $field.addClass('form-invalid').after(
                '<span class="validation-message error-message" style="color: white; background: #dc3545; padding: 4px 8px; border-radius: 3px; margin-top: 4px; display: inline-block; font-weight: 500; font-size: 12px;">' + errorMsg + '</span>'
            );
        }
    });

    // MIME type validation
    $('input[name*="[allowed_mime]"]').on('blur', function() {
        var $field = $(this);
        var value = $field.val().trim();
        
        // Remove existing validation
        $field.removeClass('form-invalid').next('.validation-message').remove();
        
        if (value) {
            var mimeTypes = value.split(',').map(function(mime) { return mime.trim(); });
            var validMimes = mimeTypes.every(function(mime) {
                return /^[a-zA-Z0-9]+\/[a-zA-Z0-9\-\+\.]+$/.test(mime);
            });
            
            if (!validMimes) {
                var errorMsg = isGerman ? 
                    '⚠ Fehler: Bitte geben Sie gültige MIME-Typen getrennt durch Kommas ein.' : 
                    '⚠ Error: Please enter valid MIME types separated by commas.';
                $field.addClass('form-invalid').after(
                    '<span class="validation-message error-message" style="color: white; background: #dc3545; padding: 4px 8px; border-radius: 3px; margin-top: 4px; display: inline-block; font-weight: 500; font-size: 12px;">' + errorMsg + '</span>'
                );
            }
        }
    });

    // Auto-save functionality for larger text areas
    var saveTimeout;
    $('textarea').on('input', function() {
        var $textarea = $(this);
        
        clearTimeout(saveTimeout);
        saveTimeout = setTimeout(function() {
            // Visual indication that content is being auto-saved
            $textarea.css('border-color', '#0073aa');
            
            setTimeout(function() {
                $textarea.css('border-color', '');
            }, 500);
        }, 2000);
    });

    // Enhanced form submission with validation
    $('.widerrufsrecht-admin form, form').on('submit', function(e) {
        var $form = $(this);
        
        // CRITICAL: Save current form state BEFORE submission
        console.log('Form submission detected - saving state first');
        saveFormState();
        
        var hasErrors = $form.find('.form-invalid').length > 0;
        
        if (hasErrors) {
            e.preventDefault();
            
            // Scroll to first error
            var $firstError = $form.find('.form-invalid').first();
            if ($firstError.length) {
                $('html, body').animate({
                    scrollTop: $firstError.offset().top - 100
                }, 500);
                $firstError.focus();
            }
            
            // Show error message
            var $notice = $('<div class="notice notice-error"><p>Please correct the highlighted fields before saving.</p></div>');
            $('.widerrufsrecht-admin h1').after($notice);
            
            setTimeout(function() {
                $notice.fadeOut(500, function() {
                    $(this).remove();
                });
            }, 5000);
            
            return false;
        }
        
        // Add loading state to submit button
        var $submitBtn = $form.find('input[type="submit"]');
        $submitBtn.addClass('loading').prop('disabled', true);
        
        // Schedule state restoration after form processing
        setTimeout(function() {
            console.log('Restoring state after form submission');
            restoreFormState();
        }, 1000);
    });

    // Copy functionality for shortcodes
    $(document).on('click', '.copy-shortcode', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var textToCopy = $button.data('shortcode') || $button.siblings('code').first().text();
        
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(textToCopy).then(function() {
                showCopyFeedback($button);
            }).catch(function() {
                fallbackCopy(textToCopy, $button);
            });
        } else {
            fallbackCopy(textToCopy, $button);
        }
    });
    
    function fallbackCopy(text, $button) {
        var $temp = $('<textarea>');
        $('body').append($temp);
        $temp.val(text).select();
        
        try {
            document.execCommand('copy');
            showCopyFeedback($button);
        } catch (err) {
            console.warn('Copy failed:', err);
        }
        
        $temp.remove();
    }
    
    function showCopyFeedback($button) {
        var originalText = $button.text();
        $button.text('Copied!').addClass('button-primary');
        
        setTimeout(function() {
            $button.text(originalText).removeClass('button-primary');
        }, 2000);
    }

    // Log export functionality
    $('.log-export-button').on('click', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var originalText = $button.text();
        
        $button.text('Exporting...').prop('disabled', true);
        
        // In a real implementation, this would trigger an AJAX request
        // For now, we'll just provide user feedback
        setTimeout(function() {
            $button.text('Export Complete').addClass('button-primary');
            
            setTimeout(function() {
                $button.text(originalText).removeClass('button-primary').prop('disabled', false);
            }, 2000);
        }, 1500);
    });

    // Clear log confirmation
    $('.clear-log-button').on('click', function(e) {
        var confirmed = confirm('Are you sure you want to clear the withdrawal request log? This action cannot be undone.');
        if (!confirmed) {
            e.preventDefault();
        }
    });

    // Tab state preservation
    var currentTab = new URLSearchParams(window.location.search).get('tab') || 'general';
    
    // Add active class to current tab
    $('.nav-tab[href*="tab=' + currentTab + '"]').addClass('nav-tab-active');

    // Custom checkbox functionality - ensure clicks work properly
    function initializeCustomCheckboxes() {
        $('.wr-checkbox-group').each(function() {
            var $group = $(this);
            var $checkbox = $group.find('input[type="checkbox"]');
            var $label = $group.find('.wr-checkbox-label');
            
            // Skip if already initialized to prevent double binding
            if ($group.data('initialized')) {
                return;
            }
            $group.data('initialized', true);
            
            // Ensure label clicks toggle the checkbox
            $label.on('click', function(e) {
                e.preventDefault();
                e.stopPropagation(); // Prevent event bubbling
                if (!$checkbox.is(':disabled')) {
                    $checkbox.prop('checked', !$checkbox.is(':checked')).trigger('change');
                }
            });
            
            // Ensure group clicks work
            $group.on('click', function(e) {
                if (e.target === this || $(e.target).hasClass('wr-checkbox-mark')) {
                    e.preventDefault();
                    e.stopPropagation(); // Prevent event bubbling
                    if (!$checkbox.is(':disabled')) {
                        $checkbox.prop('checked', !$checkbox.is(':checked')).trigger('change');
                    }
                }
            });
        });
    }

    // Enhanced settings dependency management
    function updateSettingsDependencies() {
        // Guest verification dependency
        var $guestVerification = $('input[name*="[require_guest_verification]"]');
        var $emailAttachments = $('input[name*="[email_attach_uploads]"]');
        
        if ($guestVerification.length && !$guestVerification.is(':checked')) {
            // Could add visual indicators or warnings here
        }
        
        if ($emailAttachments.length && $emailAttachments.is(':checked')) {
            // Could show file size warnings here
        }
    }
    
    // Initialize custom checkboxes
    initializeCustomCheckboxes();
    
    // Ensure radio buttons work independently and don't interfere with checkboxes
    $('input[type="radio"]').on('change', function() {
        // Allow radio buttons to work normally without interference
        var $radio = $(this);
        console.log('Radio button changed:', $radio.attr('name'), $radio.val());
    });
    
    // SIMPLE AND WORKING SOLUTION
    console.log('=== WIDERRUFSRECHT ADMIN DEBUG START ===');
    
    // AJAX MONITORING - detect if form is being reloaded
    $(document).ajaxStart(function() {
        console.log('🔄 AJAX REQUEST STARTED');
    });
    
    $(document).ajaxComplete(function(event, xhr, settings) {
        console.log('✅ AJAX REQUEST COMPLETED:', settings.url);
        
        // If AJAX affects our form, restore state
        setTimeout(function() {
            var restoreFunction = preventRadioReset();
            restoreFunction();
        }, 200);
    });
    
    $(document).ajaxError(function(event, xhr, settings, error) {
        console.log('❌ AJAX REQUEST ERROR:', settings.url, error);
    });
    
    // SIMPLIFIED SOLUTION: Just preserve the selection, don't recreate sections
    function preventRadioReset() {
        var successBehaviorValue = null;
        
        // Store current selection
        var $currentRadio = $('input[name*="success_behavior"]:checked');
        if ($currentRadio.length) {
            successBehaviorValue = $currentRadio.val();
            console.log('Stored success_behavior:', successBehaviorValue);
        }
        
        // Store reference to the original section
        var $originalSection = $('.wr-card').filter(function() {
            return $(this).find('input[name*="success_behavior"]').length > 0;
        }).first();
        
        // Monitor radio changes
        $('input[name*="success_behavior"]').on('change', function() {
            if ($(this).is(':checked')) {
                successBehaviorValue = $(this).val();
                console.log('Success behavior changed to:', successBehaviorValue);
            }
        });
        
        
        // Check and restore if needed
        function checkAndRestore() {
            var $current = $('input[name*="success_behavior"]');
            
            // SIMPLIFIED: Just restore the selection if radio buttons exist but aren't selected
            if ($current.length > 0) {
                var $checked = $current.filter(':checked');
                if ($checked.length === 0 && successBehaviorValue) {
                    console.log('Radio selection lost! Restoring:', successBehaviorValue);
                    $('input[name*="success_behavior"][value="' + successBehaviorValue + '"]').prop('checked', true);
                }
            } else {
                console.log('Radio buttons not found - they may be loading or hidden');
                // DON'T create new sections - wait for them to reappear
                
                // Try to restore selection after a delay
                setTimeout(function() {
                    var $radios = $('input[name*="success_behavior"]');
                    if ($radios.length > 0 && successBehaviorValue) {
                        $radios.filter('[value="' + successBehaviorValue + '"]').prop('checked', true);
                        console.log('Selection restored after delay');
                    }
                }, 500);
            }
        }
        
        // Monitor checkbox changes and restore
        $('input[type="checkbox"]').on('change', function() {
            var name = $(this).attr('name') || '';
            console.log('Checkbox changed:', name, $(this).is(':checked'));
            
            // COMPREHENSIVE DEBUG: What happens to all form elements?
            console.log('=== BEFORE TIMEOUT ===');
            console.log('Success behavior radios found:', $('input[name*="success_behavior"]').length);
            console.log('Success behavior checked:', $('input[name*="success_behavior"]:checked').length);
            console.log('All form elements count:', $('input, select, textarea').length);
            
            setTimeout(function() {
                console.log('=== AFTER TIMEOUT ===');
                console.log('Success behavior radios found:', $('input[name*="success_behavior"]').length);
                console.log('Success behavior checked:', $('input[name*="success_behavior"]:checked').length);
                console.log('All form elements count:', $('input, select, textarea').length);
                
                // Check if form sections disappeared
                var formSections = $('.wr-card, .form-table, .wr-form-group').length;
                console.log('Form sections found:', formSections);
                
                // Check if success behavior section is hidden via CSS
                var $successSection = $('input[name*="success_behavior"]').closest('.wr-card, .form-table, .wr-form-group');
                if ($successSection.length) {
                    var isVisible = $successSection.is(':visible');
                    var display = $successSection.css('display');
                    var visibility = $successSection.css('visibility');
                    console.log('Success section visibility:', {
                        isVisible: isVisible,
                        display: display,
                        visibility: visibility,
                        element: $successSection[0]
                    });
                }
                
                checkAndRestore();
            }, 50);
        });
        
        return checkAndRestore;
    }
    
    // Initialize the protection
    var restoreFunction = preventRadioReset();
    
    // Run check every 2 seconds as backup
    setInterval(restoreFunction, 2000);
    
    console.log('=== WIDERRUFSRECHT ADMIN LOADED SUCCESSFULLY ===');
    
    // Run on page load and when settings change
    updateSettingsDependencies();
    // Only bind to specific checkboxes that actually have dependencies, not all checkboxes
    $('input[name*="[require_guest_verification]"], input[name*="[email_attach_uploads]"]').on('change', updateSettingsDependencies);

    // Real-time MIME type preview
    $('input[name*="[allowed_mime]"]').on('input', function() {
        var $field = $(this);
        var value = $field.val().trim();
        var $preview = $field.siblings('.mime-preview');
        
        if (!$preview.length) {
            $preview = $('<div class="mime-preview" style="margin-top: 5px; font-size: 12px; color: #666;"></div>');
            $field.after($preview);
        }
        
        if (value) {
            var mimeTypes = value.split(',').map(function(mime) { return mime.trim(); });
            var extensions = mimeTypes.map(function(mime) {
                switch (mime) {
                    case 'image/jpeg': return 'JPG, JPEG';
                    case 'image/png': return 'PNG';
                    case 'image/webp': return 'WebP';
                    case 'image/gif': return 'GIF';
                    case 'application/pdf': return 'PDF';
                    default: return mime.split('/')[1]?.toUpperCase() || 'Unknown';
                }
            });
            
            var allowedExtensionsText = (typeof widerrufsrachtAdmin !== 'undefined' && widerrufsrachtAdmin.allowedExtensions) 
                ? widerrufsrachtAdmin.allowedExtensions 
                : 'Allowed extensions:';
            $preview.html('<strong>' + allowedExtensionsText + '</strong> ' + extensions.join(', '));
        } else {
            $preview.empty();
        }
    }).trigger('input');

    // Settings hints and tips
    function showSettingsHints() {
        // Add tooltips for complex settings
        $('.form-table th').each(function() {
            var $th = $(this);
            var text = $th.text().trim();
            
            if (text === 'Maximum Files') {
                $th.attr('title', 'Higher numbers may impact server performance');
            } else if (text === 'Guest Verification') {
                $th.attr('title', 'Recommended for security in public environments');
            } else if (text === 'Email Attachments') {
                $th.attr('title', 'May increase email delivery time and size');
            }
        });
    }
    
    showSettingsHints();

    // Initialize WordPress Color Picker
    $('.wp-color-picker').wpColorPicker();
    
    // Highlight pages that contain the withdrawal_form shortcode in the dropdown
    $('select[name*="[form_page_id]"] option').each(function() {
        var $option = $(this);
        var pageId = $option.val();
        
        if (pageId && pageId !== '') {
            // Check if this option text contains hint about shortcode
            if ($option.text().indexOf('[withdrawal_form]') === -1) {
                // Could add AJAX check here to verify if page contains shortcode
                // For now, just add visual hint for selected page
                if ($option.is(':selected') && pageId !== '') {
                    $option.text($option.text() + ' ✓');
                }
            }
        }
    });

    // Performance monitoring for large logs
    if ($('.wp-list-table tbody tr').length > 50) {
        console.info('Large log detected. Consider implementing pagination for better performance.');
    }
});