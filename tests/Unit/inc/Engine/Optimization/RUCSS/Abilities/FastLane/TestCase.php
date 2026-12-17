<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Optimization\RUCSS\Abilities\FastLane;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\AutoConfig\CallerGuard;
use WP_Rocket\Engine\Common\JobManager\JobProcessor;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\FastLane;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\RowUrlResolver;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\RowWriter;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\SyncClient;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\TimeBudget;
use WP_Rocket\Engine\Optimization\RUCSS\Controller\Filesystem;
use WP_Rocket\Engine\Optimization\RUCSS\Database\Queries\UsedCSS as UsedCSS_Query;
use WP_Rocket\Engine\Optimization\RUCSS\Jobs\Manager;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared harness of the tests covering \WP_Rocket\Engine\Optimization\RUCSS\Abilities\FastLane.
 *
 * Simulates the used CSS table, the used CSS files, the SaaS client and the clock, so each data set describes
 * the starting rows and the SaaS answers, and asserts the end rows and the calls made.
 */
abstract class TestCase extends UnitTestCase {
	/**
	 * Virtual clock, in seconds; it advances by the data set "tick" on each read.
	 *
	 * @var float
	 */
	protected $clock = 1000.0;

	/**
	 * Simulated rows, keyed by "url|is_mobile".
	 *
	 * @var object[]
	 */
	protected $rows = [];

	/**
	 * Simulated used CSS files, keyed by hash.
	 *
	 * @var string[]
	 */
	protected $files = [];

	/**
	 * Requests sent to the client: url, is_mobile, config and timeout.
	 *
	 * @var array
	 */
	protected $requests = [];

	/**
	 * Row writes (create_new_job on the query, validate_and_fail and process on the Manager), in order.
	 *
	 * @var array
	 */
	protected $manager_calls = [];

	/**
	 * Row URLs read from the query, in order.
	 *
	 * @var string[]
	 */
	protected $row_reads = [];

	/**
	 * Number of Managers created.
	 *
	 * @var int
	 */
	protected $managers = 0;

	/**
	 * Data set config.
	 *
	 * @var array
	 */
	protected $scenario = [];

	/**
	 * Request parameters the Manager returns.
	 *
	 * @var array
	 */
	protected $request_param = [
		'rucss_safelist'    => [ '.keep-me' ],
		'skip_attr'         => [],
		'optimization_list' => [ 'rucss' ],
	];

	/**
	 * Builds the ability under test with every collaborator simulated.
	 *
	 * @param array $config Data set config.
	 *
	 * @return FastLane
	 */
	protected function build_fast_lane( array $config ): FastLane {
		$this->scenario = $config;
		$home           = $config['home'] ?? 'http://example.org';

		foreach ( $config['rows'] ?? [] as $row ) {
			$this->rows[ $row['url'] . '|' . (int) ( $row['is_mobile'] ?? false ) ] = (object) array_merge(
				[
					'is_mobile' => false,
					'hash'      => '',
					'job_id'    => '',
				],
				$row
			);
		}

		$this->files = $config['files'] ?? [];

		Functions\when( 'home_url' )->alias(
			static function ( $path = '' ) use ( $home ) {
				return '' === $path ? $home : $home . '/' . ltrim( $path, '/' );
			}
		);
		Functions\when( 'admin_url' )->justReturn( ( $config['site_url'] ?? $home ) . '/wp-admin/' );
		Functions\when( 'rest_get_url_prefix' )->justReturn( 'wp-json' );
		Functions\when( 'wp_parse_url' )->alias(
			static function ( $url, $component = -1 ) {
				return parse_url( $url, $component );
			}
		);
		Functions\when( 'untrailingslashit' )->alias(
			static function ( $value ) {
				return rtrim( $value, '/\\' );
			}
		);
		Functions\when( 'trailingslashit' )->alias(
			static function ( $value ) {
				return rtrim( $value, '/\\' ) . '/';
			}
		);
		Functions\when( 'url_to_postid' )->justReturn( $config['post_id'] ?? 0 );
		Functions\when( 'get_post_meta' )->justReturn( $config['excluded'] ?? '' );
		Functions\when( 'wc_get_page_id' )->alias(
			static function ( $page ) use ( $config ) {
				return $config['wc_pages'][ $page ] ?? -1;
			}
		);

		if ( array_key_exists( 'enabled', $config ) ) {
			Filters\expectApplied( 'rocket_rucss_fast_lane_enabled' )->andReturn( $config['enabled'] );
		}

		if ( array_key_exists( 'budget_filter', $config ) ) {
			Filters\expectApplied( 'rocket_rucss_fast_lane_time_budget' )->andReturn( $config['budget_filter'] );
		}

		$options = Mockery::mock( Options_Data::class );
		$options->shouldReceive( 'get' )->andReturnUsing(
			static function ( $key, $default = null ) use ( $config ) {
				return $config['options'][ $key ] ?? $default;
			}
		);

		// A PHPUnit mock: Mockery cannot mock BerlinDB's magic methods.
		$query = $this->createMock( UsedCSS_Query::class );
		$query->method( 'get_row' )->willReturnCallback(
			function ( $url, $is_mobile = false, $use_cache = true ) {
				$this->assertFalse( $use_cache, 'Rows are always read uncached.' );
				$this->row_reads[] = $url;

				return $this->rows[ $url . '|' . (int) $is_mobile ] ?? false;
			}
		);
		$query->method( 'create_new_job' )->willReturnCallback(
			function ( $url, $job_id = '', $queue_name = '', $is_mobile = false, $details = [] ) {
				$this->manager_calls[] = [ 'create_new_job', $url, $is_mobile, $details ];
				$key                   = $url . '|' . (int) $is_mobile;

				$this->assertArrayNotHasKey( $key, $this->rows, 'A row is only created when none was read.' );

				if ( isset( $this->scenario['race_winner'] ) ) {
					// A concurrent insert wins: the unique key makes this insert fail.
					$this->rows[ $key ] = (object) array_merge(
						[
							'url'       => $url,
							'is_mobile' => $is_mobile,
							'hash'      => '',
							'job_id'    => '',
						],
						$this->scenario['race_winner']
					);

					return false;
				}

				$this->rows[ $key ] = (object) [
					'url'       => $url,
					'is_mobile' => $is_mobile,
					'status'    => $details['status'] ?? 'to-submit',
					'hash'      => '',
					'job_id'    => '',
				];

				return 1;
			}
		);

		$filesystem = Mockery::mock( Filesystem::class );
		$filesystem->shouldReceive( 'get_used_css' )->andReturnUsing(
			function ( $hash ) {
				return $this->files[ $hash ] ?? '';
			}
		);

		$job_processor = Mockery::mock( JobProcessor::class );
		$job_processor->shouldReceive( 'is_paused' )->with( 'rucss' )->andReturn( $config['paused'] ?? false );

		$client    = Mockery::mock( SyncClient::class );
		$responses = $config['responses'] ?? [];
		$client->shouldReceive( 'request' )->andReturnUsing(
			function ( $url, $is_mobile, $request_config, $timeout ) use ( &$responses ) {
				$this->requests[] = [ $url, $is_mobile, $timeout ];
				$this->assertSame( $this->request_param, $request_config, 'The Manager request parameters are passed to the client.' );

				$response     = array_shift( $responses );
				$this->clock += $response['duration'] ?? 5;
				unset( $response['duration'] );

				return array_merge(
					[
						'job_details' => [],
						'code'        => 0,
						'message'     => '',
					],
					$response
				);
			}
		);

		$resolver = Mockery::mock( RowUrlResolver::class )->makePartial()->shouldAllowMockingProtectedMethods();
		$resolver->shouldReceive( 'using_permalinks' )->andReturn( $config['using_permalinks'] ?? true );

		$budget = Mockery::mock( TimeBudget::class )->makePartial()->shouldAllowMockingProtectedMethods();
		$tick = $config['tick'] ?? 0.0;
		$budget->shouldReceive( 'now' )->andReturnUsing(
			function () use ( $tick ) {
				$now          = $this->clock;
				$this->clock += $tick;

				return $now;
			}
		);
		$budget->shouldReceive( 'get_max_execution_time' )->andReturn( $config['max_execution_time'] ?? 0 );

		$fast_lane = new FastLane(
			function () {
				return $this->build_manager();
			},
			$client,
			$options,
			$job_processor,
			Mockery::mock( CallerGuard::class ),
			$resolver,
			$budget,
			new RowWriter( $query, $filesystem )
		);

		return $fast_lane;
	}

