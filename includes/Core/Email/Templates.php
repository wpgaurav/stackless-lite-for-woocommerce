<?php

namespace Stackless\Core\Email;

defined('ABSPATH') || exit;

/**
 * Stackless → Emails: the customer emails a store can reword, and the layout they share.
 *
 * A module registers its email with a factory, so its strings are translated only when the
 * template is needed (and again in each language WordPress switches to):
 *
 *     Templates::register('gift_card', static function (): array {
 *         return [
 *             'title'        => __('Gift card', ...),
 *             'description'  => __('Sent to the recipient ...', ...),         // ≤ 140 characters
 *             'recipient'    => __('Gift card recipient', ...),
 *             'module'       => __('Gift cards', ...),                         // the module's title
 *             'icon'         => 'gift-card',                                  // assets/icons
 *             'placeholders' => ['code' => __('Gift card code', ...), ...],   // shown as chips
 *             'fields'       => ['subject' => '...', 'preheader' => '', 'heading' => '...', 'body' => '...',
 *                                'button' => '...', 'footer' => '...', 'code_label' => '...'],
 *             'labels'       => ['code_label' => __('Code label', ...)],      // editor labels of fields beyond the base six
 *             'fallbacks'    => ['subject' => '...',                          // a single line whose placeholder is empty
 *                                'body' => ['Hi {name},' => 'Hi,']],          // a body line that would drop out
 *             'link'         => '{shop_url}',                                 // where the button goes
 *             'accent'       => '#2271b1',                                    // the button color while the layout has none
 *             'summary'      => [                                             // the details box
 *                 ['label' => 'code_label', 'value' => '{code}', 'style' => 'code'],      // also '', 'amount', 'image'
 *                 ['text' => 'coupon_text', 'style' => 'line', 'strong' => true],         // a sentence from a field
 *                 ['label' => 'title_field', 'value' => '{rows}', 'style' => 'table',     // rows: lines of tab-separated cells
 *                  'columns' => ['col_label', ...], 'mono' => [1]],
 *             ],
 *             'fine_print'   => ['text' => 'fine_text', 'link' => 'fine_link', 'url' => '{unsubscribe_url}'],
 *             'sample'       => static function (): array { return ['code' => 'GIFT-...']; },
 *             'wc_email'     => 'stackless_...',                              // id of the WC_Email that sends it, if any
 *             'legacy'       => static function (): array { ... },             // wording saved before the editor existed
 *             'legacy_templates' => ['html' => ['stackless/...php'], 'plain' => [...]], // theme overrides of the old template
 *         ];
 *     });
 *
 * Saved wording lives in one option, and only fields that differ from the default are stored, so
 * stores that never edit an email keep getting it in their own language as translations change.
 * A field saved empty hides that part of the email (the subject cannot be empty).
 */
final class Templates
{
    public const OPTION = 'stackless_email_templates';

    /** Template id => migration version already run (see migrate()). */
    public const MIGRATED = 'stackless_email_templates_migrated';
    public const MIGRATION_VERSION = 1;

    public const STYLES = ['store', 'stackless'];

    public const LAYOUT_DEFAULTS = [
        'style'     => 'store',
        'format'    => 'html',
        'accent'    => '',
        'show_logo' => 'yes',
        'logo_id'   => '0',
        'footer'    => '',
    ];

    /** Fields that cannot be left empty: an empty one goes back to its default. */
    public const REQUIRED = ['subject'];

    /** WooCommerce's own placeholders, still filled in wording saved before the editor existed. */
    private const LEGACY_PLACEHOLDERS = ['site_title', 'site_address', 'site_url', 'store_email'];

    /** @var array<string, callable> */
    private static $factories = [];

    /** @var array<string, array<string, mixed>> */
    private static $defs = [];

    /** @var bool */
    private static $announced = false;

