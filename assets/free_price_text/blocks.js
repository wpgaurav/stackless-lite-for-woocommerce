/* Stackless for WooCommerce: Free Price Text for the Cart, Checkout and Mini-Cart blocks. */
(function () {
	'use strict';
	var checkout = window.wc && window.wc.blocksCheckout;
	if (!checkout || typeof checkout.registerCheckoutFilters !== 'function') {
		return;
	}
	var texts = [];
	var sheet;

	/** A class that carries one text, for products with their own. The price is drawn by CSS from a variable. */
	function textClass(text) {
		var index = texts.indexOf(text);
		if (index === -1) {
			index = texts.push(text) - 1;
			if (!sheet) {
				sheet = document.createElement('style');
				document.head.appendChild(sheet);
			}
			sheet.appendChild(document.createTextNode('.stackless-free-price-text-' + index + '{--stackless-free-price-text:' + JSON.stringify(text) + '}'));
		}
		return 'stackless-free-price-text-' + index;
	}

	checkout.registerCheckoutFilters('stackless-free-price-text', {
		cartItemClass: function (value, extensions) {
			var data = extensions && extensions.stackless_free_price_text;
			if (data && data.free) {
				return (value ? value + ' ' : '') + 'stackless-free-price-item' + (data.text ? ' ' + textClass(data.text) : '');
			}
			return value;
		}
	});
})();
