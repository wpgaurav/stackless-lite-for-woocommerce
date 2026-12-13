<?php

namespace Stackless\Admin;

use Stackless\Core\Plugin;

defined('ABSPATH') || exit;

/**
 * Shared building blocks for every screen under the Stackless menu, so the Dashboard, Settings,
 * License and module screens look and behave the same (see ARCHITECTURE.md, "Admin UI").
 *
 *  - UI::open() / UI::close()   the page shell: <div class="wrap stackless-admin stackless-screen">
 *  - UI::header([...])          icon, title, "Documentation" link, one-line description, the
 *                               Dashboard / Settings / License / Docs nav, and the screen's actions
 *  - UI::emptyState(...)        the card a list shows while it has no rows
 *  - UI::token(...)             a long key or file name on one line, with an optional copy button
 *  - .stackless-table-scroll    wrapper for every custom table (scrolls sideways on a phone)
 *  - .stackless-stats           row of stat cards that always fills the screen width
 *
 * It also orders the Stackless menu (MENU_ORDER), keeps screens moved out of the menu (HIDDEN)
 * reachable, and loads the shared admin CSS/JS on every Stackless screen.
 */
final class UI
{
    /** Width of every Stackless screen, notices and stat rows included (assets/css/admin.css). */
    public const WIDTH = 1280;

    /**
     * Fixed order of the Stackless menu (page slugs). Stackless for EDD uses the same order, so the
     * two admins match; a screen a plugin lacks is skipped. Slugs not listed keep their relative
     * order just above Billing health.
     */
    public const MENU_ORDER = [
        SettingsPage::PARENT,
        'stackless-subscriptions',
        'stackless-invoices',
        'stackless-quotes',
        'stackless-licenses',
        'stackless-gift-cards',
        'stackless-affiliates',
        'stackless-order-bumps',
        'stackless-post-purchase',
        'stackless-sale-campaigns',
        'stackless-save-offers',
        'stackless-checkout-recovery',
        'stackless-quick-download',
        'stackless-stock-alerts',
        'stackless-delivery-slots',
        'stackless-checkout-fields',
        'stackless-product-feed',
        'stackless-webhooks',
        'stackless-billing-health',
        SettingsPage::SETTINGS,
        SettingsPage::EMAILS,
        SettingsPage::LICENSE,
    ];

    /** Screens that live outside the menu (one-time tools). Reached from their Dashboard card and Settings section. */
    public const HIDDEN = ['stackless-wcs-migration'];

    /** Module id => page slug of its own screen. The Dashboard card links to it ("Open"). */
    public const SCREENS = [
        'back_in_stock' => 'stackless-stock-alerts',
    ];

    public static function register(): void
    {
        add_action('admin_menu', [self::class, 'orderMenu'], 1001);
        add_filter('admin_body_class', [self::class, 'bodyClass']);
        add_filter('parent_file', [self::class, 'parentFile']);
        add_filter('submenu_file', [self::class, 'submenuFile'], 10, 2);
        add_action('current_screen', [self::class, 'hiddenTitle']);
    }

    /** The browser title of a screen outside the menu: WordPress finds none for an empty parent. */
    public static function hiddenTitle(): void
    {
        global $submenu, $title;
        $page = self::page();
        if (!empty($title) || !in_array($page, self::HIDDEN, true) || !isset($submenu['']) || !is_array($submenu[''])) {
            return;
        }
        foreach ($submenu[''] as $item) {
            if (is_array($item) && isset($item[2], $item[3]) && $item[2] === $page) {
                $title = wp_strip_all_tags((string) $item[3]); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the admin page title WordPress could not find.
            }
        }
    }

    /** The current admin page slug (?page=), or ''. */
    public static function page(): string
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
        return isset($_GET['page']) && is_string($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
    }

    /** Whether this request shows a Stackless screen (in the menu, or one of HIDDEN). */
    public static function isScreen(): bool
    {
        $page = self::page();
        if ($page === '' || strpos($page, 'stackless') !== 0) {
            return false;
        }
        if (in_array($page, self::HIDDEN, true)) {
            return true;
        }
        return function_exists('get_admin_page_parent') && get_admin_page_parent() === SettingsPage::PARENT;
    }

    /** URL of a module's own screen, '' when it has none. */
    public static function screenUrl(string $module): string
    {
        /**
         * Module id => page slug of the module's own admin screen (Dashboard "Open" links).
         *
         * @param array<string,string> $screens
         */
        $screens = (array) apply_filters('stackless_admin_screens', self::SCREENS);
        $slug = isset($screens[$module]) && is_string($screens[$module]) ? $screens[$module] : '';
        return $slug === '' ? '' : add_query_arg('page', $slug, admin_url('admin.php'));
    }

