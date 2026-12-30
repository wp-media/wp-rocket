<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig\Access;

use WP_Application_Passwords;
use WP_Error;

/**
 * Creates, tracks, revokes and sweeps the Application Password the AI auto-configuration service uses.
 *
 * Every password carries this feature's own app_id and is tracked in its own user meta, so no other code that manages
 * Application Passwords (the AI Assistant's library, a user) ever treats it as theirs, and this class never touches
 * theirs. PasswordCheck limits where the password can be used and for how long.
 *
 * It needs nothing from the container, so the uninstall can create it.
 */
class AppPassword {
	/**
	 * Application ID of every password of this feature (core's `app_id` field). Core keeps it inside the password, so
	 * it recognises ours even when the tracked uuid was lost.
	 *
	 * @var string
	 */
	const APP_ID = '6f3c2d5a-91b4-4e0d-8a57-2c1e9b7d4f36';

	/**
	 * Seconds a password is valid. The service's job stale time must stay equal to it.
	 *
	 * @var int
	 */
	const LIFETIME = HOUR_IN_SECONDS;

	/**
	 * User meta holding the uuid of the user's current password. Followed by @blog_id on multisite.
	 *
	 * @var string
	 */
	const META_UUID = 'rocket_auto_config_password_uuid';

	/**
	 * Cron event deleting the expired passwords.
	 *
	 * @var string
	 */
	const SWEEP_EVENT = 'rocket_auto_config_revoke_expired_passwords';

	/**
	 * Prefix of the transient caching a start token, followed by the user ID. Revoking a password drops the token
	 * that carries it.
	 *
	 * @var string
	 */
	const TOKEN_START_PREFIX = 'rocket_auto_config_token_start_';

	/**
	 * The abilities the password may run: the only routes PasswordCheck allows it on.
	 *
	 * @var string[]
	 */
	const ABILITIES = [
		'wp-rocket/get-options',
		'wp-rocket/set-option',
		'wp-rocket/clear-url-cache',
		'wp-rocket/clear-website-cache',
		'wp-rocket/get-cache-health',
		'wp-rocket/rucss-fast-lane',
	];

	/**
	 * Lock around the writes to a user's passwords.
	 *
	 * @var PasswordLock
	 */
	private $lock;

	/**
	 * Constructor.
	 *
	 * @param PasswordLock|null $lock Lock, for tests. Created when omitted.
	 */
	public function __construct( ?PasswordLock $lock = null ) {
		$this->lock = $lock ?? new PasswordLock();
	}

	/**
	 * Gets the user meta key tracking the password of this site.
	 *
	 * @return string
	 */
	public static function meta_key(): string {
		return is_multisite() ? self::META_UUID . '@' . get_current_blog_id() : self::META_UUID;
	}

	/**
	 * Gets the REST routes the password may be used on.
	 *
	 * @return string[]
	 */
	public static function allowed_routes(): array {
		return array_map(
			static function ( string $name ): string {
				return '/wp-abilities/v1/abilities/' . $name . '/run';
			},
			self::ABILITIES
		);
	}

	/**
	 * Checks if a password item has expired. An item without a creation time counts as expired.
	 *
	 * @param array $item Password item of core.
	 *
	 * @return bool
	 */
	public static function is_expired( array $item ): bool {
		return empty( $item['created'] ) || (int) $item['created'] + self::LIFETIME <= time();
	}

	/**
	 * Creates the user's password, after revoking the previous one of this site.
	 *
	 * @param int    $user_id User ID.
	 * @param string $label   Name shown in the user's profile.
	 *
	 * @return string|WP_Error The password, or an error.
	 */
	public function create( int $user_id, string $label ) {
		if ( ! wp_is_application_passwords_available_for_user( $user_id ) ) {
			return new WP_Error(
				'auto_config_password_unavailable',
				__( 'WordPress Application Passwords are not available for this account.', 'rocket' )
			);
		}

		return $this->lock->run(
			$user_id,
			function () use ( $user_id, $label ) {
				$this->delete_tracked( $user_id );

				$created = WP_Application_Passwords::create_new_application_password(
					$user_id,
					[
						'name'   => $label,
						'app_id' => self::APP_ID,
					]
				);

				if ( is_wp_error( $created ) ) {
					return $this->map_error( $created );
				}

				update_user_meta( $user_id, self::meta_key(), $created[1]['uuid'] );
				$this->schedule_sweep();

				return (string) $created[0];
			}
		);
	}

	/**
	 * Checks if a password is the current one of the user on this site, and made by this feature.
	 *
	 * @param int    $user_id User ID.
	 * @param string $uuid    Password uuid.
	 *
	 * @return bool
	 */
	public function owns( int $user_id, string $uuid ): bool {
		if ( '' === $uuid || $user_id <= 0 ) {
			return false;
		}

		if ( get_user_meta( $user_id, self::meta_key(), true ) !== $uuid ) {
			return false;
		}

		$item = WP_Application_Passwords::get_user_application_password( $user_id, $uuid );

		return is_array( $item ) && self::APP_ID === $item['app_id'];
	}

	/**
	 * Checks if the user has a current, unexpired password on this site.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return bool
	 */
	public function has_password( int $user_id ): bool {
		$uuid = get_user_meta( $user_id, self::meta_key(), true );

		if ( ! is_string( $uuid ) || ! $this->owns( $user_id, $uuid ) ) {
			return false;
		}

		$item = WP_Application_Passwords::get_user_application_password( $user_id, $uuid );

		return is_array( $item ) && ! self::is_expired( $item );
	}

