/**
 * Admin JavaScript functionality
 */
jQuery(document).ready(function($) {
    'use strict';

    // Tab functionality (fallback for browsers that don't support CSS-only tabs)
    $('.nav-tab-wrapper .nav-tab').on('click', function(e) {
        var href = $(this).attr('href');
        if (href.indexOf('#') === -1) {
            // Let normal navigation work for our server-side tabs
            return true;
        }
        
        e.preventDefault();
        
        // Remove active class from all tabs
        $('.nav-tab').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');
        
        // Hide all tab content
        $('.tab-content > div').hide();
        
        // Show selected tab content
        var target = $(this).attr('href');
        $(target).show();
    });

    // Email type checkboxes dependency
    $('input[name*="[enable_emails]"]').on('change', function() {
        var $emailTypes = $('.email-types');
        if ($(this).is(':checked')) {
            $emailTypes.show();
        } else {
            $emailTypes.hide();
        }
    }).trigger('change');

    // Form validation helpers
    $('input[type="email"]').on('blur', function() {
        var email = $(this).val();
        var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        if (email && !emailRegex.test(email)) {
            $(this).css('border-color', '#dc3545');
            if (!$(this).next('.email-error').length) {
                $(this).after('<span class="email-error" style="color: #dc3545; font-size: 12px; display: block;">Please enter a valid email address.</span>');
            }
        } else {
            $(this).css('border-color', '');
            $(this).next('.email-error').remove();
        }
    });

    // Number input validation
    $('input[type="number"]').on('input', function() {
        var $this = $(this);
        var min = parseInt($this.attr('min'));
        var max = parseInt($this.attr('max'));
        var val = parseInt($this.val());
        
        if (isNaN(val) || val < min || val > max) {
            $this.css('border-color', '#dc3545');
        } else {
            $this.css('border-color', '');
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

    // Confirmation for sensitive actions
    $('.delete-logs').on('click', function(e) {
        if (!confirm('Are you sure you want to clear the withdrawal request log? This action cannot be undone.')) {
            e.preventDefault();
        }
    });

    // Copy functionality for shortcodes
    $('.copy-shortcode').on('click', function(e) {
        e.preventDefault();
        
        var $this = $(this);
        var textToCopy = $this.data('shortcode') || $this.prev('code').text();
        
        if (navigator.clipboard) {
            navigator.clipboard.writeText(textToCopy).then(function() {
                $this.text('Copied!');
                setTimeout(function() {
                    $this.text('Copy');
                }, 2000);
            });
        } else {
            // Fallback for older browsers
            var $temp = $('<textarea>');
            $('body').append($temp);
            $temp.val(textToCopy).select();
            document.execCommand('copy');
            $temp.remove();
            
            $this.text('Copied!');
            setTimeout(function() {
                $this.text('Copy');
            }, 2000);
        }
    });
});