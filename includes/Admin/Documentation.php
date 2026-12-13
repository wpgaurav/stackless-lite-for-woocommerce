<?php

namespace Stackless\Admin;

defined('ABSPATH') || exit;

/**
 * Links each module and screen to its page in the Stackless for WooCommerce documentation.
 * Unmapped keys fall back to the documentation home.
 */
final class Documentation
{
    public const DOCS = 'https://gauravtiwari.org/docs/stackless-for-woocommerce';
    public const CHANGELOG = 'https://gauravtiwari.org/changelogs/stackless-for-woocommerce/';

    /** Module id (or screen key) => section/page. */
    private const PAGES = [
        'dashboard' => 'getting-started/dashboard-and-modules',
        'stripe_gateway' => 'payments/stripe',
        'paypal_gateway' => 'payments/paypal',
        'polar_gateway' => 'payments/polar',
        'dodo_gateway' => 'payments/dodo-payments',
        'razorpay_gateway' => 'payments/razorpay',
        'mollie_gateway' => 'payments/mollie',
        'square_gateway' => 'payments/square',
        'paystack_gateway' => 'payments/paystack',
        'flutterwave_gateway' => 'payments/flutterwave',
        'mercadopago_gateway' => 'payments/mercado-pago',
        'creem_gateway' => 'payments/creem',
        'gateway_tools' => 'payments/payment-gateway-tools',
        'checkout_enhancements' => 'checkout-and-sales/checkout-enhancements',
        'extra_enhancements' => 'checkout-and-sales/extra-enhancements',
        'buy_links' => 'checkout-and-sales/buy-links',
        'pay_what_you_like' => 'checkout-and-sales/pay-what-you-like',
        'free_price_text' => 'catalog/free-price-text',
        'sold_count' => 'catalog/sold-count',
        'stock_urgency' => 'catalog/stock-urgency',
        'quantity_limits' => 'catalog/quantity-limits',
        'hide_price_until_login' => 'catalog/hide-price-until-login',
        'custom_cart_text' => 'catalog/custom-add-to-cart-text',
        'external_product' => 'catalog/external-products',
        'product_enhancements' => 'catalog/product-details',
        'wishlist' => 'store-tools/wishlist',
        'back_in_stock' => 'store-tools/back-in-stock',
        'saved_carts' => 'store-tools/saved-carts',
        'service_products' => 'store-tools/service-products',
        'woocommerce_optimizer' => 'store-tools/woocommerce-optimizer',
        'troubleshooting' => 'developer-reference/troubleshooting',
    ];

    /** Module id => its step-by-step guide, linked from the product edit page. */
    private const GUIDES = [
        'service_products' => 'guides/sell-productized-service',
        'polar_gateway' => 'guides/sell-digital-products-without-sales-tax',
    ];

    /** The changelog page, '' when a white-labeled site hides it. */
    public static function changelogUrl(): string
    {
        /** @param string $url Changelog URL; return '' to hide every changelog link. */
        return (string) apply_filters('stackless_changelog_url', self::CHANGELOG);
    }

    public static function url(string $key = ''): string
    {
        $page = self::PAGES[$key] ?? '';
        $url = self::DOCS . '/' . ($page === '' ? '' : $page . '/');
        return (string) apply_filters('stackless_documentation_url', $url, $key);
    }

    /**
     * An escaped link that opens the page in a new tab.
     *
     * @param string $class Extra CSS classes.
     */
    public static function link(string $key, string $label = '', string $class = ''): string
    {
        // The stackless_documentation_url filter may return '' to hide a link.
        return self::anchor(self::url($key), $label !== '' ? $label : __('Documentation', 'stackless-lite'), $class);
    }

    /**
     * Help for a feature set on the product edit page: its docs page, any further pages, and
     * the step-by-step guide when the docs have one. Escaped HTML.
     *
     * @param array<string,string> $more Further docs pages: key => link text.
     */
    public static function helpLinks(string $key, string $label = '', array $more = []): string
    {
        $links = [self::link($key, $label !== '' ? $label : __('How this works', 'stackless-lite'))];
        foreach ($more as $moreKey => $moreLabel) {
            $links[] = self::link((string) $moreKey, $moreLabel);
        }
        if (isset(self::GUIDES[$key])) {
            $url = (string) apply_filters('stackless_documentation_url', self::DOCS . '/' . self::GUIDES[$key] . '/', $key . '_guide');
            $links[] = self::anchor($url, __('Step-by-step guide', 'stackless-lite'));
        }
        return implode('<span class="stackless-docs-sep" aria-hidden="true">·</span>', array_filter($links));
    }

