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
		'preflight' => 1,
		'snapshot'  => 1,
		'baseline'  => 1,
		'stability' => 1,
		'plan'      => 2,
		'apply'     => 2,
		'wait_cron' => 2,
		'check'     => 2,
		'decide'    => 2,
		'finalize'  => 4,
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
		if ( ! is_array( $steps ) ) {
			$steps = [];
		}

		$reached = [];
		$current = 0;

		foreach ( $steps as $step ) {
			if ( ! is_array( $step ) || ! isset( $step['type'] ) || ! is_string( $step['type'] ) || ! isset( self::MAP[ $step['type'] ] ) ) {
				continue;
			}

			$ui_step = self::MAP[ $step['type'] ];

			if ( 'decide' === $step['type'] && self::is_fine_tuning( $step ) ) {
				$ui_step = 3;
			}

			$reached[ $ui_step ] = true;
			$current             = max( $current, $ui_step );
		}

		$ended = in_array( $state, JobStore::SERVICE_FINAL_STATES, true );
		$ui    = [];

		if ( $ended || 4 === $current ) {
			// Unreached steps 2 and 3 were skipped: nothing to plan, early failure or no retest.
			return [
				1 => self::DONE,
				2 => isset( $reached[2] ) ? self::DONE : self::SKIPPED,
				3 => isset( $reached[3] ) ? self::DONE : self::SKIPPED,
				4 => $ended ? self::DONE : self::RUNNING,
			];
		}

		if ( 'running' === $state ) {
			// Started, but no known step reported yet.
			$current = max( $current, 1 );
		}

		for ( $number = 1; $number <= 4; $number++ ) {
			if ( $number < $current ) {
				$ui[ $number ] = self::DONE;
			} elseif ( $number === $current ) {
				$ui[ $number ] = self::RUNNING;
			} else {
				$ui[ $number ] = self::PENDING;
			}
		}

		return $ui;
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
