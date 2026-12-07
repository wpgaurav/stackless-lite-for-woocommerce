<?php

namespace Stackless\Modules\PayPalGateway;

defined('ABSPATH') || exit;

/**
 * The "PayPal dispute" box on the order screen: reason, amount, response deadline and status,
 * and while PayPal waits for the store, "Refund customer" and "Accept dispute".
 */
final class DisputeAdmin
{
    public const ACTION = 'stackless_paypal_dispute';
    private const NOTICE = 'stackless_paypal_dispute_notice_';

    public static function register(): void
    {
        add_action('add_meta_boxes', [self::class, 'metaBox'], 30, 2);
        add_action('admin_post_' . self::ACTION, [self::class, 'handle']);
        add_action('admin_notices', [self::class, 'notice']);
    }

    /**
     * @param mixed $screen
     * @param mixed $object
     */
    public static function metaBox($screen = '', $object = null): void
    {
        $order = self::orderOf($object);
        if (!$order || !is_array($order->get_meta(Disputes::META)) || !$order->get_meta(Disputes::META)) {
            return;
        }
        $screens = ['shop_order'];
        if (function_exists('wc_get_page_screen_id')) {
            $screens[] = wc_get_page_screen_id('shop-order');
        }
        add_meta_box('stackless-paypal-dispute', __('PayPal dispute', 'stackless-lite'), [self::class, 'render'], array_values(array_unique($screens)), 'side', 'high');
    }

    /** @param mixed $object */
    public static function render($object): void
    {
        $order = self::orderOf($object);
        if (!$order || !current_user_can('edit_shop_orders')) {
            return;
        }
        $stored = (array) $order->get_meta(Disputes::META);
        $rows = [
            __('Reason', 'stackless-lite') => Disputes::reasonLabel((string) ($stored['reason'] ?? '')),
            __('Amount', 'stackless-lite') => Disputes::amountText($stored),
            __('Status', 'stackless-lite') => Disputes::statusLabel((string) ($stored['status'] ?? '')),
        ];
        $due = Disputes::dueText((string) ($stored['due'] ?? ''));
        if ($due !== '' && Disputes::sellerCanAct($stored)) {
            $rows[__('Respond by', 'stackless-lite')] = $due;
        }
        if ((string) ($stored['outcome'] ?? '') !== '') {
            $rows[__('Outcome', 'stackless-lite')] = ucfirst(Disputes::outcomeLabel((string) $stored['outcome']));
        }
        echo '<p><code>' . esc_html((string) ($stored['id'] ?? '')) . '</code></p><ul>';
        foreach ($rows as $label => $value) {
            echo '<li><strong>' . esc_html($label) . ':</strong> ' . esc_html($value) . '</li>';
        }
        echo '</ul>';

        if (!empty($stored['accepted_at'])) {
            echo '<p class="description">' . esc_html__('You accepted this dispute. PayPal refunds the buyer.', 'stackless-lite') . '</p>';
        } elseif (!empty($stored['refunded_at'])) {
            echo '<p class="description">' . esc_html__('You refunded the customer. PayPal closes the case.', 'stackless-lite') . '</p>';
        }

        $sandbox = (string) $order->get_meta(Gateway::META_ENV) === 'sandbox';
        $center = $sandbox ? 'https://www.sandbox.paypal.com/resolutioncenter' : 'https://www.paypal.com/resolutioncenter';
        echo '<p><a href="' . esc_url($center) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Respond in PayPal', 'stackless-lite') . '</a></p>';

        if (!Disputes::sellerCanAct($stored) || !current_user_can('manage_woocommerce')) {
            return;
        }
        $refund = self::url($order, 'refund');
        $accept = self::url($order, 'accept');
        echo '<p>';
        if ((float) $order->get_remaining_refund_amount() > 0) {
            echo '<a href="' . esc_url($refund) . '" class="button" onclick="return confirm(\'' . esc_js(__('Refund what is left on this order to the customer through PayPal?', 'stackless-lite')) . '\');">' . esc_html__('Refund customer', 'stackless-lite') . '</a> ';
        }
        echo '<a href="' . esc_url($accept) . '" class="button" onclick="return confirm(\'' . esc_js(__('Accept the buyer’s claim in PayPal? PayPal refunds the buyer and closes the case. This can’t be undone.', 'stackless-lite')) . '\');">' . esc_html__('Accept dispute', 'stackless-lite') . '</a>';
        echo '</p>';
    }

