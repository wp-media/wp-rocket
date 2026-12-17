<?php
/**
 * Token Manager — caching, sanity checks and refresh for GRND tokens.
 *
 * Owns everything generic about GRND handling so providers stay dumb fetchers:
 * structural sanity checks on every freshly fetched token, per-user/product
 * caching in a transient, expiry from the JWT `exp` claim (bounded by the
 * issuer-supplied expires_at), and refresh-before-expiry. The cached token
 * lives server-side only (WordPress options table) and is never sent to the
 * browser — the widget authenticates through admin-ajax.
 *
 * The sanity check is structural only (no signature verification — that is
 * WAP's job): it exists to catch misconfigured brand backends early, with an
 * error naming the exact rule a malformed token violated.
 *
 * @package WP_Rocket\Dependencies\GroupOne\WapClient
 */

declare(strict_types=1);

namespace WP_Rocket\Dependencies\GroupOne\WapClient;

defined('ABSPATH') || exit;

/**
 * GRND cache/refresh around a GrndProviderInterface.
 */
class TokenManager
{
    /**
     * Refresh a token this many seconds before it actually expires, so a GRND
     * never dies mid-request between here and WAP's verification.
     *
     * @var int
     */
    private const EXPIRY_SLACK = 60;

    /**
     * Transient name prefix of a cached GRND; "{user id}_{product}" follows.
     *
     * @var string
     */
    private const CACHE_KEY_PREFIX = 'wap_grnd_';

    /**
     * Transient name prefix of a cached GRND that carries no App Password; "{user id}_{product}" follows.
     *
     * A prefix, not a suffix, so no product slug can make the two kinds of name collide.
     *
     * @var string
     */
    private const CACHE_KEY_PREFIX_NO_CREDENTIALS = 'wap_grnd_nc_';

    /**
     * Tag of the `jti` GRN unless the caller names its own.
     *
     * @var string
     */
    private const DEFAULT_JTI_TAG = 'wap';

    /**
     * The only signature algorithm the GRND spec allows (Ed25519).
     *
     * @var string
     */
    private const REQUIRED_ALG = 'EdDSA';

    /**
     * Maximum length of a GRN per spec.
     *
     * @var int
     */
    private const GRN_MAX_LENGTH = 256;

    /**
     * Return a valid GRND for this user/product, fetching via the provider
     * when the cache is empty, stale, or a refresh is forced. A malformed
     * token is never cached. A cached GRND also requires the backing App
     * Password to still be fresh (AppPasswordGuard::should_rotate()), independent of the GRND's own exp,
     * unless it carries no credential ($credentials false): that one has no password behind it and is cached on its own.
     * While a backoff is active the provider is not called and the remembered failure is returned,
     * forced or not; a failure the provider tags (and a failed sanity check) starts one.
     *
     * @param int                   $wp_user_id Current WordPress user ID.
     * @param string                $product    Product slug.
     * @param GrndProviderInterface $provider   Token source.
     * @param bool                  $force      Drop the cache and re-fetch (e.g. after WAP rejected the token).
     * @param string                $jti_tag    Tag the token's `jti` GRN must carry ({@see sanity_check()}).
     * @param bool                  $credentials Whether the token carries an App Password; false caches it apart.
     *
     * @return string|\WP_Error The raw GRND, or a WP_Error (provider failure
     *                          or sanity-check violation).
     */
    public function get(
        int $wp_user_id,
        string $product,
        GrndProviderInterface $provider,
        bool $force = false,
        string $jti_tag = self::DEFAULT_JTI_TAG,
        bool $credentials = true
    ) {
        $key = $this->cache_key($wp_user_id, $product, $credentials);

        if (!$force) {
            $cached = $this->cached($wp_user_id, $product, $credentials);
            if (null !== $cached) {
                return $cached;
            }
        }

        $backoff_name = GrndBackoff::issuer_name($wp_user_id, $product);
        $backoff      = GrndBackoff::active($backoff_name);
        if (null !== $backoff) {
            return $backoff;
        }

        $result = $provider->fetch();
        if (is_wp_error($result)) {
            // Only failures the library tagged are recorded: a replay, a consent refusal or a host's error are not.
            $data = $result->get_error_data();
            $kind = is_array($data) ? ($data['wap_failure'] ?? null) : null;
            if (GrndBackoff::KIND_OUTAGE === $kind || GrndBackoff::KIND_FLAT === $kind) {
                GrndBackoff::fail($backoff_name, $result, $kind);
            }

            return $result;
        }

        $grnd  = (string) $result['grnd'];
        $check = self::sanity_check($grnd, $jti_tag);
        if (is_wp_error($check)) {
            GrndBackoff::fail($backoff_name, $check, GrndBackoff::KIND_FLAT);

            return $check;
        }

        // The sanity check guarantees a positive `exp`; the issuer-supplied
        // expires_at can only shorten the lifetime, never extend it past exp.
        $expires_at = self::jwt_exp($grnd);
        $issuer_exp = (int) $result['expires_at'];
        if ($issuer_exp > 0 && $issuer_exp < $expires_at) {
            $expires_at = $issuer_exp;
        }

        // Let the transient die at the refresh point (exp minus slack) so a
        // stale token can never be served even if the read-side check changes.
        $ttl = max(1, $expires_at - self::EXPIRY_SLACK - time());

        set_transient($key, ['grnd' => $grnd, 'expires_at' => $expires_at], $ttl);
        GrndBackoff::clear($backoff_name);

        return $grnd;
    }

