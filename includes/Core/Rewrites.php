<?php

namespace Stackless\Core;

defined('ABSPATH') || exit;

/**
 * Refreshes the site's address rules once after the addresses Stackless adds (My Account pages,
 * the product feeds) may have changed: another set of modules, another plugin version, a saved
 * setting (a page's address is one) or another plugin switched on or off, which can pause a module.
 *
 * The refresh runs in the next request of any kind, before it looks up its page. So a new account
 * page opens for the first customer who tries it, and an address of a module that is off is gone.
 */
final class Rewrites
{
    /** What the stored rules were last refreshed for. Autoloaded: read on every request. */
    public const OPTION = 'stackless_rewrite_state';

    /** Call after the enabled modules booted. */
    public static function boot(ModuleRegistry $modules): void
    {
        add_action('activated_plugin', [self::class, 'refreshSoon']);
        add_action('deactivated_plugin', [self::class, 'refreshSoon']);

        $ids = $modules->enabledIds();
        sort($ids);
        $state = STACKLESS_VERSION . ' ' . md5(implode(',', $ids));
        if (get_option(self::OPTION) === $state) {
            return;
        }
        // Late, so every plugin has registered its own addresses.
        add_action('wp_loaded', static function () use ($state): void {
            flush_rewrite_rules(false);
            // When another visitor stored the same rules a moment ago, WordPress changes nothing and
            // goes on with the old copy this request started with. Read them again.
            wp_cache_delete('rewrite_rules', 'options');
            wp_cache_delete('alloptions', 'options');
            update_option(self::OPTION, $state, true);
            // Earlier versions kept the refresh waiting here until a Stackless screen was opened.
            delete_option('stackless_flush_rewrite');
        }, 99);
    }

    /** Refresh in the next request. */
    public static function refreshSoon(): void
    {
        update_option(self::OPTION, '', true);
    }
}
