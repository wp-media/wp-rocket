<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\Optimization\RUCSS\Abilities;

/**
 * Wall-clock budget of one RUCSS fast lane call: its length, the time left to start a page, and the clock.
 *
 * The budget includes a reserve kept for the work after the last SaaS call (purge listeners, cache removal and
 * database writes run blocking inside the loop), so a page only starts while enough time is left after it. A budget
 * capped by max_execution_time below the reserve plus that minimum (20 s) can start no page at all.
 */
class TimeBudget {
	/**
	 * Time budget in seconds: default, bounds, reserve kept for the work after the last call, and the least
	 * remaining time needed to start a page.
	 */
	const DEFAULT_BUDGET = 38;
	const MIN_BUDGET     = 20;
	const MAX_BUDGET     = 55;
	const RESERVE        = 8;
	const MIN_REMAINING  = 12;

	/**
	 * Gives the time budget in seconds: filtered, clamped, and capped by max_execution_time when it is set.
	 *
	 * @return int
	 */
	public function get_seconds(): int {
		/**
		 * Filters the time budget of one RUCSS fast lane call, in seconds, reserve included. Clamped to 20-55.
		 *
		 * @since 3.25
		 *
		 * @param int $budget Time budget in seconds. Default 38.
		 * @return int
		 */
		$budget = wpm_apply_filters_typed( 'integer', 'rocket_rucss_fast_lane_time_budget', self::DEFAULT_BUDGET );
		$budget = max( self::MIN_BUDGET, min( self::MAX_BUDGET, $budget ) );
		$limit  = $this->get_max_execution_time();

		return $limit > 0 ? min( $budget, $limit ) : $budget;
	}

	/**
	 * Seconds left for a SaaS call: the budget minus the time spent since the start and the reserve.
	 *
	 * @param float $start  Start of the call, in seconds.
	 * @param int   $budget Time budget, in seconds.
	 *
	 * @return float
	 */
	public function get_remaining( float $start, int $budget ): float {
		return $budget - ( $this->now() - $start ) - self::RESERVE;
	}

	/**
	 * Whether a budget can start a page at all: it covers the reserve plus the least remaining time.
	 *
	 * @param int $budget Time budget, in seconds.
	 *
	 * @return bool
	 */
	public function is_viable( int $budget ): bool {
		return $this->can_start( (float) ( $budget - self::RESERVE ) );
	}

	/**
	 * Whether enough time is left to start a page.
	 *
	 * @param float $remaining Seconds left, from get_remaining().
	 *
	 * @return bool
	 */
	public function can_start( float $remaining ): bool {
		return $remaining >= self::MIN_REMAINING;
	}

	/**
	 * Milliseconds elapsed since a time.
	 *
	 * @param float $since Time in seconds.
	 *
	 * @return int
	 */
	public function elapsed_ms( float $since ): int {
		return (int) round( ( $this->now() - $since ) * 1000 );
	}

	/**
	 * Current time in seconds.
	 *
	 * @return float
	 */
	public function now(): float {
		return microtime( true );
	}

	/**
	 * PHP max_execution_time in seconds, 0 when unlimited.
	 *
	 * @return int
	 */
	protected function get_max_execution_time(): int {
		return (int) ini_get( 'max_execution_time' );
	}
}