    public static function url(\WC_Order $order, string $do): string
    {
        return wp_nonce_url(admin_url('admin-post.php?action=' . self::ACTION . '&do=' . rawurlencode($do) . '&order_id=' . (int) $order->get_id()), self::ACTION . '_' . $do . '_' . (int) $order->get_id());
    }

    public static function handle(): void
    {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- checked by check_admin_referer() below.
        $orderId = isset($_GET['order_id']) ? absint(wp_unslash($_GET['order_id'])) : 0;
        $do = isset($_GET['do']) ? sanitize_key(wp_unslash($_GET['do'])) : '';
        // phpcs:enable
        if (!in_array($do, ['refund', 'accept'], true)) {
            wp_die(esc_html__('Unknown action.', 'stackless-lite'), '', ['response' => 400]);
        }
        check_admin_referer(self::ACTION . '_' . $do . '_' . $orderId);
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You do not have permission to change this order.', 'stackless-lite'), '', ['response' => 403]);
        }
        $order = wc_get_order($orderId);
        if (!$order instanceof \WC_Order || $order->get_payment_method() !== Gateway::ID) {
            wp_die(esc_html__('Order not found.', 'stackless-lite'), '', ['response' => 404]);
        }

        $result = Lock::run('order-' . $order->get_id(), static function () use ($order, $do) {
            $fresh = \Stackless\Core\FreshOrder::get($order->get_id());
            if (!$fresh instanceof \WC_Order) {
                return new \WP_Error('stackless_paypal_order', __('Order not found.', 'stackless-lite'));
            }
            return $do === 'accept' ? Disputes::accept(Gateway::instance(), $fresh) : Disputes::refund($fresh);
        }, new \WP_Error('stackless_paypal_busy', __('This order is already being processed. Try again in a moment.', 'stackless-lite')));

        if (is_wp_error($result)) {
            $message = $result->get_error_message();
            $order->add_order_note(sprintf(
                /* translators: %s: error message */
                $do === 'accept' ? __('Accepting the PayPal dispute failed: %s', 'stackless-lite') : __('Refunding the customer for the PayPal dispute failed: %s', 'stackless-lite'),
                $message
            ));
            self::remember('error', $message);
        } else {
            self::remember('success', $do === 'accept' ? __('Dispute accepted in PayPal.', 'stackless-lite') : __('Customer refunded through PayPal.', 'stackless-lite'));
        }
        wp_safe_redirect($order->get_edit_order_url());
        exit;
    }

    private static function remember(string $type, string $message): void
    {
        set_transient(self::NOTICE . get_current_user_id(), ['type' => $type, 'message' => $message], 60);
    }

    public static function notice(): void
    {
        $key = self::NOTICE . get_current_user_id();
        $notice = get_transient($key);
        if (!is_array($notice) || empty($notice['message'])) {
            return;
        }
        delete_transient($key);
        $type = ($notice['type'] ?? '') === 'error' ? 'error' : 'success';
        if (class_exists(\Stackless\Admin\Toast::class)) {
            echo \Stackless\Admin\Toast::notice((string) $notice['message'], $type); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Toast::notice() escapes.
            return;
        }
        echo '<div class="notice notice-' . esc_attr($type) . ' is-dismissible"><p>' . esc_html((string) $notice['message']) . '</p></div>';
    }

    /** @param mixed $object */
    private static function orderOf($object): ?\WC_Order
    {
        if ($object instanceof \WC_Order) {
            return $object;
        }
        if ($object instanceof \WP_Post) {
            $order = wc_get_order($object->ID);
            return $order instanceof \WC_Order ? $order : null;
        }
        return null;
    }
}
