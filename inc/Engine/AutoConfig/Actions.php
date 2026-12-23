<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Logger\Logger;

/**
 * The actions behind the test screen: consent, start, status and cancel, plus the clean-up of stale jobs.
 *
 * Every method returns an array for the screen and sends nothing itself:
 * - success: bool.
 * - code: short machine name of the outcome.
 * - message: plain text for the tester.
 * - job: the job the action is about, when there is one.
 * - jobs: every kept job, newest last.
 * - service: what the service just answered, when it is not saved (busy lock).
 * - service_options: option names the service listed on a 400.
 * - retry_after: seconds to wait, from the service.
 *
 * The Application Password is revoked only on a state change, under the lock: a failed start, a move to `final`
 * and a move to `abandoned`. A guess (a 404, a 400, an unreadable answer) never revokes: the job may still be
 * running and needs the password to restore the site. A job that ends has its settings copy settled right after.
 */
class Actions {
	/**
	 * Config.
	 *
	 * @var Config
	 */
	private $config;

	/**
	 * Credentials.
	 *
	 * @var Credentials
	 */
	private $credentials;

	/**
	 * Service client.
	 *
	 * @var Client
	 */
	private $client;

	/**
	 * Job store.
	 *
	 * @var JobStore
	 */
	private $store;

	/**
	 * Options to test.
	 *
	 * @var OptionList
	 */
	private $option_list;

	/**
	 * Target selector.
	 *
	 * @var TargetSelector
	 */
	private $selector;

	/**
	 * Context builder.
	 *
	 * @var ContextBuilder
	 */
	private $context_builder;

	/**
	 * Settings copy.
	 *
	 * @var Snapshot
	 */
	private $snapshot;

	/**
	 * Restorer.
	 *
	 * @var Restorer
	 */
	private $restorer;

	/**
	 * Constructor.
	 *
	 * @param Config         $config          Config.
	 * @param Credentials    $credentials     Credentials.
	 * @param Client         $client          Service client.
	 * @param JobStore       $store           Job store.
	 * @param OptionList     $option_list     Options to test.
	 * @param TargetSelector $selector        Target selector.
	 * @param ContextBuilder $context_builder Context builder.
	 * @param Snapshot       $snapshot        Settings copy.
	 * @param Restorer       $restorer        Restorer.
	 */
	public function __construct( Config $config, Credentials $credentials, Client $client, JobStore $store, OptionList $option_list, TargetSelector $selector, ContextBuilder $context_builder, Snapshot $snapshot, Restorer $restorer ) {
		$this->config          = $config;
		$this->credentials     = $credentials;
		$this->client          = $client;
		$this->store           = $store;
		$this->option_list     = $option_list;
		$this->selector        = $selector;
		$this->context_builder = $context_builder;
		$this->snapshot        = $snapshot;
		$this->restorer        = $restorer;
	}

	/**
	 * Saves or withdraws the consent of a user.
	 *
	 * @param int  $user_id User id.
	 * @param bool $given   True when the box is ticked.
	 *
	 * @return array
	 */
	public function consent( int $user_id, bool $given ): array {
		if ( $given ) {
			$this->credentials->grant_consent( $user_id );
		} else {
			$this->credentials->withdraw_consent( $user_id );
		}

		return $this->success(
			'consent',
			$given
				? __( 'Consent saved.', 'rocket' )
				: __( 'Consent withdrawn.', 'rocket' )
		);
	}

	/**
	 * Starts a test of the recommended options. The list is built here, never taken from the request.
	 *
	 * @param int    $user_id    Id of the user the service will use.
	 * @param string $user_login Login of that user.
	 *
	 * @return array
	 */
	public function start( int $user_id, string $user_login ): array {
		// Nothing is locked, saved or minted for a feature that cannot run or for input that is refused.
		if ( ! $this->config->is_available() ) {
			return $this->failure( 'unavailable', $this->config->unavailable_reason() );
		}

		$options = $this->option_list->get_prefill_options();

		// An empty list would make the service test every option it knows, the excluded ones included.
		if ( [] === $options ) {
			return $this->failure( 'invalid_options', __( 'There is no recommended setting to test.', 'rocket' ) );
		}

		// A test that ended while nobody looked is settled first, so its result is kept.
		if ( null === $this->settle_stale() || ! $this->store->lock() ) {
			return $this->failure( 'busy', __( 'Another request is working on this test. Wait a moment and try again.', 'rocket' ) );
		}

		try {
			return $this->start_locked( $user_id, $user_login, $options );
		} finally {
			$this->store->unlock();
		}
	}

