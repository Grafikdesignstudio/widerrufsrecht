/**
 * Withdrawal form interactions and file uploads
 */
(function($) {
    'use strict';

    let uploadedFiles = [];
    const maxFiles = 5;
    const maxFileSize = 10 * 1024 * 1024; // 10MB
    const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];

    class WithdrawalForm {
        constructor() {
            this.init();
        }

        init() {
            this.bindEvents();
            this.initFileUpload();
            this.validateForm();
        }

        bindEvents() {
            $(document).on('submit', '.withdrawal-form', this.handleSubmit.bind(this));
            $(document).on('click', '.file-remove', this.removeFile.bind(this));
            $(document).on('change', '.withdrawal-form input, .withdrawal-form select, .withdrawal-form textarea', this.validateForm.bind(this));
        }

        initFileUpload() {
            const $dropZone = $('.file-drop-zone');
            const $fileInput = $('#file-uploads');

            if (!$dropZone.length || !$fileInput.length) {
                return;
            }

            // Drag and drop events
            $dropZone.on('dragover dragenter', function(e) {
                e.preventDefault();
                e.stopPropagation();
                $(this).addClass('drag-over');
            });

            $dropZone.on('dragleave dragend drop', function(e) {
                e.preventDefault();
                e.stopPropagation();
                $(this).removeClass('drag-over');
            });

            $dropZone.on('drop', (e) => {
                const files = e.originalEvent.dataTransfer.files;
                this.handleFiles(files);
            });

            // Click to select files
            $dropZone.on('click', function() {
                $fileInput.trigger('click');
            });

            // File input change
            $fileInput.on('change', (e) => {
                this.handleFiles(e.target.files);
                e.target.value = ''; // Clear input to allow same file again
            });
        }

        handleFiles(files) {
            Array.from(files).forEach(file => {
                if (uploadedFiles.length >= maxFiles) {
                    this.showError(withdrawalFormData.maxFilesError.replace('%d', maxFiles));
                    return;
                }

                if (!this.validateFile(file)) {
                    return;
                }

                uploadedFiles.push(file);
                this.displayFile(file);
            });

            this.updateFileCount();
        }

        validateFile(file) {
            if (file.size > maxFileSize) {
                this.showError(withdrawalFormData.fileSizeError.replace('%s', file.name));
                return false;
            }

            if (!allowedTypes.includes(file.type)) {
                this.showError(withdrawalFormData.fileTypeError.replace('%s', file.name));
                return false;
            }

            return true;
        }

        displayFile(file) {
            const fileId = 'file-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);
            const $preview = $('<div class="file-preview" data-file-id="' + fileId + '">');
            
            let previewContent = '';
            
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    $preview.find('.file-thumbnail').html(
                        '<img src="' + e.target.result + '" alt="' + file.name + '">'
                    );
                };
                reader.readAsDataURL(file);
                previewContent = '<div class="file-thumbnail"><div class="loading">...</div></div>';
            } else if (file.type === 'application/pdf') {
                previewContent = '<div class="file-thumbnail pdf-icon">📄</div>';
            }

            $preview.html(`
                ${previewContent}
                <div class="file-info">
                    <div class="file-name" title="${file.name}">${file.name}</div>
                    <div class="file-size">${this.formatFileSize(file.size)}</div>
                </div>
                <button type="button" class="file-remove" data-file-id="${fileId}" aria-label="${withdrawalFormData.removeFileText}">
                    <span aria-hidden="true">&times;</span>
                </button>
            `);

            $('.file-previews').append($preview);

            // Store file reference
            file._id = fileId;
        }

        removeFile(e) {
            e.preventDefault();
            const fileId = $(e.target).closest('[data-file-id]').data('file-id');
            
            // Remove from uploaded files array
            uploadedFiles = uploadedFiles.filter(file => file._id !== fileId);
            
            // Remove from DOM
            $(`.file-preview[data-file-id="${fileId}"]`).remove();
            
            this.updateFileCount();
        }

        updateFileCount() {
            $('.file-count').text(uploadedFiles.length);
            
            if (uploadedFiles.length >= maxFiles) {
                $('.file-drop-zone').addClass('max-files-reached');
            } else {
                $('.file-drop-zone').removeClass('max-files-reached');
            }
        }

        formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        validateForm() {
            const form = document.querySelector('.withdrawal-form');
            if (!form) return;

            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;

            requiredFields.forEach(field => {
                const fieldContainer = field.closest('.form-field');
                
                if (!field.value.trim()) {
                    isValid = false;
                    fieldContainer?.classList.add('error');
                } else {
                    fieldContainer?.classList.remove('error');
                }

                // Email validation
                if (field.type === 'email' && field.value && !this.isValidEmail(field.value)) {
                    isValid = false;
                    fieldContainer?.classList.add('error');
                }
            });

            const submitButton = form.querySelector('.submit-button');
            if (submitButton) {
                submitButton.disabled = !isValid;
            }

            return isValid;
        }

        isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }

        handleSubmit(e) {
            e.preventDefault();
            
            if (!this.validateForm()) {
                this.showError(withdrawalFormData.validationError);
                return;
            }

            const form = e.target;
            const formData = new FormData(form);
            const $submitButton = $(form).find('.submit-button');
            const originalText = $submitButton.text();

            // Add uploaded files to form data
            uploadedFiles.forEach((file, index) => {
                formData.append('uploaded_files[]', file);
            });

            // Show loading state
            $submitButton.prop('disabled', true).text(withdrawalFormData.submittingText);
            this.hideMessages();

            $.ajax({
                url: withdrawalFormData.ajaxUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: (response) => {
                    if (response.success) {
                        this.showSuccess(response.data.message);
                        form.reset();
                        uploadedFiles = [];
                        $('.file-previews').empty();
                        this.updateFileCount();
                        
                        // Scroll to success message
                        $('html, body').animate({
                            scrollTop: $('.form-messages').offset().top - 100
                        }, 500);
                    } else {
                        this.showError(response.data || withdrawalFormData.genericError);
                    }
                },
                error: (xhr, status, error) => {
                    console.error('Form submission error:', error);
                    this.showError(withdrawalFormData.genericError);
                },
                complete: () => {
                    $submitButton.prop('disabled', false).text(originalText);
                }
            });
        }

        showError(message) {
            this.hideMessages();
            const $messages = $('.form-messages');
            $messages.html(`
                <div class="form-message error" role="alert">
                    <strong>${withdrawalFormData.errorTitle}</strong> ${message}
                </div>
            `).show();
        }

        showSuccess(message) {
            this.hideMessages();
            const $messages = $('.form-messages');
            $messages.html(`
                <div class="form-message success" role="status">
                    <strong>${withdrawalFormData.successTitle}</strong> ${message}
                </div>
            `).show();
        }

        hideMessages() {
            $('.form-messages').hide().empty();
        }
    }

    // Initialize when DOM is ready
    $(document).ready(function() {
        new WithdrawalForm();
    });

    // Keyboard accessibility for file upload
    $(document).on('keydown', '.file-drop-zone', function(e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            $(this).trigger('click');
        }
    });

    // Form field animations
    $(document).on('focus', '.form-field input, .form-field textarea, .form-field select', function() {
        $(this).closest('.form-field').addClass('focused');
    });

    $(document).on('blur', '.form-field input, .form-field textarea, .form-field select', function() {
        const $field = $(this);
        const $container = $field.closest('.form-field');
        
        $container.removeClass('focused');
        
        if ($field.val()) {
            $container.addClass('has-value');
        } else {
            $container.removeClass('has-value');
        }
    });

})(jQuery);