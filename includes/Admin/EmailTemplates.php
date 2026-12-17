<?php

namespace Stackless\Admin;

use Stackless\Core\Email\Renderer;
use Stackless\Core\Email\Templates;

defined('ABSPATH') || exit;

/**
 * Stackless → Emails: reword each customer email Stackless designs and set the layout they share,
 * with a live preview and a test email to yourself. Below the designed emails, the other Stackless
 * emails, which stay managed in WooCommerce → Settings → Emails.
 *
 *   admin.php?page=stackless-emails                    the list
 *   admin.php?page=stackless-emails&tab=layout         the shared layout
 *   admin.php?page=stackless-emails&template=<id>      one email's editor
 */
final class EmailTemplates
{
    public const ACTION = 'stackless_email_templates';
    public const AJAX_PREVIEW = 'stackless_email_template_preview';
    public const AJAX_TEST = 'stackless_email_template_test';

    public static function register(): void
    {
        add_action('admin_post_' . self::ACTION, [self::class, 'handle']);
        add_action('wp_ajax_' . self::AJAX_PREVIEW, [self::class, 'preview']);
        add_action('wp_ajax_' . self::AJAX_TEST, [self::class, 'test']);
        add_action('admin_enqueue_scripts', [self::class, 'assets'], 20);
    }

    /** @param array<string, string> $args */
    public static function url(array $args = []): string
    {
        return add_query_arg(array_merge(['page' => SettingsPage::EMAILS], $args), admin_url('admin.php'));
    }

    /** @return array{0: string, 1: string} The requested tab and template id. */
    private static function view(): array
    {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- display state only.
        $tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : '';
        $id = isset($_GET['template']) ? sanitize_key(wp_unslash($_GET['template'])) : '';
        // phpcs:enable
        return [$tab, $id];
    }

    public static function assets(): void
    {
        if (UI::page() !== SettingsPage::EMAILS || !current_user_can(\Stackless\Core\Staff::EMAILS)) {
            return;
        }
        [$tab, $id] = self::view();
        $editing = $tab === 'layout' || ($id !== '' && Templates::get($id));
        wp_enqueue_style('stackless-email-templates', STACKLESS_PLUGIN_URL . 'assets/css/email-templates.css', ['stackless-admin'], STACKLESS_VERSION);
        if (!$editing) {
            return;
        }
        if ($tab === 'layout') {
            wp_enqueue_media();
        }
        wp_enqueue_script('stackless-email-templates', STACKLESS_PLUGIN_URL . 'assets/js/email-templates.js', [], STACKLESS_VERSION, true);
        wp_localize_script('stackless-email-templates', 'stacklessEmailTemplates', [
            'ajax'    => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce(self::ACTION . '_ajax'),
            'preview' => self::AJAX_PREVIEW,
            'test'    => self::AJAX_TEST,
            'i18n'    => [
                'sending'   => __('Sending…', 'stackless-lite'),
                'loading'   => __('Updating preview…', 'stackless-lite'),
                'failed'    => __('The preview could not load. Check your connection and try again.', 'stackless-lite'),
                'unsaved'   => __('You have unsaved changes.', 'stackless-lite'),
                'reset'     => __('Put back the default wording for this email? Your changes to it are removed.', 'stackless-lite'),
                'pickLogo'  => __('Choose a logo', 'stackless-lite'),
                'useLogo'   => __('Use this logo', 'stackless-lite'),
                'storeLogo' => __('WooCommerce email header image, or the store name', 'stackless-lite'),
            ],
        ]);
    }

    /* ---------------------------------------------------------------------
     * Saving.
     * ------------------------------------------------------------------ */

    /** @param array<string, string> $args */
    private static function back(array $args): void
    {
        wp_safe_redirect(self::url($args));
        exit;
    }

    /**
     * The layout form's values: without "Use one button color", the color is left to each email.
     *
     * @param mixed $raw
     * @return array<string, mixed>
     */
    private static function layoutInput($raw): array
    {
        $layout = is_array($raw) ? $raw : [];
        if (empty($layout['custom_accent'])) {
            $layout['accent'] = '';
        }
        unset($layout['custom_accent']);
        return $layout;
    }