	/**
	 * Gets the status of a job and applies it.
	 *
	 * @param string $job_id Job id, empty for the active job.
	 *
	 * @return array
	 */
	public function status( string $job_id ): array {
		$job = $this->find( $job_id );

		if ( null === $job ) {
			return $this->failure( 'no_job', __( 'There is no test to check.', 'rocket' ) );
		}

		return $this->refresh( $job );
	}

	/**
	 * Asks the service to cancel a job.
	 *
	 * @param string $job_id Job id, empty for the active job.
	 *
	 * @return array
	 */
	public function cancel( string $job_id ): array {
		$job = $this->find( $job_id );

		if ( null === $job ) {
			return $this->failure( 'no_job', __( 'There is no test to cancel.', 'rocket' ) );
		}

		if ( '' === $job['id'] ) {
			return $this->failure( 'not_started', __( 'This test has no service job yet, so there is nothing to cancel. It is abandoned after 1 hour.', 'rocket' ), $job );
		}

		if ( ! in_array( $job['state'], [ JobStore::RUNNING, JobStore::CANCEL_FAILED ], true ) ) {
			return $this->failure( 'not_running', __( 'This test is not running, so it cannot be cancelled.', 'rocket' ), $job );
		}

		$result = $this->client->cancel( $job['service_url'], $job['id'] );

		// The test ended before the cancel arrived: the answer is a fresh status, not a failure.
		if ( ClientResult::FINISHED === $result->kind() ) {
			return $this->refresh( $job );
		}

		if ( ! $this->store->lock() ) {
			return $this->failure(
				'busy',
				$result->is_ok()
					? __( 'The service accepted the cancel, but another request is working on this test and nothing was saved. Refresh in a moment.', 'rocket' )
					: __( 'Another request is working on this test and nothing was saved. Refresh in a moment.', 'rocket' ),
				$job
			);
		}

		try {
			if ( $result->is_ok() ) {
				// False when the job reached final or abandoned while the service was asked: then the cancel is moot.
				if ( ! $this->store->mark_cancel_requested( $job['id'] ) ) {
					return $this->failure( 'cancel_late', __( 'The test changed state while the cancel was sent. Refresh to see its state.', 'rocket' ), $this->store->get( $job['id'] ) );
				}

				return $this->success( 'cancel_requested', __( 'Cancel requested. The password stays until the test shows its final, restored state.', 'rocket' ), $this->store->get( $job['id'] ) );
			}

			$this->store->mark_cancel_failed( $job['id'] );

			return $this->failure_from( $result, $this->store->get( $job['id'] ) );
		} finally {
			$this->store->unlock();
		}
	}

	/**
	 * Settles the jobs that are too old, then the kept settings copy, on a settings page load and from the restore event.
	 * With no copy, nothing else is done; a busy lock moves the restore event RETRY_AFTER later.
	 *
	 * @return bool True when a restore changed the settings row.
	 */
	public function maybe_abandon_stale(): bool {
		$changed = true === $this->settle_stale();

		// Most settings page loads have no copy: they take no lock and touch no event (a concurrent Start may set it).
		if ( ! $this->snapshot->exists() ) {
			return $changed;
		}

		if ( ! $this->store->lock() ) {
			$this->restorer->schedule_at( time() + Restorer::RETRY_AFTER );

			return $changed;
		}

		try {
			return Restorer::CHANGED === $this->restorer->settle_snapshot() || $changed;
		} finally {
			$this->store->unlock();
		}
	}

