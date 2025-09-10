(function($) {
	'use strict';

	$(document).ready(function() {
		var $modal = $('.widerrufsrecht-modal');
		var $form = $('.widerrufsrecht-form');
		var $message = $('.widerrufsrecht-message');
		var $confirmModal = null;

		// Create confirmation modal HTML
		function createConfirmationModal() {
			var modalHtml = '<div class="widerrufsrecht-confirm-modal" style="display:none;" role="dialog" aria-labelledby="confirm-title" aria-modal="true">' +
				'<div class="widerrufsrecht-confirm-overlay"></div>' +
				'<div class="widerrufsrecht-confirm-content">' +
				'<h3 id="confirm-title">' + widerrufsrechtData.confirmHeadline + '</h3>' +
				'<div class="widerrufsrecht-confirm-body">' + widerrufsrechtData.confirmBody + '</div>' +
				'<div class="widerrufsrecht-confirm-buttons">' +
				'<button type="button" class="widerrufsrecht-confirm-btn widerrufsrecht-confirm-yes" aria-describedby="confirm-title">' + widerrufsrechtData.confirmText + '</button>' +
				'<button type="button" class="widerrufsrecht-confirm-btn widerrufsrecht-confirm-no">' + widerrufsrechtData.cancelText + '</button>' +
				'</div>' +
				'</div>' +
				'</div>';

			$('body').append(modalHtml);
			$confirmModal = $('.widerrufsrecht-confirm-modal');

			// Add CSS for confirmation modal
			var confirmStyles = '<style>' +
				'.widerrufsrecht-confirm-modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 999999; }' +
				'.widerrufsrecht-confirm-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); }' +
				'.widerrufsrecht-confirm-content { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); max-width: 500px; width: 90%; }' +
				'.widerrufsrecht-confirm-content h3 { margin: 0 0 15px; color: #333; font-size: 18px; }' +
				'.widerrufsrecht-confirm-body { margin-bottom: 25px; line-height: 1.6; color: #555; }' +
				'.widerrufsrecht-confirm-buttons { text-align: right; }' +
				'.widerrufsrecht-confirm-btn { margin-left: 10px; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: 600; }' +
				'.widerrufsrecht-confirm-yes { background: #d63638; color: #fff; }' +
				'.widerrufsrecht-confirm-yes:hover { background: #b32d2e; }' +
				'.widerrufsrecht-confirm-no { background: #f0f0f1; color: #3c434a; }' +
				'.widerrufsrecht-confirm-no:hover { background: #dcdcde; }' +
				'</style>';

			$('head').append(confirmStyles);
		}

		// Handle withdrawal button click
		$('.widerrufsrecht-button').on('click', function(e) {
			e.preventDefault();
			var $button = $(this);
			var productId = $button.data('product_id') || 0;
			var orderId = $button.data('order_id') || 0;

			if (orderId) {
				$form.find('input[name="order_id"]').val(orderId);
			}

			$modal.fadeIn();
			
			// Focus management for accessibility
			$modal.find('input[name="name"]').focus();
		});

		// Close modal handlers
		$('.widerrufsrecht-close').on('click', function() {
			$modal.fadeOut();
			resetForm();
		});

		$(window).on('click', function(e) {
			if ($(e.target).is($modal)) {
				$modal.fadeOut();
				resetForm();
			}
		});

		// Keyboard accessibility
		$(document).on('keydown', function(e) {
			if (e.keyCode === 27) { // Escape key
				if ($confirmModal && $confirmModal.is(':visible')) {
					closeConfirmModal();
				} else if ($modal.is(':visible')) {
					$modal.fadeOut();
					resetForm();
				}
			}
		});

		// Handle form submission with confirmation
		$form.on('submit', function(e) {
			e.preventDefault();

			var name = $form.find('input[name="name"]').val().trim();
			var email = $form.find('input[name="email"]').val().trim();

			if (!name || !email) {
				showMessage(widerrufsrechtData.requiredFieldsText, 'error');
				return;
			}

			if (!isValidEmail(email)) {
				showMessage(widerrufsrechtData.invalidEmailText, 'error');
				return;
			}

			// Create confirmation modal if it doesn't exist
			if (!$confirmModal) {
				createConfirmationModal();
			}

			// Show confirmation modal
			$confirmModal.fadeIn();
			$confirmModal.find('.widerrufsrecht-confirm-yes').focus();

			// Handle confirmation buttons
			$confirmModal.find('.widerrufsrecht-confirm-yes').off('click').on('click', function() {
				closeConfirmModal();
				submitWithdrawal();
			});

			$confirmModal.find('.widerrufsrecht-confirm-no').off('click').on('click', function() {
				closeConfirmModal();
			});

			// Close on overlay click
			$confirmModal.find('.widerrufsrecht-confirm-overlay').off('click').on('click', function() {
				closeConfirmModal();
			});
		});

		function closeConfirmModal() {
			if ($confirmModal) {
				$confirmModal.fadeOut();
			}
		}

		function submitWithdrawal() {
			var $submitButton = $form.find('button[type="submit"]');
			$submitButton.prop('disabled', true).text(widerrufsrechtData.submittingText);
			$message.hide();

			var formData = {
				name: $form.find('input[name="name"]').val().trim(),
				email: $form.find('input[name="email"]').val().trim(),
				order_id: parseInt($form.find('input[name="order_id"]').val() || '0'),
				reason: $form.find('textarea[name="reason"]').val().trim(),
				channel: 'online_button'
			};

			fetch(widerrufsrechtData.apiUrl, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': widerrufsrechtData.nonce
				},
				body: JSON.stringify(formData)
			})
			.then(function(response) {
				if (!response.ok) {
					return response.json().then(function(data) {
						throw new Error(data.message || widerrufsrechtData.errorText);
					});
				}
				return response.json();
			})
			.then(function(data) {
				if (data.status === 'ok') {
					var timestamp = new Date().toLocaleString();
					var successHtml = '<h3>' + (data.confirm_headline || widerrufsrechtData.successHeadline) + '</h3>' +
						'<p>' + (data.confirm_body || widerrufsrechtData.successText) + '</p>' +
						'<p><strong>' + widerrufsrechtData.requestIdText + ':</strong> ' + data.request_id + '</p>' +
						'<p><strong>' + widerrufsrechtData.timestampText + ':</strong> ' + timestamp + '</p>';

					$form.hide();
					showMessage(successHtml, 'success');

					setTimeout(function() {
						$modal.fadeOut(function() {
							resetForm();
						});
					}, 5000);
				} else {
					throw new Error(data.message || widerrufsrechtData.errorText);
				}
			})
			.catch(function(error) {
				showMessage(error.message || widerrufsrechtData.errorText, 'error');
				$submitButton.prop('disabled', false).text(widerrufsrechtData.submitText);
			});
		}

		function showMessage(message, type) {
			$message.removeClass('success error').addClass(type);
			$message.html(message);
			$message.fadeIn();
		}

		function resetForm() {
			$form[0].reset();
			$form.show();
			$message.hide().removeClass('success error');
			$form.find('button[type="submit"]').prop('disabled', false).text(widerrufsrechtData.submitText);
		}

		function isValidEmail(email) {
			var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
			return emailRegex.test(email);
		}
	});

})(jQuery);