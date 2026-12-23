<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\RestoreSubscriber;

use WP_Rocket\Admin\Options;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\Restorer;
use WP_Rocket\Engine\AutoConfig\Snapshot;
use WP_Rocket\Tests\Integration\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\RestoreSubscriber::deactivate
 *
 * A scenario 'config' holds the 'state' of the stored job and the 'copy' kept for it; its 'expected' holds the
 * 'state' of the job after deactivation. The settings row is never written and the copy is kept for reactivation.
 *
 * @uses \WP_Rocket\Engine\AutoConfig\Actions
 * @uses \WP_Rocket\Engine\AutoConfig\JobStore
 *
 * @group AutoConfig
 */
class Test_Deactivate extends TestCase {
	const JOB_ID = 'CONFIG--01HZX0000000000000000000AA';
	const REF    = '0f8fad5b-d9cb-469f-a165-70867728950e';

	private $options_api;
	private $writes;

	public function set_up() {
		parent::set_up();

		$this->options_api = new Options( 'wp_rocket_' );
		$this->writes      = 0;
		$this->clear();
	}

	public function tear_down() {
		remove_action( 'update_option_wp_rocket_settings', [ $this, 'count_write' ] );
		$this->clear();

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		update_option( // @phpstan-ignore custom.rules.discourageOptionUsage
			JobStore::OPTION,
			[
				[
					'id'          => self::JOB_ID,
					'user_id'     => 1,
					'service_url' => 'https://service.example.com',
					'started'     => time() - 60,
					'state'       => $config['state'],
					'ref'         => self::REF,
				],
			],
			false
		);
		add_option(
			$this->options_api->get_option_name( Snapshot::OPTION ),
			[
				'ref'      => self::REF,
				'taken'    => time() - 60,
				'values'   => $config['copy'],
				'absent'   => [],
				'attempts' => 0,
				'next_try' => 0,
			],
			'',
			false
		);
		wp_schedule_single_event( time() + HOUR_IN_SECONDS, Restorer::HOOK );
		add_action( 'update_option_wp_rocket_settings', [ $this, 'count_write' ] );

		apply_filters( 'rocket_container', null )->get( 'auto_config_restore_subscriber' )->deactivate();

		$jobs = get_option( JobStore::OPTION ); // @phpstan-ignore custom.rules.discourageOptionUsage

		$this->assertSame( $expected['state'], $jobs[0]['state'] );
		$this->assertSame( 0, $this->writes, 'No setting is written.' );
		$this->assertSame( $config['copy'], $this->options_api->get( Snapshot::OPTION )['values'], 'The copy is kept.' );
		$this->assertFalse( wp_next_scheduled( Restorer::HOOK ), 'The event is dropped.' );
		$this->assertFalse( get_option( JobStore::LOCK ), 'No lock is left behind.' ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}

	/**
	 * Counts a write of the settings row.
	 */
	public function count_write() {
		++$this->writes;
	}

	/**
	 * Deletes the jobs, the lock, the copy and the event.
	 */
	private function clear() {
		delete_option( JobStore::OPTION ); // @phpstan-ignore custom.rules.discourageOptionUsage
		delete_option( JobStore::LOCK ); // @phpstan-ignore custom.rules.discourageOptionUsage
		$this->options_api->delete( Snapshot::OPTION );
		wp_clear_scheduled_hook( Restorer::HOOK );
	}
}
