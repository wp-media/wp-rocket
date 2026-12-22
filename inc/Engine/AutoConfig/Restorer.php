<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Admin\Options;

/**
 * Puts back the settings copied at Start (Snapshot) when the service did not prove it restored them.
 *
 * The callers hold the job lock (JobStore::lock()); failed writes are retried through one cron event (HOOK).
 */
class Restorer {
	/**
	 * Cron event that retries a restore, or restores a copy left without a job.
	 *
	 * @var string
	 */
	const HOOK = 'rocket_auto_config_restore';

	/**
	 * Restore writes tried for one copy: one try and two retries.
	 *
	 * @var int
	 */
	const MAX_ATTEMPTS = 3;

	/**
	 * Seconds between two restore writes.
	 *
	 * @var int
	 */
	const RETRY_AFTER = 5 * MINUTE_IN_SECONDS;

	/**
	 * Age in seconds after which a copy is too old to write back: it is deleted instead.
	 *
	 * @var int
	 */
	const MAX_SNAPSHOT_AGE = 24 * HOUR_IN_SECONDS;

	/**
	 * Outcome: nothing left to restore, and the settings row was not changed.
	 *
	 * @var string
	 */
	const DONE = 'done';

	/**
	 * Outcome: the copy was written back and the settings row changed.
	 *
	 * @var string
	 */
	const CHANGED = 'changed';

	/**
	 * Outcome: the copy could not be written back; it is kept.
	 *
	 * @var string
	 */
	const FAILED = 'failed';

	/**
	 * Options API.
	 *
	 * @var Options
	 */
	private $options_api;

	/**
	 * Job store.
	 *
	 * @var JobStore
	 */
	private $store;

	/**
	 * Settings copy.
	 *
	 * @var Snapshot
	 */
	private $snapshot;

	/**
	 * Constructor.
	 *
	 * @param Options  $options_api Options API.
	 * @param JobStore $store       Job store.
	 * @param Snapshot $snapshot    Settings copy.
	 */
	public function __construct( Options $options_api, JobStore $store, Snapshot $snapshot ) {
		$this->options_api = $options_api;
		$this->store       = $store;
		$this->snapshot    = $snapshot;
	}

	/**
	 * Writes values into the WP Rocket settings row, without WP Rocket's settings-page sanitizer.
	 *
	 * The sanitizer validates a submitted settings form and reports "Settings saved."; the copy holds stored values,
	 * so the setting is unregistered for the write and registered again with the same arguments.
	 *
	 * @param array    $values Values to write, keyed by setting.
	 * @param string[] $remove Settings to remove from the row.
	 *
	 * @return array{ok: bool, changed: bool, exact: bool} ok is false when the row is missing or unreadable (before or
	 *                                                     after the write), or unchanged with a database error;
	 *                                                     changed when the row read back differs; exact when every
	 *                                                     value was read back as written and every removed key is gone.
	 */
	public function write( array $values, array $remove = [] ): array {
		$failed     = [
			'ok'      => false,
			'changed' => false,
			'exact'   => false,
		];
		$name       = $this->options_api->get_option_name( 'settings' );
		$registered = get_registered_settings();
		$args       = $registered[ $name ] ?? null;

		if ( null !== $args ) {
			unregister_setting( $args['group'], $name );
		}

		try {
			$before = $this->read_settings( $name );

			// A missing row must not be recreated from the copy alone: every other setting would be lost.
			if ( [] === $before ) {
				return $failed;
			}

			$this->clear_db_error();
			$this->options_api->set( 'settings', array_diff_key( array_merge( $before, $values ), array_flip( $remove ) ) );
			$error = $this->db_error();

			$after = $this->read_settings( $name );
		} finally {
			if ( null !== $args ) {
				register_setting( $args['group'], $name, $args );
			}
		}

		if ( [] === $after ) {
			return $failed;
		}

		$exact = [] === array_intersect_key( $after, array_flip( $remove ) );

		foreach ( $values as $key => $value ) {
			if ( ! array_key_exists( $key, $after ) || $after[ $key ] !== $value ) {
				$exact = false;
				break;
			}
		}

		return [
			'ok'      => ! ( $after === $before && '' !== $error ),
			'changed' => $after !== $before,
			'exact'   => $exact,
		];
	}