    /**
     * The cached GRND for this user/product when it can be served as is: not
     * about to expire, and its App Password not due for rotation
     * (AppPasswordGuard::should_rotate(), unless the token carries no credential). Null otherwise.
     *
     * @param int    $wp_user_id  Current WordPress user ID.
     * @param string $product     Product slug.
     * @param bool   $credentials Whether to read the token that carries an App Password or the one that does not.
     *
     * @return string|null
     */
    public function cached(int $wp_user_id, string $product, bool $credentials = true): ?string
    {
        $cached = get_transient($this->cache_key($wp_user_id, $product, $credentials));
        if (!is_array($cached) || empty($cached['grnd'])) {
            return null;
        }

        $expires_at = (int) ($cached['expires_at'] ?? 0);
        $grnd_fresh = $expires_at - self::EXPIRY_SLACK > time();
        if (!$grnd_fresh || ($credentials && AppPasswordGuard::should_rotate($wp_user_id, $product))) {
            return null;
        }

        return (string) $cached['grnd'];
    }

    /**
     * Drop the cached GRNDs for this user/product, the credential-less one included.
     *
     * Called on forced refresh, when WAP rejects the token, and — via
     * AppPasswordManager — whenever the App Password rotates: the app token
     * is baked into the GRND, so a rotation invalidates any cached GRND.
     *
     * @param int       $wp_user_id  Current WordPress user ID.
     * @param string    $product     Product slug.
     * @param bool|null $credentials Drop only the token that carries (true) or lacks (false) an App Password; null drops both.
     *
     * @return void
     */
    public function forget(int $wp_user_id, string $product, ?bool $credentials = null): void
    {
        if (true === $credentials || null === $credentials) {
            delete_transient($this->cache_key($wp_user_id, $product, true));
        }
        if (false === $credentials || null === $credentials) {
            delete_transient($this->cache_key($wp_user_id, $product, false));
        }
    }

