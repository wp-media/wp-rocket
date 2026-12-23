<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Subscriber;

use WP_Rocket\Admin\Options;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\Restorer;
use WP_Rocket\Engine\AutoConfig\Snapshot;
use WP_Rocket\Tests\Integration\CapTrait;
use WPMedia\PHPUnit\Integration\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Subscriber::maybe_abandon_stale
 *
 * @uses \WP_Rocket\Engine\AutoConfig\Actions
 * @uses \WP_Rocket\Engine\AutoConfig\Credentials
 * @uses \WP_Rocket\Engine\AutoConfig\JobStore
 *
 * @group AdminOnly
 * @group AutoConfig
 */
class Test_MaybeAbandonStale extends TestCase {
	use CapTrait;

	const JOB_ID = 'CONFIG--01HZX0000000000000000000AA';
	const REF    = '0f8fad5b-d9cb-469f-a165-70867728950e';

	private $method;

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

		self::setAdminCap();
		$this->clear_jobs();
		$this->method = $_SERVER['REQUEST_METHOD'] ?? null;
		wp_set_current_user( $this->factory()->user->create( [ 'role' => 'administrator' ] ) );
	}

	public function tear_down() {
		$this->clear_jobs();
		( new Options( 'wp_rocket_' ) )->delete( Snapshot::OPTION );
		wp_clear_scheduled_hook( Restorer::HOOK );

		if ( null === $this->method ) {
			unset( $_SERVER['REQUEST_METHOD'] );
		} else {
			$_SERVER['REQUEST_METHOD'] = $this->method;
		}

		wp_set_current_user( 0 );

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$job = null === $config['age'] ? null : $this->job( time() - $config['age'] );

		$options_api = new Options( 'wp_rocket_' );

		if ( isset( $config['copy'] ) ) {
			// The redirect after a restore is covered by the unit test: headers are already sent under the PHPUnit CLI.
			$_SERVER['REQUEST_METHOD'] = 'POST';
			$job['ref']                = self::REF;
			$options_api->set( 'settings', array_merge( (array) $options_api->get( 'settings', [] ), $config['settings'] ) );
			add_option(
				$options_api->get_option_name( Snapshot::OPTION ),
				[
					'ref'      => self::REF,
					'taken'    => $job['started'],
					'values'   => $config['copy'],
					'absent'   => [],
					'attempts' => 0,
					'next_try' => 0,
				],
				'',
				false
			);
		}

		if ( null !== $job ) {
			$this->store_jobs( [ $job ] );
		}

		if ( ! $config['capable'] ) {
			wp_set_current_user( $this->factory()->user->create( [ 'role' => 'editor' ] ) );
		}

		do_action( 'load-settings_page_wprocket' );

		$jobs = $this->stored_jobs();

		if ( ! $expected['written'] ) {
			$this->assertFalse( $jobs );
		} else {
			$this->assertSame( $expected['state'], $jobs[0]['state'] );

			if ( 'running' === $expected['state'] ) {
				$this->assertSame( [ $job ], $jobs );
			}
		}

		$this->assertNull( $this->lock_row(), 'No lock is left behind.' );

		if ( isset( $expected['settings'] ) ) {
			$this->assertSame( $expected['settings'], array_intersect_key( (array) $options_api->get( 'settings', [] ), $expected['settings'] ) );
			$this->assertSame( $expected['copy_kept'], null !== $options_api->get( Snapshot::OPTION, null ) );
		}
	}

	private function job( int $started ): array {
		return [
			'id'          => self::JOB_ID,
			'user_id'     => 1,
			'service_url' => 'https://service.example.com',
			'started'     => $started,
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
