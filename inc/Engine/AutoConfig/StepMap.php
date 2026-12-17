<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

/**
 * Maps service job steps to the four UI steps and the job's end to a screen state.
 * The only place that knows the service's step names.
 *
 * UI steps: 1 Analyze, 2 Enable and analyze, 3 Fine-tune, 4 Summary.
 */
class StepMap {
	const STEP_ANALYZE   = 1;
	const STEP_ENABLE    = 2;
	const STEP_FINE_TUNE = 3;
	const STEP_SUMMARY   = 4;

	const PENDING = 'pending';
	const RUNNING = 'running';
	const DONE    = 'done';
	const SKIPPED = 'skipped';

	/**
	 * UI step statuses.
	 *
	 * @var string[]
	 */
	const UI_STATUSES = [ self::PENDING, self::RUNNING, self::DONE, self::SKIPPED ];

	/**
	 * UI step per service step type. Unknown types are ignored; a non-`clean` decide moves to step 3.
	 *
	 * @var array<string,int>
	 */
	const MAP = [
		'preflight' => self::STEP_ANALYZE,
		'snapshot'  => self::STEP_ANALYZE,
		'baseline'  => self::STEP_ANALYZE,
		'stability' => self::STEP_ANALYZE,
		'plan'      => self::STEP_ENABLE,
		'apply'     => self::STEP_ENABLE,
		'wait_cron' => self::STEP_ENABLE,
		'check'     => self::STEP_ENABLE,
		'decide'    => self::STEP_ENABLE,
		'finalize'  => self::STEP_SUMMARY,
	];

	/**
	 * Error reasons meaning the site could not be tested, not that the test failed.
	 *
	 * @var string[]
	 */
	const COULD_NOT_TEST = [
		'credentials_invalid',
		'wp_rocket_unavailable',
		'site_unreachable',
		'site_error',
		'site_url_not_allowed',
		'site_redirected',
		'site_throttling',
		'no_targets',
		'baseline_failed',
		'target_unstable',
		'target_failed',
	];

	/**
	 * Error reason when the service could not restore the settings at the end.
	 *
	 * @var string
	 */
	const FINALIZE_FAILED = 'finalize_failed';

	/**
	 * Error reason when the service stopped the test before its Application Password expired, then restored the site.
	 *
	 * @var string
	 */
	const CREDENTIAL_DEADLINE = 'credential_deadline';

	const SCREEN_RUNNING        = 'running';
	const SCREEN_FINISHED       = 'finished';
	const SCREEN_FAILED         = 'failed';
	const SCREEN_CANCELLED      = 'cancelled';
	const SCREEN_COULD_NOT_TEST = 'could_not_test';

	/**
	 * Gives each UI step's status from the service steps.
	 *
	 * Steps never move back, and retests after a non-`clean` decide count as step 3.
	 * Once the job ends, steps 2 and 3 it never reached are skipped.
	 *
	 * @param mixed  $steps Service `steps` list; non-array items are ignored.
	 * @param string $state Service job state.
	 *
	 * @return array<int,string> Step 1-4 => pending|running|done|skipped.
	 */
	public static function ui_steps( $steps, string $state ): array {
		[ $reached, $current ] = self::reached_steps( is_array( $steps ) ? $steps : [] );

		$ended = in_array( $state, JobStore::SERVICE_FINAL_STATES, true );

		if ( $ended || self::STEP_SUMMARY === $current ) {
			// Unreached steps 2 and 3 were skipped: nothing to plan, early failure or no retest.
			return [
				self::STEP_ANALYZE   => self::DONE,
				self::STEP_ENABLE    => isset( $reached[ self::STEP_ENABLE ] ) ? self::DONE : self::SKIPPED,
				self::STEP_FINE_TUNE => isset( $reached[ self::STEP_FINE_TUNE ] ) ? self::DONE : self::SKIPPED,
				self::STEP_SUMMARY   => $ended ? self::DONE : self::RUNNING,
			];
		}

		if ( 'running' === $state ) {
			// Started, but no known step reported yet.
			$current = max( $current, self::STEP_ANALYZE );
		}

		$ui = [];

		for ( $number = self::STEP_ANALYZE; $number <= self::STEP_SUMMARY; $number++ ) {
			$ui[ $number ] = self::progress_status( $number, $current );
		}

		return $ui;
	}