    public static function handle(): void
    {
        if (!current_user_can(\Stackless\Core\Staff::EMAILS)) {
            wp_die(esc_html__('You do not have permission to edit email templates.', 'stackless-lite'), '', ['response' => 403]);
        }
        $do = isset($_POST['do']) ? sanitize_key(wp_unslash($_POST['do'])) : '';
        check_admin_referer(self::ACTION . '_' . $do);
        if ($do === 'layout') {
            Templates::saveLayout(self::layoutInput(isset($_POST['layout']) ? wp_unslash($_POST['layout']) : [])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned in Templates::normalizeLayout().
            self::back(['tab' => 'layout', 'done' => 'layout']);
        }
        $id = isset($_POST['template']) ? sanitize_key(wp_unslash($_POST['template'])) : '';
        if (!Templates::get($id)) {
            self::back(['error' => 'missing']);
        }
        if ($do === 'reset') {
            Templates::reset($id);
            self::back(['template' => $id, 'done' => 'reset']);
        }
        if ($do === 'save') {
            $fields = isset($_POST['fields']) && is_array($_POST['fields']) ? wp_unslash($_POST['fields']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned in Templates::normalizeFields().
            Templates::save($id, $fields);
            self::back(['template' => $id, 'done' => 'saved']);
        }
        self::back([]);
    }

    /**
     * What the editor is showing right now, saved or not. Nothing is stored.
     *
     * @return array{0: string, 1: array<string, string>|null, 2: array<string, mixed>|null}
     */
    private static function posted(): array
    {
        if (!current_user_can(\Stackless\Core\Staff::EMAILS)) {
            wp_send_json_error(['message' => __('You do not have permission to edit email templates.', 'stackless-lite')], 403);
        }
        check_ajax_referer(self::ACTION . '_ajax', 'nonce');
        $id = isset($_POST['template']) ? sanitize_key(wp_unslash($_POST['template'])) : '';
        if (!Templates::get($id)) {
            $id = (string) key(Templates::all());
        }
        if ($id === '') {
            wp_send_json_error(['message' => __('No email templates are available. Turn on a module that sends one.', 'stackless-lite')], 404);
        }
        $fields = isset($_POST['fields']) && is_array($_POST['fields']) ? Templates::normalizeFields($id, wp_unslash($_POST['fields'])) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned in Templates::normalizeFields().
        $layout = isset($_POST['layout']) && is_array($_POST['layout']) ? self::layoutInput(wp_unslash($_POST['layout'])) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned in Templates::normalizeLayout().
        return [$id, $fields, $layout];
    }

    public static function preview(): void
    {
        [$id, $fields, $layout] = self::posted();
        $email = (array) Templates::render($id, Templates::sample($id), $fields, $layout);
        $email['html'] = Templates::inlined($email);
        wp_send_json_success($email);
    }

    public static function test(): void
    {
        [$id, $fields, $layout] = self::posted();
        $user = wp_get_current_user();
        $email = (array) Templates::render($id, Templates::sample($id), $fields, $layout);
        /* translators: %s: email subject. */
        $email['subject'] = sprintf(__('[Test] %s', 'stackless-lite'), (string) ($email['subject'] ?? ''));
        if (!Templates::send((string) $user->user_email, $email, ['template' => $id, 'customer' => false])) {
            wp_send_json_error(['message' => __('The test email could not be sent. Check your mail setup, or an SMTP plugin\'s log.', 'stackless-lite')]);
        }
        /* translators: %s: email address. */
        wp_send_json_success(['message' => sprintf(__('Test sent to %s.', 'stackless-lite'), $user->user_email)]);
    }

    /* ---------------------------------------------------------------------
     * Screens.
     * ------------------------------------------------------------------ */

    /**
     * Stackless → Emails.
     *
     * @param array<string, \WC_Email> $wcEmails Stackless's WooCommerce emails, key => email.
     * @param callable                 $table    Prints the WooCommerce-managed list: fn(array $emails).
     */
    public static function screen(array $wcEmails, callable $table): void
    {
        if (!current_user_can(\Stackless\Core\Staff::EMAILS)) {
            wp_die(esc_html__('You do not have permission to edit email templates.', 'stackless-lite'), '', ['response' => 403]);
        }
        [$tab, $id] = self::view();
        $def = $id !== '' ? Templates::get($id) : null;
        UI::open('stackless-emails stackless-et');
        if ($def) {
            self::editor($def, $wcEmails);
            UI::close();
            return;
        }
        UI::header([
            'title'       => __('Emails', 'stackless-lite'),
            'description' => __('Edit the wording and look of the emails Stackless sends to customers. The rest are managed in WooCommerce.', 'stackless-lite'),
            'icon'        => 'mail-forward',
            'docs'        => 'dashboard',
        ]);
        echo self::notices(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
        $all = Templates::all();
        if ($all) {
            echo '<nav class="stackless-et-tabs" aria-label="' . esc_attr__('Email sections', 'stackless-lite') . '">';
            foreach (['' => __('Emails', 'stackless-lite'), 'layout' => __('Layout', 'stackless-lite')] as $key => $label) {
                $active = $tab === $key || ($key === '' && $tab !== 'layout');
                echo '<a class="stackless-et-tab' . ($active ? ' is-current' : '') . '" href="' . esc_url(self::url(array_filter(['tab' => $key]))) . '"' . ($active ? ' aria-current="page"' : '') . '>' . esc_html($label) . '</a>';
            }
            echo '</nav>';
        }
        if ($all && $tab === 'layout') {
            self::layoutScreen($all);
        } else {
            self::listing($all, $wcEmails, $table);
        }
        UI::close();
    }

    private static function notices(): string
    {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
        $done = isset($_GET['done']) ? sanitize_key(wp_unslash($_GET['done'])) : '';
        $error = isset($_GET['error']) ? sanitize_key(wp_unslash($_GET['error'])) : '';
        // phpcs:enable
        $doneText = [
            'saved'  => __('Email saved. It is used from the next one sent.', 'stackless-lite'),
            'reset'  => __('Default wording put back.', 'stackless-lite'),
            'layout' => __('Layout saved. Every designed email uses it.', 'stackless-lite'),
        ];
        $errorText = ['missing' => __('That email template is not available. Its module may be switched off.', 'stackless-lite')];
        $out = '';
        if (isset($doneText[$done])) {
            $out .= Toast::notice($doneText[$done], 'success', 'is-dismissible stackless-notice');
        }
        if (isset($errorText[$error])) {
            $out .= '<div class="notice notice-error stackless-notice"><p>' . esc_html($errorText[$error]) . '</p></div>';
        }
        return $out;
    }

    /**
     * The WooCommerce email a template is sent through, if any.
     *
     * @param array<string, mixed>    $def
     * @param array<string, \WC_Email> $wcEmails
     * @return array{0: string, 1: \WC_Email|null} Key and email.
     */
    private static function wcEmail(array $def, array $wcEmails): array
    {
        foreach ($wcEmails as $key => $email) {
            if ((string) $def['wc_email'] !== '' && $email->id === $def['wc_email']) {
                return [(string) $key, $email];
            }
        }
        return ['', null];
    }

    /**
     * @param array<string, array<string, mixed>> $all
     * @param array<string, \WC_Email>            $wcEmails
     */
    private static function listing(array $all, array $wcEmails, callable $table): void
    {
        $designed = [];
        foreach ($all as $def) {
            if ((string) $def['wc_email'] !== '') {
                $designed[] = (string) $def['wc_email'];
            }
        }
        $others = array_filter($wcEmails, static function ($email) use ($designed) {
            return !in_array((string) $email->id, $designed, true);
        });

        if (!$all && !$others) {
            echo UI::emptyState( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in UI::emptyState().
                __('No Stackless emails yet', 'stackless-lite'),
                __('Emails appear here when a module that sends them is on, such as Back-in-stock alerts.', 'stackless-lite'),
                [__('Open Dashboard', 'stackless-lite'), SettingsPage::url()],
                'dashboard'
            );
            return;
        }

        if ($all) {
            $groups = [];
            foreach ($all as $id => $def) {
                $groups[(string) $def['module']][$id] = $def;
            }
            echo '<div class="stackless-table-scroll"><table class="widefat stackless-table stackless-et-table"><thead><tr>';
            echo '<th scope="col">' . esc_html__('Email', 'stackless-lite') . '</th><th scope="col">' . esc_html__('Recipient', 'stackless-lite') . '</th><th scope="col">' . esc_html__('Wording', 'stackless-lite') . '</th><th scope="col"><span class="screen-reader-text">' . esc_html__('Actions', 'stackless-lite') . '</span></th>';
            echo '</tr></thead>';
            foreach ($groups as $module => $defs) {
                echo '<tbody>';
                if ($module !== '') {
                    echo '<tr class="stackless-et-table__group"><th scope="colgroup" colspan="4">' . esc_html($module) . '</th></tr>';
                }
                foreach ($defs as $id => $def) {
                    $url = self::url(['template' => $id]);
                    $custom = Templates::isCustomized($id);
                    [$key, $email] = self::wcEmail($def, $wcEmails);
                    echo '<tr>';
                    echo '<td><a class="stackless-et-table__title" href="' . esc_url($url) . '">' . esc_html((string) $def['title']) . '</a><span class="stackless-et-table__desc">' . esc_html((string) $def['description']) . '</span></td>';
                    echo '<td>' . esc_html((string) $def['recipient']) . '</td>';
                    echo '<td><span class="stackless-badge' . ($custom ? ' stackless-badge--on' : '') . '">' . esc_html($custom ? __('Customized', 'stackless-lite') : __('Default', 'stackless-lite')) . '</span>';
                    if ($email && !$email->is_enabled()) {
                        echo ' <a class="stackless-badge stackless-et-off" href="' . esc_url(SettingsPage::emailSettingsUrl($key)) . '" title="' . esc_attr__('Turned off in WooCommerce → Settings → Emails', 'stackless-lite') . '">' . esc_html__('Off', 'stackless-lite') . '</a>';
                    }
                    echo '</td>';
                    /* translators: %s: email name */
                    echo '<td class="stackless-et-table__action"><a class="button" href="' . esc_url($url) . '" aria-label="' . esc_attr(sprintf(__('Edit %s', 'stackless-lite'), (string) $def['title'])) . '">' . esc_html__('Edit', 'stackless-lite') . '</a></td>';
                    echo '</tr>';
                }
                echo '</tbody>';
            }
            echo '</table></div>';
        }

        if ($others) {
            echo '<h2 class="stackless-et-heading">' . esc_html__('Managed in WooCommerce', 'stackless-lite') . '</h2>';
            echo '<p class="stackless-et-lead">' . esc_html__('These emails keep their subject, heading and text in WooCommerce → Settings → Emails.', 'stackless-lite') . '</p>';
            call_user_func($table, $others);
        }
    }

    /** A theme file path from the themes folder on, for notices. */
    private static function themeFile(string $path): string
    {
        $root = function_exists('get_theme_root') ? wp_normalize_path((string) get_theme_root()) . '/' : '';
        $path = wp_normalize_path($path);
        return $root !== '' && strpos($path, $root) === 0 ? substr($path, strlen($root)) : basename($path);
    }

    private static function field(string $name, string $label, string $value, string $help, bool $multiline, int $rows = 6, string $default = '', bool $wide = false): string
    {
        $id = 'stackless-et-' . sanitize_html_class(str_replace(['[', ']'], ['-', ''], $name));
        $helpId = $id . '-help';
        $html = '<div class="stackless-et-field' . ($wide ? ' is-wide' : '') . '"><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label>';
        $data = ' data-default="' . esc_attr($default) . '"';
        $describe = $help !== '' ? ' aria-describedby="' . esc_attr($helpId) . '"' : '';
        $html .= $multiline
            ? '<textarea id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" rows="' . (int) $rows . '" class="large-text" data-placeholders' . $data . $describe . '>' . esc_textarea($value) . '</textarea>'
            : '<input type="text" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" class="large-text" data-placeholders' . $data . $describe . '>';
        if ($help !== '') {
            $html .= '<p class="description" id="' . esc_attr($helpId) . '">' . esc_html($help) . '</p>';
        }
        return $html . '</div>';
    }

    /**
     * Fields beyond the base six, by the part of the email they belong to.
     *
     * @param array<string, mixed> $def
     * @return array<string, string[]> details, fine, other => field keys.
     */
    private static function extraGroups(array $def): array
    {
        $details = [];
        foreach ((array) $def['summary'] as $row) {
            foreach (['label', 'text'] as $key) {
                if (!empty($row[$key])) {
                    $details[] = (string) $row[$key];
                }
            }
            foreach ((array) ($row['columns'] ?? []) as $column) {
                $details[] = (string) $column;
            }
        }
        $fine = array_values(array_filter([(string) ($def['fine_print']['text'] ?? ''), (string) ($def['fine_print']['link'] ?? '')]));
        $groups = ['details' => [], 'fine' => [], 'other' => []];
        foreach (array_keys((array) $def['fields']) as $key) {
            if (in_array($key, Renderer::BASE_FIELDS, true)) {
                continue;
            }
            $group = in_array($key, $fine, true) ? 'fine' : (in_array($key, $details, true) ? 'details' : 'other');
            $groups[$group][] = (string) $key;
        }
        return $groups;
    }

    /**
     * @param array<string, mixed>    $def
     * @param array<string, \WC_Email> $wcEmails
     */
    private static function editor(array $def, array $wcEmails): void
    {
        $id = (string) $def['id'];
        $fields = Templates::fields($id);
        $base = [
            'subject'   => [__('Subject', 'stackless-lite'), __('Required. Left empty, it goes back to the default.', 'stackless-lite'), false, 1],
            'preheader' => [__('Preview text', 'stackless-lite'), __('Most inboxes show this after the subject. Leave empty for none.', 'stackless-lite'), false, 1],
            'heading'   => [__('Heading', 'stackless-lite'), '', false, 1],
            'body'      => [__('Message', 'stackless-lite'), __('A blank line starts a new paragraph. Web addresses become links.', 'stackless-lite'), true, 7],
            'button'    => [__('Button text', 'stackless-lite'), __('Leave empty to hide the button.', 'stackless-lite'), false, 1],
            'footer'    => [__('Note under the button', 'stackless-lite'), '', true, 3],
        ];

        UI::header([
            'title'       => (string) $def['title'],
            'description' => (string) $def['description'],
            'icon'        => (string) $def['icon'],
            'docs'        => 'dashboard',
            'back'        => [__('All emails', 'stackless-lite'), self::url()],
        ]);
        echo self::notices(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.

        foreach (Templates::legacyOverrides($id) as $file) {
            echo '<div class="notice notice-warning stackless-notice"><p>' . sprintf(
                /* translators: %s: theme file path */
                esc_html__('Your theme overrides this email with %s, so that file still sets its text and look. Remove the file to send the design below. The subject and heading set here apply either way.', 'stackless-lite'),
                '<code>' . esc_html(self::themeFile($file)) . '</code>'
            ) . '</p></div>';
        }
        [$key, $email] = self::wcEmail($def, $wcEmails);
        if ($email && !$email->is_enabled()) {
            echo '<div class="notice notice-info stackless-notice"><p>' . sprintf(
                /* translators: %s: link to the email's WooCommerce settings */
                esc_html__('This email is turned off, so nothing is sent. Turn it on in %s.', 'stackless-lite'),
                '<a href="' . esc_url(SettingsPage::emailSettingsUrl($key)) . '">' . esc_html__('WooCommerce → Settings → Emails', 'stackless-lite') . '</a>'
            ) . '</p></div>';
        }

        echo '<div class="stackless-et-editor" data-template="' . esc_attr($id) . '">';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="stackless-et-form" id="stackless-et-form">';
        echo '<input type="hidden" name="action" value="' . esc_attr(self::ACTION) . '"><input type="hidden" name="do" value="save"><input type="hidden" name="template" value="' . esc_attr($id) . '">';
        wp_nonce_field(self::ACTION . '_save');

        echo '<div class="stackless-et-placeholders" role="group" aria-labelledby="stackless-et-ph-title"><p id="stackless-et-ph-title" class="stackless-et-placeholders__title">' . esc_html__('Placeholders', 'stackless-lite') . '</p><p class="description">' . esc_html__('Click one to add it where your cursor is. A line whose placeholder has no value is left out.', 'stackless-lite') . '</p><div class="stackless-et-chips">';
        foreach ((array) $def['placeholders'] as $placeholder => $label) {
            echo '<button type="button" class="stackless-et-chip" data-insert="{' . esc_attr((string) $placeholder) . '}" title="' . esc_attr((string) $label) . '"><code>{' . esc_html((string) $placeholder) . '}</code><span>' . esc_html((string) $label) . '</span></button>';
        }
        echo '</div></div>';

        echo '<fieldset class="stackless-et-group"><legend>' . esc_html__('Inbox', 'stackless-lite') . '</legend>';
        foreach (['subject', 'preheader'] as $field) {
            echo self::field('fields[' . $field . ']', $base[$field][0], $fields[$field], $base[$field][1], $base[$field][2], $base[$field][3], (string) $def['fields'][$field]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
        }
        echo '</fieldset><fieldset class="stackless-et-group"><legend>' . esc_html__('Email', 'stackless-lite') . '</legend>';
        foreach (['heading', 'body', 'button', 'footer'] as $field) {
            echo self::field('fields[' . $field . ']', $base[$field][0], $fields[$field], $base[$field][1], $base[$field][2], $base[$field][3], (string) $def['fields'][$field]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
        }
        echo '</fieldset>';

        $groups = self::extraGroups($def);
        $titles = [
            'details' => [__('Details box', 'stackless-lite'), __('Labels in the box that shows the details. A row with no value is left out.', 'stackless-lite')],
            'fine'    => [__('Small print', 'stackless-lite'), __('Shown last, in small text. The link opens the page that stops these emails.', 'stackless-lite')],
            'other'   => [__('More text', 'stackless-lite'), ''],
        ];
        foreach ($groups as $group => $keys) {
            if (!$keys) {
                continue;
            }
            echo '<fieldset class="stackless-et-group"><legend>' . esc_html($titles[$group][0]) . '</legend>';
            if ($titles[$group][1] !== '') {
                echo '<p class="description">' . esc_html($titles[$group][1]) . '</p>';
            }
            echo '<div class="stackless-et-grid">';
            foreach ($keys as $field) {
                $default = (string) ($def['fields'][$field] ?? '');
                // Sentences take the whole row; short labels share it.
                $wide = mb_strlen($default) > 40 || $group === 'fine';
                echo self::field('fields[' . $field . ']', (string) ($def['labels'][$field] ?? $field), (string) ($fields[$field] ?? ''), '', false, 1, $default, $wide); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
            }
            echo '</div></fieldset>';
        }

        echo '<div class="stackless-et-actions"><button type="submit" class="button button-primary">' . Icons::svg('device-floppy', 16) . '<span>' . esc_html__('Save email', 'stackless-lite') . '</span></button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- local SVG.
        echo '<button type="button" class="button-link stackless-et-defaults" data-fill-defaults>' . esc_html__('Fill in the default wording', 'stackless-lite') . '</button>';
        echo '</div></form>';
        if (Templates::isCustomized($id)) {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="stackless-et-reset" data-confirm-reset><input type="hidden" name="action" value="' . esc_attr(self::ACTION) . '"><input type="hidden" name="do" value="reset"><input type="hidden" name="template" value="' . esc_attr($id) . '">';
            wp_nonce_field(self::ACTION . '_reset');
            echo '<button type="submit" class="button-link button-link-delete">' . esc_html__('Reset this email to its default', 'stackless-lite') . '</button></form>';
        }

        self::previewPanel(sprintf(
            /* translators: %s: link to the Layout tab. */
            esc_html__('Sample values. Style, button color and format come from the %s.', 'stackless-lite'),
            '<a href="' . esc_url(self::url(['tab' => 'layout'])) . '">' . esc_html__('layout', 'stackless-lite') . '</a>'
        ));
        echo '</div>';
    }

    /** @param array<string, array<string, mixed>> $all */
    private static function layoutScreen(array $all): void
    {
        $layout = Templates::layout();
        $logo = Templates::logoUrl($layout);
        $own = (int) $layout['logo_id'] > 0;
        $custom = $layout['accent'] !== '';
        $stackless = $layout['style'] === 'stackless';

        echo '<div class="stackless-et-editor" data-template="' . esc_attr((string) key($all)) . '" data-layout-only>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="stackless-et-form" id="stackless-et-form">';
        echo '<input type="hidden" name="action" value="' . esc_attr(self::ACTION) . '"><input type="hidden" name="do" value="layout">';
        wp_nonce_field(self::ACTION . '_layout');

        echo '<fieldset class="stackless-et-group"><legend>' . esc_html__('Style', 'stackless-lite') . '</legend><div class="stackless-et-choices">';
        $styles = [
            'store'     => [__('Your WooCommerce emails', 'stackless-lite'), __('WooCommerce\'s header image, colors and footer, so these match your order emails.', 'stackless-lite')],
            'stackless' => [__('Stackless layout', 'stackless-lite'), __('A clean card with your logo, the button color and your own small print.', 'stackless-lite')],
        ];
        foreach ($styles as $value => $text) {
            echo '<label class="stackless-et-choice"><input type="radio" name="layout[style]" value="' . esc_attr($value) . '"' . checked($layout['style'], $value, false) . '><span><strong>' . esc_html($text[0]) . '</strong><span class="description">' . esc_html($text[1]) . '</span></span></label>';
        }
        echo '</div></fieldset>';

        echo '<fieldset class="stackless-et-group"><legend>' . esc_html__('Sending format', 'stackless-lite') . '</legend><div class="stackless-et-choices">';
        $formats = [
            'html'  => [__('Designed', 'stackless-lite'), __('HTML with a button and a details box, plus a plain-text copy for mail apps that block HTML.', 'stackless-lite')],
            'plain' => [__('Plain text', 'stackless-lite'), __('Text only, like a personal email.', 'stackless-lite')],
        ];
        foreach ($formats as $value => $text) {
            echo '<label class="stackless-et-choice"><input type="radio" name="layout[format]" value="' . esc_attr($value) . '"' . checked($layout['format'], $value, false) . '><span><strong>' . esc_html($text[0]) . '</strong><span class="description">' . esc_html($text[1]) . '</span></span></label>';
        }
        echo '</div></fieldset>';

        echo '<fieldset class="stackless-et-group" data-html-only><legend>' . esc_html__('Button', 'stackless-lite') . '</legend>';
        echo '<div class="stackless-et-field"><label class="stackless-et-check"><input type="checkbox" name="layout[custom_accent]" value="1" data-custom-accent' . checked($custom, true, false) . '> ' . esc_html__('Use one button color for every email', 'stackless-lite') . '</label>';
        echo '<div class="stackless-et-color"' . ($custom ? '' : ' hidden') . ' data-accent-row><label class="screen-reader-text" for="stackless-et-accent">' . esc_html__('Button color', 'stackless-lite') . '</label><input type="color" id="stackless-et-accent" name="layout[accent]" value="' . esc_attr($custom ? $layout['accent'] : Templates::wooColor()) . '"><code data-color-value>' . esc_html($custom ? $layout['accent'] : Templates::wooColor()) . '</code></div>';
        echo '<p class="description">' . esc_html__('Without one, each email keeps its usual button color. Button text turns dark or light to stay readable.', 'stackless-lite') . '</p></div>';
        echo '</fieldset>';

        echo '<p class="stackless-et-store-note" data-store-only' . ($stackless ? ' hidden' : '') . '>' . sprintf(
            /* translators: %s: link to WooCommerce's email settings */
            esc_html__('Uses your WooCommerce email header image and footer. Change them in %s.', 'stackless-lite'),
            '<a href="' . esc_url(add_query_arg(['page' => 'wc-settings', 'tab' => 'email'], admin_url('admin.php'))) . '">' . esc_html__('WooCommerce → Settings → Emails', 'stackless-lite') . '</a>'
        ) . '</p>';

        echo '<fieldset class="stackless-et-group" data-html-only data-stackless-only' . ($stackless ? '' : ' hidden') . '><legend>' . esc_html__('Logo', 'stackless-lite') . '</legend>';
        echo '<div class="stackless-et-field"><input type="hidden" name="layout[show_logo]" value="no"><label class="stackless-et-check"><input type="checkbox" name="layout[show_logo]" value="yes"' . checked($layout['show_logo'], 'yes', false) . '> ' . esc_html__('Show the logo or store name above the email', 'stackless-lite') . '</label>';
        echo '<div class="stackless-et-logo"><input type="hidden" name="layout[logo_id]" value="' . esc_attr($layout['logo_id']) . '" data-logo-id><span class="stackless-et-logo__preview' . ($logo === '' ? ' is-store' : '') . '" data-logo-preview>' . ($logo !== '' ? '<img src="' . esc_url($logo) . '" alt="">' : esc_html(Templates::storeName())) . '</span>';
        echo '<button type="button" class="button" data-pick-logo>' . esc_html__('Choose logo', 'stackless-lite') . '</button>';
        echo '<button type="button" class="button-link" data-clear-logo' . ($own ? '' : ' hidden') . '>' . esc_html__('Use WooCommerce\'s header image', 'stackless-lite') . '</button></div>';
        echo '<p class="description">' . esc_html__('Without a logo chosen here, WooCommerce\'s email header image is used. Without either, the store name is shown.', 'stackless-lite') . '</p></div>';
        echo '</fieldset>';

        echo '<fieldset class="stackless-et-group" data-stackless-only' . ($stackless ? '' : ' hidden') . '><legend>' . esc_html__('Footer', 'stackless-lite') . '</legend>';
        echo self::field('layout[footer]', __('Small print under every email', 'stackless-lite'), $layout['footer'], __('Such as your business address or a support email. {store_name} and {shop_url} work here. Leave empty for none.', 'stackless-lite'), true, 3); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
        echo '</fieldset>';

        echo '<div class="stackless-et-actions"><button type="submit" class="button button-primary">' . Icons::svg('device-floppy', 16) . '<span>' . esc_html__('Save layout', 'stackless-lite') . '</span></button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- local SVG.
        echo '</form>';
        self::previewPanel(esc_html__('The preview uses sample values.', 'stackless-lite'), $all);
        echo '</div>';
    }

    /** @param string $note Already escaped. */
    /** @param array<string, array<string, mixed>> $templates */
    private static function previewPanel(string $note, array $templates = []): void
    {
        $email = (string) wp_get_current_user()->user_email;
        echo '<aside class="stackless-et-preview" aria-label="' . esc_attr__('Preview', 'stackless-lite') . '">';
        echo '<div class="stackless-et-preview__tools">';
        if ($templates) {
            echo '<label>' . esc_html__('Preview email', 'stackless-lite') . ' <select data-preview-template>';
            foreach ($templates as $id => $template) {
                echo '<option value="' . esc_attr($id) . '">' . esc_html((string) $template['title']) . '</option>';
            }
            echo '</select></label>';
        }
        echo '<span data-save-state role="status">' . esc_html__('Saved', 'stackless-lite') . '</span></div>';
        echo '<div class="stackless-et-preview__bar"><div class="stackless-et-seg" role="group" aria-label="' . esc_attr__('Preview format', 'stackless-lite') . '"><button type="button" class="is-active" data-view="html" aria-pressed="true">' . esc_html__('HTML', 'stackless-lite') . '</button><button type="button" data-view="text" aria-pressed="false">' . esc_html__('Plain text', 'stackless-lite') . '</button></div>';
        echo '<div class="stackless-et-seg" role="group" aria-label="' . esc_attr__('Preview width', 'stackless-lite') . '"><button type="button" class="is-active" data-width="desktop" aria-pressed="true">' . esc_html__('Desktop', 'stackless-lite') . '</button><button type="button" data-width="phone" aria-pressed="false">' . esc_html__('Phone', 'stackless-lite') . '</button></div></div>';
        echo '<div class="stackless-et-preview__inbox"><span class="stackless-et-preview__label">' . esc_html__('Subject', 'stackless-lite') . '</span><strong data-preview-subject></strong><span class="stackless-et-preview__pre" data-preview-preheader></span></div>';
        echo '<div class="stackless-et-preview__frame" data-preview-frame><iframe title="' . esc_attr__('Email preview', 'stackless-lite') . '" sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox" data-preview-html></iframe><pre data-preview-text hidden></pre><div class="stackless-et-preview__status" data-preview-status role="status" aria-live="polite"></div></div>';
        echo '<p class="description stackless-et-preview__note">' . $note . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the caller.
        echo '<div class="stackless-et-test"><button type="button" class="button" data-send-test>' . Icons::svg('mail-forward', 16) . '<span>' . esc_html__('Send a test to me', 'stackless-lite') . '</span></button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- local SVG.
        /* translators: %s: email address. */
        echo '<p class="description">' . esc_html(sprintf(__('Sends what you see, saved or not, to %s.', 'stackless-lite'), $email)) . '</p><p class="stackless-et-test__result" data-test-result role="status" aria-live="polite"></p></div>';
        echo '</aside>';
    }
}
