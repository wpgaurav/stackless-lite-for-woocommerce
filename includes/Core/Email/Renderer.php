<?php

namespace Stackless\Core\Email;

defined('ABSPATH') || exit;

/**
 * Builds a Stackless customer email from a template's text and the shared layout.
 *
 * Pure PHP on purpose: no WordPress calls, so tests can run it without a site. Every value that
 * reaches the HTML is escaped here, including the placeholders' values (names and messages come
 * from shoppers).
 *
 * Two styles:
 *  - store:     the inner content only (paragraphs, details, button, note, small print), in
 *               WooCommerce's own idiom. Templates wraps it in WooCommerce's email header and footer
 *               and WooCommerce inlines its styles, so it matches the store's other emails.
 *  - stackless: a complete document: table layout, inline styles, 600px wide.
 */
final class Renderer
{
    /** Text fields every template has, in the order the editor shows them. */
    public const BASE_FIELDS = ['subject', 'preheader', 'heading', 'body', 'button', 'footer'];

    /** Fields that hold several lines. The rest are single lines. */
    public const MULTILINE = ['body', 'footer'];

    /**
     * Replaces {placeholders}. In several lines, a line that uses a placeholder with no value is left
     * out, so "Message: {message}" disappears when the buyer wrote none, unless $lineFallbacks gives
     * that line another wording ("Hi {name}," → "Hi,"). A single line that uses an empty placeholder
     * returns null, so the caller can switch to its fallback wording. Unknown {words} stay as typed.
     *
     * @param array<string, string> $vars
     * @param array<string, string> $lineFallbacks Line (as written, trimmed) => wording when it drops out.
     */
    public static function fill(string $text, array $vars, bool $multiline = false, array $lineFallbacks = []): ?string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        if (!$multiline) {
            $line = self::line(trim($text), $vars);
            return $line === null ? null : trim($line);
        }
        $out = [];
        foreach (explode("\n", $text) as $line) {
            $filled = self::line($line, $vars);
            if ($filled === null && isset($lineFallbacks[trim($line)])) {
                $filled = self::line((string) $lineFallbacks[trim($line)], $vars);
            }
            if ($filled !== null) {
                $out[] = rtrim($filled);
            }
        }
        $joined = trim(implode("\n", $out));
        return (string) preg_replace("/\n{3,}/", "\n\n", $joined);
    }

    /** @param array<string, string> $vars */
    private static function line(string $line, array $vars): ?string
    {
        $empty = false;
        $filled = preg_replace_callback('/\{([a-z0-9_]+)\}/', static function ($m) use ($vars, &$empty) {
            if (!array_key_exists($m[1], $vars)) {
                return $m[0];
            }
            $value = trim((string) $vars[$m[1]]);
            if ($value === '') {
                $empty = true;
            }
            return $value;
        }, $line);
        return $empty ? null : (string) $filled;
    }

    /**
     * The placeholders a piece of text uses, without braces.
     *
     * @return string[]
     */
    public static function used(string $text): array
    {
        preg_match_all('/\{([a-z0-9_]+)\}/', $text, $m);
        return array_values(array_unique($m[1]));
    }

    /** Like fill() for one line, but keeps going when a placeholder is empty. @param array<string, string> $vars */
    private static function fillLoose(string $text, array $vars): string
    {
        return (string) preg_replace_callback('/\{([a-z0-9_]+)\}/', static function ($m) use ($vars) {
            return array_key_exists($m[1], $vars) ? trim((string) $vars[$m[1]]) : $m[0];
        }, $text);
    }

    /** An http(s) address, or ''. */
    public static function url(string $url): string
    {
        $url = trim($url);
        return preg_match('#^https?://[^\s<>"]+$#i', $url) ? $url : '';
    }

    /**
     * A detail value for HTML: escaped, unless its definition marked it as sanitized markup.
     *
     * @param array<string, mixed> $pair
     */
    private static function pairHtml(array $pair): string
    {
        return !empty($pair['html']) ? (string) $pair['value'] : self::esc((string) $pair['value']);
    }

    /**
     * A detail value for plain text: markup removed and entities decoded.
     *
     * @param array<string, mixed> $pair
     */
    private static function pairText(array $pair): string
    {
        if (empty($pair['html'])) {
            return (string) $pair['value'];
        }
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $pair['value']), ENT_QUOTES, 'UTF-8')));
    }

    public static function esc(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Escaped paragraphs: a blank line starts a new one, a single line break stays a break. Links
     * become clickable. No raw line breaks are left in the markup, so WordPress's wpautop (run by
     * WooCommerce's wrapper) adds no extra breaks.
     */
    public static function paragraphs(string $text, string $style): string
    {
        $out = '';
        foreach (preg_split("/\n{2,}/", trim($text)) ?: [] as $para) {
            if (trim($para) === '') {
                continue;
            }
            $html = str_replace("\n", '<br>', self::esc(trim($para)));
            $html = (string) preg_replace_callback('#https?://[^\s<>"\']+#i', static function ($m) {
                $url = rtrim($m[0], '.,;:!?)');
                $tail = substr($m[0], strlen($url));
                return '<a href="' . $url . '" style="color:inherit;text-decoration:underline;">' . $url . '</a>' . $tail;
            }, $html);
            $out .= '<p' . ($style !== '' ? ' style="' . $style . '"' : '') . '>' . $html . '</p>';
        }
        return $out;
    }

    /** Dark text on a light accent, white text on a dark one. */
    public static function contrast(string $hex): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (!preg_match('/^[0-9a-f]{6}$/i', $hex)) {
            return '#ffffff';
        }
        $channel = static function (string $pair): float {
            $c = hexdec($pair) / 255;
            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        };
        $l = 0.2126 * $channel(substr($hex, 0, 2)) + 0.7152 * $channel(substr($hex, 2, 2)) + 0.0722 * $channel(substr($hex, 4, 2));
        // White wins while it gives more contrast than near-black does.
        return (1.05 / ($l + 0.05)) >= (($l + 0.05) / (0.0137 + 0.05)) ? '#ffffff' : '#111827';
    }

    /**
     * @param array<string, mixed>  $def    A template definition (see Templates::register()).
     * @param array<string, string> $fields The template's text: saved wording, or its defaults.
     * @param array<string, string> $layout Templates::layout(), with accent, logo_url and store_name resolved.
     * @param array<string, string> $vars   Placeholder values.
     * @return array{subject: string, preheader: string, heading: string, footer: string, html: string, text: string, format: string, style: string}
     */
    public static function render(array $def, array $fields, array $layout, array $vars): array
    {
        $parts = self::parts($def, $fields, $layout, $vars);
        $store = ($layout['style'] ?? 'store') !== 'stackless';
        return [
            'subject'   => $parts['subject'],
            'preheader' => $parts['preheader'],
            'heading'   => $parts['heading'],
            'footer'    => $parts['footer'],
            'html'      => $store ? self::storeInner($parts, $layout) : self::html($parts, $layout),
            'text'      => $store ? self::storeText($parts) : self::text($parts),
            'format'    => ($layout['format'] ?? 'html') === 'plain' ? 'plain' : 'html',
            'style'     => $store ? 'store' : 'stackless',
        ];
    }

    /**
     * The email's filled-in pieces, shared by every style.
     *
     * @param array<string, mixed>  $def
     * @param array<string, string> $fields
     * @param array<string, string> $layout
     * @param array<string, string> $vars
     * @return array<string, mixed>
     */
    public static function parts(array $def, array $fields, array $layout, array $vars): array
    {
        $fallbacks = (array) ($def['fallbacks'] ?? []);
        $single = static function (string $key) use ($fields, $vars, $fallbacks): string {
            $value = self::fill((string) ($fields[$key] ?? ''), $vars);
            if ($value === null) {
                $fallback = is_string($fallbacks[$key] ?? null) ? (string) $fallbacks[$key] : '';
                $value = $fallback !== '' ? self::fill($fallback, $vars) : null;
            }
            if ($value === null) {
                // No wording fits: drop just the empty placeholders.
                $value = trim((string) preg_replace('/\s{2,}/', ' ', (string) preg_replace('/\{[a-z0-9_]+\}/', '', self::fillLoose((string) ($fields[$key] ?? ''), $vars))));
            }
            return $value;
        };
        $multi = static function (string $key) use ($fields, $vars, $fallbacks): string {
            $raw = (string) ($fields[$key] ?? '');
            $lines = is_array($fallbacks[$key] ?? null) ? array_map('strval', (array) $fallbacks[$key]) : [];
            $value = (string) self::fill($raw, $vars, true, $lines);
            if ($value === '' && trim($raw) !== '' && is_string($fallbacks[$key] ?? null)) {
                $value = (string) self::fill((string) $fallbacks[$key], $vars, true);
            }
            return $value;
        };

        $parts = [
            'subject'   => $single('subject'),
            'preheader' => $single('preheader'),
            'heading'   => $single('heading'),
            'button'    => $single('button'),
            'body'      => $multi('body'),
            'footer'    => $multi('footer'),
            'link'      => self::url((string) self::fill((string) ($def['link'] ?? ''), $vars)),
            'brand'     => (string) self::fill((string) ($layout['footer'] ?? ''), $vars, true),
        ];

        $parts['summary'] = [];
        foreach ((array) ($def['summary'] ?? []) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $style = (string) ($row['style'] ?? '');
            if ($style === 'table') {
                $raw = self::fillLoose((string) ($row['value'] ?? ''), $vars);
                $rows = [];
                foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", $raw)) as $line) {
                    if (trim($line) === '' || preg_match('/\{[a-z0-9_]+\}/', $line)) {
                        continue;
                    }
                    $rows[] = array_map('trim', explode("\t", $line));
                }
                if (!$rows) {
                    continue;
                }
                $columns = [];
                foreach ((array) ($row['columns'] ?? []) as $column) {
                    $columns[] = self::fillLoose((string) ($fields[(string) $column] ?? ''), $vars);
                }
                $parts['summary'][] = [
                    'kind' => 'table',
                    'label' => self::fillLoose((string) ($fields[(string) ($row['label'] ?? '')] ?? ''), $vars),
                    'columns' => self::filled($columns) ? $columns : [],
                    'rows' => $rows,
                    'mono' => array_map('intval', (array) ($row['mono'] ?? [])),
                    'link' => self::url(self::fillLoose((string) ($row['link'] ?? ''), $vars)),
                ];
                continue;
            }
            if ($style === 'pairs') {
                // Label/value rows from one placeholder: lines of "label<TAB>value". With 'html' => true the
                // definition vouches that the values are already sanitized markup (wp_kses_post).
                foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", self::fillLoose((string) ($row['value'] ?? ''), $vars))) as $line) {
                    if (trim($line) === '' || preg_match('/^\{[a-z0-9_]+\}$/', trim($line))) {
                        continue;
                    }
                    [$label, $value] = array_pad(explode("\t", $line, 2), 2, '');
                    if (trim($value) !== '') {
                        $parts['summary'][] = ['kind' => 'pair', 'label' => trim($label), 'value' => trim($value), 'style' => '', 'html' => !empty($row['html'])];
                    }
                }
                continue;
            }
            if ($style === 'line') {
                // A sentence about something that isn't there (no coupon) is left out.
                $key = (string) ($row['text'] ?? '');
                $value = self::fill((string) ($fields[$key] ?? ''), $vars);
                if ($value === null && is_string($fallbacks[$key] ?? null)) {
                    $value = self::fill((string) $fallbacks[$key], $vars);
                }
                if ($value !== null && $value !== '') {
                    $parts['summary'][] = ['kind' => 'line', 'value' => $value, 'strong' => !empty($row['strong'])];
                }
                continue;
            }
            $value = self::fill((string) ($row['value'] ?? ''), $vars);
            if (($value === null || $value === '') && isset($row['fallback'])) {
                $value = self::fill((string) $row['fallback'], $vars);
            }
            if ($value === null || $value === '') {
                continue;
            }
            $label = self::fillLoose((string) ($fields[(string) ($row['label'] ?? '')] ?? ''), $vars);
            if ($style === 'image') {
                $value = self::url($value);
                if ($value !== '') {
                    $parts['summary'][] = ['kind' => 'image', 'label' => $label, 'value' => $value];
                }
                continue;
            }
            $parts['summary'][] = ['kind' => 'pair', 'label' => $label, 'value' => $value, 'style' => in_array($style, ['amount', 'code'], true) ? $style : '', 'html' => false];
        }

        $parts['fine'] = ['text' => '', 'link' => '', 'url' => ''];
        if (!empty($def['fine_print']) && is_array($def['fine_print'])) {
            $fine = $def['fine_print'];
            $text = (string) self::fill((string) ($fields[(string) ($fine['text'] ?? '')] ?? ''), $vars, true);
            $link = self::fillLoose((string) ($fields[(string) ($fine['link'] ?? '')] ?? ''), $vars);
            $url = self::url(self::fillLoose((string) ($fine['url'] ?? ''), $vars));
            $parts['fine'] = ['text' => $text, 'link' => $url !== '' ? trim($link) : '', 'url' => $url];
        }

        $parts['pair'] = (string) ($layout['pair'] ?? '%1$s: %2$s');
        return $parts;
    }

    /** "Label: value", in the language's own punctuation (French puts a space before the colon). */
    private static function pair(string $format, string $label, string $value): string
    {
        return strpos($format, '%1$s') !== false && strpos($format, '%2$s') !== false
            ? str_replace(['%1$s', '%2$s'], [$label, $value], $format)
            : $label . ': ' . $value;
    }

    /**
     * The details as plain-text lines.
     *
     * @param array<string, mixed> $parts
     */
    private static function summaryText(array $parts): string
    {
        $blocks = [];
        foreach (self::segments($parts['summary']) as $row) {
            if ($row['kind'] === 'pairs') {
                $lines = [];
                foreach ($row['rows'] as $pair) {
                    $value = self::pairText($pair);
                    $lines[] = $pair['label'] !== '' ? self::pair($parts['pair'], $pair['label'], $value) : $value;
                }
                $blocks[] = implode("\n", $lines);
            } elseif ($row['kind'] === 'line') {
                $blocks[] = $row['value'];
            } elseif ($row['kind'] === 'table') {
                $lines = $row['label'] !== '' ? [$row['link'] !== '' ? self::pair($parts['pair'], $row['label'], $row['link']) : $row['label']] : [];
                foreach ($row['rows'] as $cells) {
                    if ($row['columns']) {
                        foreach ($cells as $i => $cell) {
                            if ($cell === '') {
                                continue;
                            }
                            $head = (string) ($row['columns'][$i] ?? '');
                            $lines[] = $head !== '' ? self::pair($parts['pair'], $head, $cell) : $cell;
                        }
                        $lines[] = '';
                    } else {
                        $lines[] = implode(' ', self::filled($cells));
                    }
                }
                $blocks[] = rtrim(implode("\n", $lines));
            }
        }
        return implode("\n\n", $blocks);
    }

    /**
     * The details with neighbouring label/value rows gathered into one 'pairs' segment, so each
     * style can show them as one list or table.
     *
     * @param array<int, array<string, mixed>> $summary
     * @return array<int, array<string, mixed>>
     */
    private static function segments(array $summary): array
    {
        $out = [];
        foreach ($summary as $row) {
            if ($row['kind'] !== 'pair') {
                $out[] = $row;
                continue;
            }
            $last = count($out) - 1;
            if ($last >= 0 && $out[$last]['kind'] === 'pairs') {
                $out[$last]['rows'][] = $row;
            } else {
                $out[] = ['kind' => 'pairs', 'rows' => [$row]];
            }
        }
        return $out;
    }

    /**
     * @param array<int|string, string> $cells
     * @return array<int|string, string> The cells that hold something.
     */
    private static function filled(array $cells): array
    {
        return array_filter($cells, static function (string $cell): bool {
            return $cell !== '';
        });
    }

    /** @param array<string, mixed> $parts */
    private static function fineText(array $parts): string
    {
        $fine = $parts['fine'];
        $lines = [];
        if ($fine['text'] !== '') {
            $lines[] = $fine['text'];
        }
        if ($fine['link'] !== '' && $fine['url'] !== '') {
            $lines[] = self::pair($parts['pair'], $fine['link'], $fine['url']);
        }
        return implode("\n", $lines);
    }

    /** @param array<string, mixed> $parts */
    private static function text(array $parts): string
    {
        $blocks = [];
        if ($parts['heading'] !== '') {
            $blocks[] = $parts['heading'];
        }
        if ($parts['body'] !== '') {
            $blocks[] = $parts['body'];
        }
        $summary = self::summaryText($parts);
        if ($summary !== '') {
            $blocks[] = $summary;
        }
        if ($parts['button'] !== '' && $parts['link'] !== '') {
            $blocks[] = self::pair($parts['pair'], $parts['button'], $parts['link']);
        }
        if ($parts['footer'] !== '') {
            $blocks[] = $parts['footer'];
        }
        $fine = self::fineText($parts);
        if ($fine !== '') {
            $blocks[] = $fine;
        }
        if ($parts['brand'] !== '') {
            $blocks[] = "--\n" . $parts['brand'];
        }
        return implode("\n\n", $blocks) . "\n";
    }

    /**
     * Plain text in WooCommerce's own plain-email shape: the heading between rules, then the text.
     * Templates adds WooCommerce's footer text after the last rule.
     *
     * @param array<string, mixed> $parts
     */
    private static function storeText(array $parts): string
    {
        $rule = '=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=';
        $blocks = [];
        if ($parts['heading'] !== '') {
            $blocks[] = $rule . "\n" . $parts['heading'] . "\n" . $rule;
        }
        if ($parts['body'] !== '') {
            $blocks[] = $parts['body'];
        }
        $summary = self::summaryText($parts);
        if ($summary !== '') {
            $blocks[] = $summary;
        }
        if ($parts['button'] !== '' && $parts['link'] !== '') {
            $blocks[] = self::pair($parts['pair'], $parts['button'], $parts['link']);
        }
        if ($parts['footer'] !== '') {
            $blocks[] = $parts['footer'];
        }
        $fine = self::fineText($parts);
        if ($fine !== '') {
            $blocks[] = $fine;
        }
        $blocks[] = '----------------------------------------';
        return implode("\n\n", $blocks) . "\n\n";
    }

    /** Hidden text most inboxes show after the subject. */
    private static function preheaderHtml(string $preheader): string
    {
        return $preheader === '' ? '' : '<div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;">' . self::esc($preheader) . str_repeat('&#8199;&#847; ', 40) . '</div>';
    }

    /**
     * The inner content for WooCommerce's wrapper: plain paragraphs (WooCommerce styles them),
     * details in WooCommerce's bordered "td" tables, the button in the accent color.
     *
     * @param array<string, mixed>  $parts
     * @param array<string, string> $layout
     */
    private static function storeInner(array $parts, array $layout): string
    {
        $accent = self::accent($layout);
        $align = ($layout['align'] ?? 'left') === 'right' ? 'right' : 'left';
        $mono = "font-family:SFMono-Regular,Menlo,Consolas,'Liberation Mono',monospace;";
        $html = self::preheaderHtml($parts['preheader']);
        $html .= self::paragraphs($parts['body'], '');

        foreach (self::segments($parts['summary']) as $row) {
            if ($row['kind'] === 'pairs') {
                $html .= '<table class="td" cellspacing="0" cellpadding="6" border="1" style="width:100%;margin:0 0 16px;border-collapse:collapse;"><tbody>';
                foreach ($row['rows'] as $pair) {
                    if ($pair['style'] === 'amount') {
                        $value = '<strong style="font-size:18px;">' . self::esc($pair['value']) . '</strong>';
                    } elseif ($pair['style'] === 'code') {
                        $value = '<code style="' . $mono . 'font-size:16px;font-weight:700;letter-spacing:1px;">' . self::esc($pair['value']) . '</code>';
                    } else {
                        $value = self::pairHtml($pair);
                    }
                    $html .= '<tr><th class="td" scope="row" style="text-align:' . $align . ';width:35%;">' . self::esc($pair['label']) . '</th><td class="td" style="text-align:' . $align . ';">' . $value . '</td></tr>';
                }
                $html .= '</tbody></table>';
            } elseif ($row['kind'] === 'line') {
                $text = self::esc($row['value']);
                $html .= '<p>' . ($row['strong'] ? '<strong>' . $text . '</strong>' : $text) . '</p>';
            } elseif ($row['kind'] === 'image') {
                $html .= '<p><img src="' . self::esc($row['value']) . '" alt="' . self::esc($row['label']) . '" style="max-width:160px;height:auto;"></p>';
            } elseif ($row['kind'] === 'table') {
                if ($row['label'] !== '') {
                    $html .= '<h2>' . ($row['link'] !== '' ? '<a class="link" href="' . self::esc($row['link']) . '">' . self::esc($row['label']) . '</a>' : self::esc($row['label'])) . '</h2>';
                }
                $html .= '<table class="td" cellspacing="0" cellpadding="6" border="1" style="width:100%;margin:0 0 16px;border-collapse:collapse;">';
                if ($row['columns']) {
                    $html .= '<thead><tr>';
                    foreach ($row['columns'] as $column) {
                        $html .= '<th class="td" scope="col" style="text-align:' . $align . ';">' . self::esc($column) . '</th>';
                    }
                    $html .= '</tr></thead>';
                }
                $html .= '<tbody>';
                foreach ($row['rows'] as $cells) {
                    $html .= '<tr>';
                    $last = count($cells) - 1;
                    foreach ($cells as $i => $cell) {
                        $cellAlign = !$row['columns'] && $i === $last && $last > 0 ? ($align === 'left' ? 'right' : 'left') : $align;
                        $value = in_array($i, $row['mono'], true) ? '<code style="' . $mono . '">' . self::esc($cell) . '</code>' : self::esc($cell);
                        $html .= '<td class="td" style="text-align:' . $cellAlign . ';">' . $value . '</td>';
                    }
                    $html .= '</tr>';
                }
                $html .= '</tbody></table>';
            }
        }

        if ($parts['button'] !== '' && $parts['link'] !== '') {
            $html .= '<p style="margin:24px 0;"><a href="' . self::esc($parts['link']) . '" style="display:inline-block;padding:12px 20px;border-radius:4px;background:' . $accent . ';color:' . self::contrast($accent) . ';text-decoration:none;font-weight:bold;">' . self::esc($parts['button']) . '</a></p>';
        }
        $html .= self::paragraphs($parts['footer'], '');
        $html .= self::fineHtml($parts['fine'], 'font-size:12px;color:#646970;', '');
        return $html;
    }

    /** @param array<string, string> $layout */
    private static function accent(array $layout): string
    {
        return preg_match('/^#[0-9a-f]{6}$/i', (string) ($layout['accent'] ?? '')) ? strtolower((string) $layout['accent']) : '#2271b1';
    }

    /** @param array{text: string, link: string, url: string} $fine */
    private static function fineHtml(array $fine, string $style, string $linkStyle): string
    {
        if ($fine['text'] === '' && ($fine['link'] === '' || $fine['url'] === '')) {
            return '';
        }
        $html = str_replace("\n", '<br>', self::esc($fine['text']));
        if ($fine['link'] !== '' && $fine['url'] !== '') {
            $html .= ($html !== '' ? ' ' : '') . '<a href="' . self::esc($fine['url']) . '"' . ($linkStyle !== '' ? ' style="' . $linkStyle . '"' : '') . '>' . self::esc($fine['link']) . '</a>';
        }
        return '<p style="' . $style . '">' . $html . '</p>';
    }

    /**
     * Table layout with inline styles, which is what mail clients render reliably.
     *
     * @param array<string, mixed>  $parts
     * @param array<string, string> $layout
     */
    private static function html(array $parts, array $layout): string
    {
        $accent = self::accent($layout);
        $onAccent = self::contrast($accent);
        $align = ($layout['align'] ?? 'left') === 'right' ? 'right' : 'left';
        $font = "-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
        $mono = "font-family:SFMono-Regular,Menlo,Consolas,'Liberation Mono',monospace;";
        $text = 'margin:0 0 16px;font-size:16px;line-height:1.6;color:#3f3f46;';
        $store = (string) ($layout['store_name'] ?? '');
        $logo = self::url((string) ($layout['logo_url'] ?? ''));

        $brand = '';
        if (($layout['show_logo'] ?? 'yes') === 'yes' && $logo !== '') {
            $brand = '<img src="' . self::esc($logo) . '" alt="' . self::esc($store) . '" style="display:block;max-height:48px;max-width:200px;width:auto;height:auto;border:0;">';
        } elseif (($layout['show_logo'] ?? 'yes') === 'yes' && $store !== '') {
            $brand = '<span style="font-size:18px;font-weight:600;color:#18181b;">' . self::esc($store) . '</span>';
        }

        $summary = '';
        if ($parts['summary']) {
            $rows = '';
            foreach ($parts['summary'] as $i => $row) {
                $pad = $i === 0 ? '0' : '16px';
                $labelText = isset($row['label']) ? self::esc($row['label']) : '';
                if ($row['kind'] === 'table' && $row['link'] !== '' && $labelText !== '') {
                    $labelText = '<a href="' . self::esc($row['link']) . '" style="color:inherit;text-decoration:underline;">' . $labelText . '</a>';
                }
                $label = $labelText !== '' && $row['kind'] !== 'image' ? '<div style="font-size:13px;line-height:1.4;color:#71717a;margin:0 0 4px;">' . $labelText . '</div>' : '';
                if ($row['kind'] === 'line') {
                    $value = '<div style="font-size:15px;line-height:1.55;color:#18181b;' . ($row['strong'] ? 'font-weight:600;' : '') . '">' . self::esc($row['value']) . '</div>';
                } elseif ($row['kind'] === 'image') {
                    $value = '<img src="' . self::esc($row['value']) . '" alt="' . self::esc($row['label']) . '" style="display:block;max-width:160px;width:100%;height:auto;border:0;border-radius:4px;">';
                } elseif ($row['kind'] === 'table') {
                    $value = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">';
                    if ($row['columns']) {
                        $value .= '<tr>';
                        foreach ($row['columns'] as $column) {
                            $value .= '<td style="padding:0 12px 8px 0;font-size:12px;line-height:1.4;color:#71717a;text-align:' . $align . ';">' . self::esc($column) . '</td>';
                        }
                        $value .= '</tr>';
                    }
                    foreach ($row['rows'] as $cells) {
                        $value .= '<tr>';
                        $last = count($cells) - 1;
                        foreach ($cells as $c => $cell) {
                            $cellAlign = !$row['columns'] && $c === $last && $last > 0 ? ($align === 'left' ? 'right' : 'left') : $align;
                            $cellStyle = in_array($c, $row['mono'], true) ? $mono . 'font-size:14px;word-break:normal;overflow-wrap:break-word;' : 'font-size:15px;';
                            $value .= '<td style="padding:8px 12px 8px 0;border-top:1px solid #e4e4e7;line-height:1.45;color:#18181b;vertical-align:top;text-align:' . $cellAlign . ';' . $cellStyle . '">' . self::esc($cell) . '</td>';
                        }
                        $value .= '</tr>';
                    }
                    $value .= '</table>';
                } elseif ($row['style'] === 'amount') {
                    $value = '<div style="font-size:32px;line-height:1.2;font-weight:700;color:#18181b;">' . self::esc($row['value']) . '</div>';
                } elseif ($row['style'] === 'code') {
                    $value = '<div class="stackless-code" style="display:inline-block;white-space:nowrap;' . $mono . 'font-size:20px;line-height:1.4;font-weight:600;letter-spacing:1px;color:#18181b;background:#ffffff;border:1px dashed #a1a1aa;border-radius:4px;padding:8px 14px;">' . self::esc($row['value']) . '</div>';
                } else {
                    $value = '<div style="font-size:16px;line-height:1.5;color:#18181b;">' . self::pairHtml($row) . '</div>';
                }
                $rows .= '<tr><td style="padding:' . $pad . ' 0 0;">' . $label . $value . '</td></tr>';
            }
            $summary = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 24px;border-collapse:separate;"><tr><td class="stackless-box" style="background:#fafafa;border:1px solid #e4e4e7;border-radius:8px;padding:20px 24px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">' . $rows . '</table></td></tr></table>';
        }

        $button = '';
        if ($parts['button'] !== '' && $parts['link'] !== '') {
            $button = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 24px;"><tr><td style="border-radius:6px;background:' . $accent . ';"><a href="' . self::esc($parts['link']) . '" style="display:inline-block;padding:12px 24px;font-size:16px;font-weight:600;line-height:1.25;color:' . $onAccent . ';text-decoration:none;border-radius:6px;">' . self::esc($parts['button']) . '</a></td></tr></table>';
        }

        $html = '<!DOCTYPE html><html lang="' . self::esc((string) ($layout['lang'] ?? 'en')) . '" dir="' . ($align === 'right' ? 'rtl' : 'ltr') . '"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><title>' . self::esc($parts['subject']) . '</title>'
            . '<style>@media only screen and (max-width:480px){.stackless-shell{padding:16px 8px !important}.stackless-card{padding:28px 20px 12px !important}.stackless-box{padding:16px !important}.stackless-code{font-size:16px !important;letter-spacing:0 !important;padding:8px 10px !important;white-space:normal !important;word-break:break-all !important}}</style></head>';
        $html .= '<body style="margin:0;padding:0;background:#f4f4f5;font-family:' . $font . ';">';
        $html .= self::preheaderHtml($parts['preheader']);
        $html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f4f4f5;"><tr><td align="center" class="stackless-shell" style="padding:32px 16px;">';
        $html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;">';
        if ($brand !== '') {
            $html .= '<tr><td style="padding:0 8px 20px;text-align:' . $align . ';">' . $brand . '</td></tr>';
        }
        $html .= '<tr><td class="stackless-card" style="background:#ffffff;border-radius:12px;padding:40px 40px 24px;border:1px solid #e4e4e7;text-align:' . $align . ';">';
        if ($parts['heading'] !== '') {
            $html .= '<h1 style="margin:0 0 20px;font-size:24px;line-height:1.3;font-weight:700;color:#18181b;">' . self::esc($parts['heading']) . '</h1>';
        }
        $html .= self::paragraphs($parts['body'], $text) . $summary . $button;
        if ($parts['footer'] !== '') {
            $html .= self::paragraphs($parts['footer'], 'margin:0 0 16px;font-size:14px;line-height:1.6;color:#71717a;');
        }
        $html .= self::fineHtml($parts['fine'], 'margin:0 0 16px;font-size:12px;line-height:1.5;color:#a1a1aa;', 'color:#71717a;text-decoration:underline;');
        $html .= '</td></tr>';
        if ($parts['brand'] !== '') {
            $html .= '<tr><td style="padding:20px 8px 0;text-align:' . $align . ';">' . self::paragraphs($parts['brand'], 'margin:0 0 8px;font-size:12px;line-height:1.5;color:#a1a1aa;') . '</td></tr>';
        }
        $html .= '</table></td></tr></table></body></html>';
        return $html;
    }
}