	/**
	 * Ends the copy of a job that is over: deleted when the job was saved or its restore is proven, written back otherwise.
	 *
	 * @param array    $job Kept job.
	 * @param int|null $now Current time, for tests.
	 *
	 * @return string DONE, CHANGED or FAILED. DONE with no write when there is no copy or it belongs to another job.
	 */
	public function settle( array $job, ?int $now = null ): string {
		$now    = $now ?? time();
		$record = $this->snapshot->get( $now );

		return null === $record ? self::DONE : $this->settle_record( $job, $record, $now );
	}

	/**
	 * Writes the copy back. On success, the job records it and the copy is deleted; on failure, a retry is scheduled
	 * until MAX_ATTEMPTS writes failed, and the copy is kept.
	 *
	 * @param string   $ref Ref of the copy.
	 * @param int|null $now Current time, for tests.
	 *
	 * @return string DONE, CHANGED or FAILED.
	 */
	public function restore( string $ref, ?int $now = null ): string {
		$now    = $now ?? time();
		$record = $this->snapshot->get( $now );

		if ( null === $record || $this->delete_if_expired( $record, $now ) || $ref !== $record['ref'] ) {
			return self::DONE;
		}

		return $this->restore_record( $record, $now );
	}

	/**
	 * Handles whatever copy is kept, from the cron event or a settings page load.
	 *
	 * A copy whose job is still active waits for the job to go stale; a copy whose job is over is settled; a copy with
	 * no job is restored once it is older than JobStore::STALE_AFTER plus a minute.
	 *
	 * @param int|null $now Current time, for tests.
	 *
	 * @return string DONE, CHANGED or FAILED. FAILED with no write once the attempts are used up.
	 */
	public function settle_snapshot( ?int $now = null ): string {
		$now    = $now ?? time();
		$record = $this->snapshot->get( $now );

		if ( null === $record ) {
			wp_clear_scheduled_hook( self::HOOK );

			return self::DONE;
		}

		if ( $this->delete_if_expired( $record, $now ) ) {
			return self::DONE;
		}

		if ( $record['attempts'] >= self::MAX_ATTEMPTS ) {
			return self::FAILED;
		}

		$job = $this->store->find_by_ref( $record['ref'] );

		if ( null !== $job && in_array( $job['state'], JobStore::ACTIVE_STATES, true ) ) {
			$this->schedule_at( (int) $job['started'] + JobStore::STALE_AFTER + MINUTE_IN_SECONDS );

			return self::DONE;
		}

		if ( null !== $job ) {
			return $this->settle_record( $job, $record, $now );
		}

		$due = $record['taken'] + JobStore::STALE_AFTER + MINUTE_IN_SECONDS;

		if ( $now >= $due ) {
			return $this->restore_record( $record, $now );
		}

		$this->schedule_at( $due );

		return self::DONE;
	}

	/**
	 * Clears a copy left by an earlier test before a new one starts, even before the next try or after the retries are used up.
	 *
	 * @param int|null $now Current time, for tests.
	 *
	 * @return bool False only when the copy could not be written back: it is kept and Start must not take a new one.
	 */
	public function clear_leftover( ?int $now = null ): bool {
		$now    = $now ?? time();
		$record = $this->snapshot->get( $now );

		if ( null === $record || $this->delete_if_expired( $record, $now ) ) {
			return true;
		}

		// Start tries even while a retry waits: the customer asked to start now.
		$job     = $this->store->find_by_ref( $record['ref'] );
		$outcome = null === $job ? $this->restore_record( $record, $now, true ) : $this->settle_record( $job, $record, $now, true );

		return self::FAILED !== $outcome;
	}

	/**
	 * Schedules the cron event at a time, replacing any other time.
	 *
	 * @param int $time Timestamp.
	 *
	 * @return void
	 */
	public function schedule_at( int $time ): void {
		// Settings page loads call this: an unchanged event must not rewrite the cron option.
		if ( wp_next_scheduled( self::HOOK ) === $time ) {
			return;
		}

		wp_clear_scheduled_hook( self::HOOK );
		wp_schedule_single_event( $time, self::HOOK );
	}

