<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\Support;

use WP_Application_Passwords;
use WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordGuard;
use WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordLock;
use WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordManager;
use WP_Rocket\Dependencies\GroupOne\WapClient\TokenManager;

/**
 * Revokes the support chat's expired Application Passwords.
 *
 * Temporary: replace with WapClient::revoke_expired_app_passwords() once wap-client ships it.
 */
class AppPasswordSweeper {
	/**
	 * Site transient throttling the sweep on multisite.
	 */
	public const LAST_RUN_TRANSIENT = 'rocket_wap_sweep_last_run';

	/**
	 * Throttle duration, shorter than the hourly schedule.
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
	 * @param TokenManager $token_manager TokenManager instance.
	 */
	public function __construct( TokenManager $token_manager ) {
		$this->token_manager = $token_manager;
	}

	/**
	 * Revokes the product's expired and untracked expired WAP passwords, for every user.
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

			// Revoke without the lock rather than leave the password valid.
			if ( is_wp_error( AppPasswordLock::run( $user_id, $revoke ) ) ) {
				$revoke();
			}
		}
	}

	/**
	 * Revokes one user's expired WAP passwords.
	 *
	 * @param int    $user_id User ID.
	 * @param string $product Sanitized product slug.
	 *
	 * @return void
	 */
	private function revoke_user_expired( int $user_id, string $product ): void {
		// A uuid can be tracked by several keys.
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

		if ( $revoked ) {
			$this->token_manager->forget( $user_id, $product );
		}
	}

	/**
	 * Gets the IDs of the users with a WAP Application Password.
	 *
	 * @return int[]
	 */
	private function get_user_ids(): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- No core API to search usermeta values; runs hourly.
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