	/**
	 * Abandons the active jobs and drops the restore event when the plugin is deactivated. Nothing is written back
	 * here: the copy is kept for the next activation (RestoreActivation). The password is revoked by
	 * CredentialsSubscriber.
	 *
	 * @return void
	 */
	public function deactivate(): void {
		if ( $this->store->lock() ) {
			try {
				$this->store->abandon_active();
			} finally {
				$this->store->unlock();
			}
		}

		wp_clear_scheduled_hook( Restorer::HOOK );
	}

	/**
	 * Asks the service about the jobs that are too old, then abandons the ones it does not report as finished, and
	 * ends them (end_jobs()). The service is asked before the lock, as refresh() does.
	 *
	 * @return bool|null Null when the lock was busy and nothing was settled, else whether a restore changed the row.
	 */
	private function settle_stale(): ?bool {
		$stale = $this->store->stale_jobs();

		if ( [] === $stale ) {
			return false;
		}

		$answers = $this->ask_stale( $stale );

		if ( ! $this->store->lock() ) {
			return null;
		}

		try {
			$ended = [];

			foreach ( $answers as $job_id => $parsed ) {
				if ( $this->apply_if_current( (string) $job_id, $parsed ) ) {
					$ended[] = $this->store->get( (string) $job_id );
				}
			}

			return $this->end_jobs( array_merge( array_filter( $ended ), $this->store->abandon_stale() ) );
		} finally {
			$this->store->unlock();
		}
	}

	/**
	 * Asks the service for the status of the stale jobs that have an id.
	 *
	 * @param array[] $stale Stale jobs.
	 *
	 * @return array[] Parsed status of each job the service answered, by job id.
	 */
	private function ask_stale( array $stale ): array {
		$answers = [];

		foreach ( $stale as $job ) {
			if ( '' === $job['id'] ) {
				continue;
			}

			$result = $this->client->status( $job['service_url'], $job['id'] );

			if ( $result->is_ok() ) {
				$answers[ $job['id'] ] = $result->data();
				continue;
			}

			// A service that cannot answer is not asked again for the other jobs: the page must not wait for each.
			if ( ClientResult::NOT_FOUND !== $result->kind() ) {
				break;
			}
		}

		return $answers;
	}

	/**
	 * Runs Start with the lock held.
	 *
	 * @param int      $user_id    User id.
	 * @param string   $user_login User login.
	 * @param string[] $options    Option names.
	 *
	 * @return array
	 */
	private function start_locked( int $user_id, string $user_login, array $options ): array {
		$this->end_jobs( $this->store->abandon_stale() );

		$active = $this->store->active();

		if ( null !== $active ) {
			return $this->failure( 'active', __( 'A test is already active. Check its status or cancel it first.', 'rocket' ), $active );
		}

		// Built first: a failure here leaves no password, no starting job and no settings copy behind.
		$context = $this->context_builder->build( $user_id );

		// One copy at a time: the copy of an earlier test is put back before a new one is taken.
		if ( ! $this->restorer->clear_leftover() ) {
			return $this->failure( 'restore_failed', __( 'The test could not start because the settings saved before your last test could not be put back. Check your WP Rocket settings and try again. If this keeps happening, contact support.', 'rocket' ) );
		}

		$now = time();
		$ref = wp_generate_uuid4();

		if ( ! $this->snapshot->take( $ref, $now ) ) {
			return $this->failure( 'snapshot_failed', __( 'The test could not start because your current settings could not be saved first. Try again in a moment.', 'rocket' ) );
		}

		// Set at once, so a copy left by a request that dies before the job is saved is still put back.
		$this->restorer->schedule_at( $now + JobStore::STALE_AFTER + MINUTE_IN_SECONDS );

		// The pages are chosen once, here, so the list saved with the job is the one sent to the service.
		$targets = $this->selector->select();

		$this->store->save_starting( $user_id, $this->config->get_url(), $now, $targets, $ref );

		$password = $this->credentials->mint( $user_id );

		if ( is_wp_error( $password ) ) {
			$this->credentials->revoke();
			$this->store->drop_starting();
			$this->restorer->discard();

			return $this->failure(
				(string) $password->get_error_code(),
				'wap_client_consent_required' === $password->get_error_code()
					? __( 'Your consent is missing. Reload the page and start the test again.', 'rocket' )
					: $password->get_error_message()
			);
		}

		$result = $this->client->start( $user_login, (string) $password, $targets, $options, $context );

		// A 400 creates no job, so the same credentials are used again. The job is never lost to the context: only a refusal of the context itself is retried.
		if ( [] !== $context && $this->is_context_refused( $result ) ) {
			Logger::debug( 'The service refused the context of the test, the start is sent again without it.', [ 'AutoConfig' ] );

			$result = $this->client->start( $user_login, (string) $password, $targets, $options );
		}

		return $this->finish_start( $result );
	}

