<?php
/**
 * Uninstaller — removes everything the library stores for one product.
 *
 * @package WP_Rocket\Dependencies\GroupOne\WapClient
 */

declare(strict_types=1);

namespace WP_Rocket\Dependencies\GroupOne\WapClient;

defined('ABSPATH') || exit;

/**
 * Backs WapClient::uninstall(), meant for a host plugin's uninstall.php.
 *
 * Needs no hook, registry or Bootstrap::boot(). Every key comes from the class owning its format,
 * never from a bare prefix, so a product sharing a prefix with the removed one keeps its data.
 * What is removed and what is kept: README.md, "Deactivation and uninstall".
 */
final class Uninstaller
{
    /**
     * Network sites fetched per page when sweeping transients.
     *
     * @var int
     */
    private const SITES_PER_PAGE = 100;

    /**
     * Names every per-product transient starts with: the broad LIKE that narrows the options
     * table before the anchored patterns of transient_patterns() decide. Extend both together.
     *
     * @var string[]
     */
    private const TRANSIENT_NAME_PREFIXES = ['wap_grnd_'];

    /**
     * Remove everything the library stores for a product.
     *
     * @param string   $product     Product slug.
     * @param string[] $surface_ids Ids of the columns the product registered (their state key is not product-scoped).
     *
     * @return void
     */
    public static function run(string $product, array $surface_ids = []): void
    {
        $product = sanitize_key($product);
        // An empty slug would turn every prefix below into a match for all products.
        if ('' === $product) {
            return;
        }

        $meta     = self::product_meta($product);
        $user_ids = $meta['user_ids'];

        (new AppPasswordManager())->revoke_product($product);

        $keys = [ConsentGate::meta_key($product), UserRef::meta_key($product)];
        foreach ($surface_ids as $surface_id) {
            $surface_id = sanitize_key((string) $surface_id);
            if ('' !== $surface_id) {
                $keys[] = ChatColumn::meta_key($surface_id);
            }
        }
        foreach (array_merge($keys, self::permission_keys($product, $meta['known_products'])) as $key) {
            delete_metadata('user', 0, $key, '', true);
        }

        self::sweep_transients($product, $user_ids);
    }

    /**
     * The anchored regexes matching the names of a product's transients, every user included.
     *
     * @internal One list: a new per-product transient is added here.
     *
     * @param string $product Product slug.
     *
     * @return string[]
     */
    public static function transient_patterns(string $product): array
    {
        return [
            TokenManager::transient_pattern($product),
            GrndService::throttle_pattern($product),
            GrndBackoff::issuer_pattern($product),
        ];
    }

