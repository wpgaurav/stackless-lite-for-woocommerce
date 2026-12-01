/**
 * Stackless for WooCommerce: "Create in Polar" buttons in the product editor
 * (simple products and each variation).
 */
jQuery(function ($) {
	'use strict';

	var cfg = window.stacklessPolarAdmin;
	if (!cfg) {
		return;
	}

	var choices = ['once', 'day:1', 'week:1', 'month:1', 'month:3', 'month:6', 'year:1'];

	// Polar billing follows the product's own schedule, read live from the subscription fields.
	function billing($box) {
		var $variation = $box.closest('.woocommerce_variation');
		var on, period, interval;
		if ($variation.length) {
			on = $variation.find('.stackless-variation-sub-toggle').is(':checked');
			period = $variation.find('[name^="stackless_sub_period"]').val();
			interval = $variation.find('[name^="stackless_sub_interval"]').val();
		} else {
			on = $('#_stackless_subscription').is(':checked');
			period = $('#_stackless_sub_period').val();
			interval = $('#_stackless_sub_interval').val();
		}
		var value = on ? (period || 'month') + ':' + (parseInt(interval, 10) || 1) : 'once';
		return choices.indexOf(value) === -1 ? '' : value;
	}

	function refresh($box) {
		var value = billing($box);
		var $text = $box.find('.stackless-polar-product__billing-text');
		var labels = $text.data('labels') || {};
		$box.find('.stackless-polar-product__billing').val(value);
		$text.text(value && labels[value] ? labels[value] : $text.data('unsupported'));
		$box.find('.stackless-polar-product__create').prop('disabled', value === '');
	}

	function refreshAll() {
		$('.stackless-polar-product').each(function () { refresh($(this)); });
	}

	refreshAll();
	$(document).on('change input', '#_stackless_subscription, #_stackless_sub_period, #_stackless_sub_interval, input[name="stackless_pricing_mode"], .stackless-variation-sub-toggle, [name^="stackless_sub_period"], [name^="stackless_sub_interval"]', refreshAll);
	$('#woocommerce-product-data').on('woocommerce_variations_loaded woocommerce_variations_added', refreshAll);

	$(document).on('click', '.stackless-polar-product__create', function (event) {
		event.preventDefault();
		var $button = $(this);
		var $box = $button.closest('.stackless-polar-product');
		var mode = $button.data('mode');
		var productId = $box.data('product-id');
		var $status = $box.find('.stackless-polar-product__status');
		var $input = $box.find('.stackless-polar-product__id[data-mode="' + mode + '"]');

		refresh($box);
		if (!productId) {
			$status.text(cfg.i18n.saveFirst);
			return;
		}

		$button.prop('disabled', true);
		$status.text(cfg.i18n.creating);

		$.post(cfg.ajaxUrl, {
			action: 'stackless_polar_create_product',
			nonce: cfg.nonce,
			product_id: productId,
			mode: mode,
			billing: $box.find('.stackless-polar-product__billing').val()
		}).done(function (response) {
			if (response && response.success && response.data && response.data.id) {
				$input.val(response.data.id).trigger('change');
				$status.text(cfg.i18n.created);
			} else {
				$status.text(response && response.data && response.data.message ? response.data.message : cfg.i18n.failed);
			}
		}).fail(function (xhr) {
			var json = xhr && xhr.responseJSON;
			$status.text(json && json.data && json.data.message ? json.data.message : cfg.i18n.failed);
		}).always(function () {
			$button.prop('disabled', false);
		});
	});
});
