/**
 * Withdrawal form JavaScript with placeholder behavior and file upload functionality
 */
(function($) {
    'use strict';

    class WithdrawalForm {
        constructor() {
            this.maxFileSizeMB = withdrawalFormData?.maxFileSizeMB || 10;
            this.allowedMimes = withdrawalFormData?.allowedMimes || ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            this.errorMessages = withdrawalFormData?.errorMessages || {};
            this.strings = withdrawalFormData?.strings || {};
            
            this.init();
        }

        init() {
            this.initPlaceholderBehavior();
            this.initFileUploads();
            this.initFormValidation();
            this.bindEvents();
            this.setupAccessibility();
        }

        bindEvents() {
            const $form = $('.withdrawal-form');
            
            // Form submission
            $form.on('submit', this.handleFormSubmit.bind(this));
            
            // Real-time validation
            $form.on('input change', '.wr-input', this.validateField.bind(this));
            
            // Guest verification toggle
            $('#guest_order_id, #guest_billing_email').on('input', this.handleGuestVerification.bind(this));
        }

        initPlaceholderBehavior() {
            // Handle placeholder show/hide behavior on focus/blur
            $('.wr-input').each(function() {
                const $input = $(this);
                const placeholder = $input.attr('data-placeholder');
                
                if (placeholder) {
                    // Set initial placeholder
                    if (!$input.val()) {
                        $input.attr('placeholder', placeholder);
                    }
                    
                    // Focus event - hide placeholder
                    $input.on('focus', function() {
                        $(this).attr('placeholder', '');
                    });
                    
                    // Blur event - show placeholder if input is empty
                    $input.on('blur', function() {
                        if (!$(this).val().trim()) {
                            $(this).attr('placeholder', placeholder);
                        }
                    });
                }
            });
        }

        initFileUploads() {
            // Initialize three separate file upload controls
            for (let i = 1; i <= 3; i++) {
                this.initSingleFileUpload(i);
            }
        }

        initSingleFileUpload(index) {
            const fileInputId = `wr_image_${index}`;
            const previewId = `wr_preview_${index}`;
            const labelClass = '.wr-upload-btn';
            
            // Handle file selection
            $(`#${fileInputId}`).on('change', (e) => {
                this.handleFileSelect(e, index);
            });
            
            // Handle label click to trigger file input
            $(document).on('click', `label[for="${fileInputId}"]`, (e) => {
                e.preventDefault();
                $(`#${fileInputId}`).click();
            });
        }

        handleFileSelect(e, uploadIndex) {
            const file = e.target.files[0];
            const previewId = `wr_preview_${uploadIndex}`;
            const $preview = $(`#${previewId}`);
            
            if (!file) {
                this.clearFilePreview(uploadIndex);
                return;
            }

            // Validate file
            if (!this.validateFile(file)) {
                e.target.value = ''; // Clear the input
                this.clearFilePreview(uploadIndex);
                return;
            }

            // Show file preview
            this.showFilePreview(file, uploadIndex);
        }

        validateFile(file) {
            // Check file size
            const maxSizeBytes = this.maxFileSizeMB * 1024 * 1024;
            if (file.size > maxSizeBytes) {
                this.showError(
                    this.errorMessages.fileSize || 
                    `File size must not exceed ${this.maxFileSizeMB}MB.`
                );
                return false;
            }

            // Check file type
            if (!this.allowedMimes.includes(file.type)) {
                this.showError(
                    this.errorMessages.fileType || 
                    'Please upload only image files (JPG, PNG, GIF, WebP).'
                );
                return false;
            }

            return true;
        }

        showFilePreview(file, uploadIndex) {
            const previewId = `wr_preview_${uploadIndex}`;
            const $preview = $(`#${previewId}`);
            
            // Clear any existing content
            $preview.empty().removeClass('has-file');

            // Create preview content
            const $content = $(`
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div class="file-info" style="flex: 1;">
                        <div class="file-name" style="font-weight: 500; margin-bottom: 0.25rem;">${file.name}</div>
                        <div class="file-size" style="color: #666; font-size: 0.8rem;">${this.formatFileSize(file.size)}</div>
                    </div>
                    <button type="button" class="remove-file" data-upload-index="${uploadIndex}" 
                            style="margin-left: 1rem;" 
                            aria-label="Remove ${file.name}">
                        Remove
                    </button>
                </div>
            `);

            // Add image preview if it's an image
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const $img = $(`<img src="${e.target.result}" alt="${file.name}" style="max-width: 100px; max-height: 100px; border-radius: 4px; margin-right: 1rem;" />`);
                    $content.prepend($img);
                };
                reader.readAsDataURL(file);
            }

            $preview.append($content).addClass('has-file');

            // Bind remove button
            $preview.find('.remove-file').on('click', (e) => {
                e.preventDefault();
                this.removeFile(uploadIndex);
            });

            // Clear any previous errors
            this.clearErrors();

            // Announce to screen readers
            this.announce(`Image ${uploadIndex} selected: ${file.name}`);
        }

        clearFilePreview(uploadIndex) {
            const previewId = `wr_preview_${uploadIndex}`;
            const $preview = $(`#${previewId}`);
            
            $preview
                .removeClass('has-file')
                .html('<span style="color: #666; font-size: 0.9rem;">No file selected</span>');
        }

        removeFile(uploadIndex) {
            const fileInputId = `wr_image_${uploadIndex}`;
            
            // Clear the file input
            $(`#${fileInputId}`).val('');
            
            // Clear the preview
            this.clearFilePreview(uploadIndex);
            
            // Announce to screen readers
            this.announce(`Image ${uploadIndex} removed`);
        }

        initFormValidation() {
            // Initialize validation state
            this.updateSubmitButton();
        }

        setupAccessibility() {
            // Screen reader announcements
            this.$announcer = $('<div>', {
                'aria-live': 'polite',
                'aria-atomic': 'true',
                'class': 'sr-only'
            }).appendTo('body');
        }

        handleFormSubmit(e) {
            if (!this.validateForm()) {
                e.preventDefault();
                return false;
            }
            
            // Show loading state
            this.setSubmitLoading(true);
            
            // Form will submit normally with the file inputs
        }

        validateForm() {
            let isValid = true;
            const $form = $('.withdrawal-form');
            
            // Clear previous errors
            this.clearErrors();

            // Validate required fields
            $form.find('[required]').each((index, element) => {
                const $field = $(element);
                const value = $field.val().trim();
                
                if (!value) {
                    this.showFieldError($field, this.errorMessages.required || 'This field is required.');
                    isValid = false;
                }
            });

            // Validate email fields
            $form.find('input[type="email"]').each((index, element) => {
                const $field = $(element);
                const value = $field.val().trim();
                
                if (value && !this.isValidEmail(value)) {
                    this.showFieldError($field, this.errorMessages.invalidEmail || 'Please enter a valid email address.');
                    isValid = false;
                }
            });

            return isValid;
        }

        validateField(e) {
            const $field = $(e.target);
            const value = $field.val().trim();
            
            // Clear previous error
            this.clearFieldError($field);
            
            // Check if required field is empty
            if ($field.prop('required') && !value) {
                this.showFieldError($field, this.errorMessages.required || 'This field is required.');
                return false;
            }
            
            // Validate email
            if ($field.attr('type') === 'email' && value && !this.isValidEmail(value)) {
                this.showFieldError($field, this.errorMessages.invalidEmail || 'Please enter a valid email address.');
                return false;
            }
            
            this.updateSubmitButton();
            return true;
        }

        handleGuestVerification() {
            const orderId = $('#guest_order_id').val();
            const email = $('#guest_billing_email').val();
            
            if (orderId && this.isValidEmail(email)) {
                // Could add AJAX verification here if needed
                this.updateSubmitButton();
            }
        }

        showError(message) {
            const $messages = $('.form-messages');
            $messages.html(`
                <div class="form-message error" role="alert">
                    ${message}
                </div>
            `).show();

            // Scroll to error
            $('html, body').animate({
                scrollTop: $messages.offset().top - 100
            }, 300);

            // Announce to screen readers
            this.announce(message);
        }

        showFieldError($field, message) {
            const $wrField = $field.closest('.wr-field');
            $wrField.addClass('has-error');
            
            // Remove existing error message
            $wrField.find('.field-error').remove();
            
            // Add error message
            const $error = $(`<div class="field-error" role="alert">${message}</div>`);
            $wrField.append($error);
            
            // Add aria-describedby for accessibility
            const errorId = 'error-' + $field.attr('id');
            $error.attr('id', errorId);
            $field.attr('aria-describedby', errorId);
        }

        clearErrors() {
            $('.form-messages').hide().empty();
            this.clearAllFieldErrors();
        }

        clearFieldError($field) {
            const $wrField = $field.closest('.wr-field');
            $wrField.removeClass('has-error');
            $wrField.find('.field-error').remove();
            $field.removeAttr('aria-describedby');
        }

        clearAllFieldErrors() {
            $('.wr-field').removeClass('has-error');
            $('.field-error').remove();
            $('.wr-input').removeAttr('aria-describedby');
        }

        updateSubmitButton() {
            const $submitBtn = $('.submit-button');
            const isValid = this.isFormValid();
            
            $submitBtn.prop('disabled', !isValid);
        }

        isFormValid() {
            const $form = $('.withdrawal-form');
            let isValid = true;
            
            // Check required fields
            $form.find('[required]').each((index, element) => {
                const $field = $(element);
                const value = $field.val().trim();
                
                if (!value) {
                    isValid = false;
                    return false; // Break out of each loop
                }
            });
            
            // Check email validity
            $form.find('input[type="email"]').each((index, element) => {
                const $field = $(element);
                const value = $field.val().trim();
                
                if (value && !this.isValidEmail(value)) {
                    isValid = false;
                    return false;
                }
            });
            
            return isValid;
        }

        setSubmitLoading(loading) {
            const $submitBtn = $('.submit-button');
            
            if (loading) {
                $submitBtn
                    .prop('disabled', true)
                    .data('original-text', $submitBtn.text())
                    .text(this.strings.submitting || 'Submitting...');
                
                // Add loading class to form container
                $('.wr-form-container').addClass('loading');
            } else {
                $submitBtn
                    .prop('disabled', false)
                    .text($submitBtn.data('original-text') || 'Submit');
                
                // Remove loading class
                $('.wr-form-container').removeClass('loading');
            }
        }

        isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }

        formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        announce(message) {
            if (this.$announcer) {
                this.$announcer.text(message);
            }
        }
    }

    // Initialize when DOM is ready
    $(document).ready(function() {
        if ($('.withdrawal-form').length) {
            new WithdrawalForm();
        }
    });

    // Handle form submission errors (if redirected back with errors)
    $(window).on('load', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const error = urlParams.get('error');
        
        if (error) {
            $('.form-messages').html(`
                <div class="form-message error" role="alert">
                    ${decodeURIComponent(error)}
                </div>
            `).show();
        }
    });

})(jQuery);