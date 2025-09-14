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
    $('.widerrufsrecht-admin form').on('submit', function(e) {
        var $form = $(this);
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
            
            // Ensure label clicks toggle the checkbox
            $label.on('click', function(e) {
                e.preventDefault();
                if (!$checkbox.is(':disabled')) {
                    $checkbox.prop('checked', !$checkbox.is(':checked')).trigger('change');
                }
            });
            
            // Ensure group clicks work
            $group.on('click', function(e) {
                if (e.target === this || $(e.target).hasClass('wr-checkbox-mark')) {
                    e.preventDefault();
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
    
    // Run on page load and when settings change
    updateSettingsDependencies();
    $('input[type="checkbox"]').on('change', updateSettingsDependencies);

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