<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Admin\Options;

/**
 * Save of the test: puts the settings back first when the test did not (Restorer::settle()), then writes the state
 * the customer chose for each tested setting (apply_state()) and marks the job as saved.
 */
class SaveAction {
	/**
	 * Job store.
	 *
	 * @var JobStore
	 */
	private $store;

	/**
	 * Options API.
	 *
	 * @var Options
	 */
	private $options_api;

	/**
	 * Restorer.
	 *
	 * @var Restorer
	 */
	private $restorer;

	/**
	 * Settings copy.
	 *
	 * @var Snapshot
	 */
	private $snapshot;

	/**
	 * Constructor.
	 *
	 * @param JobStore $store       Job store.
	 * @param Options  $options_api Options API.
	 * @param Restorer $restorer    Restorer.
	 * @param Snapshot $snapshot    Settings copy.
	 */
	public function __construct( JobStore $store, Options $options_api, Restorer $restorer, Snapshot $snapshot ) {
		$this->store       = $store;
		$this->options_api = $options_api;
		$this->restorer    = $restorer;
		$this->snapshot    = $snapshot;
	}

	/**
	 * Writes the chosen state of the tested settings and marks the job as saved.
	 *
	 * @param string   $job_id   Id of the job shown to the customer.
	 * @param string[] $rejected Settings the customer unticked.
	 *
	 * @return array The shape of the answers of Actions, plus `changed` (the settings whose on/off state differs after
	 *               this Save, as read back), the job's `saveable` (whether Save is still offered) and, when the
	 *               restore waits for its next try, `retry_after` in seconds.
	 */
	public function save( string $job_id, array $rejected ): array {
		$job = JobStore::is_valid_id( $job_id ) ? $this->store->get( $job_id ) : null;

		if ( null === $job ) {
			return $this->answer( false, 'no_job', __( 'There is no test to save.', 'rocket' ), null );
		}

		if ( ! $this->store->is_saveable( $job ) ) {
			return $this->answer( false, 'not_saveable', __( 'This test cannot be saved.', 'rocket' ), $job );
		}

		if ( ! $this->store->lock() ) {
			return $this->answer( false, 'busy', __( 'Another request is working on this test. Wait a moment and try again.', 'rocket' ), $job );
		}

		try {
			return $this->save_locked( $job_id, $rejected );
		} finally {
			$this->store->unlock();
		}
	}

	/**
	 * Runs Save with the lock held, on the job as the store has it now.
	 *
	 * @param string   $job_id   Job id.
	 * @param string[] $rejected Settings the customer unticked.
	 *
	 * @return array
	 */
	private function save_locked( string $job_id, array $rejected ): array {
		$job = $this->store->get( $job_id );

		if ( null === $job || ! $this->store->is_saveable( $job ) ) {
			return $this->answer( false, 'not_saveable', __( 'This test cannot be saved.', 'rocket' ), $job );
		}

		// The chosen state is written over the settings as they were before the test, never over test values.
		if ( Restorer::FAILED === $this->restorer->settle( $job ) ) {
			$answer = $this->answer( false, 'restore_failed', __( 'Your settings could not be put back before saving, so nothing was saved. Try again in a moment.', 'rocket' ), $job );
			$record = $this->snapshot->get();

			// The next restore try is set by Restorer: the screen prints the wait.
			if ( null !== $record && ( $record['next_try'] ?? 0 ) > time() ) {
				$answer['retry_after'] = $record['next_try'] - time();
			}

			return $answer;
		}

		$job = $this->store->get( $job_id ) ?? $job;

		$changed = $this->apply_state( $job, $rejected );

		if ( null === $changed ) {
			return $this->answer( false, 'save_failed', __( 'We could not save your settings. Please try again.', 'rocket' ), $job );
		}

		if ( ! $this->store->mark_saved( $job_id ) ) {
			return $this->answer( false, 'error', __( 'Your settings were saved, but the test could not be marked as saved. Try again.', 'rocket' ), $this->store->get( $job_id ), $changed );
		}

		return $this->answer( true, 'saved', __( 'Settings saved.', 'rocket' ), $this->store->get( $job_id ), $changed );
	}