	/**
	 * Keeps the four UI step statuses; missing or unknown ones become pending.
	 *
	 * @param mixed $ui_steps UI step number => status.
	 *
	 * @return array<int,string>
	 */
	public static function clean_ui_steps( $ui_steps ): array {
		$clean = [];

		for ( $number = self::STEP_ANALYZE; $number <= self::STEP_SUMMARY; $number++ ) {
			$status           = is_array( $ui_steps ) ? ( $ui_steps[ $number ] ?? null ) : null;
			$clean[ $number ] = in_array( $status, self::UI_STATUSES, true ) ? $status : self::PENDING;
		}

		return $clean;
	}

	/**
	 * Gives the screen state from the service state and error reason.
	 *
	 * @param string $service_state Service job state, empty before the first status.
	 * @param string $error         Service error reason.
	 *
	 * @return string running|finished|failed|cancelled|could_not_test.
	 */
	public static function screen_state( string $service_state, string $error ): string {
		switch ( $service_state ) {
			case 'succeeded':
				return self::SCREEN_FINISHED;
			case 'cancelled':
				return self::SCREEN_CANCELLED;
			case 'failed':
				return in_array( $error, self::COULD_NOT_TEST, true ) ? self::SCREEN_COULD_NOT_TEST : self::SCREEN_FAILED;
			default:
				return self::SCREEN_RUNNING;
		}
	}

	/**
	 * Average duration of UI steps 1 to 3. Placeholders until product provides them (#9399).
	 *
	 * @return array<int,string>
	 */
	public static function durations(): array {
		return [
			1 => __( 'About 5 minutes', 'rocket' ),
			2 => __( 'About 10 minutes', 'rocket' ),
			3 => __( 'About 10 minutes', 'rocket' ),
		];
	}

	/**
	 * Gives the UI steps the service steps reached, and the furthest one.
	 *
	 * @param array $steps Service `steps` list; non-array items and unknown types are ignored.
	 *
	 * @return array{0: array<int,bool>, 1: int} Reached UI steps, furthest UI step (0 for none).
	 */
	private static function reached_steps( array $steps ): array {
		$reached = [];
		$current = 0;

		foreach ( $steps as $step ) {
			$ui_step = self::ui_step_of( $step );

			if ( 0 === $ui_step ) {
				continue;
			}

			$reached[ $ui_step ] = true;
			$current             = max( $current, $ui_step );
		}

		return [ $reached, $current ];
	}

	/**
	 * Gives the UI step of a service step, 0 for an unknown or malformed one.
	 *
	 * @param mixed $step Service step.
	 *
	 * @return int
	 */
	private static function ui_step_of( $step ): int {
		if ( ! is_array( $step ) || ! is_string( $step['type'] ?? null ) || ! isset( self::MAP[ $step['type'] ] ) ) {
			return 0;
		}

		return 'decide' === $step['type'] && self::is_fine_tuning( $step ) ? self::STEP_FINE_TUNE : self::MAP[ $step['type'] ];
	}

	/**
	 * Gives a UI step's status while the job runs: done before the current step, pending after it.
	 *
	 * @param int $number  UI step.
	 * @param int $current Current UI step.
	 *
	 * @return string
	 */
	private static function progress_status( int $number, int $current ): string {
		if ( $number < $current ) {
			return self::DONE;
		}

		return $number === $current ? self::RUNNING : self::PENDING;
	}

	/**
	 * Checks if a done `decide` started fine-tuning: any decision but `clean`.
	 *
	 * @param array $step Service step.
	 *
	 * @return bool
	 */
	private static function is_fine_tuning( array $step ): bool {
		$decision = $step['result']['decision'] ?? null;

		return is_string( $decision ) && '' !== $decision && 'clean' !== $decision;
	}
}
