<?php
/**
 * Consent Gate — server-side source of truth for T&C consent.
 *
 * @package WP_Rocket\Dependencies\GroupOne\WapClient
 */

declare(strict_types=1);

namespace WP_Rocket\Dependencies\GroupOne\WapClient;

defined('ABSPATH') || exit;

/**
 * Answers "has this user consented for this product?" from the built-in
 * per-user meta store. Filterable via `wap_client_consent_granted` so a
 * host with its own consent store (see the JS `cfg.consent` hook) can answer from there instead.
 */
final class ConsentGate
{
    /**
     * User meta key prefix; the sanitised product slug is appended.
     *
     * @var string
     */
    public const META_PREFIX = 'wap_client_consent_';

    /**
     * User meta key holding a product's consent timestamp.
     *
     * @internal Shared with the code that writes and erases the consent.
     *
     * @param string $product Product slug.
     *
     * @return string
     */
    public static function meta_key(string $product): string
    {
        return self::META_PREFIX . sanitize_key($product);
    }

    /**
     * Whether the given user has granted consent for the given product.
     */
    public static function is_granted(int $wp_user_id, string $product): bool
    {
        $meta_key = self::meta_key($product);
        $default  = (bool) get_user_meta($wp_user_id, $meta_key, true);

        return (bool) apply_filters('wap_client_consent_granted', $default, $wp_user_id, $product);
    }
}