	/**
	 * Turns the answer of the service to Start into the answer of the action, and cleans up after a refusal: the
	 * settings copy is kept only when a job may be running (a timeout, an id that cannot be tracked).
	 *
	 * @param ClientResult $result Answer of the service.
	 *
	 * @return array
	 */
	private function finish_start( ClientResult $result ): array {
		if ( $result->is_ok() ) {
			if ( ! $this->store->set_running( $result->job_id() ) ) {
				// The service started a job whose id cannot be tracked: the password stays and the stale rule revokes it.
				return $this->failure( 'untracked', __( 'The service started a test with an id this plugin cannot read. It is abandoned after 1 hour.', 'rocket' ), $this->store->active() );
			}

			return $this->success( 'started', __( 'The test started.', 'rocket' ), $this->store->get( $result->job_id() ) );
		}

		if ( ClientResult::TIMEOUT === $result->kind() ) {
			$job = $this->store->active();

			return $this->failure(
				'timeout',
				sprintf(
					// translators: %s = time of day.
					__( 'The start timed out, so a test may be running. Start is available again at %s.', 'rocket' ),
					null === $job ? '' : wp_date( 'H:i', $job['started'] + JobStore::STALE_AFTER )
				),
				$job
			);
		}

		$this->credentials->revoke();
		$this->restorer->discard();

		if ( ClientResult::CONFLICT === $result->kind() ) {
			// An id the plugin cannot read cannot be tracked: the new job must not stay behind, or Start would be refused for an hour.
			if ( ! $this->store->track_existing( $result->job_id() ) ) {
				$this->store->drop_starting();

				return $this->failure_from( $result );
			}

			return $this->failure_from( $result, $this->store->get( $result->job_id() ) );
		}

		$this->store->drop_starting();

		return $this->failure_from( $result );
	}

