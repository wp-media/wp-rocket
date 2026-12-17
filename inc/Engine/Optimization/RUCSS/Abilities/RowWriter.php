<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\Optimization\RUCSS\Abilities;

use WP_Rocket\Engine\Optimization\RUCSS\Controller\Filesystem;
use WP_Rocket\Engine\Optimization\RUCSS\Database\Queries\UsedCSS as UsedCSS_Query;
use WP_Rocket\Engine\Optimization\RUCSS\Jobs\Manager;

/**
 * Stores the SaaS answer of a RUCSS fast lane page in the used CSS table, through a fresh RUCSS Manager, the way
 * the background lane does: validate_and_fail() then process().
 *
 * Rows owned by the background lane (pending, in-progress, completed, failed) are never downgraded or reset: a row
 * is only created, with the query's create_new_job() (never Manager::add_url_to_the_queue(), which resets an
 * existing row), once a usable answer came back. On success it fires rocket_preload_unlock_url and
 * rocket_saas_complete_job_status, as the background status check does, but not rocket_saas_check_job_status_end,
 * which marks the end of a cron batch.
 */
class RowWriter {
	/**
	 * SaaS codes the background lane keeps as failed instead of retrying (StrategyFactory to JobSetFail).
	 *
	 * 401 is the code of the page fetch (basic auth, WAF) here: SyncResponseParser maps only an HTTP 401 or a
	 * top-level 401/403 code to no_licence, which never writes a row. A 403 is retried by the background lane, so
	 * it is left out.
	 */
	const FAIL_CODES = [ 500, 422, 404, 401 ];

	/**
	 * Default minimum size of a used CSS result, the one Manager::validate_and_fail() applies.
	 */
	const MIN_SIZE = 150;

	/**
	 * Used CSS query instance.
	 *
	 * @var UsedCSS_Query
	 */
	private $query;

	/**
	 * Used CSS filesystem instance.
	 *
	 * @var Filesystem
	 */
	private $filesystem;

	/**
	 * Constructor.
	 *
	 * @param UsedCSS_Query $query      Used CSS query instance.
	 * @param Filesystem    $filesystem Used CSS filesystem instance.
	 */
	public function __construct( UsedCSS_Query $query, Filesystem $filesystem ) {
		$this->query      = $query;
		$this->filesystem = $filesystem;
	}

	/**
	 * Reads a row, bypassing the query cache.
	 *
	 * @param string $row_url Row URL.
	 * @param bool   $mobile  Whether the mobile row is read.
	 *
	 * @return object|false
	 */
	public function get_row( string $row_url, bool $mobile ) {
		return $this->query->get_row( $row_url, $mobile, false );
	}

	/**
	 * Whether a row is completed and its used CSS file exists.
	 *
	 * @param object|false $row Used CSS row.
	 *
	 * @return bool
	 */
	public function is_applied( $row ): bool {
		return is_object( $row )
			&& 'completed' === $row->status
			&& ! empty( $row->hash )
			&& '' !== $this->filesystem->get_used_css( (string) $row->hash );
	}

	/**
	 * Stores a successful build through the Manager, as the background status check does.
	 *
	 * @param Manager $manager     Fresh RUCSS Manager.
	 * @param string  $row_url     Row URL.
	 * @param bool    $mobile      Whether the mobile version is built.
	 * @param array   $job_details Normalised job details.
	 *
	 * @return string Empty when applied, else the reason it failed: css_too_small or write_failed.
	 */
	public function store_success( Manager $manager, string $row_url, bool $mobile, array $job_details ): string {
		if ( (int) $job_details['contents']['shakedCSS_size'] < $this->get_min_size() ) {
			$this->store_failure( $manager, $row_url, $mobile, $job_details, true );

			return 'css_too_small';
		}

		$row = $this->get_row( $row_url, $mobile );

		if ( ! is_object( $row ) ) {
			// Created in progress so the cron never submits it in between; a concurrent insert wins and is completed.
			$this->query->create_new_job( $row_url, '', '', $mobile, [ 'status' => 'in-progress' ] );
			$row = $this->get_row( $row_url, $mobile );
		}

		if ( ! is_object( $row ) ) {
			return 'write_failed';
		}

		$manager->validate_and_fail( $job_details, $row, 'rucss' );
		$manager->process( $job_details, $row, 'rucss' );

		if ( ! $this->is_applied( $this->get_row( $row_url, $mobile ) ) ) {
			return 'write_failed';
		}

		$this->complete( $row->url, $job_details );

		return '';
	}

