<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Admin\Options;
use WP_Rocket\Admin\Options_Data;

/**
 * Save of the test: writes the state the customer chose for each tested setting, then marks the job as saved.
 *
 * The settings are put back as they were before the test when it ends; when that is not done yet, Save puts them
 * back first (Restorer::settle()) and refuses when it cannot. Save then writes each setting the job kept and
 * JobStore::TOGGLE_OPTIONS allows (JobStore::toggleable_options()): 0 when it is named in `rejected` (unticked), else
 * 1 (ticked). No other setting is ever written. One exception: lazyload_youtube is written 0 whenever lazyload_iframes
 * ends at 0 (written 0, or stored off and not in the job), as the settings page sanitizer does (that sanitizer does
 * not run on a REST write). Only the settings whose on/off state changes are written, in one write; when none
 * changes, nothing is written and the job is still marked as saved.
 *
 * The answer has the shape of the answers of Actions, plus:
 * - saveable: bool, whether Save is still offered for the job.
 * - changed: string[], the written settings whose on/off state differs after this Save, as read back from the stored
 *   option.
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
	 * Constructor.
	 *
	 * @param JobStore $store       Job store.
	 * @param Options  $options_api Options API.
	 * @param Restorer $restorer    Restorer.
	 */
	public function __construct( JobStore $store, Options $options_api, Restorer $restorer ) {
		$this->store       = $store;
		$this->options_api = $options_api;
		$this->restorer    = $restorer;
	}

	/**
	 * Writes the chosen state of the tested settings and marks the job as saved.
	 *
	 * @param string   $job_id   Id of the job shown to the customer.
	 * @param string[] $rejected Settings the customer unticked.
	 *
	 * @return array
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
			return $this->answer( false, 'restore_failed', __( 'Your settings could not be put back before saving, so nothing was saved. Try again in a moment.', 'rocket' ), $job );
		}

		$job = $this->store->get( $job_id ) ?? $job;

		$changed = $this->apply_state( $job, $rejected );

		if ( ! $this->store->mark_saved( $job_id ) ) {
			return $this->answer( false, 'error', __( 'Your settings were saved, but the test could not be marked as saved. Try again.', 'rocket' ), $this->store->get( $job_id ), $changed );
		}

		return $this->answer( true, 'saved', __( 'Settings saved.', 'rocket' ), $this->store->get( $job_id ), $changed );
	}

	/**
	 * Writes 1 for each setting Save can apply that the customer kept ticked and 0 for each one unticked, in one write,
	 * only for the settings whose on/off state changes.
	 *
	 * @param array    $job      Job, as the store has it.
	 * @param string[] $rejected Settings the customer unticked.
	 *
	 * @return string[] The written settings whose on/off state differs after the write, as read back.
	 */
	private function apply_state( array $job, array $rejected ): array {
		$before = (array) $this->options_api->get( 'settings', [] );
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

		$settings = new Options_Data( $before );

		foreach ( $keys as $key ) {
			$settings->set( $key, $wanted[ $key ] );
		}

		$this->options_api->set( 'settings', $settings->get_options() );

		return $this->changed_keys( $keys, $before, (array) $this->options_api->get( 'settings', [] ) );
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