    /** Sorts the Stackless submenu into MENU_ORDER, after every module registered its screen. */
    public static function orderMenu(): void
    {
        global $submenu;
        if (!isset($submenu[SettingsPage::PARENT]) || !is_array($submenu[SettingsPage::PARENT])) {
            return;
        }
        $submenu[SettingsPage::PARENT] = self::sortMenu($submenu[SettingsPage::PARENT]); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- reordering our own submenu.
    }

    /**
     * Submenu items in MENU_ORDER; slugs it doesn't list keep their order just above Billing health.
     *
     * @param array<int|string,mixed> $items Submenu items ([title, capability, slug, …]).
     * @return array<int,mixed>
     */
    public static function sortMenu(array $items): array
    {
        $rank = array_flip(self::MENU_ORDER);
        $fallback = (float) $rank['stackless-billing-health'] - 0.5;
        $decorated = [];
        $i = 0;
        foreach ($items as $item) {
            $slug = is_array($item) && isset($item[2]) ? (string) $item[2] : '';
            $decorated[] = [isset($rank[$slug]) ? (float) $rank[$slug] : $fallback, $i++, $item];
        }
        // Rank, then registration order: a stable sort on PHP 7.4 too.
        usort($decorated, static function (array $a, array $b): int {
            return [$a[0], $a[1]] <=> [$b[0], $b[1]];
        });
        return array_column($decorated, 2);
    }

    /** @param mixed $classes */
    public static function bodyClass($classes): string
    {
        return self::isScreen() ? trim((string) $classes . ' stackless-admin-screen') : (string) $classes;
    }

    /**
     * Keep the Stackless menu open on screens outside it.
     *
     * @param mixed $parent
     * @return mixed
     */
    public static function parentFile($parent)
    {
        return in_array(self::page(), self::HIDDEN, true) ? SettingsPage::PARENT : $parent;
    }

    /**
     * Highlight Settings while a screen outside the menu is open.
     *
     * @param mixed $file
     * @param mixed $parent
     * @return mixed
     */
    public static function submenuFile($file, $parent = '')
    {
        global $submenu;
        $page = self::page();
        if (!in_array($page, self::HIDDEN, true)) {
            return $file;
        }
        // WordPress runs get_admin_page_parent() right after this filter. It would find the page
        // under the empty parent and close the Stackless menu, so drop that menu-only entry
        // (the page stays registered; its title was read before the menu prints).
        if (isset($submenu['']) && is_array($submenu[''])) {
            foreach ($submenu[''] as $i => $item) {
                if (is_array($item) && isset($item[2]) && $item[2] === $page) {
                    unset($submenu[''][$i]); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- our own hidden entry.
                }
            }
        }
        return SettingsPage::SETTINGS;
    }

    /** Opens the page shell. $class: the screen's own class (stackless-invoices…). */
    public static function open(string $class = ''): void
    {
        echo '<div class="wrap stackless-admin stackless-screen' . ($class !== '' ? ' ' . esc_attr($class) : '') . '">';
    }

    public static function close(): void
    {
        echo '</div>';
    }

    /**
     * The screen header. Prints <hr class="wp-header-end"> after it, so WordPress puts notices below.
     *
     * @param array<string,mixed> $args {
     *     @type string      $title       Screen title (also the menu label).
     *     @type string      $description One line under the title.
     *     @type string      $module      Module id: sets the icon, the Documentation link and the Settings button.
     *     @type string      $icon        Icon name (assets/icons); defaults to the module's icon or the Stackless logo.
     *     @type string|null $docs        Documentation key; null = the module id, '' = no link.
     *     @type array[]     $actions     Buttons: ['label', 'url', 'primary' => bool, 'icon' => '', 'attrs' => []].
     *                                    Only a create/act action is primary, at most one per header.
     *     @type bool        $settings    Show "Settings" (secondary) when the module has settings. Default true.
     *     @type array|null  $back        ['label', 'url']: a link back to the list, above the title.
     *     @type bool        $nav         Show the Dashboard / Settings / License / Docs nav. Default true.
     * }
     */
    public static function header(array $args): void
    {
        echo self::headerHtml($args); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
    }

