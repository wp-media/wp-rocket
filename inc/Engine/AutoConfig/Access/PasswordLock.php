<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig\Access;

use WP_Error;

/**
 * Per-user lock around every write to a user's Application Passwords.
 *
 * Core rewrites all of a user's passwords at once on each change, so two writes at the same time would lose one of
 * them. The lock is a row in the options table of the network, taken with INSERT IGNORE and given a lease, so a request
 * that died does not lock the user out. The lock of the AI Assistant is another one: both are never held together.
 */
class PasswordLock {
	/**
	 * Seconds a lock stays valid before another request may take it over.
	 *
	 * @var int
	 */
	const LEASE = 60;

	/**
	 * Seconds a request waits for a busy lock.
	 *
	 * @var int
	 */
	const WAIT = 20;

	/**
	 * Microseconds between two attempts.
	 *
	 * @var int
	 */
	const RETRY_INTERVAL = 100000;

	/**
	 * Database errors in a row before giving up: a deadlock is contention, a persistent error is not.
	 *
	 * @var int
	 */
	const MAX_DB_ERRORS = 10;

	/**
	 * Prefix of the option name of a lock, followed by the user ID.
	 *
	 * @var string
	 */
	const OPTION_PREFIX = '_rocket_auto_config_password_lock_';

	/**
	 * Locks held by this request: user ID => [ value, depth ].
	 *
	 * @var array
	 */
	private static $held = [];

	/**
	 * Whether the release on shutdown is registered.
	 *
	 * @var bool
	 */
	private static $shutdown_registered = false;

	/**
	 * Runs a callback while holding the user's lock. A lock the request already holds is reentrant.
	 *
	 * @param int      $user_id  User ID.
	 * @param callable $callback Work to do.
	 *
	 * @return mixed The callback's result, or a WP_Error when the lock could not be taken (the callback did not run).
	 */
	public function run( int $user_id, callable $callback ) {
		$acquired = $this->acquire( $user_id );

		if ( is_wp_error( $acquired ) ) {
			return $acquired;
		}

		try {
			return $callback();
		} finally {
			$this->release( $user_id );
		}
	}

	/**
	 * Gets the name of the option holding a user's lock.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return string
	 */
	public static function option_name( int $user_id ): string {
		return self::OPTION_PREFIX . $user_id;
	}

	/**
	 * Takes the lock, waiting for it up to WAIT seconds.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return true|WP_Error
	 */
	private function acquire( int $user_id ) {
		if ( isset( self::$held[ $user_id ] ) ) {
			++self::$held[ $user_id ][1];

			return true;
		}

		global $wpdb;

		$table    = $this->table();
		$name     = self::option_name( $user_id );
		$deadline = microtime( true ) + self::WAIT;
		$errors   = 0;

		// Failed attempts are expected under contention: keep them out of the response and the log.
		$suppressed = $wpdb->suppress_errors( true );

		try {
			do {
				// "{expiry}:{random}": the expiry lets a later request take over a dead one's lock, the random part makes the value ours alone.
				$value = ( time() + self::LEASE ) . ':' . wp_generate_password( 12, false );

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$inserted = $wpdb->query(
					$wpdb->prepare(
						"INSERT IGNORE INTO `{$table}` (`option_name`, `option_value`, `autoload`) VALUES (%s, %s, 'no')", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						$name,
						$value
					)
				);

				if ( 1 === $inserted ) {
					return $this->hold( $user_id, $value );
				}

				if ( false === $inserted ) {
					if ( ++$errors >= self::MAX_DB_ERRORS ) {
						return new WP_Error(
							'auto_config_password_lock_failed',
							sprintf( 'Could not take the auto-config password lock of user %d: %s', $user_id, (string) $wpdb->last_error )
						);
					}

					usleep( self::RETRY_INTERVAL );
					continue;
				}

				$errors = 0;

				// Held by another request: take it over only once its lease ran out.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$current = $wpdb->get_var(
					$wpdb->prepare( "SELECT `option_value` FROM `{$table}` WHERE `option_name` = %s", $name ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				);

				if ( null !== $current && (int) $current < time() ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$taken = $wpdb->query(
						$wpdb->prepare(
							"UPDATE `{$table}` SET `option_value` = %s WHERE `option_name` = %s AND `option_value` = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							$value,
							$name,
							(string) $current
						)
					);

					if ( 1 === $taken ) {
						return $this->hold( $user_id, $value );
					}
				}

				usleep( self::RETRY_INTERVAL );
			} while ( microtime( true ) < $deadline );
		} finally {
			$wpdb->suppress_errors( $suppressed );
		}

		return new WP_Error(
			'auto_config_password_busy',
			sprintf( 'Another request kept the auto-config password lock of user %d for more than %d seconds.', $user_id, self::WAIT )
		);
	}

	/**
	 * Records the lock as held and makes sure it is released at the end of the request.
	 *
	 * @param int    $user_id User ID.
	 * @param string $value   Value of the lock row.
	 *
	 * @return bool
	 */
	private function hold( int $user_id, string $value ): bool {
		self::$held[ $user_id ] = [ $value, 1 ];

		// The user's meta may have been cached by a request that held the lock before.
		wp_cache_delete( $user_id, 'user_meta' );

		// An exit or a fatal error skips the release of run(): release on shutdown so the user is not locked out until the lease ends.
		if ( ! self::$shutdown_registered ) {
			self::$shutdown_registered = true;

			register_shutdown_function(
				function () {
					foreach ( array_keys( self::$held ) as $held_user_id ) {
						self::$held[ $held_user_id ][1] = 1;
						$this->release( (int) $held_user_id );
					}
				}
			);
		}

		return true;
	}

	/**
	 * Releases the lock once the outermost run() ends.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return void
	 */
	private function release( int $user_id ): void {
		if ( ! isset( self::$held[ $user_id ] ) ) {
			return;
		}

		if ( --self::$held[ $user_id ][1] > 0 ) {
			return;
		}

		$value = self::$held[ $user_id ][0];
		unset( self::$held[ $user_id ] );

		global $wpdb;

		$table      = $this->table();
		$suppressed = $wpdb->suppress_errors( true );

		// Matching our own value: a lock that outlived its lease and was taken over is not ours to delete. Retried, as a row left behind blocks the user until its lease ends.
		for ( $attempt = 1; $attempt <= self::MAX_DB_ERRORS; $attempt++ ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$deleted = $wpdb->query(
				$wpdb->prepare(
					"DELETE FROM `{$table}` WHERE `option_name` = %s AND `option_value` = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					self::option_name( $user_id ),
					$value
				)
			);

			if ( false !== $deleted ) {
				break;
			}

			usleep( self::RETRY_INTERVAL );
		}

		$wpdb->suppress_errors( $suppressed );
	}

	/**
	 * Gets the table holding the locks: the options table of the network, shared by all its sites.
	 *
	 * @return string
	 */
	private function table(): string {
		global $wpdb;

		return $wpdb->base_prefix . 'options';
	}
}