    /**
     * Help for one section: a small "?" that opens a popover with a one-sentence summary
     * (when the docs key has one), the docs page, any further pages and the step-by-step
     * guide. A <details> element, so it opens without JavaScript; assets/js/product-help.js adds
     * Esc, outside click and one-open-at-a-time. Escaped HTML. Block-level: put it in a
     * <div> or heading, never inside a <p>.
     *
     * The stackless_help_style filter ('icon' or 'links') brings back the visible links.
     *
     * @param string               $title Section name for the accessible label ("Help: Subscriptions") and the popover heading.
     * @param array<string,string> $more  Further docs pages: key => link text.
     */
    public static function helpIcon(string $key, string $title = '', array $more = []): string
    {
        return self::popover($key, $title, '', $more);
    }

    /** 'icon' (the default) or 'links'. */
    public static function helpStyle(string $key = ''): string
    {
        /**
         * How product-screen help shows: 'icon' for a "?" that opens a popover, 'links' for
         * the docs links in plain sight.
         *
         * @param string $style
         * @param string $key   Docs key of the section.
         */
        $style = apply_filters('stackless_help_style', 'icon', $key);
        return $style === 'links' ? 'links' : 'icon';
    }

    /**
     * Help for a group of a WooCommerce product data panel. With the default icon style it
     * is a "?" pinned to the top right of its .options_group (or panel), so it takes no row
     * of its own; with the 'links' style it is a row of docs links, as before.
     *
     * @param array<string,string> $more Further docs pages: key => link text.
     */
    public static function helpField(string $key, string $label = '', array $more = []): string
    {
        if (self::helpStyle($key) === 'links') {
            return '<p class="form-field stackless-docs-field">' . self::helpLinks($key, $label, $more) . '</p>';
        }
        return '<div class="stackless-help-anchor">' . self::popover($key, '', $label, $more) . '</div>';
    }

    /** One sentence on what a section does, '' when the key has none. */
    public static function summary(string $key): string
    {
        $summaries = self::summaries();
        $text = isset($summaries[$key]) ? $summaries[$key][1] : '';
        /**
         * The sentence at the top of a help popover. Return '' to show only the links.
         *
         * @param string $text
         * @param string $key  Docs key.
         */
        return (string) apply_filters('stackless_help_summary', $text, $key);
    }

    /** Short section name for a docs key, '' when unknown. */
    public static function title(string $key): string
    {
        $summaries = self::summaries();
        return isset($summaries[$key]) ? $summaries[$key][0] : '';
    }

    /**
     * Docs key => [section name, one-sentence summary] for the help popovers.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    private static function summaries(): array
    {
        return [
            'buy_links' => [__('Buy links', 'stackless-lite'), __('A link that fills the cart with this product and opens checkout, with an optional coupon and a signature so it cannot be edited.', 'stackless-lite')],
            'hide_price_until_login' => [__('Hide price until login', 'stackless-lite'), __('Hides this product\'s price and buying from guests, with a login link in place of the price.', 'stackless-lite')],
            'external_product' => [__('External products', 'stackless-lite'), __('How this product\'s outbound link opens and is counted. External products can never be added to the cart.', 'stackless-lite')],
            'quantity_limits' => [__('Quantity limits', 'stackless-lite'), __('Minimum, maximum and step quantities for this product, enforced in the cart and at checkout.', 'stackless-lite')],
            'product_enhancements' => [__('Product details', 'stackless-lite'), __('A specifications table on the product page. Empty boxes fill in from WooCommerce data and also feed product schema.', 'stackless-lite')],
            'custom_cart_text' => [__('Button text', 'stackless-lite'), __('Renames the add to cart button for this product only.', 'stackless-lite')],
            'extra_enhancements' => [__('Checkout', 'stackless-lite'), __('Which payment methods can pay for this product, and where buyers land after paying.', 'stackless-lite')],
            'pay_what_you_like' => [__('Pay what you like', 'stackless-lite'), __('Buyers choose what to pay, within the minimum and optional maximum you set.', 'stackless-lite')],
            'stock_urgency' => [__('Stock urgency', 'stackless-lite'), __('Shows an "Only 3 left" style label when this product\'s stock runs low.', 'stackless-lite')],
            'sold_count' => [__('Sold count', 'stackless-lite'), __('Shows an "X sold" badge once sales pass the threshold, using WooCommerce\'s own sales counter.', 'stackless-lite')],
            'service_products' => [__('Service', 'stackless-lite'), __('No shipping, plus instructions and an optional booking link the customer gets after paying.', 'stackless-lite')],
            'free_price_text' => [__('Free price text', 'stackless-lite'), __('Text shown instead of the price when this product costs nothing.', 'stackless-lite')],
            'polar_gateway' => [__('Polar', 'stackless-lite'), __('Links this product to a Polar product, so Polar\'s hosted checkout can sell it with sales tax and VAT handled for you.', 'stackless-lite')],
        ];
    }

    /** @param array<string,string> $more */
    private static function popover(string $key, string $title, string $label, array $more): string
    {
        if (self::helpStyle($key) === 'links') {
            return '<span class="stackless-help-links stackless-docs-field">' . self::helpLinks($key, $label, $more) . '</span>';
        }
        $title = $title !== '' ? $title : self::title($key);
        /* translators: %s: section name, such as "Subscriptions" */
        $aria = $title !== '' ? sprintf(__('Help: %s', 'stackless-lite'), $title) : __('Help', 'stackless-lite');
        $summary = self::summary($key);
        $links = [self::link($key, $label !== '' ? $label : __('How this works', 'stackless-lite'))];
        foreach ($more as $moreKey => $moreLabel) {
            $links[] = self::link((string) $moreKey, $moreLabel);
        }
        if (isset(self::GUIDES[$key])) {
            $url = (string) apply_filters('stackless_documentation_url', self::DOCS . '/' . self::GUIDES[$key] . '/', $key . '_guide');
            $links[] = self::anchor($url, __('Step-by-step guide', 'stackless-lite'));
        }
        $html = '<details class="stackless-help" data-stackless-help="' . esc_attr($key) . '">';
        $html .= '<summary class="stackless-help__toggle" aria-label="' . esc_attr($aria) . '" title="' . esc_attr($aria) . '"><span aria-hidden="true">?</span></summary>';
        $html .= '<div class="stackless-help__pop">';
        if ($title !== '') {
            $html .= '<strong class="stackless-help__title">' . esc_html($title) . '</strong>';
        }
        if ($summary !== '') {
            $html .= '<p class="stackless-help__text">' . esc_html($summary) . '</p>';
        }
        $links = array_filter($links);
        if ($links) {
            $html .= '<ul class="stackless-help__links"><li>' . implode('</li><li>', $links) . '</li></ul>';
        }
        return $html . '</div></details>';
    }

