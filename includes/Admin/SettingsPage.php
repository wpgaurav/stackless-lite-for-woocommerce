<?php

namespace Stackless\Admin;

use Stackless\Core\Module;
use Stackless\Core\ModuleRegistry;
use Stackless\Core\OptionCache;

defined('ABSPATH') || exit;

/**
 * Top-level "Stackless" admin menu.
 *
 *  Stackless → Dashboard   module cards with instant on/off switches, search and filters
 *            → (module screens: Subscriptions, Invoices, Licenses… register under PARENT)
 *            → Settings    grouped sidebar of enabled modules, WooCommerce-native fields
 *            → Emails      the designed customer emails (EmailTemplates) and every other WooCommerce
 *                          email Stackless adds, linked to its WooCommerce settings
 *            → License     plugin license + updates
 *
 * Shared screen parts (header, empty state, menu order) live in UI.
 */
final class SettingsPage
{
    /** Parent slug for every Stackless admin screen. Modules: add_submenu_page(SettingsPage::PARENT, …). */
    public const PARENT = 'stackless';
    public const SLUG = self::PARENT;
    public const SETTINGS = 'stackless-settings';
    public const EMAILS = 'stackless-emails';
    /** Its own slug: the Stackless theme's Appearance screen owns "stackless-license". */
    public const LICENSE = 'stackless-woo-license';
    /** The License page's slug before 2.3.x; old links land on LICENSE unless another screen claims it. */
    private const LEGACY_LICENSE = 'stackless-license';
    public const CAP = 'manage_woocommerce';
    private const LICENSE_MODULE = 'plugin_license';

    /** @var ModuleRegistry */
    private $modules;

    /** @var bool Whether this request registered the hidden page for the old License slug. */
    private $legacyLicensePage = false;

    /** @var string[] */
    private $hooks = [];

    public function __construct(ModuleRegistry $modules)
    {
        $this->modules = $modules;
    }

    /** Dashboard URL, or a module's settings URL when $module is given. */
    public static function url(string $module = '', array $args = []): string
    {
        if ($module === '') {
            $base = ['page' => self::PARENT];
        } elseif ($module === self::LICENSE_MODULE) {
            $base = ['page' => self::LICENSE];
        } else {
            $base = ['page' => self::SETTINGS, 'module' => $module];
        }
        return add_query_arg(array_merge($base, $args), admin_url('admin.php'));
    }

    public function register(): void
    {
        add_action('admin_menu', [$this, 'menuTop'], 9);
        add_action('admin_menu', [$this, 'menuBottom'], 99);
        add_action('admin_init', [$this, 'legacyRedirect'], 1);
        add_action('admin_menu', [$this, 'legacyLicensePage'], 1000);
        add_action('admin_init', [$this, 'save']);
        add_action('admin_enqueue_scripts', [$this, 'assets']);
        add_action('wp_ajax_stackless_toggle_module', [$this, 'ajaxToggle']);
        Toast::register();
        Documentation::register();
        UI::register();
        EmailTemplates::register();
        add_filter('woocommerce_screen_ids', [$this, 'screenIds']);
        add_filter('plugin_action_links_' . plugin_basename(STACKLESS_PLUGIN_FILE), function ($links) {
            array_unshift($links, '<a href="' . esc_url(self::url()) . '">' . esc_html__('Modules', 'stackless-lite') . '</a>');
            return $links;
        });
        add_filter('plugin_row_meta', function ($meta, $file) {
            if ($file === plugin_basename(STACKLESS_PLUGIN_FILE)) {
                $docs = Documentation::link('dashboard');
                if ($docs !== '') {
                    $meta[] = $docs;
                }
                // Pro's changelog; Lite's lives in its WordPress.org listing.
                $changelog = Documentation::changelogUrl();
                if (!defined('STACKLESS_LITE_VERSION') && $changelog !== '') {
                    $meta[] = '<a href="' . esc_url($changelog) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Changelog', 'stackless-lite') . '<span class="screen-reader-text"> ' . esc_html__('(opens in a new tab)', 'stackless-lite') . '</span></a>';
                }
            }
            return $meta;
        }, 10, 2);
    }