    /** @param array<string,mixed> $args See header(). */
    public static function headerHtml(array $args): string
    {
        $args = array_merge(['title' => '', 'description' => '', 'module' => '', 'icon' => '', 'docs' => null, 'actions' => [], 'settings' => true, 'back' => null, 'nav' => true], $args);
        $module = (string) $args['module'];
        $icon = (string) $args['icon'];
        if ($icon === '') {
            $icon = $module !== '' ? Icons::forModule($module, '') : 'stackless';
        }
        $docs = $args['docs'] === null ? $module : (string) $args['docs'];

        $html = '';
        if (is_array($args['back']) && count($args['back']) >= 2) {
            $back = array_values($args['back']);
            $html .= '<p class="stackless-header__back"><a href="' . esc_url((string) $back[1]) . '">&larr; ' . esc_html((string) $back[0]) . '</a></p>';
        }
        $html .= '<div class="stackless-header">';
        $logo = Icons::svg($icon, 24);
        if ($icon === 'stackless') {
            /**
             * The logo beside the Dashboard, Settings, Emails and License titles (escaped markup).
             *
             * @param string $logo Inline SVG of the plugin's logo.
             */
            $logo = (string) apply_filters('stackless_admin_logo_html', $logo);
        }
        $html .= '<span class="stackless-header__logo">' . $logo . '</span>';
        $html .= '<div class="stackless-header__text"><div class="stackless-header__titlebar"><h1 class="stackless-header__title">' . esc_html((string) $args['title']) . '</h1>';
        if ($docs !== '') {
            $html .= self::docsLink($docs);
        }
        $html .= '</div>';
        if ((string) $args['description'] !== '') {
            $html .= '<p class="stackless-header__sub">' . esc_html((string) $args['description']) . '</p>';
        }
        $html .= '</div>';
        if ($args['nav']) {
            $html .= self::nav();
        }

        $buttons = [];
        foreach ((array) $args['actions'] as $action) {
            $buttons[] = self::button((array) $action);
        }
        if ($args['settings'] && $module !== '') {
            $settings = self::settingsUrl($module);
            if ($settings !== '') {
                $buttons[] = self::button(['label' => __('Settings', 'stackless-lite'), 'url' => $settings, 'icon' => 'settings']);
            }
        }
        $buttons = array_filter($buttons);
        if ($buttons) {
            $html .= '<div class="stackless-header__actions">' . implode('', $buttons) . '</div>';
        }
        return $html . '</div><hr class="wp-header-end">';
    }

    /** "Documentation" beside a title: a text link that opens the docs page in a new tab ('' when the docs URL is empty). */
    public static function docsLink(string $key): string
    {
        $url = Documentation::url($key);
        if ($url === '') {
            return '';
        }
        return sprintf(
            '<a href="%s" class="stackless-header__docs" target="_blank" rel="noopener noreferrer">%s%s<span class="screen-reader-text"> %s</span></a>',
            esc_url($url),
            esc_html__('Documentation', 'stackless-lite'),
            Icons::svg('external-link', 14),
            esc_html__('(opens in a new tab)', 'stackless-lite')
        );
    }

    /** Settings URL for a module with settings fields that is switched on, else ''. */
    public static function settingsUrl(string $module): string
    {
        if (!class_exists(Plugin::class)) {
            return '';
        }
        $modules = Plugin::instance()->modules();
        $instance = $modules->get($module);
        if (!$instance || !$modules->isEnabled($module) || !$instance->settingsFields()) {
            return '';
        }
        return SettingsPage::url($module);
    }

    /**
     * One header button.
     *
     * @param array<int|string,mixed> $action ['label', 'url', 'primary' => bool, 'icon' => '', 'attrs' => [], 'html' => ''].
     *                                        'html' prints ready-made markup (a form button) instead.
     */
    public static function button(array $action): string
    {
        if (isset($action['html'])) {
            return (string) $action['html'];
        }
        $label = (string) ($action['label'] ?? ($action[0] ?? ''));
        $url = (string) ($action['url'] ?? ($action[1] ?? ''));
        if ($label === '' || $url === '') {
            return '';
        }
        $attrs = '';
        foreach ((array) ($action['attrs'] ?? []) as $name => $value) {
            $attrs .= ' ' . esc_attr((string) $name) . '="' . esc_attr((string) $value) . '"';
        }
        $icon = (string) ($action['icon'] ?? '');
        return sprintf(
            '<a class="button%s" href="%s"%s>%s<span>%s</span></a>',
            !empty($action['primary']) ? ' button-primary' : '',
            esc_url($url),
            $attrs,
            $icon !== '' ? Icons::svg($icon, 16) : '',
            esc_html($label)
        );
    }