	/**
	 * Marks the row of an answer without used CSS failed, as the background lane does for an empty result (its
	 * size is below the minimum), under the same rule as a result below the minimum size.
	 *
	 * @param Manager $manager     Fresh RUCSS Manager.
	 * @param string  $row_url     Row URL.
	 * @param bool    $mobile      Whether the mobile version is built.
	 * @param array   $job_details Normalised job details, without contents.
	 *
	 * @return void
	 */
	public function store_no_css( Manager $manager, string $row_url, bool $mobile, array $job_details ): void {
		$job_details['contents'] = [
			'shakedCSS'      => '',
			'shakedCSS_size' => 0,
		];

		$this->store_failure( $manager, $row_url, $mobile, $job_details, true );
	}

	/**
	 * Marks the row failed, only where the background lane would, and never over a row it owns.
	 *
	 * A SaaS failure is written only for the codes the background lane does not retry; a result below the minimum
	 * size always is. Only a missing row (created for it) or a to-submit row is written. The row is read uncached
	 * right before the write, and when a concurrent insert wins the creation, its row is left untouched.
	 *
	 * @param Manager $manager     Fresh RUCSS Manager.
	 * @param string  $row_url     Row URL.
	 * @param bool    $mobile      Whether the mobile version is built.
	 * @param array   $job_details Normalised job details.
	 * @param bool    $too_small   Whether the used CSS is below the minimum size.
	 *
	 * @return void
	 */
	public function store_failure( Manager $manager, string $row_url, bool $mobile, array $job_details, bool $too_small = false ): void {
		if ( ! $too_small && ! in_array( (int) $job_details['code'], self::FAIL_CODES, true ) ) {
			return;
		}

		$row = $this->get_row( $row_url, $mobile );

		if ( ! is_object( $row ) ) {
			$row = $this->create_row( $row_url, $mobile );
		}

		if ( ! is_object( $row ) || 'to-submit' !== $row->status ) {
			return;
		}

		$manager->validate_and_fail( $job_details, $row, 'rucss' );
	}

	/**
	 * Creates a to-submit row, never resetting an existing one.
	 *
	 * @param string $row_url Row URL.
	 * @param bool   $mobile  Whether the mobile row is created.
	 *
	 * @return object|false The created row, false when the insert failed (a concurrent insert won).
	 */
	private function create_row( string $row_url, bool $mobile ) {
		if ( ! $this->query->create_new_job( $row_url, '', '', $mobile ) ) {
			return false;
		}

		return $this->get_row( $row_url, $mobile );
	}

	/**
	 * Gives the minimum size of a used CSS result: the rocket_min_rucss_size filter, documented in
	 * Manager::validate_and_fail(), with the same default (a unit test guards it).
	 *
	 * @return int
	 */
	private function get_min_size(): int {
		return wpm_apply_filters_typed( 'integer', 'rocket_min_rucss_size', self::MIN_SIZE );
	}

	/**
	 * Fires the hooks the background status check fires once a job is completed.
	 *
	 * Both fire only once process() stored the completed row and its file, so listeners read the final state; the
	 * background lane unlocks the preload URL just before process() instead.
	 *
	 * @param string $url         Row URL.
	 * @param array  $job_details Normalised job details.
	 *
	 * @return void
	 */
	private function complete( string $url, array $job_details ): void {
		/**
		 * Unlock preload URL.
		 *
		 * @param string $url URL to unlock
		 */
		do_action( 'rocket_preload_unlock_url', $url );

		/**
		 * Fires after successfully processing the SaaS jobs.
		 *
		 * @param string $url Optimized Url.
		 * @param array  $job_details Result of the request to get the job status from SaaS.
		 */
		rocket_do_action_and_deprecated(
			'rocket_saas_complete_job_status',
			[ $url, $job_details ],
			'3.16',
			'rocket_rucss_complete_job_status'
		);
	}
}