    public static function register(): void
    {
        add_action('admin_enqueue_scripts', [self::class, 'productScreen'], 20);
    }

    /**
     * Loads the "?" popover styles and script. The product screen gets them on its own;
     * call this on any other admin screen that prints helpIcon().
     */
    public static function enqueueHelp(): void
    {
        if (!defined('STACKLESS_PLUGIN_URL')) {
            return;
        }
        $version = defined('STACKLESS_VERSION') ? STACKLESS_VERSION : false;
        wp_enqueue_style('stackless-admin-help', STACKLESS_PLUGIN_URL . 'assets/css/product-help.css', [], $version);
        wp_enqueue_script('stackless-admin-help', STACKLESS_PLUGIN_URL . 'assets/js/product-help.js', [], $version, true);
    }

    /**
     * On the product edit screen: the help popovers, the old help-link rows (links style),
     * a row marked data-stackless-show-if="<checkbox id>" shown only while that product
     * option is ticked, and a group marked data-stackless-panel="<panel id>" moved into that
     * product data panel when the panel exists (it stays where it was printed otherwise).
     */
    public static function productScreen(): void
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || $screen->id !== 'product') {
            return;
        }
        self::enqueueHelp();
        if (wp_style_is('woocommerce_admin_styles', 'enqueued')) {
            wp_add_inline_style('woocommerce_admin_styles', '.stackless-docs-field .stackless-docs-link{text-decoration:none;white-space:nowrap}.stackless-docs-field .stackless-docs-link:is(:hover,:focus){text-decoration:underline}.stackless-docs-field .stackless-docs-link::after{content:"\\f504";font:normal 14px/1 dashicons;vertical-align:-2px;margin-left:2px}.stackless-docs-field .stackless-docs-sep{color:#8c8f94;margin:0 8px}');
        }
        if (wp_script_is('wc-admin-product-meta-boxes', 'enqueued')) {
            wp_add_inline_script('wc-admin-product-meta-boxes', 'jQuery(function($){$("[data-stackless-panel]").each(function(){var group=$(this),panel=$("#"+group.attr("data-stackless-panel"));if(panel.length&&!panel.find(group).length){var last=panel.children(".options_group").last();last.length?group.insertAfter(last):group.appendTo(panel);}});$("[data-stackless-show-if]").each(function(){var row=$(this),box=$("#"+row.attr("data-stackless-show-if")),sync=function(){row.toggle(box.is(":checked"));};box.on("change",sync);sync();});});');
        }
    }

    /** An escaped new-tab link, or '' when $url is empty (a white-labeled site without docs). */
    private static function anchor(string $url, string $label, string $class = ''): string
    {
        if ($url === '') {
            return '';
        }
        return sprintf(
            '<a href="%s" class="stackless-docs-link%s" target="_blank" rel="noopener noreferrer">%s<span class="screen-reader-text"> %s</span></a>',
            esc_url($url),
            $class !== '' ? ' ' . esc_attr($class) : '',
            esc_html($label),
            esc_html__('(opens in a new tab)', 'stackless-lite')
        );
    }
}
