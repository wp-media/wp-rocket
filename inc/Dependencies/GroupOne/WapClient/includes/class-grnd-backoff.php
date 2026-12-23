<?php
/**
 * GRND Backoff — remembers a failed token exchange and replays it until a deadline.
 *
 * During a backoff a request mints, rotates and calls nothing: it gets the remembered failure back
 * as a `wap_grnd_backoff` error. Scopes, failure kinds, delays and what is never recorded: README,
 * "When the issuer or WAP is down".
 *
 * @package WP_Rocket\Dependencies\GroupOne\WapClient
 */

declare(strict_types=1);

namespace WP_Rocket\Dependencies\GroupOne\WapClient;

defined('ABSPATH') || exit;

/**
 * Transient-backed backoff for the GRND acquisition path.
 */
final class GrndBackoff
{
    /**
     * Transient name prefixes, by scope. A product-data cleanup deletes every transient starting
     * with one of these (an escaped LIKE on both the value and the timeout rows).
     *
     * @var array<string, string>
     */
    public const TRANSIENT_PREFIXES = [
        'issuer'   => 'wap_grnd_backoff_',
        'wrap_key' => 'wap_wrap_key_backoff_',
    ];

    /**
     * First outage delay, in seconds.
     *
     * @var int
     */
    public const OUTAGE_INITIAL = 30;

    /**
     * Longest outage delay, in seconds.
     *
     * @var int
     */
    public const OUTAGE_MAX = 600;

    /**
     * Delay after any other recorded failure, in seconds.
     *
     * @var int
     */
    public const FLAT_DELAY = 30;

    /**
     * Failure kind: the issuer or WAP is unreachable or overloaded.
     *
     * @var string
     */
    public const KIND_OUTAGE = 'outage';

    /**
     * Failure kind: a fixed-delay refusal.
     *
     * @var string
     */
    public const KIND_FLAT = 'flat';

    /**
     * Transient name of the issuer backoff for a user and product.
     *
     * @param int    $user_id WordPress user ID.
     * @param string $product Product slug.
     *
     * @return string
     */
    public static function issuer_name(int $user_id, string $product): string
    {
        return self::TRANSIENT_PREFIXES['issuer'] . $user_id . '_' . sanitize_key($product);
    }

    /**
     * Anchored regex matching the issuer backoff transients of every user for a product.
     *
     * @internal Shared with Uninstaller.
     *
     * @param string $product Product slug.
     *
     * @return string
     */
    public static function issuer_pattern(string $product): string
    {
        return '/^' . preg_quote(self::TRANSIENT_PREFIXES['issuer'], '/') . '\d+_' . preg_quote(sanitize_key($product), '/') . '\z/';
    }

    /**
     * Transient name of the wrap-key backoff for a WAP backend.
     *
     * @param string $server_url WAP backend base URL.
     *
     * @return string
     */
    public static function wrap_key_name(string $server_url): string
    {
        return self::TRANSIENT_PREFIXES['wrap_key'] . md5(rtrim($server_url, '/'));
    }

    /**
     * Remember a failure. Nothing changes while a backoff is already active, so a burst of
     * simultaneous failures counts once.
     *
     * @param string    $name  Transient name.
     * @param \WP_Error $error The failure to replay.
     * @param string    $kind  KIND_OUTAGE or KIND_FLAT.
     *
     * @return void
     */
    public static function fail(string $name, \WP_Error $error, string $kind): void
    {
        $now   = time();
        $state = get_transient($name);
        if (is_array($state) && $now < (int) ($state['until'] ?? 0)) {
            return;
        }

        $failures = is_array($state) ? (int) ($state['failures'] ?? 0) : 0;
        if (self::KIND_OUTAGE === $kind) {
            ++$failures;
            $delay = min(self::OUTAGE_MAX, self::OUTAGE_INITIAL * (1 << min(max($failures - 1, 0), 20)));
        } else {
            $kind  = self::KIND_FLAT;
            $delay = self::FLAT_DELAY;
        }

        /**
         * Filters the backoff delay after a failed GRND exchange or wrap-key fetch.
         *
         * @param int    $delay    Seconds to wait; 0 or less records nothing.
         * @param int    $failures Consecutive outages recorded, this one included.
         * @param string $kind     'outage' or 'flat'.
         */
        $delay = (int) apply_filters('wap_client_grnd_backoff_delay', $delay, $failures, $kind);
        if ($delay <= 0) {
            return;
        }

        // Outlives the deadline so the count survives the probe that follows it.
        set_transient($name, [
            'failures' => $failures,
            'until'    => $now + $delay,
            'kind'     => $kind,
            'code'     => $error->get_error_code(),
            'message'  => $error->get_error_message(),
        ], $delay + self::OUTAGE_MAX);
    }

    /**
     * The remembered failure while its backoff lasts.
     *
     * @param string $name Transient name.
     *
     * @return \WP_Error|null Null once the deadline has passed or when nothing is recorded.
     */
    public static function active(string $name): ?\WP_Error
    {
        $state = get_transient($name);
        if (!is_array($state)) {
            return null;
        }

        $left = (int) ($state['until'] ?? 0) - time();
        if ($left <= 0) {
            return null;
        }

        return new \WP_Error(
            'wap_grnd_backoff',
            (string) ($state['message'] ?? ''),
            [
                'wap_error_code'    => (string) ($state['code'] ?? ''),
                'wap_error_message' => (string) ($state['message'] ?? ''),
                'retry_after'       => $left,
                'kind'              => (string) ($state['kind'] ?? self::KIND_FLAT),
            ]
        );
    }

    /**
     * The first backoff that makes this request pointless, issuer before wrap key.
     *
     * Read-only. Returns null without consent (the user keeps seeing the consent error) or when a
     * valid GRND is cached and no re-auth is forced. The wrap-key backoff counts only for the
     * built-in provider, when the key would be fetched (never for a credential-less token).
     *
     * @param int    $user_id     WordPress user ID.
     * @param string $product     Product slug.
     * @param string $server_url  WAP backend base URL.
     * @param bool   $force_new   Whether the request forces a re-auth.
     * @param bool   $is_builtin  Whether the built-in issuer exchange runs (no host grnd_provider).
     * @param bool   $credentials Whether the token carries an App Password; without one, no wrap key is fetched.
     *
     * @return \WP_Error|null
     */
    public static function first_active(int $user_id, string $product, string $server_url, bool $force_new, bool $is_builtin = true, bool $credentials = true): ?\WP_Error
    {
        if (!ConsentGate::is_granted($user_id, $product)) {
            return null;
        }

        if (!$force_new && null !== (new TokenManager())->cached($user_id, $product, $credentials)) {
            return null;
        }

        $issuer = self::active(self::issuer_name($user_id, $product));
        if (null !== $issuer) {
            return $issuer;
        }

        if ($is_builtin && $credentials && ($force_new || !(new WrapKeyClient($server_url))->has_cached_key())) {
            return self::active(self::wrap_key_name($server_url));
        }

        return null;
    }

    /**
     * Forget a backoff, after a success.
     *
     * @param string $name Transient name.
     *
     * @return void
     */
    public static function clear(string $name): void
    {
        delete_transient($name);
    }
}