	/**
	 * Deletes the copy of a test that could not start, and its event.
	 *
	 * @return void
	 */
	public function discard(): void {
		$this->finish();
	}

	/**
	 * Deletes the copy and its event once nothing is left to restore.
	 *
	 * @return void
	 */
	private function finish(): void {
		$this->snapshot->delete();
		wp_clear_scheduled_hook( self::HOOK );
	}

	/**
	 * Settles a copy for a job: see settle().
	 *
	 * @param array $job    Kept job.
	 * @param array $record The copy.
	 * @param int   $now    Current time.
	 * @param bool  $force  True to write even before the next try.
	 *
	 * @return string DONE, CHANGED or FAILED.
	 */
	private function settle_record( array $job, array $record, int $now, bool $force = false ): string {
		$ref = (string) ( $job['ref'] ?? '' );

		if ( '' === $ref || $ref !== $record['ref'] ) {
			return self::DONE;
		}

		if ( ! empty( $job['saved'] ) || JobStore::is_restore_proven( $job ) ) {
			$this->finish();

			return self::DONE;
		}

		return $this->restore_record( $record, $now, $force );
	}

	/**
	 * Writes a copy back: see restore(). Failed writes are RETRY_AFTER apart: before the next try, nothing is written
	 * and the event is kept at that time.
	 *
	 * @param array $record The copy.
	 * @param int   $now    Current time.
	 * @param bool  $force  True to write even before the next try.
	 *
	 * @return string DONE, CHANGED or FAILED.
	 */
	private function restore_record( array $record, int $now, bool $force = false ): string {
		if ( $this->delete_if_expired( $record, $now ) ) {
			return self::DONE;
		}

		if ( ! $force && $now < ( $record['next_try'] ?? 0 ) ) {
			if ( $record['attempts'] < self::MAX_ATTEMPTS ) {
				$this->schedule_at( $record['next_try'] );
			}

			return self::FAILED;
		}

		// The copy may come from a build with a shorter denylist: a secret is never written back nor removed.
		$result = $this->write(
			array_diff_key( $record['values'], array_flip( Snapshot::DENYLIST ) ),
			array_values( array_diff( $record['absent'] ?? [], Snapshot::DENYLIST ) )
		);

		if ( $result['ok'] ) {
			$this->store->mark_plugin_restored( $record['ref'], $result['exact'] );
			$this->finish();

			return $result['changed'] ? self::CHANGED : self::DONE;
		}

		if ( $this->snapshot->record_failure( $now ) < self::MAX_ATTEMPTS ) {
			$this->schedule_at( $now + self::RETRY_AFTER );

			return self::FAILED;
		}

		wp_clear_scheduled_hook( self::HOOK );

		return self::FAILED;
	}

	/**
	 * Deletes a copy older than MAX_SNAPSHOT_AGE, with no write.
	 *
	 * @param array $record The copy.
	 * @param int   $now    Current time.
	 *
	 * @return bool True when the copy was deleted.
	 */
	private function delete_if_expired( array $record, int $now ): bool {
		if ( $now - $record['taken'] <= self::MAX_SNAPSHOT_AGE ) {
			return false;
		}

		$this->finish();

		return true;
	}

	/**
	 * Clears the last database error, so an error from an earlier query is not taken for one of the write.
	 *
	 * @return void
	 */
	private function clear_db_error(): void {
		global $wpdb;

		$wpdb->last_error = '';
	}

	/**
	 * Gets the last database error.
	 *
	 * @return string
	 */
	private function db_error(): string {
		global $wpdb;

		return (string) $wpdb->last_error;
	}

	/**
	 * Reads the settings row from the database, past the object cache.
	 *
	 * @param string $name Settings option name.
	 *
	 * @return array The row, or [] when it is missing or not an array.
	 */
	private function read_settings( string $name ): array {
		wp_cache_delete( $name, 'options' );
		wp_cache_delete( 'alloptions', 'options' );

		// A null default: with an array default, the options API casts a scalar row to a non-empty array.
		$settings = $this->options_api->get( 'settings', null );

		return is_array( $settings ) ? $settings : [];
	}
}
