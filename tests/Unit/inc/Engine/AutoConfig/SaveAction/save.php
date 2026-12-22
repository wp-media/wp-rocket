<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\SaveAction;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\Restorer;
use WP_Rocket\Engine\AutoConfig\SaveAction;
use WP_Rocket\Engine\AutoConfig\Snapshot;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\SaveAction::save
 *
 * A scenario 'config' can hold:
 * - 'job_id': id sent (default the id of the job).
 * - 'known': false when the store has no such job.
 * - 'rows': the settings rows of the job.
 * - 'saveable': is_saveable() answers in order, the last one repeating.
 * - 'lock': whether the lock is taken (default true).
 * - 'stored': the settings option before Save (null when missing).
 * - 'write': what Restorer::write() answers (default ok); the values are stored only when it is ok.
 * - 'rejected': keys sent.
 * - 'mark_saved': mark_saved() answers per run, the last one repeating (default true).
 * - 'runs': how many times Save is called (default 1).
 * - 'settle': what Restorer::settle() answers (default done).
 * - 'restored': the values the restore puts back before Save writes.
 * - 'next_try_in': seconds until the next restore try of the kept copy, when there is a copy.
 *
 * Its 'expected' can hold 'settles', the number of Restorer::settle() calls, and 'retry_after', the wait the answer
 * gives (within a few seconds, the test reading the clock). 'writes' counts the Restorer::write() calls:
 * Save never writes the row itself.
 *
 * @group AutoConfig
 */
class Test_Save extends TestCase {
	const ID = 'CONFIG--01HZX0000000000000000000AA';

	private $settings;
	private $writes;

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		Functions\when( '__' )->returnArg();
		Functions\when( 'wp_cache_delete' )->justReturn( true );

		$this->settings = array_key_exists( 'stored', $config ) ? $config['stored'] : [];
		$this->writes   = [];

		$job        = [
			'id'            => self::ID,
			'state'         => 'final',
			'service_state' => 'succeeded',
			'saved'         => false,
			'settings'      => $config['rows'] ?? [],
		];
		$saveable   = $config['saveable'] ?? [ true ];
		$mark_saved = $config['mark_saved'] ?? [ true ];
		$calls      = 0;
		$marks      = 0;

		$store = Mockery::mock( JobStore::class );
		$store->shouldReceive( 'get' )->andReturn( ( $config['known'] ?? true ) ? $job : null );
		$store->shouldReceive( 'all' )->andReturn( [ $job ] );
		$store->shouldReceive( 'is_saveable' )->andReturnUsing(
			function () use ( $saveable, &$calls ) {
				return $saveable[ min( $calls++, count( $saveable ) - 1 ) ];
			}
		);
		$store->shouldReceive( 'lock' )->andReturn( $config['lock'] ?? true );
		$store->shouldReceive( 'unlock' )->times( $expected['unlocks'] );
		$store->shouldReceive( 'mark_saved' )->times( $expected['marks'] )->andReturnUsing(
			function () use ( $mark_saved, &$marks ) {
				return $mark_saved[ min( $marks++, count( $mark_saved ) - 1 ) ];
			}
		);

		$options = Mockery::mock( Options::class );
		$options->shouldReceive( 'get_option_name' )->with( 'settings' )->andReturn( 'wp_rocket_settings' );
		$options->shouldReceive( 'get' )->with( 'settings', null )->andReturnUsing(
			function () {
				return $this->settings;
			}
		);
		$options->shouldReceive( 'set' )->never();

		$restorer = Mockery::mock( Restorer::class );
		$restorer->shouldReceive( 'write' )->andReturnUsing(
			function ( $values ) use ( $config ) {
				$result         = $config['write'] ?? [ 'ok' => true, 'changed' => true, 'exact' => true ];
				$this->writes[] = $values;

				if ( $result['ok'] ) {
					$this->settings = array_merge( $this->settings, $values );
				}

				return $result;
			}
		);
		$settle   = $restorer->shouldReceive( 'settle' )->andReturnUsing(
			function () use ( $config ) {
				if ( isset( $config['restored'] ) ) {
					$this->settings = array_merge( $this->settings, $config['restored'] );
				}

				return $config['settle'] ?? Restorer::DONE;
			}
		);

		if ( isset( $expected['settles'] ) ) {
			$settle->times( $expected['settles'] );
		}

		$snapshot = Mockery::mock( Snapshot::class );
		$snapshot->shouldReceive( 'get' )->andReturn(
			isset( $config['next_try_in'] ) ? [ 'next_try' => time() + $config['next_try_in'] ] : null
		);

		$action = new SaveAction( $store, $options, $restorer, $snapshot );

		$answer = [];

		for ( $run = 0; $run < ( $config['runs'] ?? 1 ); $run++ ) {
			$answer = $action->save( $config['job_id'] ?? self::ID, $config['rejected'] ?? [] );
		}

		$this->assertSame( $expected['success'], $answer['success'] );
		$this->assertSame( $expected['code'], $answer['code'] );
		$this->assertSame( $expected['changed'], $answer['changed'] );
		$this->assertCount( $expected['writes'], $this->writes );

		if ( isset( $expected['retry_after'] ) ) {
			$this->assertGreaterThan( $expected['retry_after'] - 5, $answer['retry_after'] );
			$this->assertLessThanOrEqual( $expected['retry_after'], $answer['retry_after'] );
		} else {
			$this->assertArrayNotHasKey( 'retry_after', $answer );
		}

		if ( isset( $expected['written'] ) ) {
			$this->assertSame( $expected['written'], $this->writes );
		}

		if ( array_key_exists( 'settings', $expected ) ) {
			$this->assertSame( $expected['settings'], $this->settings );
		}
	}
}
