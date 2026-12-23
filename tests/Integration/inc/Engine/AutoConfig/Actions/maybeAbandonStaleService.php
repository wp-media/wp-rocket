<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Actions;

use Mockery;
use WP_Error;
use WP_Rocket\Admin\Options;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\Abilities\Options\AllowedOptions;
use WP_Rocket\Engine\AutoConfig\Actions;
use WP_Rocket\Engine\AutoConfig\Client;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Engine\AutoConfig\ContextBuilder;
use WP_Rocket\Engine\AutoConfig\Credentials;
use WP_Rocket\Engine\AutoConfig\InputParser;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\OptionList;
use WP_Rocket\Engine\AutoConfig\ContentPages;
use WP_Rocket\Engine\AutoConfig\MenuPages;
use WP_Rocket\Engine\AutoConfig\PageResolver;
use WP_Rocket\Engine\AutoConfig\PlainLinks;
use WP_Rocket\Engine\AutoConfig\PluginPages;
use WP_Rocket\Engine\AutoConfig\Restorer;
use WP_Rocket\Engine\AutoConfig\Snapshot;
use WP_Rocket\Engine\AutoConfig\TargetSelector;
use WP_Rocket\Tests\Integration\CapTrait;
use WPMedia\PHPUnit\Integration\HttpRequestTrait;
use WPMedia\PHPUnit\Integration\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Actions::maybe_abandon_stale when the service is asked first
 *
 * A job older than an hour is settled with what the service answers: a finished job becomes final, any other answer
 * (still running, not found, an error, no answer) leaves it to be abandoned.
 *
 * A scenario 'config' can hold: 'id' (the id of the stored job, the test job by default) and 'http' (the 'status' and
 * 'body' of the service answer, or an 'error' message, null when no call is expected). Its 'expected' holds the 'state' kept
 * for the job, the number of 'requests' made to the service and the number of times the password was revoked ('revokes').
 *
 * @uses \WP_Rocket\Engine\AutoConfig\Client
 * @uses \WP_Rocket\Engine\AutoConfig\ClientResult
 * @uses \WP_Rocket\Engine\AutoConfig\InputParser
 * @uses \WP_Rocket\Engine\AutoConfig\JobStore
 *
 * @group AdminOnly
 * @group AutoConfig
 */
class Test_MaybeAbandonStaleService extends TestCase {
	use CapTrait;
	use HttpRequestTrait;

	const SERVICE = 'https://service.example.com';
	const JOB_ID  = 'CONFIG--01HZX0000000000000000000AA';
	const URL     = 'https://service.example.com/jobs/CONFIG--01HZX0000000000000000000AA';
	const EMAIL   = 'owner@example.com';
	const REF     = '0f8fad5b-d9cb-469f-a165-70867728950e';

	/**
	 * Number of times the password was revoked.
	 *
	 * @var int
	 */
	private $revokes = 0;

	/**
	 * Number of writes of the settings row the database refused.
	 *
	 * @var int
	 */
	private $failed_writes = 0;

	/**
	 * @var Actions
	 */
	private $actions;

	/**
	 * @var Options
	 */
	private $options_api;

	public static function set_up_before_class() {
		parent::set_up_before_class();

		self::hasAdminCapBeforeClass();
	}

	public static function tear_down_after_class() {
		self::resetAdminCap();

		parent::tear_down_after_class();
	}

	public function set_up() {
		parent::set_up();

		$this->setup_http();
		self::setAdminCap();
		$this->clear_jobs();

		$this->revokes       = 0;
		$this->failed_writes = 0;

		// A license set in the environment wins over the options object: the pre-filters win over both.
		add_filter(
			'pre_get_rocket_option_consumer_email',
			function () {
				return self::EMAIL;
			}
		);

		$config = Mockery::mock( Config::class );
		$config->shouldReceive( 'get_url' )->andReturn( self::SERVICE );
		$config->shouldReceive( 'allow_host' )->andReturnArg( 0 );
		$config->shouldReceive( 'allow_port' )->andReturnArg( 0 );

		$credentials = Mockery::mock( Credentials::class );
		$credentials->shouldReceive( 'revoke' )->andReturnUsing(
			function () {
				++$this->revokes;
			}
		);

		$options = new Options_Data( [ 'consumer_email' => self::EMAIL ] );

		$this->options_api = new Options( 'wp_rocket_' );
		$this->options_api->delete( Snapshot::OPTION );

		$store         = new JobStore();
		$snapshot      = new Snapshot( $this->options_api, new AllowedOptions() );
		$parser        = new InputParser();
		$this->actions = new Actions(
			$config,
			$credentials,
			new Client( $config, $options ),
			$store,
			Mockery::mock( OptionList::class ),
			$this->make_selector( $parser ),
			new ContextBuilder(),
			$snapshot,
			new Restorer( $this->options_api, $store, $snapshot )
		);
	}

	/**
	 * Builds a target selector with its collaborators.
	 *
	 * @param InputParser $parser Input parser.
	 *
	 * @return TargetSelector
	 */
	private function make_selector( InputParser $parser ): TargetSelector {
		$resolver = new PageResolver( $parser );
		$plugins  = new PluginPages( $resolver );

		return new TargetSelector(
			$resolver,
			$plugins,
			new ContentPages( $resolver, $plugins ),
			new MenuPages( $resolver, new PlainLinks( $parser, $resolver ) )
		);
	}

