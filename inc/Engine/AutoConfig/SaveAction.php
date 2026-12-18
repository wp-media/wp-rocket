<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Admin\Options;
use WP_Rocket\Admin\Options_Data;

/**
 * Save of the test: switches off the tested settings the customer unticked, then marks the job as saved.
 *
 * The tested settings are already on, the test kept them. So Save only ever turns settings off, and only the ones
 * named in `rejected` that the job kept and that JobStore::TOGGLE_OPTIONS allows, whose stored value is exactly 1.
 * One exception: rejecting lazyload_iframes also switches lazyload_youtube off, even though it is not in the job's
 * rows, as the settings page sanitizer does (that sanitizer does not run on a REST write).
 *
 * The answer has the shape of the answers of Actions, plus:
 * - saveable: bool, whether Save is still offered for the job.
 * - changed: string[], the settings that are off now because of this Save, as read back from the stored option
 *   (it holds lazyload_youtube when lazyload_iframes is switched off, as the settings page does).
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
	 * Constructor.
	 *
	 * @param JobStore $store       Job store.
	 * @param Options  $options_api Options API.
	 */
	public function __construct( JobStore $store, Options $options_api ) {
		$this->store       = $store;
		$this->options_api = $options_api;
	}

	/**
	 * Switches off the rejected settings and marks the job as saved.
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

		$changed = $this->switch_off( array_values( array_intersect( $rejected, JobStore::toggleable_options( $job ) ) ) );

		if ( ! $this->store->mark_saved( $job_id ) ) {
			return $this->answer( false, 'error', __( 'Your settings were saved, but the test could not be marked as saved. Try again.', 'rocket' ), $this->store->get( $job_id ), $changed );
		}

		return $this->answer( true, 'saved', __( 'Settings saved.', 'rocket' ), $this->store->get( $job_id ), $changed );
	}

	/**
	 * Sets the given settings to 0 in one write, the ones whose stored value is exactly 1 only.
	 *
	 * @param string[] $keys Settings to switch off.
	 *
	 * @return string[] The settings that are 0 now and were on before, as read back after the write.
	 */
	private function switch_off( array $keys ): array {
		$before = (array) $this->options_api->get( 'settings', [] );

		// The settings page sanitizer does not run in a REST request: YouTube goes off with iframes here.
		if ( in_array( 'lazyload_iframes', $keys, true ) ) {
			$keys[] = 'lazyload_youtube';
		}

		$settings = new Options_Data( $before );
		$keys     = array_values(
			array_filter(
				$keys,
				function ( string $key ) use ( $before ): bool {
					return isset( $before[ $key ] ) && $this->is_on( $before[ $key ] );
				}
			)
		);

		if ( [] === $keys ) {
			return [];
		}

		foreach ( $keys as $key ) {
			$settings->set( $key, 0 );
		}

		$this->options_api->set( 'settings', $settings->get_options() );

		return $this->changed_keys( $before, (array) $this->options_api->get( 'settings', [] ) );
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
	 * Lists the settings that were on before and are set but not on after.
	 *
	 * @param array $before Settings before the write.
	 * @param array $after  Settings read back after the write.
	 *
	 * @return string[]
	 */
	private function changed_keys( array $before, array $after ): array {
		$changed = [];

		foreach ( $before as $key => $value ) {
			if ( $this->is_on( $value ) && isset( $after[ $key ] ) && ! $this->is_on( $after[ $key ] ) ) {
				$changed[] = (string) $key;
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
	 * @param string[]   $changed Settings switched off.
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
