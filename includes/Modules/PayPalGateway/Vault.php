<?php

namespace Stackless\Modules\PayPalGateway;

defined('ABSPATH') || exit;

/**
 * Whether checkouts ask PayPal to save the buyer's PayPal account or card (Vault), and what a
 * subscription does when nothing is saved.
 *
 * The "Subscription renewals" setting decides it: save and charge renewals automatically (the
 * default), or save nothing, so subscriptions bought with PayPal renew by emailed invoice. When
 * PayPal refuses to save (Vault is not enabled for the app), the purchase still goes through
 * without saving, that subscription renews by invoice, and checkouts stop asking PayPal to save
 * for REFUSAL_TTL instead of failing the same way on every order.
 */
final class Vault
{
    /** PayPal issues meaning this account may not save the buyer's payment method. */
    public const REJECTIONS = [
        'NOT_ENABLED_TO_VAULT_PAYMENT_SOURCE',
        'MERCHANT_NOT_ENABLED_FOR_VAULTING',
        'VAULTING_NOT_ENABLED',
        'PAYMENT_SOURCE_NOT_VAULTABLE',
        'VAULT_ID_NOT_SUPPORTED',
    ];

    /** How long a refusal switches saving off before checkouts ask PayPal again. */
    public const REFUSAL_TTL = 12 * 3600;

    /** Order meta: the PayPal order was created without saving because PayPal refused (the issue). */
    public const META_REFUSED = '_stackless_paypal_vault_refused';

    /** @param mixed $error */
    public static function isRejection($error): bool
    {
        if (!$error instanceof \WP_Error) {
            return false;
        }
        $data = (array) $error->get_error_data();
        return in_array(strtoupper((string) ($data['issue'] ?? '')), self::REJECTIONS, true);
    }

    /** The PayPal issue code of an error, or ''. */
    public static function issue(\WP_Error $error): string
    {
        return strtoupper((string) (((array) $error->get_error_data())['issue'] ?? ''));
    }

    public static function refusalKey(string $environment): string
    {
        return 'stackless_paypal_gateway_vault_refused_' . ($environment === 'sandbox' ? 'sandbox' : 'live');
    }

    public static function rememberRefusal(string $environment, string $issue): void
    {
        set_transient(self::refusalKey($environment), ['issue' => $issue, 'at' => time()], self::REFUSAL_TTL);
    }

    /**
     * The refusal still in force for an environment.
     *
     * @return array{issue:string,at:int}|null
     */
    public static function refusal(string $environment): ?array
    {
        $stored = get_transient(self::refusalKey($environment));
        if (!$stored) {
            return null;
        }
        $stored = is_array($stored) ? $stored : [];
        return ['issue' => (string) ($stored['issue'] ?? ''), 'at' => (int) ($stored['at'] ?? 0)];
    }

    public static function forgetRefusals(): void
    {
        delete_transient(self::refusalKey('live'));
        delete_transient(self::refusalKey('sandbox'));
    }

    /**
     * Why a subscription bought with PayPal renews by invoice, for the order and subscription notes.
     *
     * @param bool        $settingOn The "Subscription renewals" setting saves payment methods.
     * @param string|null $issue     PayPal's refusal issue, when PayPal refused to save.
     */
    public static function reason(bool $settingOn, ?string $issue): string
    {
        if (!$settingOn) {
            return __('PayPal accounts and cards are not saved on this store, so this subscription renews by invoice.', 'stackless-lite');
        }
        if ($issue !== null) {
            return sprintf(
                /* translators: %s: PayPal issue code, e.g. NOT_ENABLED_TO_VAULT_PAYMENT_SOURCE */
                __('PayPal refused to save the buyer’s payment method (%s), so this subscription renews by invoice. Turn on Vault (Save payment methods) for your PayPal app to charge renewals automatically.', 'stackless-lite'),
                $issue !== '' ? $issue : __('no reason given', 'stackless-lite')
            );
        }
        return __('PayPal did not return a saved payment method, so this subscription renews by invoice.', 'stackless-lite');
    }

    /**
     * Orders whose payment never changes how a subscription renews: renewal invoices and plan
     * switch payments keep the subscription's renewal mode and saved method as they are.
     */
    public static function keepsRenewalMode(\WC_Order $order): bool
    {
        if (function_exists('stackless_is_renewal_order') && stackless_is_renewal_order($order)) {
            return true;
        }
        return (string) $order->get_meta('_stackless_switch_subscription_id') !== '';
    }

    /**
     * A first payment that left no saved method: its automatic subscriptions renew by invoice.
     *
     * @return int How many subscriptions moved to invoices.
     */
    public static function renewByInvoice(\WC_Order $order, string $reason): int
    {
        if (self::keepsRenewalMode($order) || !function_exists('stackless_get_order_subscriptions')) {
            return 0;
        }
        $moved = 0;
        foreach (stackless_get_order_subscriptions($order) as $subscription) {
            if (!$subscription instanceof \WC_Order || !in_array($subscription->get_payment_method(), ['', Gateway::ID], true)) {
                continue;
            }
            if ((string) $subscription->get_meta(\Stackless\Contracts\SubscriptionData::META_TOKEN_ID) !== '') {
                continue;
            }
            if (apply_filters('stackless_subscription_renew_by_invoice', false, $subscription, $reason)) {
                $moved++;
            }
        }
        if ($moved > 0) {
            $order->add_order_note($reason);
        }
        return $moved;
    }
}