	/**
	 * Revokes the user's current password of this site.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return void
	 */
	public function revoke_user( int $user_id ): void {
		$this->locked_or_not(
			$user_id,
			function () use ( $user_id ) {
				$this->delete_tracked( $user_id );
			}
		);
	}

	/**
	 * Revokes the passwords of this feature of every user, and stops the sweep.
	 *
	 * @return void
	 */
	public function revoke_all(): void {
		foreach ( $this->user_ids() as $user_id ) {
			$this->locked_or_not(
				$user_id,
				function () use ( $user_id ) {
					foreach ( WP_Application_Passwords::get_user_application_passwords( $user_id ) as $item ) {
						if ( self::APP_ID === $item['app_id'] ) {
							WP_Application_Passwords::delete_application_password( $user_id, (string) $item['uuid'] );
						}
					}

					delete_user_meta( $user_id, self::meta_key() );
					$this->forget_token( $user_id );
				}
			);
		}

		wp_clear_scheduled_hook( self::SWEEP_EVENT );
	}

	/**
	 * Deletes the expired passwords of this feature, and stops the sweep when none is left.
	 *
	 * A user whose lock is busy is skipped and counts as not done: the next run retries.
	 *
	 * @return void
	 */
	public function sweep_expired(): void {
		$left = false;

		foreach ( $this->user_ids() as $user_id ) {
			$remaining = $this->lock->run(
				$user_id,
				function () use ( $user_id ) {
					return $this->sweep_user( $user_id );
				}
			);

			if ( is_wp_error( $remaining ) || true === $remaining ) {
				$left = true;
			}
		}

		if ( ! $left ) {
			wp_clear_scheduled_hook( self::SWEEP_EVENT );
		}
	}

	/**
	 * Deletes one user's expired passwords of this feature.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return bool Whether a password of this feature that has not expired remains.
	 */
	private function sweep_user( int $user_id ): bool {
		$remaining = false;

		foreach ( WP_Application_Passwords::get_user_application_passwords( $user_id ) as $item ) {
			if ( self::APP_ID !== $item['app_id'] ) {
				continue;
			}

			if ( ! self::is_expired( $item ) ) {
				$remaining = true;
				continue;
			}

			WP_Application_Passwords::delete_application_password( $user_id, (string) $item['uuid'] );
			// Only when the meta still points at this uuid.
			delete_user_meta( $user_id, self::meta_key(), (string) $item['uuid'] );
			$this->forget_token( $user_id );
		}

		return $remaining;
	}

	/**
	 * Deletes the password tracked for the user on this site, and its meta.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return void
	 */
	private function delete_tracked( int $user_id ): void {
		$uuid = get_user_meta( $user_id, self::meta_key(), true );

		if ( is_string( $uuid ) && '' !== $uuid ) {
			$item = WP_Application_Passwords::get_user_application_password( $user_id, $uuid );

			// Only ours: a meta value that points at another password is never a reason to delete it.
			if ( is_array( $item ) && self::APP_ID === $item['app_id'] ) {
				WP_Application_Passwords::delete_application_password( $user_id, $uuid );
			}
		}

		delete_user_meta( $user_id, self::meta_key() );
		$this->forget_token( $user_id );
	}

	/**
	 * Drops the user's cached start token: it carries a password that is gone.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return void
	 */
	private function forget_token( int $user_id ): void {
		delete_transient( self::TOKEN_START_PREFIX . $user_id );
	}

	/**
	 * Runs a revocation under the user's lock, and without it when the lock is busy: a revocation is never worth skipping.
	 *
	 * @param int      $user_id  User ID.
	 * @param callable $callback Revocation.
	 *
	 * @return void
	 */
	private function locked_or_not( int $user_id, callable $callback ): void {
		if ( is_wp_error( $this->lock->run( $user_id, $callback ) ) ) {
			$callback();
		}
	}

	/**
	 * Schedules the hourly sweep. The first run is when the password just created expires.
	 *
	 * @return void
	 */
	private function schedule_sweep(): void {
		if ( wp_next_scheduled( self::SWEEP_EVENT ) ) {
			return;
		}

		wp_schedule_event( time() + self::LIFETIME, 'hourly', self::SWEEP_EVENT );
	}

	/**
	 * Gives the IDs of the users who have a password of this feature, or a tracked uuid.
	 *
	 * @return int[]
	 */
	private function user_ids(): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT user_id FROM {$wpdb->usermeta} WHERE ( meta_key = %s AND meta_value LIKE %s ) OR meta_key LIKE %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				WP_Application_Passwords::USERMETA_KEY_APPLICATION_PASSWORDS,
				'%' . $wpdb->esc_like( self::APP_ID ) . '%',
				$wpdb->esc_like( self::META_UUID ) . '%'
			)
		);

		return array_map( 'intval', (array) $ids );
	}

	/**
	 * Maps an error of core to this feature's codes.
	 *
	 * @param WP_Error $error Error of core.
	 *
	 * @return WP_Error
	 */
	private function map_error( WP_Error $error ): WP_Error {
		if ( 0 === strpos( (string) $error->get_error_code(), 'application_passwords_disabled' ) ) {
			return new WP_Error(
				'auto_config_password_unavailable',
				__( 'WordPress Application Passwords are not available on this site.', 'rocket' )
			);
		}

		return new WP_Error(
			'auto_config_password_failed',
			sprintf(
				// translators: %s = error message of WordPress.
				__( 'The Application Password could not be created: %s', 'rocket' ),
				$error->get_error_message()
			)
		);
	}
}
