/**
 * Modern Online Withdrawal functionality for EU Directive 2023/2673 Article 11a
 */
(function($) {
    'use strict';

    $(document).ready(function() {
        initOnlineWithdrawal();
        initModernInteractions();
        initFileUpload();
        initWithdrawalCountdown();
    });

    function initOnlineWithdrawal() {
        // Add confirmation to withdrawal submit buttons
        $('.withdrawal-submit-btn').on('click', async function(e) {
            e.preventDefault();
            const confirmed = await showModernConfirmDialog(onlineWithdrawal.confirmMessage || 'Sind Sie sicher, dass Sie von diesem Vertrag zurücktreten möchten?');
            if (confirmed) {
                // If confirmed, submit the form
                $(this).closest('form').off('submit').submit();
            }
            return false;
        });

        // Add confirmation to withdrawal links in My Account orders
        $('a[href*="withdrawal"]').on('click', async function(e) {
            // Only add confirmation for withdrawal action links, not the withdrawal page itself
            if ($(this).attr('href').indexOf('order_id=') !== -1) {
                e.preventDefault();
                const confirmed = await showModernConfirmDialog(onlineWithdrawal.confirmMessage || 'Sind Sie sicher, dass Sie von diesem Vertrag zurücktreten möchten?');
                if (confirmed) {
                    // If confirmed, navigate to the URL
                    window.location.href = $(this).attr('href');
                }
                return false;
            }
        });

        // Handle form validation with modern styling
        $('.withdrawal-form').on('submit', function(e) {
            const form = $(this);
            const name = form.find('#customer_name').val().trim();
            const email = form.find('#customer_email').val().trim();

            if (!name || !email) {
                e.preventDefault();
                showModernError('Bitte füllen Sie alle Pflichtfelder aus.');
                return false;
            }

            // Email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                showModernError('Bitte geben Sie eine gültige E-Mail-Adresse ein.');
                return false;
            }
        });

        // Add loading state to form buttons
        $('.withdrawal-form').on('submit', function() {
            const button = $(this).find('.withdrawal-submit-btn');
            showButtonLoading(button);
            
            // Re-enable after 5 seconds as fallback
            setTimeout(function() {
                hideButtonLoading(button);
            }, 5000);
        });
    }

    function initModernInteractions() {
        // Smooth scroll to form
        $('a[href*="#withdrawal-form"]').on('click', function(e) {
            e.preventDefault();
            const target = $('.online-withdrawal-form');
            if (target.length) {
                $('html, body').animate({
                    scrollTop: target.offset().top - 50
                }, 500);
            }
        });

        // Add hover effects to buttons
        $('.withdrawal-submit-btn, .shop_table .button').hover(
            function() {
                $(this).addClass('hover-effect');
            },
            function() {
                $(this).removeClass('hover-effect');
            }
        );

        // Input focus effects
        $('.withdrawal-form input[type="text"], .withdrawal-form input[type="email"]').on('focus blur', function() {
            $(this).parent().toggleClass('focused');
        });
    }

    function showModernConfirmDialog(message) {
        return new Promise((resolve) => {
            // Create modern confirmation dialog
            const overlay = $('<div class="modern-dialog-overlay"></div>');
            const dialog = $(`
                <div class="modern-dialog">
                    <div class="modern-dialog-content">
                        <h3>Widerruf bestätigen</h3>
                        <p>${message}</p>
                        <div class="modern-dialog-buttons">
                            <button class="modern-btn modern-btn-secondary" data-action="cancel">Abbrechen</button>
                            <button class="modern-btn modern-btn-primary" data-action="confirm">Bestätigen</button>
                        </div>
                    </div>
                </div>
            `);

            // Add styles
            if (!$('#modern-dialog-styles').length) {
                const styles = `
                    <style id="modern-dialog-styles">
                    .modern-dialog-overlay {
                        position: fixed;
                        top: 0; left: 0; right: 0; bottom: 0;
                        background: rgba(0, 0, 0, 0.6);
                        z-index: 99999;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        backdrop-filter: blur(4px);
                        animation: fadeIn 0.3s ease;
                    }
                    @keyframes fadeIn {
                        from { opacity: 0; }
                        to { opacity: 1; }
                    }
                    .modern-dialog {
                        background: white;
                        border-radius: 16px;
                        max-width: 500px;
                        width: 90%;
                        max-height: 80vh;
                        box-shadow: 0 25px 80px rgba(0, 0, 0, 0.3);
                        animation: dialogSlideIn 0.3s ease;
                        overflow: hidden;
                    }
                    @keyframes dialogSlideIn {
                        from { opacity: 0; transform: translateY(-50px) scale(0.95); }
                        to { opacity: 1; transform: translateY(0) scale(1); }
                    }
                    .modern-dialog-content {
                        padding: 32px;
                        text-align: center;
                    }
                    .modern-dialog h3 {
                        margin: 0 0 20px 0;
                        color: #1e293b;
                        font-size: 22px;
                        font-weight: 600;
                    }
                    .modern-dialog p {
                        margin: 0 0 32px 0;
                        color: #475569;
                        line-height: 1.6;
                        font-size: 16px;
                    }
                    .modern-dialog-buttons {
                        display: flex;
                        gap: 16px;
                        justify-content: center;
                    }
                    .modern-btn {
                        padding: 12px 24px;
                        border-radius: 8px;
                        border: none;
                        font-weight: 600;
                        font-size: 16px;
                        cursor: pointer;
                        transition: all 0.2s ease;
                        min-width: 120px;
                    }
                    .modern-btn-secondary {
                        background: #f1f5f9;
                        color: #475569;
                    }
                    .modern-btn-secondary:hover {
                        background: #e2e8f0;
                        transform: translateY(-1px);
                    }
                    .modern-btn-primary {
                        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
                        color: white;
                    }
                    .modern-btn-primary:hover {
                        transform: translateY(-2px);
                        box-shadow: 0 8px 25px rgba(239, 68, 68, 0.4);
                    }
                    
                    /* Mobile responsive */
                    @media (max-width: 768px) {
                        .modern-dialog {
                            width: 95%;
                            margin: 20px;
                        }
                        .modern-dialog-content {
                            padding: 24px;
                        }
                        .modern-dialog h3 {
                            font-size: 20px;
                        }
                        .modern-dialog p {
                            font-size: 14px;
                        }
                        .modern-btn {
                            padding: 10px 20px;
                            font-size: 14px;
                            min-width: 100px;
                        }
                        .modern-dialog-buttons {
                            flex-direction: column-reverse;
                            gap: 12px;
                        }
                    }
                    </style>
                `;
                $('head').append(styles);
            }

            overlay.append(dialog);
            $('body').append(overlay);

            // Focus management
            dialog.find('.modern-btn-primary').focus();

            // Button event handlers
            dialog.find('[data-action]').on('click', function() {
                const action = $(this).data('action');
                overlay.fadeOut(200, function() {
                    overlay.remove();
                });
                resolve(action === 'confirm');
            });

            // Close on overlay click
            overlay.on('click', function(e) {
                if (e.target === overlay[0]) {
                    overlay.fadeOut(200, function() {
                        overlay.remove();
                    });
                    resolve(false);
                }
            });

            // Close on escape key
            $(document).on('keydown.modern-dialog', function(e) {
                if (e.key === 'Escape') {
                    overlay.fadeOut(200, function() {
                        overlay.remove();
                    });
                    $(document).off('keydown.modern-dialog');
                    resolve(false);
                }
            });
        });
    }

    function showModernNotification(message, type = 'error') {
        const icons = {
            'error': '⚠️',
            'success': '✅',
            'info': 'ℹ️'
        };
        
        // Create modern notification
        const notification = $(`
            <div class="modern-notification modern-${type}">
                <span class="modern-notification-icon">${icons[type] || '⚠️'}</span>
                <span class="modern-notification-message">${message}</span>
                <button class="modern-notification-close">×</button>
            </div>
        `);

        // Create success modal for important messages
        if (type === 'success') {
            return showSuccessModal(message);
        }

        // Add styles if not exists
        if (!$('#modern-notification-styles').length) {
            const styles = `
                <style id="modern-notification-styles">
                .modern-notification {
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: white;
                    border-radius: 12px;
                    padding: 16px 20px;
                    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
                    z-index: 10001;
                    display: flex;
                    align-items: center;
                    gap: 12px;
                    max-width: 400px;
                    border-left: 4px solid #ef4444;
                    animation: notificationSlideIn 0.3s ease;
                }
                @keyframes notificationSlideIn {
                    from { opacity: 0; transform: translateX(100%); }
                    to { opacity: 1; transform: translateX(0); }
                }
                .modern-notification-icon {
                    font-size: 20px;
                }
                .modern-notification-message {
                    flex: 1;
                    color: #374151;
                    font-weight: 500;
                }
                .modern-notification-close {
                    background: none;
                    border: none;
                    font-size: 20px;
                    color: #9ca3af;
                    cursor: pointer;
                    padding: 0;
                    width: 24px;
                    height: 24px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }
                .modern-notification-close:hover {
                    color: #374151;
                }
                </style>
            `;
            $('head').append(styles);
        }

        $('body').append(notification);

        // Auto-remove after 5 seconds
        setTimeout(() => notification.remove(), 5000);

        // Manual close
        notification.find('.modern-notification-close').on('click', () => notification.remove());
    }

    function showSuccessModal(message) {
        return new Promise((resolve) => {
            // Create success modal
            const overlay = $('<div class="modern-success-overlay"></div>');
            const modal = $(`
                <div class="modern-success-modal">
                    <div class="modern-success-content">
                        <div class="modern-success-icon">
                            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                <polyline points="22,4 12,14.01 9,11.01"></polyline>
                            </svg>
                        </div>
                        <h3>Widerruf erfolgreich!</h3>
                        <p>${message}</p>
                        <button class="modern-success-btn" data-action="ok">OK</button>
                    </div>
                </div>
            `);

            // Add styles for success modal
            if (!$('#modern-success-styles').length) {
                const successStyles = `
                    <style id="modern-success-styles">
                    .modern-success-overlay {
                        position: fixed;
                        top: 0; left: 0; right: 0; bottom: 0;
                        background: rgba(0, 0, 0, 0.6);
                        z-index: 99999;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        backdrop-filter: blur(4px);
                        animation: fadeIn 0.4s ease;
                    }
                    .modern-success-modal {
                        background: white;
                        border-radius: 20px;
                        max-width: 450px;
                        width: 90%;
                        box-shadow: 0 30px 100px rgba(0, 0, 0, 0.3);
                        animation: successSlideIn 0.5s ease;
                        overflow: hidden;
                    }
                    @keyframes successSlideIn {
                        from { 
                            opacity: 0; 
                            transform: translateY(-60px) scale(0.9); 
                        }
                        to { 
                            opacity: 1; 
                            transform: translateY(0) scale(1); 
                        }
                    }
                    .modern-success-content {
                        padding: 48px 32px;
                        text-align: center;
                    }
                    .modern-success-icon {
                        width: 80px;
                        height: 80px;
                        margin: 0 auto 24px;
                        background: linear-gradient(135deg, #10b981, #059669);
                        border-radius: 50%;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        color: white;
                        animation: iconPulse 0.6s ease;
                    }
                    @keyframes iconPulse {
                        0% { transform: scale(0.8); opacity: 0; }
                        50% { transform: scale(1.1); }
                        100% { transform: scale(1); opacity: 1; }
                    }
                    .modern-success-modal h3 {
                        margin: 0 0 16px 0;
                        color: #1f2937;
                        font-size: 24px;
                        font-weight: 700;
                    }
                    .modern-success-modal p {
                        margin: 0 0 32px 0;
                        color: #6b7280;
                        line-height: 1.6;
                        font-size: 16px;
                    }
                    .modern-success-btn {
                        background: linear-gradient(135deg, #10b981, #059669);
                        color: white;
                        border: none;
                        padding: 14px 32px;
                        border-radius: 12px;
                        font-size: 16px;
                        font-weight: 600;
                        cursor: pointer;
                        transition: all 0.3s ease;
                        min-width: 120px;
                    }
                    .modern-success-btn:hover {
                        transform: translateY(-2px);
                        box-shadow: 0 10px 30px rgba(16, 185, 129, 0.4);
                    }
                    
                    /* Mobile responsive */
                    @media (max-width: 768px) {
                        .modern-success-modal {
                            width: 95%;
                            margin: 20px;
                        }
                        .modern-success-content {
                            padding: 36px 24px;
                        }
                        .modern-success-icon {
                            width: 70px;
                            height: 70px;
                        }
                        .modern-success-modal h3 {
                            font-size: 22px;
                        }
                        .modern-success-modal p {
                            font-size: 14px;
                        }
                        .modern-success-btn {
                            padding: 12px 28px;
                            font-size: 14px;
                        }
                    }
                    </style>
                `;
                $('head').append(successStyles);
            }

            overlay.append(modal);
            $('body').append(overlay);

            // Focus management
            modal.find('.modern-success-btn').focus();

            // Button event handler
            modal.find('[data-action="ok"]').on('click', function() {
                overlay.fadeOut(300, function() {
                    overlay.remove();
                });
                resolve();
            });

            // Close on overlay click
            overlay.on('click', function(e) {
                if (e.target === overlay[0]) {
                    overlay.fadeOut(300, function() {
                        overlay.remove();
                    });
                    resolve();
                }
            });

            // Close on escape key
            $(document).on('keydown.success-modal', function(e) {
                if (e.key === 'Escape') {
                    overlay.fadeOut(300, function() {
                        overlay.remove();
                    });
                    $(document).off('keydown.success-modal');
                    resolve();
                }
            });

            // Auto-close after 10 seconds (longer for success messages)
            setTimeout(() => {
                if (overlay.is(':visible')) {
                    overlay.fadeOut(300, function() {
                        overlay.remove();
                    });
                    resolve();
                }
            }, 10000);
        });
    }

    // Legacy function for compatibility
    function showModernError(message) {
        return showModernNotification(message, 'error');
    }

    // Global function for other scripts to use
    window.showWithdrawalSuccess = function(message) {
        return showModernNotification(message, 'success');
    };

    function showButtonLoading(button) {
        const originalText = button.text();
        button.prop('disabled', true)
              .data('original-text', originalText)
              .text('Wird verarbeitet...')
              .addClass('loading');
    }

    function hideButtonLoading(button) {
        const originalText = button.data('original-text');
        button.prop('disabled', false)
              .text(originalText)
              .removeClass('loading');
    }

    function initFileUpload() {
        const uploadZone = $('#upload-zone');
        const fileInput = $('#file-input');
        const uploadedFiles = $('#uploaded-files');
        let selectedFiles = [];

        // Ensure elements exist
        if (!uploadZone.length || !fileInput.length) {
            console.log('Upload elements not found');
            return;
        }

        // File input change
        fileInput.on('change', function(e) {
            console.log('File input changed', e.target.files); // Debug log
            handleFiles(e.target.files);
            // Clear input so same file can be selected again
            $(this).val('');
        });

        // Drag and drop functionality
        uploadZone.on('dragover dragenter', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).addClass('drag-over');
        });

        uploadZone.on('dragleave', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('drag-over');
        });

        uploadZone.on('drop', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('drag-over');
            
            const files = e.originalEvent.dataTransfer.files;
            handleFiles(files);
        });

        function handleFiles(files) {
            Array.from(files).forEach(file => {
                if (validateFile(file)) {
                    selectedFiles.push(file);
                    displayFile(file);
                }
            });
        }

        function validateFile(file) {
            const maxSize = 5 * 1024 * 1024; // 5MB
            const allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];

            if (file.size > maxSize) {
                showModernError('Datei zu groß. Maximum: 5MB');
                return false;
            }

            if (!allowedTypes.includes(file.type)) {
                showModernError('Dateityp nicht erlaubt. Erlaubt: PDF, JPG, PNG');
                return false;
            }

            return true;
        }

        function displayFile(file) {
            const fileId = Date.now() + '_' + Math.random().toString(36).substr(2, 9);
            const fileSize = formatFileSize(file.size);
            const fileIcon = getFileIcon(file.type);

            const fileItem = $(`
                <div class="file-item" data-file-id="${fileId}">
                    <div class="file-info">
                        <span class="file-icon">${fileIcon}</span>
                        <div class="file-details">
                            <span class="file-name">${file.name}</span>
                            <span class="file-size">${fileSize}</span>
                        </div>
                    </div>
                    <button type="button" class="file-remove" onclick="removeFile('${fileId}')">×</button>
                </div>
            `);

            uploadedFiles.append(fileItem);
        }

        function getFileIcon(fileType) {
            if (fileType === 'application/pdf') return '📄';
            if (fileType.startsWith('image/')) return '🖼️';
            return '📄';
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        // Make removeFile globally accessible
        window.removeFile = function(fileId) {
            // Remove from selectedFiles array
            const fileItem = $(`.file-item[data-file-id="${fileId}"]`);
            const fileName = fileItem.find('.file-name').text();
            selectedFiles = selectedFiles.filter(file => file.name !== fileName);
            
            // Remove from DOM
            fileItem.remove();
        };
    }

    function initWithdrawalCountdown() {
        // Find all withdrawal countdown elements
        $('.withdrawal-countdown').each(function() {
            const $element = $(this);
            const deadlineTimestamp = $element.data('deadline');
            
            if (!deadlineTimestamp) {
                return;
            }

            // Update countdown every second
            const updateCountdown = () => {
                const now = Math.floor(Date.now() / 1000);
                const remaining = deadlineTimestamp - now;
                
                if (remaining <= 0) {
                    // Time expired - show red warning
                    const $container = $element.closest('.online-withdrawal-form');
                    $container.addClass('withdrawal-expired');
                    
                    // Replace notice with expired message
                    const $notice = $container.find('.withdrawal-notice');
                    $notice.removeClass('withdrawal-notice').addClass('withdrawal-expired-notice');
                    $notice.html('<p><strong>⛔ Widerruf für diese Bestellung nicht mehr möglich!</strong></p>');
                    
                    // Hide form if exists
                    $container.find('.withdrawal-form').hide();
                    
                    // Clear interval
                    clearInterval(countdownInterval);
                } else {
                    // Calculate days, hours, minutes
                    const days = Math.floor(remaining / 86400);
                    const hours = Math.floor((remaining % 86400) / 3600);
                    const minutes = Math.floor((remaining % 3600) / 60);
                    const seconds = remaining % 60;
                    
                    let timeString = '';
                    if (days > 0) {
                        timeString = `${days} Tag${days !== 1 ? 'e' : ''}, ${hours} Stunde${hours !== 1 ? 'n' : ''}`;
                    } else if (hours > 0) {
                        timeString = `${hours} Stunde${hours !== 1 ? 'n' : ''}, ${minutes} Minute${minutes !== 1 ? 'n' : ''}`;
                    } else if (minutes > 0) {
                        timeString = `${minutes} Minute${minutes !== 1 ? 'n' : ''}, ${seconds} Sekunde${seconds !== 1 ? 'n' : ''}`;
                    } else {
                        timeString = `${seconds} Sekunde${seconds !== 1 ? 'n' : ''}`;
                    }
                    
                    // Update countdown display
                    $element.text(timeString);
                    
                    // Add warning class if less than 1 day remaining
                    if (days === 0 && hours < 24) {
                        $element.closest('.withdrawal-notice').addClass('withdrawal-warning');
                    }
                }
            };

            // Initial update
            updateCountdown();
            
            // Update every second
            const countdownInterval = setInterval(updateCountdown, 1000);
        });
    }

})(jQuery);