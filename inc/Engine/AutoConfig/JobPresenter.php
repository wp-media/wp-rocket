<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

/**
 * Turns a kept job into the row shown by the dashboard block and sent to its script.
 *
 * Every text is plain: the view escapes it and the script prints it as text.
 */
class JobPresenter {
	/**
	 * Builds the address of the log of a job: a REST route opened by navigation, so it carries the cookie nonce of
	 * the REST API. The route itself is not part of this class.
	 *
	 * @param string $job_id Id of the service job.
	 *
	 * @return string The raw address (the view escapes it), or an empty string when the job has no service job id.
	 */
	public static function log_url( string $job_id ): string {
		if ( ! JobStore::is_valid_id( $job_id ) ) {
			return '';
		}

		return esc_url_raw(
			add_query_arg(
				'_wpnonce',
				wp_create_nonce( 'wp_rest' ),
				rest_url( 'wp-rocket/v1/auto-config/jobs/' . $job_id . '/log' )
			)
		);
	}

	/**
	 * Adds the display fields to a kept job.
	 *
	 * @param array $job Kept job.
	 *
	 * @return array The job with log_url, started_label, state_label, summary_text, screen_state and screen_message.
	 */
	public static function present( array $job ): array {
		$job['log_url']        = self::log_url( (string) ( $job['id'] ?? '' ) );
		$job['started_label']  = empty( $job['started'] ) ? '' : wp_date( 'Y-m-d H:i', (int) $job['started'] );
		$job['state_label']    = self::state_label( (string) ( $job['state'] ?? '' ) );
		$job['summary_text']   = self::summary_text( $job['summary'] ?? null );
		$job['screen_state']   = self::screen_state( $job );
		$job['screen_message'] = self::screen_message( $job, $job['screen_state'] );

		return $job;
	}

	/**
	 * Gives the state of the Beta screen for a kept job.
	 *
	 * An abandoned job failed. A final job kept before the service state was stored falls back on its summary outcome.
	 *
	 * @param array $job Kept job.
	 *
	 * @return string running, finished, failed, cancelled or could_not_test.
	 */
	public static function screen_state( array $job ): string {
		$state = (string) ( $job['state'] ?? '' );

		if ( JobStore::ABANDONED === $state ) {
			return StepMap::SCREEN_FAILED;
		}

		$service_state = (string) ( $job['service_state'] ?? '' );

		if ( JobStore::FINAL === $state && ! in_array( $service_state, JobStore::SERVICE_FINAL_STATES, true ) ) {
			$service_state = (string) ( $job['summary']['outcome'] ?? '' );

			if ( ! in_array( $service_state, JobStore::SERVICE_FINAL_STATES, true ) ) {
				return StepMap::SCREEN_FAILED;
			}
		}

		return StepMap::screen_state( $service_state, (string) ( $job['error'] ?? '' ) );
	}

	/**
	 * Gives the message shown on the Beta screen for a kept job.
	 *
	 * @param array  $job          Kept job.
	 * @param string $screen_state Its screen state, from screen_state().
	 *
	 * @return string
	 */
	public static function screen_message( array $job, string $screen_state ): string {
		switch ( $screen_state ) {
			case StepMap::SCREEN_FINISHED:
				// A test that kept or switched off nothing had nothing to try, such as every requested option already on.
				// The summary counts cover jobs kept before the settings list was.
				return empty( $job['settings'] ) && empty( $job['summary']['enabled'] ) && empty( $job['summary']['disabled'] )
					? __( 'There was nothing to test: no setting needed to be tried on your website.', 'rocket' )
					: __( 'The test is finished.', 'rocket' );
			case StepMap::SCREEN_CANCELLED:
				return __( 'The test was cancelled.', 'rocket' );
			case StepMap::SCREEN_COULD_NOT_TEST:
				return __( 'Your website could not be tested.', 'rocket' );
			case StepMap::SCREEN_FAILED:
				return 'finalize_failed' === ( $job['error'] ?? '' )
					? __( 'The test failed and your settings may not have been restored. Please check your WP Rocket settings.', 'rocket' )
					: __( 'The test could not be completed.', 'rocket' );
			default:
				return JobStore::CANCEL_REQUESTED === ( $job['state'] ?? '' )
					? __( 'The test is being cancelled.', 'rocket' )
					: __( 'The test is running.', 'rocket' );
		}
	}

	/**
	 * Adds the display fields to a list of kept jobs.
	 *
	 * @param array $jobs Kept jobs.
	 *
	 * @return array
	 */
	public static function present_all( array $jobs ): array {
		return array_map( [ self::class, 'present' ], array_values( $jobs ) );
	}

	/**
	 * Gives the label of a kept state.
	 *
	 * @param string $state Kept state.
	 *
	 * @return string
	 */
	public static function state_label( string $state ): string {
		$labels = [
			JobStore::STARTING         => __( 'Starting', 'rocket' ),
			JobStore::RUNNING          => __( 'Running', 'rocket' ),
			JobStore::CANCEL_REQUESTED => __( 'Cancel requested', 'rocket' ),
			JobStore::CANCEL_FAILED    => __( 'Cancel failed', 'rocket' ),
			JobStore::FINAL            => __( 'Finished', 'rocket' ),
			JobStore::ABANDONED        => __( 'Abandoned', 'rocket' ),
		];

		return $labels[ $state ] ?? $state;
	}

	/**
	 * Describes the final result of a job in one line.
	 *
	 * @param mixed $summary Kept summary, or null while the job has no result.
	 *
	 * @return string
	 */
	public static function summary_text( $summary ): string {
		if ( ! is_array( $summary ) ) {
			return '';
		}

		$text = sprintf(
			// translators: 1 = outcome, 2 = site restored (Yes/No), 3 = number of options enabled, 4 = number of options disabled.
			__( 'Outcome: %1$s. Site restored: %2$s. Enabled: %3$d, disabled: %4$d.', 'rocket' ),
			(string) ( $summary['outcome'] ?? '' ),
			empty( $summary['restore_verified'] ) ? __( 'No', 'rocket' ) : __( 'Yes', 'rocket' ),
			(int) ( $summary['enabled'] ?? 0 ),
			(int) ( $summary['disabled'] ?? 0 )
		);

		if ( ! empty( $summary['failure_reason'] ) ) {
			// translators: %s = reason given by the service.
			$text .= ' ' . sprintf( __( 'Reason: %s', 'rocket' ), (string) $summary['failure_reason'] );
		}

		return $text;
	}
}