	public function tear_down() {
		global $wpdb;

		$this->clear_jobs();
		$this->options_api->delete( Snapshot::OPTION );
		remove_filter( 'query', [ $this, 'fail_settings_update' ] );
		$wpdb->suppress_errors( false );
		wp_clear_scheduled_hook( Restorer::HOOK );
		$this->tear_down_http();

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$job = $this->job( $config['id'] ?? self::JOB_ID );

		if ( isset( $config['copy'] ) ) {
			$job['ref'] = self::REF;
			$this->options_api->set( 'settings', array_merge( (array) $this->options_api->get( 'settings', [] ), $config['settings'] ) );
			add_option(
				$this->options_api->get_option_name( Snapshot::OPTION ),
				[
					'ref'      => self::REF,
					'taken'    => $job['started'],
					'values'   => $config['copy'],
					'absent'   => $config['absent'] ?? [],
					'attempts' => 0,
					'next_try' => 0,
				],
				'',
				false
			);
		}

		$this->store_jobs( [ $job ] );

		$event = time() + HOUR_IN_SECONDS;

		if ( ! isset( $config['copy'] ) ) {
			// Without a copy no lock is taken, so the event is left alone: a Start running at once may just have set it.
			wp_schedule_single_event( $event, Restorer::HOOK );
		}

		$this->config = [ 'http' => $this->mocked_http( $config['http'] ?? null ) ];

		if ( ! empty( $config['fails'] ) ) {
			$GLOBALS['wpdb']->suppress_errors( true );
			add_filter( 'query', [ $this, 'fail_settings_update' ] );
		}

		$changed = $this->actions->maybe_abandon_stale();

		remove_filter( 'query', [ $this, 'fail_settings_update' ] );

		$jobs = $this->stored_jobs();

		if ( ! empty( $config['fails'] ) ) {
			$copy = $this->options_api->get( Snapshot::OPTION, null );

			$this->assertSame( $expected['failed_writes'], $this->failed_writes, 'One write per request.' );
			$this->assertSame( $expected['attempts'], $copy['attempts'] );
			$this->assertSame( $copy['next_try'], wp_next_scheduled( Restorer::HOOK ), 'The retry waits for its time.' );
		} elseif ( isset( $config['copy'] ) ) {
			$settings = (array) $this->options_api->get( 'settings', [] );

			$this->assertSame( $expected['changed'], $changed );
			$this->assertSame( $expected['settings'], array_intersect_key( $settings, $expected['settings'] ) );
			$this->assertSame( $expected['plugin_restored'], $jobs[0]['plugin_restored'] );

			foreach ( $expected['missing'] ?? [] as $key ) {
				$this->assertArrayNotHasKey( $key, $settings );
			}
			$this->assertNull( $this->options_api->get( Snapshot::OPTION, null ), 'The copy is deleted.' );
			$this->assertFalse( wp_next_scheduled( Restorer::HOOK ), 'No restore event is left.' );
		} else {
			$this->assertSame( $event, wp_next_scheduled( Restorer::HOOK ), 'The restore event is left alone.' );
		}

		$this->assertSame( $expected['state'], $jobs[0]['state'] );
		$this->assertCount( $expected['requests'], $this->get_http_requests() );
		$this->assertSame( $expected['revokes'], $this->revokes );

		if ( isset( $expected['outcome'] ) ) {
			$this->assertSame( $expected['outcome'], $jobs[0]['summary']['outcome'] );
		}

		$this->assertNull( $this->lock_row(), 'No lock is left behind.' );
	}

	/**
	 * Breaks the writes of the settings row and counts them, as a database failure would.
	 *
	 * @param string $query SQL query.
	 *
	 * @return string
	 */
	public function fail_settings_update( $query ) {
		global $wpdb;

		if ( 0 === strpos( $query, "UPDATE `{$wpdb->options}`" ) && false !== strpos( $query, "'wp_rocket_settings'" ) ) {
			++$this->failed_writes;

			return "UPDATE `{$wpdb->prefix}rocket_no_such_table` SET a = 1";
		}

		return $query;
	}

	/**
	 * Builds the mocked answer of the service for the job of the test.
	 *
	 * @param array|null $http 'status' and 'body' of the answer, or an 'error' message. Null when no call is expected.
	 *
	 * @return array
	 */
	private function mocked_http( $http ): array {
		if ( null === $http ) {
			return [];
		}

		if ( isset( $http['error'] ) ) {
			return [ self::URL => new WP_Error( 'http_request_failed', $http['error'] ) ];
		}

		return [
			self::URL => [
				'headers'  => [],
				'body'     => wp_json_encode( $http['body'] ),
				'response' => [
					'code'    => $http['status'],
					'message' => '',
				],
				'cookies'  => [],
			],
		];
	}

	/**
	 * Builds a running job started two hours ago.
	 *
	 * @param string $id Job id, empty for a job the service never started.
	 *
	 * @return array
	 */
	private function job( string $id ): array {
		return [
			'id'          => $id,
			'user_id'     => 1,
			'service_url' => self::SERVICE,
			'started'     => time() - 2 * HOUR_IN_SECONDS,
			'state'       => JobStore::RUNNING,
			'step'        => '',
			'error'       => '',
			'summary'     => null,
		];
	}

	// The plugin option functions are discouraged in plugin code; here they read and write what the code under test saved. One targeted ignore each.

	private function stored_jobs() {
		return get_option( JobStore::OPTION ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}

	private function store_jobs( array $jobs ) {
		update_option( JobStore::OPTION, $jobs, false ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}

	private function clear_jobs() {
		delete_option( JobStore::OPTION ); // @phpstan-ignore custom.rules.discourageOptionUsage
		delete_option( JobStore::LOCK ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}

	private function lock_row() {
		global $wpdb;

		return $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", JobStore::LOCK ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
