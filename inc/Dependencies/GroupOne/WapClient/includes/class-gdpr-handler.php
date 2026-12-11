<?php
/**
 * GDPR Handler — implements the right-to-erasure flow.
 *
 * Proxies DELETE /api/v1/me/data to the WAP backend server-side (no CORS
 * preflight from the browser). The session token is passed through PHP memory
 * only — it is never stored or persisted in WordPress.
 *
 * @package WP_Rocket\Dependencies\GroupOne\WapClient
 */

declare(strict_types=1);

namespace WP_Rocket\Dependencies\GroupOne\WapClient;

defined('ABSPATH') || exit;

/**
 * GDPR erasure handler for the WAP client.
 *
 * Implements US12 — when a user requests deletion of their WAP data:
 *  1. Call DELETE /api/v1/me/data on the WAP backend (deletes the user's
 *     LangGraph checkpoints; WAP stores no credentials of its own).
 *  2. Delete all locally cached session transients for the user.
 *  3. Delete all locally stored App Passwords for the user.
 */
class GdprHandler
{
    /**
     * AJAX action name.
     *
     * @var string
     */
    public const AJAX_ACTION = 'wap_client_delete_data';

    // -------------------------------------------------------------------------
    // AJAX handler
    // -------------------------------------------------------------------------

    /**
     * Whether this copy of the library should answer the erasure request.
     *
     * A request naming a product is this copy's when it registered a surface for it. A request without a
     * product (a stale cached widget script) is this copy's when the user may use one of its surfaces.
     */
    public static function owns_delete_request(): bool
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $product = sanitize_text_field(wp_unslash($_POST['product'] ?? ''));

        return '' === $product ? ChatWidget::user_can_use_any_surface() : ChatWidget::owns_product_request();
    }

    /**
     * AJAX handler: clean up local WordPress state after GDPR erasure.
     *
     * The JS widget erases the WAP backend data itself (POST /api/v1/me/data/erase
     * with its Bearer token), so no token reaches this handler. It removes the local
     * state of the product whose chat ran the erasure: App Passwords, cached tokens,
     * consent and chat reference. A request without a product, from a stale cached
     * widget script, clears every product's local state. That path is deprecated.
     *
     * @return void (sends JSON response and exits)
     */
    public static function ajax_delete_data(): void
    {
        check_ajax_referer('wap_client_delete_data');

        $product = sanitize_text_field(wp_unslash($_POST['product'] ?? '')); // phpcs:ignore WordPress.Security.NonceVerification.Missing

        if ('' === $product) {
            // Every product: any surface the user may use is enough.
            if (!ChatWidget::user_can_use_any_surface()) {
                wp_send_json_error(['message' => __('Insufficient permissions.', 'wap-client')], 403);
            }

            $current_user = wp_get_current_user();
            if (!$current_user->exists()) {
                wp_send_json_error(['message' => __('User not authenticated.', 'wap-client')], 401);
            }

            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('[wap-client] wap_client_delete_data called without a product: purging every product (deprecated)');
            }

            self::purge_local_state($current_user->ID);

            wp_send_json_success(['message' => __('Your data has been deleted.', 'wap-client')]);
        }

        // Gated by the capabilities of this product's surfaces, like consent.
        $access = ChatWidget::product_surface_access($product);
        if ($access && !in_array(true, $access, true)) {
            wp_send_json_error(['message' => __('Insufficient permissions.', 'wap-client')], 403);
        }

        $current_user = wp_get_current_user();
        if (!$current_user->exists()) {
            wp_send_json_error(['message' => __('User not authenticated.', 'wap-client')], 401);
        }

        if (!$access) {
            wp_send_json_error(['message' => __('Invalid request parameters.', 'wap-client')], 400);
        }

        self::purge_product_local_state($current_user->ID, $product);

        wp_send_json_success([
            'message' => __('Your data has been deleted.', 'wap-client'),
            'product' => $product,
        ]);
    }

    // -------------------------------------------------------------------------
    // Local state cleanup
    // -------------------------------------------------------------------------

    /**
     * Remove all WAP-related local state for a WordPress user.
     *
     * Called after a successful WAP data deletion. Revokes all stored
     * App Password user meta keys (wap_app_password_uuid_*), drops the consent
     * and the per-user chat reference.
     *
     * @param int $wp_user_id WordPress user ID.
     *
     * @return void
     */
    public static function purge_local_state(int $wp_user_id): void
    {
        $purge = static function () use ($wp_user_id): void {
            // Revoke all active Application Passwords for this user.
            self::delete_all_app_passwords($wp_user_id);

            // Drop recorded T&C consent (wap_client_consent_{product}) so the
            // consent gate is shown again before the next conversation.
            self::delete_all_consent_meta($wp_user_id);

            // Drop the per-user chat reference (wap_client_user_ref_*) so the next chat
            // starts a new identity and WAP's leftovers can't be linked to it.
            self::delete_meta_with_prefix($wp_user_id, 'wap_client_user_ref_');
        };

        // Under the user's lock, consent included: a tab waiting to rotate then
        // finds the consent gone and mints nothing after the erasure.
        if (is_wp_error(AppPasswordLock::run($wp_user_id, $purge))) {
            $purge();
        }

        // Permission choices (wap_client_permission_*) are settings, not conversation data: kept, so
        // a wipe can't silently put a user who chose Deny back on a more permissive default.
    }

    /**
     * Remove the local WAP state of one product for a WordPress user: its App
     * Passwords and cached GRND, its consent and its chat reference.
     *
     * Exact meta keys only: product slugs can share a prefix (rank, rankmath).
     * The user's other products keep their state.
     *
     * @param int    $wp_user_id WordPress user ID.
     * @param string $product    Product slug.
     *
     * @return void
     */
    public static function purge_product_local_state(int $wp_user_id, string $product): void
    {
        $purge = static function () use ($wp_user_id, $product): void {
            (new AppPasswordManager())->revoke_user_product($wp_user_id, $product);

            delete_user_meta($wp_user_id, 'wap_client_consent_' . sanitize_key($product));
            delete_user_meta($wp_user_id, UserRef::meta_key($product));
        };

        // Under the user's lock, consent included, as in purge_local_state().
        if (is_wp_error(AppPasswordLock::run($wp_user_id, $purge))) {
            $purge();
        }
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Revoke every WAP App Password of a given user, on every site, with the
     * wap_app_password_uuid_* meta that tracks them.
     *
     * @param int $wp_user_id WordPress user ID.
     *
     * @return void
     */
    private static function delete_all_app_passwords(int $wp_user_id): void
    {
        (new AppPasswordManager())->revoke_all($wp_user_id);
    }

    /**
     * Delete all T&C consent user meta entries (wap_client_consent_*).
     *
     * @param int $wp_user_id WordPress user ID.
     *
     * @return void
     */
    private static function delete_all_consent_meta(int $wp_user_id): void
    {
        self::delete_meta_with_prefix($wp_user_id, 'wap_client_consent_');
    }

    /**
     * Delete every user meta entry whose key starts with `$prefix`, e.g. 'wap_client_consent_'.
     */
    private static function delete_meta_with_prefix(int $wp_user_id, string $prefix): void
    {
        global $wpdb;

        $like_pattern = $wpdb->esc_like($prefix) . '%';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $meta_keys = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT meta_key FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key LIKE %s",
                $wp_user_id,
                $like_pattern
            )
        );

        foreach ($meta_keys as $meta_key) {
            delete_user_meta($wp_user_id, (string) $meta_key);
        }
    }
}