	/**
	 * Builds a Manager mock writing to the simulated rows and files the way the real one does.
	 *
	 * @return Manager
	 */
	protected function build_manager() {
		++$this->managers;

		$manager = Mockery::mock( Manager::class );
		$manager->shouldReceive( 'is_allowed' )->andReturn( $this->scenario['rucss_allowed'] ?? true );
		$manager->shouldReceive( 'set_request_param' )->andReturn( $this->request_param );
		// It resets an existing row, so rows are created with the query's create_new_job() instead.
		$manager->shouldNotReceive( 'add_url_to_the_queue' );
		$manager->shouldReceive( 'validate_and_fail' )->andReturnUsing(
			function ( $job_details, $row, $type ) {
				$this->manager_calls[] = [ 'validate_and_fail', $row->url, $type ];

				if (
					'failed' === ( $job_details['status'] ?? '' )
					|| ( isset( $job_details['contents']['shakedCSS_size'] ) && $job_details['contents']['shakedCSS_size'] < 150 )
				) {
					$this->rows[ $row->url . '|' . (int) $row->is_mobile ]->status = 'failed';
				}
			}
		);
		$manager->shouldReceive( 'process' )->andReturnUsing(
			function ( $job_details, $row, $type ) {
				$this->manager_calls[] = [ 'process', $row->url, $type ];
				$key                   = $row->url . '|' . (int) $row->is_mobile;

				if ( 'failed' === $this->rows[ $key ]->status ) {
					return;
				}

				if ( ! empty( $this->scenario['write_fails'] ) ) {
					$this->rows[ $key ]->status = 'failed';

					return;
				}

				$hash                       = md5( $job_details['contents']['shakedCSS'] );
				$this->files[ $hash ]       = $job_details['contents']['shakedCSS'];
				$this->rows[ $key ]->status = 'completed';
				$this->rows[ $key ]->hash   = $hash;
			}
		);

		return $manager;
	}

	/**
	 * Gives the status of every simulated row, keyed by "url|is_mobile".
	 *
	 * @return array
	 */
	protected function row_statuses(): array {
		return array_map(
			static function ( $row ) {
				return $row->status . ( '' !== $row->job_id ? ' ' . $row->job_id : '' );
			},
			$this->rows
		);
	}

	/**
	 * Removes elapsed_ms from the pages after checking it is an integer.
	 *
	 * @param array $pages Pages of the output.
	 *
	 * @return array
	 */
	protected function strip_elapsed( array $pages ): array {
		foreach ( $pages as $index => $page ) {
			$this->assertIsInt( $page['elapsed_ms'] );
			$this->assertContains( $page['reason'], FastLane::REASONS, 'The reason comes from the closed list.' );
			unset( $pages[ $index ]['elapsed_ms'] );
		}

		return $pages;
	}
}