    /**
     * Users holding any of the product's keys, and every product slug found in the user meta.
     *
     * User meta is network-global, so one query covers every site.
     *
     * @param string $product Sanitised product slug.
     *
     * @return array{user_ids: int[], known_products: string[]}
     */
    private static function product_meta(string $product): array
    {
        global $wpdb;

        $consent_prefix = ConsentGate::meta_key('');
        $ref_prefix     = UserRef::meta_key('');
        $uuid_prefix    = AppPasswordGuard::META_KEY_PREFIX;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DISTINCT user_id, meta_key FROM {$wpdb->usermeta} WHERE meta_key LIKE %s OR meta_key LIKE %s OR meta_key LIKE %s",
                $wpdb->esc_like($consent_prefix) . '%',
                $wpdb->esc_like($ref_prefix) . '%',
                $wpdb->esc_like($uuid_prefix) . '%'
            ),
            ARRAY_A
        );

        $user_ids = [];
        $known    = [$product => true];
        foreach ((array) $rows as $row) {
            $key = (string) $row['meta_key'];
            if (0 === strpos($key, $consent_prefix)) {
                $slug = substr($key, strlen($consent_prefix));
            } elseif (0 === strpos($key, $ref_prefix)) {
                $slug = substr($key, strlen($ref_prefix));
            } else {
                $slug = (string) AppPasswordGuard::product_for_key($key, true);
            }

            if ('' !== $slug) {
                $known[$slug] = true;
            }
            if ($slug === $product) {
                $user_ids[(int) $row['user_id']] = true;
            }
        }

        return [
            'user_ids'       => array_keys($user_ids),
            'known_products' => array_map('strval', array_keys($known)),
        ];
    }

    /**
     * The permission meta keys of the product.
     *
     * The prefix of "rank" also matches the keys of "rank_math", so a key that a longer known slug's
     * prefix matches too is skipped. A key both build ("rank" + id "math_x", "rank_math" + id "x") is
     * treated as the longer slug's. Residual cases: README.md, "Slugs with an underscore".
     *
     * @param string   $product        Sanitised product slug.
     * @param string[] $known_products Product slugs found in the user meta.
     *
     * @return string[]
     */
    private static function permission_keys(string $product, array $known_products): array
    {
        global $wpdb;

        $prefix = ChatWidget::permission_meta_prefix($product);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $found = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT DISTINCT meta_key FROM {$wpdb->usermeta} WHERE meta_key LIKE %s",
                $wpdb->esc_like($prefix) . '%'
            )
        );

        $longer_prefixes = [];
        foreach ($known_products as $other) {
            if (strlen($other) > strlen($product)) {
                $longer_prefixes[] = ChatWidget::permission_meta_prefix($other);
            }
        }

        $keys = [];
        foreach ((array) $found as $key) {
            $key = (string) $key;
            foreach ($longer_prefixes as $longer) {
                if (0 === strpos($key, $longer)) {
                    continue 2;
                }
            }
            $keys[] = $key;
        }

        return $keys;
    }

    /**
     * Delete the product's transients on every site, and the object-cache copies of its users.
     *
     * Transients live in each site's options table. The sweep switches site once per site, which
     * can be slow on a very large network; an uncleaned token self-expires within the hour. Other
     * networks of a multi-network install are not visited.
     *
     * @param string $product  Sanitised product slug.
     * @param int[]  $user_ids Users holding the product's keys.
     *
     * @return void
     */
    private static function sweep_transients(string $product, array $user_ids): void
    {
        if (!is_multisite() || !function_exists('get_sites')) {
            self::sweep_site($product, $user_ids);

            return;
        }

        $offset = 0;
        do {
            $sites = (array) get_sites(['fields' => 'ids', 'number' => self::SITES_PER_PAGE, 'offset' => $offset]);
            foreach ($sites as $site_id) {
                switch_to_blog((int) $site_id);
                try {
                    self::sweep_site($product, $user_ids);
                } finally {
                    restore_current_blog();
                }
            }
            $offset += self::SITES_PER_PAGE;
        } while (count($sites) === self::SITES_PER_PAGE);
    }

    /**
     * Delete the product's transients on the current site.
     *
     * Users are deleted by name too: under an external object cache the options table holds nothing to find.
     *
     * @param string $product  Sanitised product slug.
     * @param int[]  $user_ids Users holding the product's keys.
     *
     * @return void
     */
    private static function sweep_site(string $product, array $user_ids): void
    {
        global $wpdb;

        // WP-Cron is per site: revoke_product() only cleared the current site's event.
        AppPasswordManager::unschedule_expired_sweep($product);

        $token_manager = new TokenManager();
        foreach ($user_ids as $user_id) {
            $token_manager->forget($user_id, $product);
            delete_transient(GrndService::throttle_key($user_id, $product));
            delete_transient(GrndBackoff::issuer_name($user_id, $product));
        }

        $likes = [];
        foreach (self::TRANSIENT_NAME_PREFIXES as $name_prefix) {
            $likes[] = $wpdb->esc_like('_transient_' . $name_prefix) . '%';
            $likes[] = $wpdb->esc_like('_transient_timeout_' . $name_prefix) . '%';
        }

        $where = implode(' OR ', array_fill(0, count($likes), 'option_name LIKE %s'));
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $names = $wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->prefix}options WHERE {$where}", ...$likes));

        $patterns = self::transient_patterns($product);
        $done     = [];
        foreach ((array) $names as $option_name) {
            $name = (string) $option_name;
            if (0 === strpos($name, '_transient_timeout_')) {
                $name = substr($name, strlen('_transient_timeout_'));
            } else {
                $name = substr($name, strlen('_transient_'));
            }

            if (isset($done[$name])) {
                continue;
            }
            foreach ($patterns as $pattern) {
                if (1 === preg_match($pattern, $name)) {
                    $done[$name] = true;
                    delete_transient($name);
                    break;
                }
            }
        }
    }
}
