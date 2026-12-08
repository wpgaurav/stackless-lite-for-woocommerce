<?php

namespace Stackless\Modules\BackInStock;

use Stackless\Core\Email\Templates;

defined('ABSPATH') || exit;

/**
 * The two back-in-stock emails, as templates under Stackless → Emails. Their default wording is
 * the wording these emails had before the editor, word for word.
 */
final class EmailTemplates
{
    public const CONFIRM = 'back_in_stock_confirm';
    public const AVAILABLE = 'back_in_stock_available';

    public static function register(): void
    {
        Templates::register(self::CONFIRM, [self::class, 'confirm']);
        Templates::register(self::AVAILABLE, [self::class, 'available']);
    }

    /** @return array<string, string> */
    private static function placeholders(): array
    {
        return [
            'product_name'    => __('Product name', 'stackless-lite'),
            'product_url'     => __('Product page', 'stackless-lite'),
            'unsubscribe_url' => __('Link that stops the alert', 'stackless-lite'),
        ];
    }

    /** @return array<string, mixed> */
    public static function confirm(): array
    {
        return [
            'title'        => __('Back-in-stock confirmation', 'stackless-lite'),
            'description'  => __('Sent when a shopper signs up for an alert, to confirm the address. Nothing else is sent until they confirm.', 'stackless-lite'),
            'recipient'    => __('Shopper who signed up', 'stackless-lite'),
            'module'       => __('Back-in-stock alerts', 'stackless-lite'),
            'icon'         => 'bell-ringing',
            'placeholders' => self::placeholders() + ['confirm_url' => __('Link that confirms the alert', 'stackless-lite')],
            'fields'       => [
                /* translators: {product_name} is a placeholder; keep it as is. */
                'subject'   => __('Confirm your alert for {product_name}', 'stackless-lite'),
                'preheader' => '',
                'heading'   => __('Confirm your availability alert', 'stackless-lite'),
                /* translators: {product_name} is a placeholder; keep it as is. */
                'body'      => __('You asked to hear when {product_name} is back in stock.', 'stackless-lite'),
                'button'    => __('Confirm my alert', 'stackless-lite'),
                'footer'    => __('We will send one email when it is available. The link expires in 7 days.', 'stackless-lite'),
                'fine_text' => __('Did not ask for this? Ignore this email and nothing will be sent.', 'stackless-lite'),
                'fine_link' => __('Stop this alert', 'stackless-lite'),
            ],
            'labels'       => [
                'fine_text' => __('Small print', 'stackless-lite'),
                'fine_link' => __('Unsubscribe link text', 'stackless-lite'),
            ],
            'link'         => '{confirm_url}',
            'accent'       => '#2271b1',
            'fine_print'   => ['text' => 'fine_text', 'link' => 'fine_link', 'url' => '{unsubscribe_url}'],
            'sample'       => [self::class, 'sample'],
            'legacy_templates' => ['html' => ['stackless/back_in_stock/email-confirm.php', 'back_in_stock/email-confirm.php']],
        ];
    }

    /** @return array<string, mixed> */
    public static function available(): array
    {
        return [
            'title'        => __('Back in stock', 'stackless-lite'),
            'description'  => __('Sent once to each confirmed shopper when the product they asked about is back in stock.', 'stackless-lite'),
            'recipient'    => __('Shopper who signed up', 'stackless-lite'),
            'module'       => __('Back-in-stock alerts', 'stackless-lite'),
            'icon'         => 'bell-ringing',
            'placeholders' => self::placeholders(),
            'fields'       => [
                /* translators: {product_name} is a placeholder; keep it as is. */
                'subject'     => __('{product_name} is back in stock', 'stackless-lite'),
                'preheader'   => '',
                'heading'     => __('It is back', 'stackless-lite'),
                /* translators: {product_name} is a placeholder; keep it as is. */
                'body'        => __('Good news: {product_name} is back in stock.', 'stackless-lite'),
                'button'      => __('View product', 'stackless-lite'),
                'footer'      => __('Stock is limited and items are not reserved, so it may sell out again.', 'stackless-lite'),
                'fine_text'   => __('This was a one-time alert you asked for.', 'stackless-lite'),
                'fine_link'   => __('Manage this alert', 'stackless-lite'),
            ],
            'labels'       => [
                'fine_text' => __('Small print', 'stackless-lite'),
                'fine_link' => __('Unsubscribe link text', 'stackless-lite'),
            ],
            'link'         => '{product_url}',
            'accent'       => '#2271b1',
            'summary'      => [
                ['value' => '{product_image}', 'style' => 'image'],
            ],
            'fine_print'   => ['text' => 'fine_text', 'link' => 'fine_link', 'url' => '{unsubscribe_url}'],
            'sample'       => [self::class, 'sample'],
            'legacy_templates' => ['html' => ['stackless/back_in_stock/email-available.php', 'back_in_stock/email-available.php']],
        ];
    }

    /**
     * Placeholder values for an alert.
     *
     * @return array<string, string>
     */
    public static function vars(\WC_Product $product, string $productUrl, string $unsubscribeUrl, string $confirmUrl = ''): array
    {
        $image = $product->get_image_id() ? (string) wp_get_attachment_image_url((int) $product->get_image_id(), 'woocommerce_thumbnail') : '';
        return [
            'product_name'    => wp_strip_all_tags($product->get_name()),
            'product_url'     => $productUrl,
            'product_image'   => $image,
            'confirm_url'     => $confirmUrl,
            'unsubscribe_url' => $unsubscribeUrl,
        ];
    }

    /** @return array<string, string> */
    public static function sample(): array
    {
        $url = home_url('/');
        return [
            'product_name'    => __('Linen apron, sand', 'stackless-lite'),
            'product_url'     => $url,
            'product_image'   => function_exists('wc_placeholder_img_src') ? (string) wc_placeholder_img_src('woocommerce_thumbnail') : '',
            'confirm_url'     => $url,
            'unsubscribe_url' => $url,
        ];
    }
}
