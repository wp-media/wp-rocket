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
	 * Builds the address of the readable text of the log of a job: the address of log_url() with the text format.
	 *
	 * @param string $job_id Id of the service job.
	 *
	 * @return string The raw address (the view escapes it), or an empty string when the job has no service job id.
	 */
	public static function log_url_text( string $job_id ): string {
		$url = self::log_url( $job_id );

		return '' === $url ? '' : esc_url_raw( add_query_arg( 'format', LogAction::FORMAT_TEXT, $url ) );
	}

	/**
	 * Adds the display fields to a kept job.
	 *
	 * @param array $job Kept job.
	 *
	 * @return array The job with targets (the pages it covers, empty when unknown), settings (each with a toggleable flag), log_url, started_label, state_label, summary_text, screen_state, screen_message and restore_message.
	 */
	public static function present( array $job ): array {
		$job['targets']         = isset( $job['targets'] ) && is_array( $job['targets'] ) ? array_values( $job['targets'] ) : [];
		$job['log_url']         = self::log_url( (string) ( $job['id'] ?? '' ) );
		$job['started_label']   = empty( $job['started'] ) ? '' : wp_date( 'Y-m-d H:i', (int) $job['started'] );
		$job['state_label']     = self::state_label( (string) ( $job['state'] ?? '' ) );
		$job['summary_text']    = self::summary_text( $job );
		$job['screen_state']    = self::screen_state( $job );
		$job['screen_message']  = self::screen_message( $job, $job['screen_state'] );
		$job['restore_message'] = self::restore_message( $job );

		if ( isset( $job['settings'] ) ) {
			$job['settings'] = self::present_settings( $job['settings'] );
		}

		return $job;
	}

	/**
	 * Adds the toggleable flag to each tested setting: true when Save can switch it off.
	 *
	 * @param mixed $settings Kept rows of [ 'option', 'status' ].
	 *
	 * @return array[]
	 */
	private static function present_settings( $settings ): array {
		$rows = [];

		foreach ( is_array( $settings ) ? $settings : [] as $row ) {
			$row['toggleable'] = in_array( $row['option'] ?? '', JobStore::toggleable_options( [ 'settings' => [ $row ] ] ), true );
			$rows[]            = $row;
		}

		return $rows;
	}

	/**
	 * Gives the Beta screen state of a kept job.
	 *
	 * Abandoned means failed. A final job saved without a service state falls back on its summary outcome.
	 *
	 * @param array $job Kept job.
	 *
	 * @return string running|finished|failed|cancelled|could_not_test.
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
	 * Gives the Beta screen message of a kept job.
	 *
	 * @param array  $job          Kept job.
	 * @param string $screen_state Result of screen_state().
	 *
	 * @return string
	 */
	public static function screen_message( array $job, string $screen_state ): string {
		// Nothing kept or switched off: nothing to try. The summary covers jobs saved before `settings` existed.
		if ( StepMap::SCREEN_FINISHED === $screen_state && empty( $job['settings'] ) && empty( $job['summary']['enabled'] ) && empty( $job['summary']['disabled'] ) ) {
			return __( 'There was nothing to test: no setting needed to be tried on your website.', 'rocket' );
		}

		// Whether the settings are back is said by restore_message(), only when the restore is proven.
		if ( StepMap::SCREEN_FAILED === $screen_state && StepMap::CREDENTIAL_DEADLINE === ( $job['error'] ?? '' ) ) {
			return __( 'The test took too long and was stopped before its access to your website expired.', 'rocket' );
		}

		if ( StepMap::SCREEN_RUNNING === $screen_state && JobStore::CANCEL_REQUESTED === ( $job['state'] ?? '' ) ) {
			return __( 'The test is being cancelled.', 'rocket' );
		}

		$messages = [
			StepMap::SCREEN_FINISHED       => __( 'The test is finished.', 'rocket' ),
			StepMap::SCREEN_CANCELLED      => __( 'The test was cancelled.', 'rocket' ),
			StepMap::SCREEN_COULD_NOT_TEST => __( 'Your website could not be tested.', 'rocket' ),
			StepMap::SCREEN_FAILED         => __( 'The test could not be completed.', 'rocket' ),
		];

		return $messages[ $screen_state ] ?? __( 'The test is running.', 'rocket' );
	}

	/**
	 * Says whether the settings are back as they were before the test, for a job that is over.
	 *
	 * Only a proven restore (JobStore::is_restore_proven()) is announced as done; a plugin restore that read back
	 * values changed by another plugin or setting says so. Any other ended job asks the customer to check the settings.
	 *
	 * @param array $job Kept job.
	 *
	 * @return string An empty string while the job is active.
	 */
	public static function restore_message( array $job ): string {
		if ( in_array( $job['state'] ?? '', JobStore::ACTIVE_STATES, true ) ) {
			return '';
		}

		if ( 'partial' === ( $job['plugin_restored'] ?? '' ) ) {
			return __( 'Your settings are as they were before the test, except some that another plugin or setting changed.', 'rocket' );
		}

		if ( JobStore::is_restore_proven( $job ) ) {
			return __( 'Your settings are as they were before the test.', 'rocket' );
		}

		return __( 'We could not confirm your settings were put back after the test. Please check your WP Rocket settings.', 'rocket' );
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
	 * The site counts as restored only when the restore is proven (JobStore::is_restore_proven()). The enabled count is
	 * the number of settings Save can apply; a job kept before its settings list existed gives the summary's count.
	 *
	 * @param array $job Kept job. Its summary is null while it has no result.
	 *
	 * @return string
	 */
	public static function summary_text( array $job ): string {
		$summary = $job['summary'] ?? null;

		if ( ! is_array( $summary ) ) {
			return '';
		}

		$text = sprintf(
			// translators: 1 = outcome, 2 = site restored (Yes/No), 3 = number of options enabled, 4 = number of options disabled.
			__( 'Outcome: %1$s. Site restored: %2$s. Enabled: %3$d, disabled: %4$d.', 'rocket' ),
			(string) ( $summary['outcome'] ?? '' ),
			JobStore::is_restore_proven( $job ) ? __( 'Yes', 'rocket' ) : __( 'No', 'rocket' ),
			empty( $job['settings'] ) ? (int) ( $summary['enabled'] ?? 0 ) : count( JobStore::toggleable_options( $job ) ),
			(int) ( $summary['disabled'] ?? 0 )
		);

		if ( ! empty( $summary['failure_reason'] ) ) {
			// translators: %s = reason given by the service.
			$text .= ' ' . sprintf( __( 'Reason: %s', 'rocket' ), (string) $summary['failure_reason'] );
		}

		return $text;
	}
}
