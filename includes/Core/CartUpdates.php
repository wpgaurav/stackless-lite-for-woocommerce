<?php

namespace Stackless\Core;

defined('ABSPATH') || exit;

/**
 * Keeps what shoppers type at the Checkout block when a Stackless control updates the cart.
 *
 * Order bumps, delivery slots, custom prices, checkout add-ons and the currency selector call
 * extensionCartUpdate(), and WooCommerce puts the answer in the cart store, addresses included.
 * Text typed since the last address save is not in them yet, so it disappeared. WooCommerce leaves
 * the addresses out itself while it knows of unsaved text, but it forgets that as soon as an earlier
 * save is answered. These updates never change an address, so their answers go without.
 */
final class CartUpdates
{
    public static function boot(): void
    {
        add_filter('rest_request_after_callbacks', [self::class, 'filterResponse'], 10, 3);
    }

    /**
     * @param mixed $response
     * @param mixed $handler
     * @param mixed $request
     * @return mixed
     */
    public static function filterResponse($response, $handler = null, $request = null)
    {
        if (!$response instanceof \WP_REST_Response || !$request instanceof \WP_REST_Request) {
            return $response;
        }
        if (self::applies((string) $request->get_route(), $request->get_param('namespace'))) {
            $response->set_data(self::withoutAddresses($response->get_data()));
        }
        return $response;
    }

    /** @param mixed $namespace */
    public static function applies(string $route, $namespace): bool
    {
        return is_string($namespace) && strpos($namespace, 'stackless') === 0
            && preg_match('~^/wc/store(/v1)?/cart/extensions/?$~', $route) === 1;
    }

    /**
     * The cart without its addresses, also when it comes with an error.
     *
     * @param mixed $data
     * @return mixed
     */
    public static function withoutAddresses($data)
    {
        if (!is_array($data)) {
            return $data;
        }
        unset($data['billing_address'], $data['shipping_address']);
        if (isset($data['data']['cart']) && is_array($data['data']) && is_array($data['data']['cart'])) {
            unset($data['data']['cart']['billing_address'], $data['data']['cart']['shipping_address']);
        }
        return $data;
    }
}