    /** The Dashboard / Settings / License / Docs nav. */
    public static function nav(): string
    {
        $current = self::page();
        $links = [
            SettingsPage::PARENT => ['layout-dashboard', __('Dashboard', 'stackless-lite'), SettingsPage::url()],
            SettingsPage::SETTINGS => ['settings', __('Settings', 'stackless-lite'), admin_url('admin.php?page=' . SettingsPage::SETTINGS)],
        ];
        if (class_exists(Plugin::class) && Plugin::instance()->modules()->get('plugin_license')) {
            $links[SettingsPage::LICENSE] = ['license', __('License', 'stackless-lite'), admin_url('admin.php?page=' . SettingsPage::LICENSE)];
        }
        /**
         * The header's own links: page slug => [icon, label, URL]. Return fewer to hide some.
         *
         * @param array<string, array{0: string, 1: string, 2: string}> $links
         */
        $links = (array) apply_filters('stackless_admin_header_links', $links);
        $html = '<nav class="stackless-header__nav" aria-label="' . esc_attr__('Stackless', 'stackless-lite') . '">';
        foreach ($links as $page => $link) {
            if (!is_array($link) || count($link) < 3) {
                continue;
            }
            $html .= sprintf(
                '<a href="%s" class="stackless-header__link%s"%s>%s<span>%s</span></a>',
                esc_url($link[2]),
                $current === $page ? ' is-current' : '',
                $current === $page ? ' aria-current="page"' : '',
                Icons::svg($link[0], 18),
                esc_html($link[1])
            );
        }
        ob_start();
        /** Extra header links after Dashboard/Settings/License (echo `.stackless-header__link` anchors). */
        do_action('stackless_admin_header_nav', $current);
        $html .= (string) ob_get_clean();
        $docs = Documentation::url();
        if ($docs !== '') {
            $html .= sprintf(
                '<a href="%s" class="stackless-header__link" target="_blank" rel="noopener noreferrer">%s<span>%s</span><span class="screen-reader-text"> %s</span></a>',
                esc_url($docs),
                Icons::svg('book', 18),
                esc_html__('Docs', 'stackless-lite'),
                esc_html__('(opens in a new tab)', 'stackless-lite')
            );
        }
        return $html . '</nav>';
    }

    /**
     * The card a list shows while it has no rows: a short title, one sentence, one primary action
     * and a docs link. While a list is empty, hide its filters, search, bulk actions and export.
     * When the header already has the create action, pass no $action, so the screen shows one.
     *
     * @param array<int|string,string>|null $action ['label', 'url'] (or ['label' => …, 'url' => …]).
     * @param string                        $extra  Escaped markup placed with the action (a form button).
     */
    public static function emptyState(string $title, string $text, ?array $action = null, string $docsKey = '', string $extra = ''): string
    {
        $html = '<div class="stackless-empty-state">';
        $html .= '<h2 class="stackless-empty-state__title">' . esc_html($title) . '</h2>';
        if ($text !== '') {
            $html .= '<p class="stackless-empty-state__text">' . esc_html($text) . '</p>';
        }
        $links = '';
        if ($action) {
            $links .= self::button(['label' => (string) ($action['label'] ?? ($action[0] ?? '')), 'url' => (string) ($action['url'] ?? ($action[1] ?? '')), 'primary' => true]);
        }
        $links .= $extra;
        if ($docsKey !== '') {
            $links .= Documentation::link($docsKey, __('Documentation', 'stackless-lite'), 'stackless-empty-state__docs');
        }
        if ($links !== '') {
            $html .= '<div class="stackless-empty-state__actions">' . $links . '</div>';
        }
        return $html . '</div>';
    }

    /**
     * A long key, token or file name on one line: shortened with an ellipsis (full value in the
     * title), with an optional copy button (assets/js/admin.js).
     *
     * @param string $display Shown text (a masked key); the value itself when ''.
     */
    public static function token(string $value, string $display = '', bool $copy = false): string
    {
        $display = $display !== '' ? $display : $value;
        $html = '<span class="stackless-token"><code class="stackless-token__value" title="' . esc_attr($display) . '">' . esc_html($display) . '</code>';
        if ($copy && $value !== '') {
            $html .= self::copyButton($value);
        }
        return $html . '</span>';
    }

    /** A small button that copies $value to the clipboard (assets/js/admin.js). */
    public static function copyButton(string $value, string $label = ''): string
    {
        return '<button type="button" class="stackless-token__copy" data-stackless-copy-value="' . esc_attr($value) . '" data-copied="' . esc_attr__('Copied', 'stackless-lite') . '">' . Icons::svg('copy', 16) . '<span class="screen-reader-text">' . esc_html($label !== '' ? $label : __('Copy', 'stackless-lite')) . '</span></button>';
    }
}