    public static function register(string $id, callable $factory): void
    {
        $id = sanitize_key($id);
        if ($id === '') {
            return;
        }
        self::$factories[$id] = $factory;
        foreach (array_keys(self::$defs) as $key) {
            if (strpos($key, $id . '|') === 0) {
                unset(self::$defs[$key]);
            }
        }
    }

    /** Forgets every template. For tests. */
    public static function flush(): void
    {
        self::$factories = [];
        self::$defs = [];
        self::$announced = false;
    }

    /** Lets other plugins add templates the first time the list is needed. */
    private static function announce(): void
    {
        if (self::$announced) {
            return;
        }
        self::$announced = true;
        /**
         * Register more email templates: call Templates::register($id, $factory) here.
         */
        do_action('stackless_email_templates_register');
    }

    /** @return array<string, array<string, mixed>> Registered templates, by module and title. */
    public static function all(): array
    {
        self::announce();
        $all = [];
        foreach (array_keys(self::$factories) as $id) {
            $def = self::get($id);
            if ($def) {
                $all[$id] = $def;
            }
        }
        uasort($all, static function ($a, $b) {
            return strcasecmp((string) $a['module'] . "\0" . $a['title'], (string) $b['module'] . "\0" . $b['title']);
        });
        return $all;
    }

    private static function locale(): string
    {
        // WooCommerce switches to the site language for customer emails; translations follow it.
        if (function_exists('is_locale_switched') && is_locale_switched()) {
            return (string) get_locale();
        }
        return function_exists('determine_locale') ? (string) determine_locale() : (string) get_locale();
    }

    /** @return array<string, mixed>|null */
    public static function get(string $id): ?array
    {
        self::announce();
        if (!isset(self::$factories[$id])) {
            return null;
        }
        $key = $id . '|' . self::locale();
        if (!isset(self::$defs[$key])) {
            $def = (array) call_user_func(self::$factories[$id]);
            $def['id'] = $id;
            $def += [
                'title' => $id, 'description' => '', 'recipient' => '', 'module' => '', 'icon' => 'mail-forward',
                'placeholders' => [], 'fields' => [], 'labels' => [], 'fallbacks' => [], 'link' => '{shop_url}',
                'accent' => '', 'summary' => [], 'fine_print' => [], 'sample' => null, 'wc_email' => '',
                'legacy' => null, 'legacy_templates' => [],
            ];
            $def['fields'] = array_map('strval', (array) $def['fields']) + array_fill_keys(Renderer::BASE_FIELDS, '');
            $def['placeholders'] = (array) $def['placeholders'] + [
                'store_name' => __('Store name', 'stackless-lite'),
                'shop_url'   => __('Shop page address', 'stackless-lite'),
            ];
            self::$defs[$key] = $def;
        }
        return self::$defs[$key];
    }

    /** @return array<string, mixed> */
    private static function stored(): array
    {
        $stored = get_option(self::OPTION, []);
        return is_array($stored) ? $stored : [];
    }

    /** @return array<string, string> Saved wording: only fields that differ from the default. An empty string hides that part. */
    public static function saved(string $id): array
    {
        self::migrate($id);
        $saved = self::stored()['templates'][$id] ?? [];
        return is_array($saved) ? array_map('strval', array_filter($saved, 'is_scalar')) : [];
    }

    /**
     * @param array<string, string>|null $saved
     * @return array<string, string> The wording in use: saved text, else the default.
     */
    public static function fields(string $id, ?array $saved = null): array
    {
        $def = self::get($id);
        if (!$def) {
            return [];
        }
        $saved = $saved ?? self::saved($id);
        $fields = [];
        foreach ($def['fields'] as $key => $default) {
            $fields[$key] = array_key_exists($key, $saved) && !($saved[$key] === '' && in_array($key, self::REQUIRED, true))
                ? (string) $saved[$key]
                : (string) $default;
        }
        return $fields;
    }

    public static function isCustomized(string $id): bool
    {
        return self::saved($id) !== [];
    }

