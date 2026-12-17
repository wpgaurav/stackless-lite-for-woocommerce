<?php
namespace Stackless\Core;

defined('ABSPATH') || exit;

/** Per-site WordPress capabilities. Do not grant general store administration to operators. */
final class Staff
{
    public const HEALTH = 'stackless_view_health';
    public const EMAILS = 'stackless_edit_emails';
    public const INVOICES = 'stackless_manage_invoices';
    public const QUOTES = 'stackless_manage_quotes';
    public const LICENSES = 'stackless_manage_licenses';
    public const BALANCES = 'stackless_adjust_balances';
    public const PAYOUTS = 'stackless_approve_payouts';

    public static function boot(): void
    {
        add_filter('user_has_cap', [self::class, 'map'], 10, 4);
        add_filter('woocommerce_prevent_admin_access', static function ($prevent) {
            foreach (array_keys(self::labels()) as $cap) {
                if (current_user_can($cap)) {
                    return false;
                }
            }
            return $prevent;
        });
        if (!defined('STACKLESS_LITE_VERSION')) {
            add_action('edit_user_profile', [self::class, 'profile']);
            add_action('edit_user_profile_update', [self::class, 'save']);
        }
    }

    public static function map(array $all, array $needed, array $args, $user): array
    {
        if (!empty($all['manage_woocommerce']) && array_intersect(['administrator', 'shop_manager'], (array) $user->roles)) {
            foreach ([self::HEALTH, self::EMAILS, self::INVOICES, self::QUOTES, self::LICENSES, self::BALANCES, self::PAYOUTS] as $cap) {
                $all += [$cap => true];
            }
        }
        return $all;
    }

    private static function labels(): array
    {
        if (defined('STACKLESS_LITE_VERSION')) {
            return [self::EMAILS => __('Edit email designs', 'stackless-lite')];
        }
        return [
            self::HEALTH => __('View store health', 'stackless-lite'),
            self::INVOICES => __('Manage invoices', 'stackless-lite'),
            self::QUOTES => __('Manage quotes', 'stackless-lite'),
            self::EMAILS => __('Edit email designs', 'stackless-lite'),
            self::LICENSES => __('Manage customer licenses', 'stackless-lite'),
            self::BALANCES => __('Manage gift card balances', 'stackless-lite'),
            self::PAYOUTS => __('Manage affiliate commissions and payouts', 'stackless-lite'),
        ];
    }

    public static function parentPage(): string
    {
        return current_user_can('manage_woocommerce') ? \Stackless\Admin\SettingsPage::PARENT : 'index.php';
    }

    private static function assignable($user): bool
    {
        return $user instanceof \WP_User && $user->ID !== get_current_user_id()
            && current_user_can('manage_options') && current_user_can('promote_user', $user->ID)
            && current_user_can('edit_user', $user->ID) && !user_can($user, 'manage_woocommerce')
            && !user_can($user, 'manage_options') && apply_filters('stackless_staff_assignable', true);
    }

    public static function profile($user): void
    {
        if (!self::assignable($user)) {
            return;
        }
        echo '<h2>' . esc_html__('Stackless store access', 'stackless-lite') . '</h2>';
        wp_nonce_field('stackless_staff_' . $user->ID, 'stackless_staff_nonce');
        echo '<p>' . esc_html__('Granted tasks appear under Dashboard. Store settings and payment credentials stay restricted.', 'stackless-lite') . '</p>';
        foreach (self::labels() as $cap => $label) {
            $inherited = !empty($user->allcaps[$cap]) && empty($user->caps[$cap]);
            echo '<p><label><input type="checkbox" name="stackless_staff[]" value="' . esc_attr($cap) . '" '
                . checked(user_can($user, $cap), true, false) . disabled($inherited, true, false) . '> ' . esc_html($label) . '</label></p>';
        }
    }

    public static function save($id): void
    {
        if (empty($_POST['stackless_staff_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['stackless_staff_nonce'])), 'stackless_staff_' . $id)) {
            return;
        }
        $user = get_userdata((int) $id);
        if (!$user || !self::assignable($user)) {
            return;
        }
        $selected = (array) ($_POST['stackless_staff'] ?? []);
        foreach (self::labels() as $cap => $label) {
            $grant = in_array($cap, $selected, true);
            if ($grant && !user_can($user, $cap)) {
                $user->add_cap($cap);
            } elseif (!$grant && !empty($user->caps[$cap])) {
                $user->remove_cap($cap);
            } else {
                continue;
            }
            Logger::log('staff', sprintf('Operator %d changed %s for user %d. Result %d.', get_current_user_id(), $cap, $id, (int) user_can($user, $cap)));
        }
    }
}
