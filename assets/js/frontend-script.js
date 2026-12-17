jQuery(function($) {
	var activeDiscount = 0;
	var appliedCouponCode = '';

	function getSelectedSalePrice($form) {
		var $selected = $form.find('.cod-opc-offer-item.is-selected');
		if (!$selected.length) {
			$selected = $form.find('.cod-opc-offer-item').first();
		}
		return parseFloat($selected.attr('data-sale-price')) || 0;
	}

	function getShippingCost($form) {
		var $summary = $form.find('#cod-opc-order-summary');
		if ($summary.length) {
			var fromAttr = parseFloat($summary.attr('data-shipping'));
			if (!isNaN(fromAttr)) {
				return Math.max(0, fromAttr);
			}
		}
		if (typeof codOpcParams !== 'undefined' && typeof codOpcParams.shipping_cost !== 'undefined') {
			return Math.max(0, parseFloat(codOpcParams.shipping_cost) || 0);
		}
		return 0;
	}

	function updateSummaryDisplay($form) {
		var $summary = $form.find('#cod-opc-order-summary');
		if (!$summary.length) {
			return;
		}

		var subtotal = getSelectedSalePrice($form);
		var shipping = getShippingCost($form);
		var discount = Math.min(subtotal + shipping, Math.max(0, activeDiscount));
		var finalTotal = Math.max(0, subtotal + shipping - discount);

		$summary.find('#cod-opc-summary-subtotal').text(subtotal.toFixed(2));
		$summary.find('#cod-opc-summary-shipping').text(shipping.toFixed(2));

		if (discount > 0) {
			$summary.find('.cod-opc-discount-row').show();
			$summary.find('#cod-opc-summary-discount').text('-' + discount.toFixed(2));
		} else {
			$summary.find('.cod-opc-discount-row').hide();
			$summary.find('#cod-opc-summary-discount').text('-0.00');
		}

		$summary.find('#cod-opc-summary-total').text(finalTotal.toFixed(2));
	}

	function applyCouponCode($form, code) {
		var $btn = $form.find('#cod-opc-apply-coupon');
		var $feedback = $form.find('#cod-opc-coupon-feedback');
		var cleanCode = $.trim(code || '');

		if ($btn.length && !$btn.data('default-text')) {
			$btn.data('default-text', $btn.text());
		}

		if (!cleanCode) {
			activeDiscount = 0;
			appliedCouponCode = '';
			$feedback.text('Please enter a coupon code.').fadeIn(150);
			updateSummaryDisplay($form);
			return;
		}

		if ($btn.length) {
			$btn.prop('disabled', true);
		}

		$.ajax({
			url: codOpcParams.ajax_url,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'cod_opc_apply_coupon',
				nonce: codOpcParams.nonce,
				product_id: $form.find('input[name="product_id"]').val(),
				offer_index: $form.find('input[name="offer_index"]:checked').val(),
				coupon_code: cleanCode
			},
			success: function(response) {
				if (response && response.success && response.data) {
					activeDiscount = parseFloat(response.data.discount) || 0;
					appliedCouponCode = response.data.code || cleanCode;
					var okMsg = response.data.message || 'Coupon applied.';
					$feedback.text(okMsg).fadeIn(150);
				} else {
					activeDiscount = 0;
					appliedCouponCode = '';
					var errMsg = (response && response.data && response.data.message) ? response.data.message : 'Invalid coupon code.';
					$feedback.text(errMsg).fadeIn(150);
				}
				updateSummaryDisplay($form);
			},
			error: function() {
				activeDiscount = 0;
				appliedCouponCode = '';
				$feedback.text(codOpcParams.i18n.error).fadeIn(150);
				updateSummaryDisplay($form);
			},
			complete: function() {
				if ($btn.length) {
					$btn.prop('disabled', false).text($btn.data('default-text'));
				}
			}
		});
	}

	// Highlight selected bundle card, update summary, and recalculate active coupon if any
	$(document).on('change', '.cod-opc-offer-item input[type="radio"]', function() {
		var $form = $(this).closest('.cod-opc-form');
		$('.cod-opc-offer-item').removeClass('is-selected');
		$(this).closest('.cod-opc-offer-item').addClass('is-selected');
		updateSummaryDisplay($form);

		var currentInputCode = $.trim($form.find('#cod-opc-coupon-code').val());
		if (appliedCouponCode && currentInputCode) {
			applyCouponCode($form, currentInputCode);
		}
	});

	// Validate & apply WooCommerce coupon code via AJAX
	$(document).on('click', '#cod-opc-apply-coupon', function() {
		var $form = $(this).closest('.cod-opc-form');
		var code = $form.find('#cod-opc-coupon-code').val();
		applyCouponCode($form, code);
	});

	// Handle AJAX order submission
	$('#cod-opc-order-form').on('submit', function(e) {
		e.preventDefault();

		var $form = $(this);
		var $btn = $form.find('.cod-opc-submit-btn');
		var $msg = $form.find('.cod-opc-message');
		var defaultBtnText = $btn.data('default-text');

		var name = $.trim($form.find('input[name="customer_name"]').val());
		var phone = $.trim($form.find('input[name="customer_phone"]').val());
		var city = $.trim($form.find('input[name="customer_city"]').val());
		var address = $.trim($form.find('input[name="customer_address"]').val());
		var couponCode = $.trim($form.find('input[name="coupon_code"]').val());

		$msg.hide().text('');

		if (!name || !phone || !address) {
			$msg.text(codOpcParams.i18n.error).fadeIn(150);
			return;
		}

		$btn.prop('disabled', true).text(codOpcParams.i18n.processing);

		$.ajax({
			url: codOpcParams.ajax_url,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'cod_opc_submit_order',
				nonce: codOpcParams.nonce,
				product_id: $form.find('input[name="product_id"]').val(),
				product_sku: $form.find('input[name="product_sku"]').val(),
				product_name: $form.find('input[name="product_name"]').val(),
				product_link: $form.find('input[name="product_link"]').val(),
				offer_index: $form.find('input[name="offer_index"]:checked').val(),
				customer_name: name,
				customer_phone: phone,
				customer_city: city,
				customer_address: address,
				coupon_code: couponCode,
				coupon_discount: activeDiscount
			},
			success: function(response) {
				if (response.success && response.data.redirect_url) {
					window.location.href = response.data.redirect_url;
				} else {
					var errMsg = (response.data && response.data.message) ? response.data.message : codOpcParams.i18n.error;
					$msg.text(errMsg).fadeIn(150);
					$btn.prop('disabled', false).text(defaultBtnText);
				}
			},
			error: function() {
				$msg.text(codOpcParams.i18n.error).fadeIn(150);
				$btn.prop('disabled', false).text(defaultBtnText);
			}
		});
	});

	updateSummaryDisplay($('#cod-opc-order-form'));
});