    /**
     * Cleans submitted wording and keeps only what differs from the default. A field missing from
     * the input keeps its default.
     *
     * @param array<string, mixed> $input
     * @return array<string, string>
     */
    public static function normalizeFields(string $id, array $input): array
    {
        $def = self::get($id);
        if (!$def) {
            return [];
        }
        $out = [];
        foreach ($def['fields'] as $key => $default) {
            if (!isset($input[$key]) || !is_scalar($input[$key])) {
                continue;
            }
            $raw = (string) $input[$key];
            $value = in_array($key, Renderer::MULTILINE, true)
                ? mb_substr(trim(str_replace(["\r\n", "\r"], "\n", sanitize_textarea_field($raw))), 0, 5000)
                : mb_substr(trim(sanitize_text_field($raw)), 0, 250);
            if (self::same($value, (string) $default) || ($value === '' && in_array($key, self::REQUIRED, true))) {
                continue;
            }
            $out[$key] = $value;
        }
        return $out;
    }

    private static function same(string $a, string $b): bool
    {
        $clean = static function (string $s): string {
            return trim((string) preg_replace('/[ \t]+\n/', "\n", str_replace(["\r\n", "\r"], "\n", $s)));
        };
        return $clean($a) === $clean($b);
    }

    /**
     * @param array<string, mixed>|null $input
     * @return array<string, string>
     */
    public static function layout(?array $input = null): array
    {
        if ($input === null) {
            $stored = self::stored();
            $input = is_array($stored['layout'] ?? null) ? $stored['layout'] : [];
        }
        return self::normalizeLayout($input);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, string>
     */
    public static function normalizeLayout(array $input): array
    {
        $s = array_merge(self::LAYOUT_DEFAULTS, array_intersect_key(array_filter($input, 'is_scalar'), self::LAYOUT_DEFAULTS));
        $s['style'] = in_array($s['style'], self::STYLES, true) ? (string) $s['style'] : self::LAYOUT_DEFAULTS['style'];
        $s['format'] = $s['format'] === 'plain' ? 'plain' : 'html';
        $accent = (string) $s['accent'] !== '' ? sanitize_hex_color((string) $s['accent']) : '';
        $s['accent'] = $accent && strlen($accent) === 7 ? strtolower($accent) : '';
        $s['show_logo'] = in_array($s['show_logo'], ['yes', '1', 1, true], true) ? 'yes' : 'no';
        $s['logo_id'] = (string) absint($s['logo_id']);
        $s['footer'] = mb_substr(trim(str_replace(["\r\n", "\r"], "\n", sanitize_textarea_field((string) $s['footer']))), 0, 2000);
        return array_map('strval', $s);
    }

    /** @param array<string, mixed> $input */
    public static function save(string $id, array $input): void
    {
        $stored = self::stored();
        $fields = self::normalizeFields($id, $input);
        if ($fields) {
            $stored['templates'][$id] = $fields;
        } else {
            unset($stored['templates'][$id]);
        }
        update_option(self::OPTION, $stored, false);
    }

    public static function reset(string $id): void
    {
        $stored = self::stored();
        unset($stored['templates'][$id]);
        update_option(self::OPTION, $stored, false);
    }

    /** @param array<string, mixed> $input */
    public static function saveLayout(array $input): void
    {
        $stored = self::stored();
        $stored['layout'] = self::normalizeLayout($input);
        update_option(self::OPTION, $stored, false);
    }

    /* ---------------------------------------------------------------------
     * One-time copy of wording saved before the editor existed.
     * ------------------------------------------------------------------ */

    /**
     * Copies a template's older wording (WooCommerce email settings, a module option) into the
     * editor once per template and MIGRATION_VERSION: only fields that differ from the default, and
     * never over a field the editor already has. A module switched on later is copied then.
     */
    public static function migrate(string $id): void
    {
        $done = get_option(self::MIGRATED, []);
        $done = is_array($done) ? $done : [];
        if ((int) ($done[$id] ?? 0) >= self::MIGRATION_VERSION) {
            return;
        }
        $def = self::get($id);
        if (!$def) {
            return;
        }
        // Marked first, so a failing reader can't run on every request.
        $done[$id] = self::MIGRATION_VERSION;
        update_option(self::MIGRATED, $done, true);
        if (!is_callable($def['legacy'])) {
            return;
        }
        try {
            $legacy = (array) call_user_func($def['legacy']);
        } catch (\Throwable $error) {
            return;
        }
        $legacy = array_map(static function ($value) {
            return str_replace('{site_title}', '{store_name}', (string) $value);
        }, array_filter($legacy, 'is_scalar'));
        $found = self::normalizeFields($id, $legacy);
        if (!$found) {
            return;
        }
        $stored = self::stored();
        $current = is_array($stored['templates'][$id] ?? null) ? $stored['templates'][$id] : [];
        $merged = $current + $found;
        if ($merged !== $current) {
            $stored['templates'][$id] = $merged;
            update_option(self::OPTION, $stored, false);
        }
    }

    /**
     * Subject, heading and additional content a store saved in WooCommerce → Settings → Emails for
     * an email that now takes its wording from the editor. Empty subjects and headings meant "use
     * the default", so they are left out; an emptied additional content hid it, so it is kept.
     *
     * @return array<string, string> Editor fields: subject, heading, footer.
     */
    public static function wcEmailSettings(string $emailId): array
    {
        $settings = get_option('woocommerce_' . $emailId . '_settings', []);
        if (!is_array($settings)) {
            return [];
        }
        $out = [];
        foreach (['subject' => 'subject', 'heading' => 'heading'] as $from => $to) {
            if (isset($settings[$from]) && is_scalar($settings[$from]) && trim((string) $settings[$from]) !== '') {
                $out[$to] = (string) $settings[$from];
            }
        }
        if (isset($settings['additional_content']) && is_scalar($settings['additional_content'])) {
            $out['footer'] = (string) $settings['additional_content'];
        }
        return $out;
    }

    /* ---------------------------------------------------------------------
     * Theme overrides of an email's older template file.
     * ------------------------------------------------------------------ */

    /**
     * Theme files that override the template an email used before the editor. While one is there,
     * the email keeps using it.
     *
     * @return array<string, string> 'html' and/or 'plain' => absolute path.
     */
    public static function legacyOverrides(string $id): array
    {
        $def = self::get($id);
        if (!$def || !function_exists('locate_template')) {
            return [];
        }
        $found = [];
        foreach ((array) $def['legacy_templates'] as $format => $paths) {
            $file = (string) locate_template(array_values(array_map('strval', (array) $paths)));
            if ($file !== '') {
                $found[(string) $format] = $file;
            }
        }
        /**
         * Theme files that keep an email on its older template.
         *
         * @param array<string,string> $found 'html'/'plain' => path.
         * @param string               $id    Template id.
         */
        return (array) apply_filters('stackless_email_templates_legacy_overrides', $found, $id);
    }

    public static function legacyOverride(string $id, string $format): string
    {
        $found = self::legacyOverrides($id);
        return (string) ($found[$format === 'plain' ? 'plain' : 'html'] ?? '');
    }

    /* ---------------------------------------------------------------------
     * Store details.
     * ------------------------------------------------------------------ */

    public static function storeName(): string
    {
        return wp_specialchars_decode((string) get_option('blogname', ''), ENT_QUOTES);
    }

    public static function shopUrl(): string
    {
        $url = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : '';
        return $url !== '' ? $url : home_url('/');
    }

    /**
     * The logo the Stackless layout uses: the one picked here, else WooCommerce's email header
     * image, else none (the store name is shown).
     *
     * @param array<string, string> $layout
     */
    public static function logoUrl(array $layout): string
    {
        $id = (int) ($layout['logo_id'] ?? 0);
        $url = $id > 0 ? (string) wp_get_attachment_image_url($id, 'medium') : '';
        if ($url === '') {
            $url = (string) get_option('woocommerce_email_header_image', '');
        }
        return Renderer::url($url);
    }

    /** WooCommerce's email base color, the button color of WooCommerce's own emails. */
    public static function wooColor(): string
    {
        $color = strtolower((string) get_option('woocommerce_email_base_color', '#7f54b3'));
        return preg_match('/^#[0-9a-f]{6}$/', $color) ? $color : '#7f54b3';
    }

    /**
     * The button color: the layout's, else the email's own usual color, else WooCommerce's.
     *
     * @param array<string, mixed>  $def
     * @param array<string, string> $layout
     */
    public static function accent(array $def, array $layout): string
    {
        foreach ([(string) ($layout['accent'] ?? ''), (string) ($def['accent'] ?? '')] as $color) {
            if (preg_match('/^#[0-9a-f]{6}$/i', $color)) {
                return strtolower($color);
            }
        }
        return self::wooColor();
    }

    /** @return array<string, string> */
    public static function globals(): array
    {
        $name = self::storeName();
        $host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
        return [
            'store_name'   => $name,
            'shop_url'     => self::shopUrl(),
            // WooCommerce's names, for wording copied from its email settings.
            'site_title'   => $name,
            'site_address' => $host,
            'site_url'     => $host,
            'store_email'  => (string) get_option('woocommerce_email_from_address', get_option('admin_email', '')),
        ];
    }

    /** @return array<string, string> The template's sample values, for previews and tests. */
    public static function sample(string $id): array
    {
        $def = self::get($id);
        $sample = $def && is_callable($def['sample']) ? (array) call_user_func($def['sample']) : [];
        return array_map('strval', array_filter($sample, 'is_scalar')) + self::globals();
    }

    /* ---------------------------------------------------------------------
     * Rendering and sending.
     * ------------------------------------------------------------------ */

    /**
     * @param array<string, string>      $vars   Placeholder values. store_name and shop_url are added.
     * @param array<string, string>|null $saved  Unsaved wording to render in place of the stored one.
     * @param array<string, mixed>|null  $layout Unsaved layout to render in place of the stored one.
     * @param object|null                $email  The WC_Email sending it, passed to WooCommerce's header and footer hooks.
     * @return array{subject: string, preheader: string, heading: string, html: string, text: string, format: string, style: string}|null
     */
    public static function render(string $id, array $vars, ?array $saved = null, ?array $layout = null, $email = null): ?array
    {
        $def = self::get($id);
        if (!$def) {
            return null;
        }
        $layout = self::layout($layout);
        $layout['accent'] = self::accent($def, $layout);
        $layout['logo_url'] = self::logoUrl($layout);
        $layout['store_name'] = self::storeName();
        $layout['lang'] = str_replace('_', '-', (string) get_locale());
        $layout['align'] = function_exists('is_rtl') && is_rtl() ? 'right' : 'left';
        /* translators: How a label and its value read in a plain-text email, such as "Your code: GIFT-ABCD". 1: label, 2: value. */
        $layout['pair'] = __('%1$s: %2$s', 'stackless-lite');
        $vars = array_map('strval', array_filter($vars, 'is_scalar')) + self::globals();
        $fields = self::fields($id, $saved);
        // Absent values must follow the same fallback path as empty ones, including retired tokens.
        $used = Renderer::used(implode("\n", $fields) . "\n" . $layout['footer']);
        foreach (array_merge(self::LEGACY_PLACEHOLDERS, array_keys($def['placeholders']), $used) as $key) {
            $vars[$key] = $vars[$key] ?? '';
        }
        // Even a customized preview must not promise a missing code or unusable link.
        if (isset($def['required_value'])) {
            $key = $def['required_value'];
            $value = trim($vars[$key] ?? '');
            if ($value === '' || (($def['link'] ?? '') === '{' . $key . '}' && Renderer::url($value) === '')) {
                $fields = $def['unavailable'];
                $def['link'] = '';
                $def['summary'] = [];
            }
        }
        $rendered = Renderer::render($def, $fields, $layout, $vars);
        if ($rendered['style'] === 'store') {
            $rendered['html'] = self::wrapStore($rendered['heading'], $rendered['html'], $email);
            $rendered['text'] .= self::wooFooterText();
        }
        /**
         * Last change to a Stackless email before it is sent or previewed.
         *
         * @param array  $rendered subject, preheader, heading, html, text, format (html or plain) and style (store or stackless).
         * @param string $id       Template id, such as gift_card.
         * @param array  $vars     Placeholder values.
         */
        return (array) apply_filters('stackless_email_templates_rendered', $rendered, $id, $vars);
    }

    /**
     * WooCommerce's email header and footer around the inner content, the way WC_Emails::wrap_message()
     * does it, with the sending email passed to the hooks like WooCommerce's own templates do.
     *
     * @param object|null $email
     */
    public static function wrapStore(string $heading, string $inner, $email = null): string
    {
        ob_start();
        do_action('woocommerce_email_header', $heading, $email); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook.
        echo wp_kses_post(wpautop(wptexturize($inner)));
        do_action('woocommerce_email_footer', $email); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook.
        return (string) ob_get_clean();
    }

    /** WooCommerce's email footer text, as plain text. */
    private static function wooFooterText(): string
    {
        $text = (string) apply_filters('woocommerce_email_footer_text', get_option('woocommerce_email_footer_text', '')); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own hook.
        $text = (string) preg_replace('#<br\s*/?>#i', "\n", $text);
        return trim(html_entity_decode(wp_strip_all_tags($text), ENT_QUOTES, 'UTF-8'));
    }

    /**
     * A rendered email as it arrives: WooCommerce's styles inlined for the store style, as
     * WC_Email::send() does. Used by the preview.
     *
     * @param array<string, string> $email
     */
    public static function inlined(array $email): string
    {
        $html = (string) ($email['html'] ?? '');
        if (($email['style'] ?? '') !== 'store' || !function_exists('WC')) {
            return $html;
        }
        try {
            WC()->mailer();
            return Envelope::make('preview', 'html', true, false)->style_inline($html);
        } catch (\Throwable $error) {
            return $html;
        }
    }

    /**
     * Sends a rendered email through WooCommerce's mailer (its From name and address). HTML goes out
     * with its plain-text version as the alternative part, so mail clients that block HTML still
     * read it. WooCommerce inlines its styles into the store style.
     *
     * @param array<string, string> $email Templates::render() output.
     * @param array<string, mixed>  $args  template (id), headers (extra header lines), customer (bool, default true).
     */
    public static function send(string $to, array $email, array $args = []): bool
    {
        if (!is_email($to) || !function_exists('WC')) {
            return false;
        }
        $html = ($email['format'] ?? 'html') === 'html';
        $alt = static function ($mailer) use ($email) {
            if (is_object($mailer) && property_exists($mailer, 'AltBody')) {
                $mailer->AltBody = (string) ($email['text'] ?? ''); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's property.
            }
        };
        $headers = 'Content-Type: ' . ($html ? 'text/html' : 'text/plain') . "\r\n";
        $extra = trim((string) ($args['headers'] ?? ''));
        if ($extra !== '') {
            $headers .= $extra . "\r\n";
        }
        if ($html) {
            add_action('phpmailer_init', $alt, 1000);
        }
        try {
            WC()->mailer();
            $envelope = Envelope::make((string) ($args['template'] ?? ''), $html ? 'html' : 'plain', ($email['style'] ?? '') === 'store', !array_key_exists('customer', $args) || !empty($args['customer']));
            $sent = (bool) $envelope->send($to, (string) ($email['subject'] ?? ''), $html ? (string) ($email['html'] ?? '') : (string) ($email['text'] ?? ''), $headers, []);
        } catch (\Throwable $error) {
            $sent = false;
        } finally {
            if ($html) {
                remove_action('phpmailer_init', $alt, 1000);
            }
        }
        return $sent;
    }
}