	/**
	 * Writes 1 for each setting Save can apply that the customer kept ticked and 0 for each one unticked, in one write
	 * through Restorer::write(), only for the settings whose on/off state changes. No other setting is written, except
	 * lazyload_youtube: 0 when lazyload_iframes ends at 0, as the settings page sanitizer does (it does not run on a
	 * REST write).
	 *
	 * @param array    $job      Job, as the store has it.
	 * @param string[] $rejected Settings the customer unticked.
	 *
	 * @return string[]|null The written settings whose on/off state differs after the write, as read back. Null when
	 *                       the row is missing, empty or not an array, or the write failed: nothing is saved.
	 */
	private function apply_state( array $job, array $rejected ): ?array {
		$before = $this->read_settings();

		if ( [] === $before ) {
			return null;
		}

		$wanted = [];

		foreach ( JobStore::toggleable_options( $job ) as $key ) {
			$wanted[ $key ] = in_array( $key, $rejected, true ) ? 0 : 1;
		}

		// The settings page sanitizer does not run in a REST request: YouTube goes off with iframes here.
		$iframes_on = $wanted['lazyload_iframes'] ?? ( $this->is_on( $before['lazyload_iframes'] ?? null ) ? 1 : 0 );

		if ( 0 === $iframes_on ) {
			$wanted['lazyload_youtube'] = 0;
		}

		$keys = array_keys(
			array_filter(
				$wanted,
				function ( int $value, string $key ) use ( $before ): bool {
					return ( 1 === $value ) !== $this->is_on( $before[ $key ] ?? null );
				},
				ARRAY_FILTER_USE_BOTH
			)
		);

		if ( [] === $keys ) {
			return [];
		}

		if ( ! $this->restorer->write( array_intersect_key( $wanted, array_flip( $keys ) ) )['ok'] ) {
			return null;
		}

		return $this->changed_keys( $keys, $before, $this->read_settings() );
	}

	/**
	 * Reads the settings row past the object cache. Keep in sync with Restorer::read_settings().
	 *
	 * @return array The row, or [] when it is missing or not an array.
	 */
	private function read_settings(): array {
		wp_cache_delete( $this->options_api->get_option_name( 'settings' ), 'options' );
		wp_cache_delete( 'alloptions', 'options' );

		// A null default: with an array default, the options API casts a scalar row to a non-empty array.
		$settings = $this->options_api->get( 'settings', null );

		return is_array( $settings ) ? $settings : [];
	}

	/**
	 * Tells whether a stored setting value is on: exactly 1 or '1'.
	 *
	 * @param mixed $value Stored value.
	 *
	 * @return bool
	 */
	private function is_on( $value ): bool {
		return 1 === $value || '1' === $value;
	}

	/**
	 * Lists the written settings whose on/off state differs between before and after the write.
	 *
	 * @param string[] $keys   Written settings.
	 * @param array    $before Settings before the write.
	 * @param array    $after  Settings read back after the write.
	 *
	 * @return string[]
	 */
	private function changed_keys( array $keys, array $before, array $after ): array {
		$changed = [];

		foreach ( $keys as $key ) {
			if ( $this->is_on( $before[ $key ] ?? null ) !== $this->is_on( $after[ $key ] ?? null ) ) {
				$changed[] = $key;
			}
		}

		return $changed;
	}

	/**
	 * Builds an answer.
	 *
	 * @param bool       $success Success.
	 * @param string     $code    Outcome.
	 * @param string     $message Plain message.
	 * @param array|null $job     Job the action is about.
	 * @param string[]   $changed Settings whose on/off state this Save changed.
	 *
	 * @return array
	 */
	private function answer( bool $success, string $code, string $message, ?array $job, array $changed = [] ): array {
		return [
			'success' => $success,
			'code'    => $code,
			'message' => $message,
			'job'     => null === $job ? null : $job + [ 'saveable' => $this->store->is_saveable( $job ) ],
			'jobs'    => $this->store->all(),
			'changed' => $changed,
		];
	}
}