    public function menuTop(): void
    {
        $this->hooks[] = (string) add_menu_page(
            __('Stackless', 'stackless-lite'),
            __('Stackless', 'stackless-lite'),
            self::CAP,
            self::PARENT,
            [$this, 'renderDashboard'],
            Icons::menuDataUri(),
            55.7
        );
        $this->hooks[] = (string) add_submenu_page(self::PARENT, __('Stackless modules', 'stackless-lite'), __('Dashboard', 'stackless-lite'), self::CAP, self::PARENT, [$this, 'renderDashboard']);
    }

    public function menuBottom(): void
    {
        $this->hooks[] = (string) add_submenu_page(self::PARENT, __('Stackless settings', 'stackless-lite'), __('Settings', 'stackless-lite'), self::CAP, self::SETTINGS, [$this, 'renderSettings']);
        $this->hooks[] = (string) add_submenu_page(\Stackless\Core\Staff::parentPage(), __('Emails', 'stackless-lite'), __('Emails', 'stackless-lite'), \Stackless\Core\Staff::EMAILS, self::EMAILS, [$this, 'renderEmails']);
        if ($this->modules->get(self::LICENSE_MODULE)) {
            $this->hooks[] = (string) add_submenu_page(self::PARENT, __('Stackless license', 'stackless-lite'), __('License', 'stackless-lite'), self::CAP, self::LICENSE, [$this, 'renderLicense']);
        }
    }

    /** WooCommerce loads its admin styles/scripts (select2, tooltips, color picker) on these screens. */
    public function screenIds(array $ids): array
    {
        global $submenu;
        $hooks = array_filter($this->hooks);
        // Module screens registered under PARENT get WooCommerce admin assets too.
        foreach ((array) ($submenu[self::PARENT] ?? []) as $item) {
            if (!empty($item[2])) {
                $hooks[] = get_plugin_page_hookname($item[2], self::PARENT);
            }
        }
        return array_values(array_unique(array_merge($ids, $hooks)));
    }

    /**
     * Keeps old ?page=stackless-license links working when no other screen uses that slug. The
     * Stackless theme's license screen (Appearance) has the same slug; when it is there, the slug
     * stays the theme's. Otherwise a hidden page claims it, so WordPress lets the request reach
     * admin_init, where legacyRedirect() sends it to the License page.
     */
    public function legacyLicensePage(): void
    {
        global $_registered_pages;
        if (!$this->modules->get(self::LICENSE_MODULE) || class_exists('Stackless_Theme_License', false)) {
            return;
        }
        foreach (array_keys((array) $_registered_pages) as $hook) {
            if (substr((string) $hook, -strlen('_page_' . self::LEGACY_LICENSE)) === '_page_' . self::LEGACY_LICENSE) {
                return;
            }
        }
        add_submenu_page('', __('Stackless license', 'stackless-lite'), '', self::CAP, self::LEGACY_LICENSE, [$this, 'renderLicense']);
        $this->legacyLicensePage = true;
    }

    /** Old WooCommerce → Stackless URLs (?page=stackless&tab=id) and the old License slug keep working. */
    public function legacyRedirect(): void
    {
        // phpcs:disable WordPress.Security.NonceVerification
        if ($this->legacyLicensePage && isset($_GET['page']) && $_GET['page'] === self::LEGACY_LICENSE && current_user_can(self::CAP)) {
            $extra = array_diff_key(wp_unslash($_GET), ['page' => 1]);
            wp_safe_redirect(add_query_arg(array_merge(['page' => self::LICENSE], array_map('sanitize_text_field', array_filter($extra, 'is_scalar'))), admin_url('admin.php')));
            exit;
        }
        if (!isset($_GET['page'], $_GET['tab']) || $_GET['page'] !== self::PARENT || !current_user_can(self::CAP)) {
            return;
        }
        $tab = sanitize_key(wp_unslash($_GET['tab']));
        $extra = array_diff_key(wp_unslash($_GET), ['page' => 1, 'tab' => 1]);
        // phpcs:enable
        wp_safe_redirect(self::url($tab === 'modules' ? '' : $tab, array_map('sanitize_text_field', array_filter($extra, 'is_scalar'))));
        exit;
    }