    /**
     * Structural sanity check for a GRND (no signature verification).
     *
     * Verifies what a misconfigured brand backend most commonly gets wrong:
     *  - three-part JWT with base64url-decodable JSON header and payload
     *  - header `alg` is EdDSA (the only algorithm the GRND spec allows)
     *  - `jti` parses as the GRND profile GRN with the expected tag (`wap` unless named)
     *  - `exp` present and positive
     *
     * Each failure returns a WP_Error naming the violated rule. These messages
     * are for integrators (they reach debug.log via the caller); end users get
     * a generic message from the ajax layer.
     *
     * The `jti` must be grn:2@int:grnd:{system.environment}:{tag}/{nonce} per the GRN spec. The
     * nonce is NOT replay-checked: WAP validates the `jti`'s shape and tag but keeps no store of
     * spent nonces. Under per-call GRND transport the same token is the Bearer credential for
     * every request, so single-use enforcement would reject every call after the first.
     *
     * @param string $grnd Raw token as returned by the issuer.
     * @param string $tag  Tag the `jti` GRN must carry.
     *
     * @return true|\WP_Error True when the token is structurally sound.
     */
    public static function sanity_check(string $grnd, string $tag = self::DEFAULT_JTI_TAG)
    {
        $parts = explode('.', $grnd);
        if (count($parts) !== 3) {
            return new \WP_Error(
                'wap_grnd_malformed',
                __('GRND sanity check failed: not a three-part JWT.', 'wap-client')
            );
        }

        $header = self::decode_segment($parts[0]);
        if (!is_array($header)) {
            return new \WP_Error(
                'wap_grnd_malformed',
                __('GRND sanity check failed: JWT header is not base64url-encoded JSON.', 'wap-client')
            );
        }

        $payload = self::decode_segment($parts[1]);
        if (!is_array($payload)) {
            return new \WP_Error(
                'wap_grnd_malformed',
                __('GRND sanity check failed: JWT payload is not base64url-encoded JSON.', 'wap-client')
            );
        }

        // `typ` is OPTIONAL per RFC 7519 §5.1, and the GRN spec
        // (designations.md §Validation) does not require it — only `alg`
        // is mandated. spec-conformant issuers (e.g. wpapi's GRND minter)
        // omit it. Accept its absence; if present, it must be "JWT" to
        // catch a brand sneaking a non-JWT 3-part token past this check.
        $typ = (string) ($header['typ'] ?? '');
        if ($typ !== '' && $typ !== 'JWT') {
            return new \WP_Error(
                'wap_grnd_malformed',
                sprintf(
                    /* translators: 1: typ found in the token header */
                    __('GRND sanity check failed: header typ, when present, must be JWT, got "%s".', 'wap-client'),
                    $typ
                )
            );
        }

        $alg = (string) ($header['alg'] ?? '');
        if ($alg !== self::REQUIRED_ALG) {
            return new \WP_Error(
                'wap_grnd_bad_alg',
                sprintf(
                    /* translators: 1: algorithm found in the token header */
                    __('GRND sanity check failed: header alg must be EdDSA, got "%s".', 'wap-client'),
                    $alg
                )
            );
        }

        $jti = $payload['jti'] ?? null;
        if (!is_string($jti)
            || strlen($jti) > self::GRN_MAX_LENGTH
            || !preg_match('#^grn:2@int:grnd:[a-z0-9._-]*:' . preg_quote($tag, '#') . '/.+$#', $jti)
        ) {
            return new \WP_Error(
                'wap_grnd_bad_jti',
                sprintf(
                    /* translators: %1$s: the tag the jti must carry */
                    __('GRND sanity check failed: jti must be a GRN of the form grn:2@int:grnd::%1$s/{nonce} (tag "%1$s").', 'wap-client'),
                    $tag
                )
            );
        }

        if (!isset($payload['exp']) || !is_numeric($payload['exp']) || (int) $payload['exp'] <= 0) {
            return new \WP_Error(
                'wap_grnd_missing_exp',
                __('GRND sanity check failed: exp claim is missing or not a positive timestamp.', 'wap-client')
            );
        }

        return true;
    }

    /**
     * Read the `exp` claim from a JWT without verifying it.
     *
     * No signature check happens client-side (that is WAP's job) — the claim
     * is only used to schedule refreshes.
     *
     * @param string $grnd Raw JWT.
     *
     * @return int Unix expiry, or 0 when unreadable.
     */
    public static function jwt_exp(string $grnd): int
    {
        $parts = explode('.', $grnd);
        if (count($parts) !== 3) {
            return 0;
        }
        $payload = self::decode_segment($parts[1]);
        return is_array($payload) ? (int) ($payload['exp'] ?? 0) : 0;
    }

    /**
     * Decode one base64url JWT segment into an associative array.
     *
     * @param string $segment Base64url-encoded JSON.
     *
     * @return array|null Decoded object, or null when not decodable.
     */
    private static function decode_segment(string $segment)
    {
        $binary = base64_decode(strtr($segment, '-_', '+/'), true);
        if ($binary === false) {
            return null;
        }
        $decoded = json_decode($binary, true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Transient name for a user/product pair.
     *
     * @param int    $wp_user_id  WordPress user ID.
     * @param string $product     Product slug.
     * @param bool   $credentials Whether the token carries an App Password.
     *
     * @return string
     */
    private function cache_key(int $wp_user_id, string $product, bool $credentials = true): string
    {
        $prefix = $credentials ? self::CACHE_KEY_PREFIX : self::CACHE_KEY_PREFIX_NO_CREDENTIALS;

        return $prefix . $wp_user_id . '_' . sanitize_key($product);
    }

    /**
     * Anchored regex matching the transient names of every user's cached GRNDs for a product, credential-less ones included.
     *
     * @internal Shared with Uninstaller.
     *
     * @param string $product Product slug.
     *
     * @return string
     */
    public static function transient_pattern(string $product): string
    {
        return '/^(?:' . preg_quote(self::CACHE_KEY_PREFIX, '/') . '|' . preg_quote(self::CACHE_KEY_PREFIX_NO_CREDENTIALS, '/') . ')\d+_'
            . preg_quote(sanitize_key($product), '/') . '\z/';
    }
}
