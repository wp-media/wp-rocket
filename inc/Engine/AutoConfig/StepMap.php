<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

/**
 * Translates the steps of a service job into the four steps shown to the customer, and the way the job ended into a
 * screen state. It is the only place that knows the service's step names.
 *
 * UI steps: 1 Analyze the website, 2 Enable and analyze settings, 3 Fine-tune settings, 4 Summary.
 */
class StepMap {
	const PENDING = 'pending';
	const RUNNING = 'running';
	const DONE    = 'done';
	const SKIPPED = 'skipped';

	/**
	 * Every value a UI step can have.
	 *
	 * @var string[]
	 */
	const UI_STATUSES = [ self::PENDING, self::RUNNING, self::DONE, self::SKIPPED ];

	/**
	 * UI step of each service step type. A `decide` whose decision is not `clean` moves to UI step 3, see ui_steps().
	 * A type missing here is ignored.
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
	 * Job error reasons that mean the site could not be tested at all, rather than the test failing.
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
	 * Gives the status of each UI step from the service's step list.
	 *
	 * The furthest UI step reached is in progress, the ones before it are done and the ones after it pending. UI steps
	 * never move back: once a `decide` was not `clean`, the retests that follow belong to UI step 3. Once `finalize` is
	 * reached or the service state is final, steps 2 and 3 are done when the job reached them and skipped otherwise,
	 * and step 4 runs until the service state is final.
	 *
	 * @param mixed  $steps The service's `steps` list. Anything that is not a list of arrays is ignored.
	 * @param string $state The service's job state.
	 *
	 * @return array<int,string> UI step number (1 to 4) => pending, running, done or skipped.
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
			// Steps 2 and 3 the job never reached were skipped: nothing to plan (short-circuit, early failure), or no retest.
			return [
				1 => self::DONE,
				2 => isset( $reached[2] ) ? self::DONE : self::SKIPPED,
				3 => isset( $reached[3] ) ? self::DONE : self::SKIPPED,
				4 => $ended ? self::DONE : self::RUNNING,
			];
		}

		if ( 'running' === $state ) {
			// The service has started but reported no step this plugin knows yet.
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
	 * Gives the screen state of a job from the service's state and error reason.
	 *
	 * @param string $service_state The service's job state, empty while the job has no status yet.
	 * @param string $error         The service's error reason, set when the job failed.
	 *
	 * @return string running, finished, failed, cancelled or could_not_test.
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
	 * Gives the average duration shown next to UI steps 1 to 3.
	 *
	 * Placeholders until product provides the real averages (open question on #9399).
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
	 * Checks if a `decide` step started the fine-tuning: any decision other than `clean` (split, disable, a half).
	 * A `decide` without a decision yet (not done) does not.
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
