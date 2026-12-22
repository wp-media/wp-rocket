<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\SaveAction;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\Restorer;
use WP_Rocket\Engine\AutoConfig\SaveAction;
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
 * - 'stored': the settings option before Save.
 * - 'rejected': keys sent.
 * - 'mark_saved': mark_saved() answers per run, the last one repeating (default true).
 * - 'runs': how many times Save is called (default 1).
 * - 'settle': what Restorer::settle() answers (default done).
 * - 'restored': the values the restore puts back before Save writes.
 *
 * Its 'expected' can hold 'settles', the number of Restorer::settle() calls.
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

		$this->settings = $config['stored'] ?? [];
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
		$options->shouldReceive( 'get' )->with( 'settings', [] )->andReturnUsing(
			function () {
				return $this->settings;
			}
		);
		$options->shouldReceive( 'set' )->with( 'settings', Mockery::type( 'array' ) )->andReturnUsing(
			function ( $name, $value ) {
				// A REST write: the settings page sanitizer does not run.
				$this->writes[] = $value;
				$this->settings = $value;
			}
		);

		$restorer = Mockery::mock( Restorer::class );
		$settle   = $restorer->shouldReceive( 'settle' )->andReturnUsing(
			function () use ( $config ) {
				$this->settings = array_merge( $this->settings, $config['restored'] ?? [] );

				return $config['settle'] ?? Restorer::DONE;
			}
		);

		if ( isset( $expected['settles'] ) ) {
			$settle->times( $expected['settles'] );
		}

		$action = new SaveAction( $store, $options, $restorer );

		$answer = [];

		for ( $run = 0; $run < ( $config['runs'] ?? 1 ); $run++ ) {
			$answer = $action->save( $config['job_id'] ?? self::ID, $config['rejected'] ?? [] );
		}

		$this->assertSame( $expected['success'], $answer['success'] );
		$this->assertSame( $expected['code'], $answer['code'] );
		$this->assertSame( $expected['changed'], $answer['changed'] );
		$this->assertCount( $expected['writes'], $this->writes );

		if ( isset( $expected['settings'] ) ) {
			$this->assertSame( $expected['settings'], $this->settings );
		}
	}
}
