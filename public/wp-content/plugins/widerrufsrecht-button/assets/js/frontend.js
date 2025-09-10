(function ($) {
	'use strict';

	$( document ).ready(
		function () {
			var $modal   = $( '.widerrufsrecht-modal' );
			var $form    = $( '.widerrufsrecht-form' );
			var $message = $( '.widerrufsrecht-message' );

			$( '.widerrufsrecht-button' ).on(
				'click',
				function (e) {
					e.preventDefault();
					var $button   = $( this );
					var productId = $button.data( 'product_id' ) || 0;
					var orderId   = $button.data( 'order_id' ) || 0;

					if (orderId) {
						$form.find( 'input[name="order_id"]' ).val( orderId );
					}

					$modal.fadeIn();
				}
			);

			$( '.widerrufsrecht-close' ).on(
				'click',
				function () {
					$modal.fadeOut();
					resetForm();
				}
			);

			$( window ).on(
				'click',
				function (e) {
					if ($( e.target ).is( $modal )) {
						$modal.fadeOut();
						resetForm();
					}
				}
			);

			$form.on(
				'submit',
				function (e) {
					e.preventDefault();

					var $submitButton = $form.find( 'button[type="submit"]' );
					$submitButton.prop( 'disabled', true );
					$message.hide();

					var formData = {
						name: $form.find( 'input[name="name"]' ).val(),
						email: $form.find( 'input[name="email"]' ).val(),
						order_id: $form.find( 'input[name="order_id"]' ).val() || 0,
						reason: $form.find( 'textarea[name="reason"]' ).val(),
						channel: 'online_button'
					};

					$.ajax(
						{
							url: widerrufsrecht_ajax.url,
							type: 'POST',
							dataType: 'json',
							contentType: 'application/json',
							beforeSend: function (xhr) {
								xhr.setRequestHeader( 'X-WP-Nonce', widerrufsrecht_ajax.nonce );
							},
							data: JSON.stringify( formData ),
							success: function (response) {
								if (response.status === 'ok') {
									$form.hide();
									$message.removeClass( 'error' ).addClass( 'success' );
									$message.html(
										'<h3>' + (response.confirm_headline || 'Widerruf erfolgreich eingereicht') + '</h3>' +
										'<p>' + (response.confirm_body || 'Ihr Widerruf wurde erfolgreich entgegengenommen.') + '</p>' +
										'<p>Request ID: ' + response.request_id + '</p>'
									);
									$message.fadeIn();

									setTimeout(
										function () {
											$modal.fadeOut();
											resetForm();
										},
										5000
									);
								}
							},
							error: function (xhr) {
								var errorMessage = 'Ein Fehler ist aufgetreten. Bitte versuchen Sie es später erneut.';

								if (xhr.responseJSON && xhr.responseJSON.message) {
									errorMessage = xhr.responseJSON.message;
								}

								$message.removeClass( 'success' ).addClass( 'error' );
								$message.html( '<p>' + errorMessage + '</p>' );
								$message.fadeIn();
								$submitButton.prop( 'disabled', false );
							}
						}
					);
				}
			);

			function resetForm() {
				$form[0].reset();
				$form.show();
				$message.hide().removeClass( 'success error' );
				$form.find( 'button[type="submit"]' ).prop( 'disabled', false );
			}
		}
	);

})( jQuery );