    /** The shared admin CSS/JS on every Stackless screen; WooCommerce's select and tooltip assets on ours. */
    public function assets(string $hook): void
    {
        if (!in_array($hook, $this->hooks, true) && !UI::isScreen()) {
            return;
        }
        if (in_array($hook, $this->hooks, true)) {
            wp_enqueue_style('woocommerce_admin_styles');
            wp_enqueue_script('wc-enhanced-select');
        }
        wp_enqueue_style('stackless-admin', STACKLESS_PLUGIN_URL . 'assets/css/admin.css', [], STACKLESS_VERSION);
        wp_enqueue_script('stackless-admin', STACKLESS_PLUGIN_URL . 'assets/js/admin.js', [], STACKLESS_VERSION, true);
        wp_localize_script('stackless-admin', 'stacklessAdmin', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('stackless_toggle_module'),
            'i18n' => [
                'on' => __('On', 'stackless-lite'),
                'off' => __('Off', 'stackless-lite'),
                'failed' => __('Could not save. Reload and try again.', 'stackless-lite'),
                /* translators: %s: module name */
                'turnedOn' => __('%s is on.', 'stackless-lite'),
                /* translators: %s: module name */
                'turnedOff' => __('%s is off.', 'stackless-lite'),
                /* translators: 1: enabled count, 2: total */
                'count' => __('%1$d of %2$d on', 'stackless-lite'),
                'copied' => __('Copied', 'stackless-lite'),
            ],
        ]);
    }

    /* ------------------------------------------------------------------ */

    public function ajaxToggle(): void
    {
        check_ajax_referer('stackless_toggle_module', 'nonce');
        if (!current_user_can(self::CAP)) {
            wp_send_json_error(['message' => __('You are not allowed to change modules.', 'stackless-lite')], 403);
        }
        $id = isset($_POST['module']) ? sanitize_key(wp_unslash($_POST['module'])) : '';
        $module = $this->modules->get($id);
        if (!$module) {
            wp_send_json_error(['message' => __('Unknown module.', 'stackless-lite')], 400);
        }
        $on = !empty($_POST['enabled']) && $_POST['enabled'] !== 'false';
        try {
            $ids = $this->modules->setModuleEnabled($id, $on, true);
        } catch (\DomainException $error) {
            wp_send_json_error(['message' => $error->getMessage()], 409);
        } catch (\Throwable $error) {
            \Stackless\Core\Logger::log($id, 'Toggle failed: ' . $error->getMessage(), 'error');
            wp_send_json_error(['message' => __('Could not save. Reload and try again.', 'stackless-lite')], 503);
        }
        update_option('stackless_flush_rewrite', 1);
        wp_send_json_success([
            'enabled' => $on,
            'settingsUrl' => ($on && $module->settingsFields()) ? self::url($id) : '',
            'count' => count($ids),
            'total' => count($this->modules->all()),
        ]);
    }

    public function save(): void
    {
        if (empty($_POST['stackless_settings_nonce']) || !current_user_can(self::CAP)) {
            return;
        }
        check_admin_referer('stackless_settings', 'stackless_settings_nonce');
        $id = isset($_POST['stackless_module']) ? sanitize_key(wp_unslash($_POST['stackless_module'])) : '';
        $module = $this->modules->get($id);
        if (!$module || !$module->settingsFields()) {
            return;
        }
        \WC_Admin_Settings::save_fields($module->settingsFields());
        OptionCache::flush(); // a module's fields can depend on its saved settings
        do_action('stackless_settings_saved_' . $module->id());
        wp_safe_redirect(self::url($id, ['updated' => '1']));
        exit;
    }

    /* ------------------------------------------------------------------ */

    private function groups(): array
    {
        return [
            'subscriptions' => __('Subscriptions', 'stackless-lite'),
            'payments' => __('Payments', 'stackless-lite'),
            'checkout' => __('Checkout', 'stackless-lite'),
            'sales' => __('Sales & invoices', 'stackless-lite'),
            'currency' => __('Currency', 'stackless-lite'),
            'access' => __('Access & licensing', 'stackless-lite'),
            'catalog' => __('Catalog', 'stackless-lite'),
            'store' => __('Store tools', 'stackless-lite'),
            'admin' => __('Admin', 'stackless-lite'),
        ];
    }

    /** @return array<string, Module[]> group => modules, in group order */
    private function byGroup(?callable $filter = null): array
    {
        $out = array_fill_keys(array_keys($this->groups()), []);
        foreach ($this->modules->all() as $id => $module) {
            if ($filter && !$filter($module)) {
                continue;
            }
            $out[$module->group()][$id] = $module;
        }
        foreach ($out as $group => $mods) {
            uasort($mods, function (Module $a, Module $b) {
                return strcasecmp($a->title(), $b->title());
            });
            $out[$group] = $mods;
        }
        return array_filter($out);
    }

    private function header(string $title, string $subtitle = '', string $docs = ''): void
    {
        UI::header(['title' => $title, 'description' => $subtitle, 'docs' => $docs]);
    }

    private function notices(): void
    {
        if (!empty($_GET['updated'])) { // phpcs:ignore WordPress.Security.NonceVerification
            echo Toast::notice(__('Settings saved.', 'stackless-lite'), 'success', 'is-dismissible stackless-notice'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Toast::notice().
        }
    }

    private function maybeFlush(): void
    {
        if (get_option('stackless_flush_rewrite')) {
            delete_option('stackless_flush_rewrite');
            flush_rewrite_rules(false);
        }
    }

    /* ---------------------------- Dashboard --------------------------- */

    public function renderDashboard(): void
    {
        $this->maybeFlush();
        $all = $this->modules->all();
        $enabled = count($this->modules->enabledIds());
        echo '<div class="wrap stackless-admin stackless-screen stackless-dashboard">';
        $this->header(__('Stackless', 'stackless-lite'), __('Switch on only the modules you use. Disabled modules do not start their features.', 'stackless-lite'), 'dashboard');
        $this->notices();

        echo '<div class="stackless-toolbar">';
        echo '<label class="stackless-search">' . Icons::svg('search', 18) . '<span class="screen-reader-text">' . esc_html__('Search modules', 'stackless-lite') . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
        echo '<input type="search" id="stackless-module-search" placeholder="' . esc_attr__('Search modules', 'stackless-lite') . '"></label>';
        echo '<div class="stackless-filters" role="group" aria-label="' . esc_attr__('Filter modules', 'stackless-lite') . '">';
        foreach (['all' => __('All', 'stackless-lite'), 'on' => __('On', 'stackless-lite'), 'off' => __('Off', 'stackless-lite')] as $key => $label) {
            printf('<button type="button" class="stackless-filter%s" data-filter="%s" aria-pressed="%s">%s</button>', $key === 'all' ? ' is-active' : '', esc_attr($key), $key === 'all' ? 'true' : 'false', esc_html($label));
        }
        echo '</div>';
        /* translators: 1: enabled count, 2: total */
        echo '<span class="stackless-count" id="stackless-module-count">' . esc_html(sprintf(__('%1$d of %2$d on', 'stackless-lite'), $enabled, count($all))) . '</span>';
        echo '</div>';

        foreach ($this->byGroup() as $group => $mods) {
            $label = $this->groups()[$group] ?? ucfirst($group);
            echo '<section class="stackless-group" data-group="' . esc_attr($group) . '">';
            echo '<h2 class="stackless-group__title">' . Icons::svg(Icons::GROUPS[$group] ?? 'sparkles', 18) . esc_html($label) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput
            echo '<div class="stackless-grid">';
            foreach ($mods as $id => $module) {
                $this->card($id, $module);
            }
            echo '</div></section>';
        }
        /** Extra dashboard sections after the module groups (cards inside `.stackless-group` take part in search). */
        do_action('stackless_dashboard_after_groups');
        echo '<p class="stackless-empty" hidden>' . esc_html__('No modules match your search.', 'stackless-lite') . '</p>';
        echo '</div>';
    }

    private function card(string $id, Module $module): void
    {
        $on = $this->modules->isEnabled($id);
        $blocked = $on ? $this->modules->blockedReason($id) : $this->modules->setupFailure($id);
        $settings = $on && $module->settingsFields() ? self::url($id) : '';
        $switchId = 'stackless-switch-' . $id;
        printf(
            '<article class="stackless-card%s" data-module="%s" data-state="%s" data-search="%s">',
            $on ? ' is-on' : '',
            esc_attr($id),
            $on ? 'on' : 'off',
            esc_attr(strtolower($module->title() . ' ' . $module->description() . ' ' . $module->group()))
        );
        echo '<div class="stackless-card__head">';
        echo '<span class="stackless-card__icon">' . Icons::svg(Icons::forModule($id, $module->group()), 22) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
        echo '<h3 class="stackless-card__title"><label for="' . esc_attr($switchId) . '">' . esc_html($module->title()) . '</label></h3>';
        printf(
            '<button type="button" role="switch" id="%s" class="stackless-switch" aria-checked="%s" data-module="%s"><span class="stackless-switch__track" aria-hidden="true"><span class="stackless-switch__thumb"></span></span><span class="screen-reader-text">%s</span></button>',
            esc_attr($switchId),
            $on ? 'true' : 'false',
            esc_attr($id),
            /* translators: %s: module name */
            esc_html(sprintf(__('Enable %s', 'stackless-lite'), $module->title()))
        );
        echo '</div>';
        echo '<p class="stackless-card__desc">' . esc_html($module->description()) . '</p>';
        echo '<div class="stackless-card__foot">';
        if ($blocked) {
            echo '<span class="stackless-card__blocked">' . Icons::svg('info-circle', 16) . esc_html($blocked) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
        }
        echo Documentation::link($id, __('Docs', 'stackless-lite'), 'stackless-card__docs'); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in Documentation::link().
        $screen = UI::screenUrl($id);
        if ($screen !== '') {
            // Shown while the module is on (its screen exists only then); admin.js toggles it with the switch.
            printf(
                '<a class="stackless-card__link stackless-card__link--open"%s href="%s">%s</a>',
                $on ? '' : ' hidden',
                esc_url($screen),
                esc_html__('Open', 'stackless-lite')
            );
        }
        printf(
            '<a class="stackless-card__link stackless-card__link--settings"%s href="%s">%s%s</a>',
            $settings === '' ? ' hidden' : '',
            esc_url($settings ?: self::url($id)),
            esc_html__('Settings', 'stackless-lite'),
            Icons::svg('chevron-right', 16) // phpcs:ignore WordPress.Security.EscapeOutput
        );
        echo '</div></article>';
    }

    /* ----------------------------- Settings --------------------------- */

    public function renderSettings(): void
    {
        $this->maybeFlush();
        $configurable = $this->byGroup(function (Module $m) {
            return $m->id() !== self::LICENSE_MODULE && $this->modules->isEnabled($m->id()) && $m->settingsFields();
        });
        $requested = isset($_GET['module']) ? sanitize_key(wp_unslash($_GET['module'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
        /**
         * A callable that renders the main panel instead of a module's settings form, or null.
         * Used with `stackless_settings_sidebar` to add read-only screens to Settings.
         */
        $view = apply_filters('stackless_settings_view', null);
        $view = is_callable($view) ? $view : null;
        $extraSidebar = has_action('stackless_settings_sidebar');
        $current = null;
        foreach ($view ? [] : $configurable as $mods) {
            if ($requested !== '' && isset($mods[$requested])) {
                $current = $mods[$requested];
                break;
            }
            if ($requested === '' && !$current) {
                $current = reset($mods) ?: null;
            }
        }

        echo '<div class="wrap stackless-admin stackless-screen stackless-settings">';
        $this->header(__('Settings', 'stackless-lite'), __('Configure the modules you have switched on.', 'stackless-lite'), 'dashboard');
        $this->notices();

        if (!$configurable && !$view && !$extraSidebar) {
            echo $this->noSettings() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in UI::emptyState().
            return;
        }

        echo '<div class="stackless-layout">';
        // The module list prints twice: a sidebar on wide screens and, under 782px, one folded
        // "Modules: current" disclosure above the form (CSS picks one), so phones see the form first.
        ob_start();
        foreach ($configurable as $group => $mods) {
            echo '<p class="stackless-sidebar__group">' . esc_html($this->groups()[$group] ?? ucfirst($group)) . '</p><ul>';
            foreach ($mods as $id => $module) {
                $active = $current && $current->id() === $id;
                printf(
                    '<li><a href="%s" class="stackless-sidebar__link%s"%s>%s<span>%s</span></a></li>',
                    esc_url(self::url($id)),
                    $active ? ' is-current' : '',
                    $active ? ' aria-current="page"' : '',
                    Icons::svg(Icons::forModule($id, $module->group()), 18), // phpcs:ignore WordPress.Security.EscapeOutput
                    esc_html($module->title())
                );
            }
            echo '</ul>';
        }
        /** Extra sidebar groups after the module groups (same `.stackless-sidebar__*` markup). */
        do_action('stackless_settings_sidebar', $view !== null);
        $sidebar = (string) ob_get_clean();
        echo '<nav class="stackless-sidebar" aria-label="' . esc_attr__('Modules', 'stackless-lite') . '">' . $sidebar . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
        echo '<details class="stackless-sidebar-compact"><summary><span class="stackless-sidebar-compact__label">' . esc_html__('Modules', 'stackless-lite') . '</span>'
            . ($current ? '<span class="stackless-sidebar-compact__current">' . esc_html($current->title()) . '</span>' : '')
            . '</summary><nav aria-label="' . esc_attr__('Modules', 'stackless-lite') . '">' . $sidebar . '</nav></details>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.

        echo '<div class="stackless-main">';
        if ($view) {
            call_user_func($view);
        } elseif (!$configurable) {
            echo $this->noSettings(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in UI::emptyState().
        } elseif (!$current) {
            echo '<div class="stackless-panel"><p>' . esc_html__('That module is switched off or has no settings.', 'stackless-lite') . '</p></div>';
        } else {
            $this->moduleForm($current);
        }
        echo '</div></div></div>';
    }

    private function noSettings(): string
    {
        /**
         * Whether this user can open the module Dashboard. White label closes it to the client.
         *
         * @param bool $open
         */
        if (!apply_filters('stackless_dashboard_open', true)) {
            return UI::emptyState(__('Nothing to set up here yet', 'stackless-lite'), __('Settings appear here when a feature that has them is switched on.', 'stackless-lite'));
        }
        return UI::emptyState(
            __('No module settings yet', 'stackless-lite'),
            __('Switch on a module from the Dashboard to configure it here.', 'stackless-lite'),
            [__('Open Dashboard', 'stackless-lite'), self::url()],
            'dashboard'
        );
    }

    private function moduleForm(Module $module): void
    {
        echo '<div class="stackless-panel">';
        echo '<div class="stackless-panel__head"><span class="stackless-card__icon">' . Icons::svg(Icons::forModule($module->id(), $module->group()), 22) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
        echo '<div><h2>' . esc_html($module->title()) . '</h2><p>' . esc_html($module->description()) . '</p></div>';
        $docs = Documentation::link($module->id(), sprintf(/* translators: %s: module name */ __('How to set up %s', 'stackless-lite'), $module->title()));
        if ($docs !== '') {
            echo '<p class="stackless-panel__docs">' . Icons::svg('book', 16) . $docs . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- local SVG; link escaped in Documentation::link().
        }
        echo '</div>';
        echo '<form method="post" action="" class="stackless-form woocommerce">';
        wp_nonce_field('stackless_settings', 'stackless_settings_nonce');
        echo '<input type="hidden" name="stackless_module" value="' . esc_attr($module->id()) . '">';
        \WC_Admin_Settings::output_fields($module->settingsFields());
        do_action('stackless_settings_after_' . $module->id());
        /**
         * Whether a module's settings form shows "Save changes". Return false for a screen with nothing to save.
         *
         * @param bool   $show
         * @param string $module Module id.
         */
        if (apply_filters('stackless_settings_show_save', true, $module->id())) {
            echo '<div class="stackless-form__actions">';
            submit_button(__('Save changes', 'stackless-lite'), 'primary', 'submit', false);
            echo '</div>';
        }
        echo '</form></div>';
    }

    /* ------------------------------ License --------------------------- */

    public function renderLicense(): void
    {
        $module = $this->modules->get(self::LICENSE_MODULE);
        echo '<div class="wrap stackless-admin stackless-screen stackless-license">';
        $this->header(__('License', 'stackless-lite'), __('Activate your license for automatic updates and support. Every feature works without it.', 'stackless-lite'), 'plugin_license');
        $active = $module && $this->modules->isEnabled(self::LICENSE_MODULE);
        // The license screen shows its own result notices; skip "Settings saved." when one is waiting.
        if (!($active && method_exists($module, 'hasFlash') && $module->hasFlash())) {
            $this->notices();
        }
        if ($active && method_exists($module, 'renderScreen')) {
            $module->renderScreen();
        } elseif ($active && $module->settingsFields()) {
            echo '<div class="stackless-narrow">';
            $this->moduleForm($module);
            echo '</div>';
        } else {
            echo '<div class="stackless-narrow"><div class="stackless-panel"><p>' . esc_html__('Turn on the License & Updates module on the Dashboard to manage your license.', 'stackless-lite') . '</p></div></div>';
        }
        echo '</div>';
    }

    /* ------------------------------ Emails ---------------------------- */

    /**
     * Every WooCommerce email Stackless adds (WC_Email classes in the Stackless namespace).
     *
     * @param array<string,object> $emails WC()->mailer()->get_emails(): key => email.
     * @return array<string,\WC_Email> key => email, in the order WooCommerce lists them
     */
    public static function stacklessEmails(array $emails): array
    {
        $out = [];
        foreach ($emails as $key => $email) {
            if ($email instanceof \WC_Email && strpos(get_class($email), 'Stackless\\') === 0) {
                $out[(string) $key] = $email;
            }
        }
        return $out;
    }

    /** WooCommerce → Settings → Emails → this email. */
    public static function emailSettingsUrl(string $key): string
    {
        return add_query_arg(['page' => 'wc-settings', 'tab' => 'email', 'section' => strtolower($key)], admin_url('admin.php'));
    }

    /** Title of the module an email class belongs to (by namespace), '' when unknown. */
    private function emailModule(object $email): string
    {
        $class = get_class($email);
        foreach ($this->modules->all() as $module) {
            $namespace = substr(get_class($module), 0, (int) strrpos(get_class($module), '\\') + 1);
            if ($namespace !== '' && strpos($class, $namespace) === 0) {
                return $module->title();
            }
        }
        return '';
    }

    /**
     * Stackless → Emails: the emails designed under Stackless (EmailTemplates), then the other
     * Stackless WooCommerce emails, linked to WooCommerce's email settings.
     */
    public function renderEmails(): void
    {
        $emails = function_exists('WC') && WC() ? self::stacklessEmails((array) WC()->mailer()->get_emails()) : [];
        EmailTemplates::screen($emails, [$this, 'emailsTable']);
    }

    /**
     * The Stackless emails managed in WooCommerce → Settings → Emails.
     *
     * @param array<string,\WC_Email> $emails key => email.
     */
    public function emailsTable(array $emails): void
    {
        echo '<div class="stackless-table-scroll"><table class="widefat striped stackless-table"><thead><tr>';
        echo '<th scope="col">' . esc_html__('Email', 'stackless-lite') . '</th><th scope="col">' . esc_html__('Module', 'stackless-lite') . '</th><th scope="col">' . esc_html__('Recipient', 'stackless-lite') . '</th><th scope="col">' . esc_html__('Status', 'stackless-lite') . '</th><th scope="col"><span class="screen-reader-text">' . esc_html__('Actions', 'stackless-lite') . '</span></th>';
        echo '</tr></thead><tbody>';
        foreach ($emails as $key => $email) {
            $url = self::emailSettingsUrl($key);
            $recipient = $email->is_customer_email() ? __('Customer', 'stackless-lite') : (string) $email->get_recipient();
            echo '<tr>';
            echo '<td><a href="' . esc_url($url) . '"><strong>' . esc_html((string) $email->get_title()) . '</strong></a><br><span class="description">' . esc_html(wp_strip_all_tags((string) $email->get_description())) . '</span></td>';
            echo '<td>' . esc_html($this->emailModule($email)) . '</td>';
            echo '<td>' . esc_html($recipient !== '' ? $recipient : (string) get_option('admin_email')) . '</td>';
            echo '<td>' . ($email->is_enabled() ? '<span class="stackless-badge stackless-badge--on">' . esc_html__('On', 'stackless-lite') . '</span>' : '<span class="stackless-badge">' . esc_html__('Off', 'stackless-lite') . '</span>') . '</td>';
            echo '<td><a class="button" href="' . esc_url($url) . '">' . esc_html__('Manage', 'stackless-lite') . '</a></td>';
            echo '</tr>';
        }
        echo '</tbody></table></div>';
    }
}
