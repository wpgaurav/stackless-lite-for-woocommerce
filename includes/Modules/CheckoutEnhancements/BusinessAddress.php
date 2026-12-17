<?php
namespace Stackless\Modules\CheckoutEnhancements;

defined('ABSPATH') || exit;

/** Optional order billing details for digital businesses. Shipping and saved addresses stay native. */
final class BusinessAddress
{
    public const TOGGLE = 'stackless/business';
    public const FIELDS = ['address_1', 'city', 'postcode'];
    private const CLASSIC = 'stackless_business';

    public static function register(): void
    {
        if (!Settings::flag('business_address')) {
            return;
        }
        add_action('woocommerce_init', [self::class, 'blocks']);
        add_action('woocommerce_after_checkout_validation', [self::class, 'validate'], 20, 2);
        add_action('woocommerce_checkout_create_order', [self::class, 'saveClassic'], 20, 2);
        add_action('woocommerce_store_api_checkout_update_order_from_request', [self::class, 'saveBlock'], 30, 2);
    }

    public static function supportsBlocks(): bool
    {
        return function_exists('woocommerce_register_additional_checkout_field')
            && class_exists(\Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFieldsSchema\DocumentObject::class);
    }

    private static function labels(): array
    {
        return ['address_1' => __('Street address', 'stackless-lite'), 'city' => __('City', 'stackless-lite'), 'postcode' => __('Postcode / ZIP', 'stackless-lite')];
    }

    public static function blocks(): void
    {
        if (!self::supportsBlocks()) {
            return;
        }
        // Woo 9.9 wraps rules as document properties. Both versions accept this shape.
        $physical = ['cart' => ['properties' => ['needs_shipping' => ['const' => true]]]];
        $business = ['type' => 'object',
            'required' => ['additional_fields'],
            'properties' => ['additional_fields' => ['required' => [self::TOGGLE],
                'properties' => [self::TOGGLE => ['enum' => [true, '1', 'true']]]]],
        ];
        $show = ['checkout' => $business, 'cart' => ['properties' => ['needs_shipping' => ['const' => false]]]];
        $base = ['location' => 'order', 'show_in_order_confirmation' => false];
        woocommerce_register_additional_checkout_field($base + [
            'id' => self::TOGGLE, 'label' => __('I am purchasing as a business', 'stackless-lite'),
            'type' => 'checkbox', 'required' => false, 'hidden' => $physical,
        ]);
        foreach (self::labels() as $field => $label) {
            woocommerce_register_additional_checkout_field($base + [
                'id' => self::TOGGLE . '_' . $field, 'label' => $label, 'type' => 'text',
                'hidden' => ['checkout' => ['not' => $business]], 'required' => $show,
            ]);
        }
    }

    public static function classic(array $fields): array
    {
        $fields[self::CLASSIC] = ['type' => 'checkbox', 'label' => __('I am purchasing as a business', 'stackless-lite'),
            'class' => ['form-row-wide'], 'priority' => 125, 'required' => false];
        $priority = 126;
        foreach (self::labels() as $field => $label) {
            $fields[self::CLASSIC . '_' . $field] = ['type' => 'text', 'label' => $label,
                'class' => ['form-row-wide', 'stackless-business-address'], 'priority' => $priority++, 'required' => false];
        }
        return $fields;
    }

    private static function address(array $data, string $prefix): array
    {
        if (!in_array($data[$prefix] ?? false, [true, 1, '1', 'true', 'on'], true)) {
            return [];
        }
        $values = [];
        foreach (self::FIELDS as $field) {
            $value = $data[$prefix . '_' . $field] ?? '';
            $values[$field] = is_string($value) ? trim(sanitize_text_field($value)) : '';
        }
        return $values;
    }

    public static function validate($data, $errors): void
    {
        if (!CartFacts::virtualOnly(CartFacts::fromCart())) {
            return;
        }
        $values = self::address($data, self::CLASSIC);
        if (in_array('', $values, true)) {
            $errors->add('stackless_business_address', __('Enter a street address, city and postcode for your business.', 'stackless-lite'));
        }
    }

    public static function saveClassic($order, $data): void
    {
        self::save($order, self::address($data, self::CLASSIC));
    }

    public static function saveBlock($order, $request): void
    {
        if (self::supportsBlocks()) {
            $values = self::address((array) $request->get_param('additional_fields'), self::TOGGLE);
            self::save($order, $values);
        }
    }

    private static function save(\WC_Order $order, array $values): void
    {
        if (!$values || in_array('', $values, true) || !CartFacts::virtualOnly(CartFacts::fromOrder($order))) {
            return;
        }
        $order->set_billing_address_1($values['address_1']);
        $order->set_billing_city($values['city']);
        $order->set_billing_postcode($values['postcode']);
        $order->update_meta_data('_stackless_business_purchase', 'yes');
    }
}
