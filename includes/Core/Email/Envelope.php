<?php

namespace Stackless\Core\Email;

defined('ABSPATH') || exit;

/**
 * Sends an email built by Templates the way WooCommerce sends its own: From name and address,
 * content type, WooCommerce's mail filters and, for customer emails, the live-store guard
 * (Core\LiveStore holds Stackless customer emails on a copy of the store).
 *
 * WooCommerce defines WC_Email only once its mailer has started, so name this class only after
 * WC()->mailer() (Templates does).
 */
final class Envelope extends \WC_Email
{
    /** @var array<string, Envelope> */
    private static $made = [];

    /** @var bool Whether WooCommerce's styles are inlined (the store style). */
    private $inline = true;

    /** One instance per kind per request: each WC_Email adds its own hooks. */
    public static function make(string $template, string $type, bool $inline, bool $customer): Envelope
    {
        $key = implode('|', [$template, $type, $inline ? '1' : '0', $customer ? '1' : '0']);
        if (!isset(self::$made[$key])) {
            self::$made[$key] = new self($template, $type, $inline, $customer);
        }
        return self::$made[$key];
    }

    public function __construct(string $template = '', string $type = 'html', bool $inline = true, bool $customer = true)
    {
        $template = sanitize_key($template);
        $this->id = 'stackless_email' . ($template !== '' ? '_' . $template : '');
        $this->title = __('Stackless email', 'stackless-lite');
        $this->customer_email = $customer;
        parent::__construct();
        $this->email_type = $type === 'plain' ? 'plain' : 'html';
        $this->enabled = 'yes';
        $this->inline = $inline;
    }

    /** No settings of its own. */
    public function init_form_fields()
    {
        $this->form_fields = [];
    }

    /**
     * @param string|null $content
     * @return string|null
     */
    public function style_inline($content)
    {
        return $this->inline ? parent::style_inline($content) : $content;
    }
}