	/**
	 * Tells if the service refused the context of a start: a 400 that names a field of the context.
	 *
	 * @param ClientResult $result Result of the start.
	 *
	 * @return bool
	 */
	private function is_context_refused( ClientResult $result ): bool {
		if ( ClientResult::INVALID !== $result->kind() ) {
			return false;
		}

		foreach ( (array) ( $result->data()['error_fields'] ?? [] ) as $field ) {
			if ( is_string( $field ) && 0 === strpos( $field, 'context' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Asks the service for the status of a job and applies it under the lock.
	 *
	 * @param array $job Kept job.
	 *
	 * @return array
	 */
	private function refresh( array $job ): array {
		$result = null;

		if ( '' !== $job['id'] ) {
			$result = $this->client->status( $job['service_url'], $job['id'] );
		}

		if ( ! $this->store->lock() ) {
			$response = $this->failure( 'busy', __( 'Another request is working on this test and nothing was saved. Refresh in a moment.', 'rocket' ), $job );

			if ( null !== $result && $result->is_ok() ) {
				$response['service'] = $result->data();
			}

			return $response;
		}

		try {
			$ended = [];

			if ( null !== $result && $result->is_ok() && $this->apply_if_current( $job['id'], $result->data() ) ) {
				$ended[] = $this->store->get( $job['id'] );
			}

			// Only the start time decides here, whatever the service answered.
			$this->end_jobs( array_merge( array_filter( $ended ), $this->store->abandon_stale() ) );

			$fresh = $this->store->get( $job['id'] ) ?? $this->store->active();

			if ( null === $result ) {
				return $this->failure( 'not_started', __( 'This test has no service job yet. It is abandoned after 1 hour.', 'rocket' ), $fresh );
			}

			if ( ! $result->is_ok() ) {
				return $this->failure_from( $result, $fresh );
			}

			return $this->success( 'status', __( 'Status updated.', 'rocket' ), $fresh );
		} finally {
			$this->store->unlock();
		}
	}

	/**
	 * Applies a status that was fetched before the lock was taken. An older answer must not overwrite a job another
	 * request just finished: once the job is no longer active, only a final answer is applied (it refreshes the summary).
	 *
	 * @param string $job_id Job id.
	 * @param array  $parsed Parsed status.
	 *
	 * @return bool True when the job just moved from active to final.
	 */
	private function apply_if_current( string $job_id, array $parsed ): bool {
		$current = $this->store->get( $job_id );

		if ( null === $current ) {
			return false;
		}

		$still_active = in_array( $current['state'], JobStore::ACTIVE_STATES, true );
		$is_final     = isset( $parsed['state'] ) && in_array( $parsed['state'], JobStore::SERVICE_FINAL_STATES, true );

		if ( ! $still_active && ! $is_final ) {
			return false;
		}

		return $this->store->apply_status( $job_id, $parsed );
	}

	/**
	 * Finds the job an action is about: the one asked for, or else the active one.
	 *
	 * @param string $job_id Job id, may be empty.
	 *
	 * @return array|null
	 */
	private function find( string $job_id ): ?array {
		if ( '' !== $job_id ) {
			return JobStore::is_valid_id( $job_id ) ? $this->store->get( $job_id ) : null;
		}

		return $this->store->active();
	}

	/**
	 * Ends the jobs that just moved to final or abandoned: revokes the password once, then settles each job's copy.
	 *
	 * @param array[] $jobs Jobs that just ended, as stored.
	 *
	 * @return bool True when a restore changed the settings row.
	 */
	private function end_jobs( array $jobs ): bool {
		if ( [] === $jobs ) {
			return false;
		}

		$this->credentials->revoke();

		$changed = false;

		foreach ( $jobs as $job ) {
			$changed = Restorer::CHANGED === $this->restorer->settle( $job ) || $changed;
		}

		return $changed;
	}

	/**
	 * Builds a success answer.
	 *
	 * @param string     $code    Outcome.
	 * @param string     $message Plain message.
	 * @param array|null $job     Job the action is about.
	 *
	 * @return array
	 */
	private function success( string $code, string $message, ?array $job = null ): array {
		return $this->answer( true, $code, $message, $job );
	}

	/**
	 * Builds a failure answer.
	 *
	 * @param string     $code    Outcome.
	 * @param string     $message Plain message.
	 * @param array|null $job     Job the action is about.
	 *
	 * @return array
	 */
	private function failure( string $code, string $message, ?array $job = null ): array {
		return $this->answer( false, $code, $message, $job );
	}

	/**
	 * Builds a failure answer from what the service answered.
	 *
	 * @param ClientResult $result Result of the call.
	 * @param array|null   $job    Job the action is about.
	 *
	 * @return array
	 */
	private function failure_from( ClientResult $result, ?array $job = null ): array {
		$response = $this->failure( $result->kind(), $result->message(), $job );

		$response['service_options'] = $result->options();
		$response['retry_after']     = $result->retry_after();

		return $response;
	}

	/**
	 * Builds an answer.
	 *
	 * @param bool       $success Success.
	 * @param string     $code    Outcome.
	 * @param string     $message Plain message.
	 * @param array|null $job     Job the action is about.
	 *
	 * @return array
	 */
	private function answer( bool $success, string $code, string $message, ?array $job ): array {
		return [
			'success' => $success,
			'code'    => $code,
			'message' => $message,
			'job'     => null === $job ? null : $job + [ 'saveable' => $this->store->is_saveable( $job ) ],
			'jobs'    => $this->store->all(),
		];
	}
}
