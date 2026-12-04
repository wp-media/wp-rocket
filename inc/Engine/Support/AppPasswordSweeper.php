<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\Support;

use WP_Application_Passwords;
use WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordGuard;
use WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordLock;
use WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordManager;
use WP_Rocket\Dependencies\GroupOne\WapClient\TokenManager;

/**
 * Revokes the support chat's expired Application Passwords, whether or not a request went through the
 * chat library's scope enforcer, so none is left valid if WP Rocket stops loading without being deactivated.
 *
 * Temporary: the user lookup and the lock fallback copy the private parts of wap-client's
 * AppPasswordManager::revoke_product(). Replace this class with a call to the library's
 * WapClient::revoke_expired_app_passwords() once the bundled wap-client provides it.
 */
class AppPasswordSweeper {
	/**
	 * Site transient set when a sweep starts, so a network sweeps once per period whatever its number of sites.
	 */
	public const LAST_RUN_TRANSIENT = 'rocket_wap_sweep_last_run';

	/**
	 * Seconds during which a network skips any other sweep. Shorter than the hourly schedule, so a site's next
	 * event isn't skipped because the previous one ran a little late.
	 */
	private const THROTTLE = 50 * 60;

	/**
	 * TokenManager instance.
	 *
	 * @var TokenManager
	 */
	private $token_manager;

	/**
	 * Instantiate the class
	 *
	 * @param TokenManager $token_manager TokenManager instance, drops the cached tokens of revoked passwords.
	 */
	public function __construct( TokenManager $token_manager ) {
		$this->token_manager = $token_manager;
	}

	/**
	 * Revokes the product's expired WAP Application Passwords, and the expired ones no site tracks, for every user.
	 *
	 * Another product's tracked passwords are left alone: every product using the library tags its passwords
	 * with the same app_id. On multisite, a sweep run by another site in the last THROTTLE seconds skips this one:
	 * users and their Application Passwords are shared by the whole network.
	 *
	 * @param string $product Product slug.
	 *
	 * @return void
	 */
	public function revoke_expired( string $product ): void {
		if ( is_multisite() ) {
			if ( false !== get_site_transient( self::LAST_RUN_TRANSIENT ) ) {
				return;
			}

			set_site_transient( self::LAST_RUN_TRANSIENT, time(), self::THROTTLE );
		}

		$product = sanitize_key( $product );

		foreach ( $this->get_user_ids() as $user_id ) {
			$revoke = function () use ( $user_id, $product ): void {
				$this->revoke_user_expired( $user_id, $product );
			};

			// Like the library: when the lock can't be taken, revoking without it beats leaving the password valid.
			if ( is_wp_error( AppPasswordLock::run( $user_id, $revoke ) ) ) {
				$revoke();
			}
		}
	}

	/**
	 * Revokes one user's expired passwords of the product, and their expired untracked WAP passwords.
	 *
	 * @param int    $user_id User ID.
	 * @param string $product Sanitized product slug.
	 *
	 * @return void
	 */
	private function revoke_user_expired( int $user_id, string $product ): void {
		// A uuid can be tracked by several keys: a site's key and the network-wide key of older releases.
		$keys_by_uuid = [];

		foreach ( AppPasswordGuard::tracked( $user_id ) as $meta_key => $uuid ) {
			$keys_by_uuid[ $uuid ][] = (string) $meta_key;
		}

		$revoked = false;

		foreach ( WP_Application_Passwords::get_user_application_passwords( $user_id ) as $item ) {
			$uuid = (string) $item['uuid'];

			if (
				'' === $uuid
				|| ! AppPasswordManager::is_wap_password( $item )
				|| ! AppPasswordGuard::is_item_expired( $item )
			) {
				continue;
			}

			$keys         = $keys_by_uuid[ $uuid ] ?? [];
			$product_keys = array_filter(
				$keys,
				static function ( string $meta_key ) use ( $product ): bool {
					return AppPasswordGuard::product_for_key( $meta_key, true ) === $product;
				}
			);

			// Tracked by another product only.
			if ( ! empty( $keys ) && empty( $product_keys ) ) {
				continue;
			}

			WP_Application_Passwords::delete_application_password( $user_id, $uuid );

			foreach ( $product_keys as $meta_key ) {
				delete_user_meta( $user_id, $meta_key );
			}

			$revoked = $revoked || ! empty( $product_keys );
		}

		// Tokens cached on this site carry the deleted password.
		if ( $revoked ) {
			$this->token_manager->forget( $user_id, $product );
		}
	}

	/**
	 * Gets the IDs of the users with a WAP Application Password, on any site.
	 *
	 * @return int[]
	 */
	private function get_user_ids(): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$user_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value LIKE %s",
				WP_Application_Passwords::USERMETA_KEY_APPLICATION_PASSWORDS,
				'%' . $wpdb->esc_like( AppPasswordManager::APP_ID ) . '%'
			)
		);

		return array_map( 'intval', (array) $user_ids );
	}
}
