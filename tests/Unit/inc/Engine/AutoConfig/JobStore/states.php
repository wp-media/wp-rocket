<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

use Brain\Monkey\Functions;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering the state machine of \WP_Rocket\Engine\AutoConfig\JobStore
 *
 * @group AutoConfig
 */
class TestStates extends TestCase {
	const ID_1 = 'CONFIG--01HZX0000000000000000000AA';
	const ID_2 = 'CONFIG--01HZX0000000000000000000BB';
	const URL  = 'https://service.example.com';

	private $store;
	private $saved;
	private $writes;
	private $autoload;

	public function set_up() {
		parent::set_up();

		if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
			define( 'HOUR_IN_SECONDS', 3600 );
		}

		$this->saved    = [];
		$this->writes   = 0;
		$this->autoload = null;

		Functions\when( 'wp_cache_delete' )->justReturn( true );
		Functions\when( 'get_option' )->alias(
			function ( $name, $default = false ) {
				return array_key_exists( $name, $this->saved ) ? $this->saved[ $name ] : $default;
			}
		);
		Functions\when( 'update_option' )->alias(
			function ( $name, $value, $autoload = null ) {
				$this->saved[ $name ] = $value;
				$this->autoload       = $autoload;
				$this->writes++;

				return true;
			}
		);

		$this->store = new JobStore();
	}

	private function running( string $id = self::ID_1, int $now = 1000 ): void {
		$this->store->save_starting( 7, self::URL, $now );
		$this->store->set_running( $id );
		$this->writes = 0;
	}

	private function status( string $state, array $more = [] ): array {
		return array_merge(
			[
				'state'            => $state,
				'step'             => 'check',
				'error'            => '',
				'cancel_requested' => false,
				'summary'          => null,
			],
			$more
		);
	}

	public function testShouldAcceptOnlyTheServiceJobIdPattern() {
		$this->assertTrue( JobStore::is_valid_id( self::ID_1 ) );
		$this->assertFalse( JobStore::is_valid_id( '3f2504e0-4f89-11d3-9a0c-0305e82c3301' ) );
		$this->assertFalse( JobStore::is_valid_id( 'CONFIG--01hzx0000000000000000000aa' ) );
		$this->assertFalse( JobStore::is_valid_id( 'CONFIG--01HZX0000000000000000000I' ) );
		$this->assertFalse( JobStore::is_valid_id( self::ID_1 . 'X' ) );
		$this->assertFalse( JobStore::is_valid_id( '../' . self::ID_1 ) );
		$this->assertFalse( JobStore::is_valid_id( '' ) );
		$this->assertFalse( JobStore::is_valid_id( null ) );
	}

	public function testActiveShouldBeTrueForTheFourActiveStatesOnly() {
		$this->store->save_starting( 7, self::URL, 1000 );
		$this->assertSame( 'starting', $this->store->active()['state'] );

		$this->store->set_running( self::ID_1 );
		$this->assertSame( 'running', $this->store->active()['state'] );

		$this->store->mark_cancel_requested( self::ID_1 );
		$this->assertSame( 'cancel_requested', $this->store->active()['state'] );

		$this->saved[ JobStore::OPTION ][0]['state'] = 'cancel_failed';
		$this->assertSame( 'cancel_failed', $this->store->active()['state'] );

		$this->saved[ JobStore::OPTION ][0]['state'] = 'final';
		$this->assertNull( $this->store->active() );

		$this->saved[ JobStore::OPTION ][0]['state'] = 'abandoned';
		$this->assertNull( $this->store->active() );
	}

	public function testShouldKeepTheLastFiftyJobsWithoutAutoload() {
		for ( $i = 1; $i <= 55; $i++ ) {
			$this->store->save_starting( $i, self::URL, 1000 + $i );
			$this->saved[ JobStore::OPTION ][ count( $this->saved[ JobStore::OPTION ] ) - 1 ]['state'] = 'final';
		}

		$jobs = $this->store->all();

		$this->assertCount( 50, $jobs );
		$this->assertSame( 6, $jobs[0]['user_id'] );
		$this->assertSame( 55, $jobs[49]['user_id'] );
		$this->assertFalse( $this->autoload );
	}

	public function testShouldStoreOnlyTheWhitelistedFieldsAndTheShortSummary() {
		$this->running();
		$this->store->apply_status(
			self::ID_1,
			$this->status(
				'failed',
				[
					'applicationPassword' => 'SECRET-PASSWORD',
					'licenseKey'          => 'SECRET-KEY',
					'result'              => [ 'big' => 'full result' ],
					'summary'             => [
						'outcome'          => 'failed',
						'restore_verified' => true,
						'enabled'          => 2,
						'disabled'         => 1,
						'failure_reason'   => 'finalize_failed',
						'full_result'      => 'long text',
						'applicationPassword' => 'SECRET-PASSWORD',
					],
				]
			)
		);

		$stored = $this->saved[ JobStore::OPTION ][0];

		$this->assertSame(
			[ 'id', 'user_id', 'service_url', 'started', 'state', 'step', 'error', 'summary' ],
			array_keys( $stored )
		);
		$this->assertSame(
			[ 'outcome', 'restore_verified', 'enabled', 'disabled', 'failure_reason' ],
			array_keys( $stored['summary'] )
		);
		$this->assertStringNotContainsString( 'SECRET', serialize( $this->saved ) );
		$this->assertStringNotContainsString( 'full result', serialize( $this->saved ) );
	}

	public function testStartingFlowShouldDropOrStartTheRecord() {
		$this->store->save_starting( 7, self::URL, 1000 );
		$this->store->drop_starting();
		$this->assertSame( [], $this->store->all() );

		$this->store->save_starting( 7, self::URL, 1000 );
		$this->assertFalse( $this->store->set_running( 'not-a-job-id' ) );
		$this->assertTrue( $this->store->set_running( self::ID_1 ) );
		$this->assertSame( 'running', $this->store->get( self::ID_1 )['state'] );
		$this->assertFalse( $this->store->set_running( self::ID_2 ), 'No starting job left.' );
	}

	public function testApplyStatusShouldReportOnlyTheMoveToFinal() {
		$this->running();

		$this->assertFalse( $this->store->apply_status( self::ID_1, $this->status( 'queued' ) ) );
		$this->assertFalse( $this->store->apply_status( self::ID_1, $this->status( 'running', [ 'step' => 'apply' ] ) ) );
		$this->assertSame( 'apply', $this->store->get( self::ID_1 )['step'] );

		foreach ( [ 'succeeded', 'failed', 'cancelled' ] as $final ) {
			$this->running();
			$this->saved[ JobStore::OPTION ] = array_slice( $this->saved[ JobStore::OPTION ], -1 );
			$this->assertTrue( $this->store->apply_status( self::ID_1, $this->status( $final ) ), $final );
			$this->assertSame( 'final', $this->store->get( self::ID_1 )['state'] );
		}
	}

	public function testRefreshingAFinalOrAbandonedJobShouldNeverChangeItsStateNorReportAMove() {
		foreach ( [ 'final', 'abandoned' ] as $state ) {
			$this->saved = [];
			$this->running();
			$this->saved[ JobStore::OPTION ][0]['state'] = $state;

			$this->assertFalse( $this->store->apply_status( self::ID_1, $this->status( 'failed', [ 'summary' => [ 'outcome' => 'x' ] ] ) ) );
			$this->assertFalse( $this->store->apply_status( self::ID_1, $this->status( 'running' ) ) );
			$this->assertSame( $state, $this->store->get( self::ID_1 )['state'] );
			$this->assertSame( 'x', $this->store->get( self::ID_1 )['summary']['outcome'] );
		}
	}

	public function testApplyStatusShouldNotWriteWhenNothingChanged() {
		$this->running();
		$this->store->apply_status( self::ID_1, $this->status( 'running' ) );
		$this->writes = 0;

		$this->assertFalse( $this->store->apply_status( self::ID_1, $this->status( 'running' ) ) );
		$this->assertSame( 0, $this->writes );
	}

	public function testApplyStatusShouldIgnoreUnknownStatesAndJobs() {
		$this->running();

		$this->assertFalse( $this->store->apply_status( self::ID_1, $this->status( 'weird' ) ) );
		$this->assertFalse( $this->store->apply_status( self::ID_1, [] ) );
		$this->assertFalse( $this->store->apply_status( self::ID_2, $this->status( 'succeeded' ) ) );
		$this->assertSame( 'running', $this->store->get( self::ID_1 )['state'] );
		$this->assertSame( 0, $this->writes );
	}

	public function testApplyStatusShouldFollowTheServiceCancelFlagAndKeepALocalCancelState() {
		$this->running();
		$this->store->apply_status( self::ID_1, $this->status( 'running', [ 'cancel_requested' => true ] ) );
		$this->assertSame( 'cancel_requested', $this->store->get( self::ID_1 )['state'] );

		$this->store->apply_status( self::ID_1, $this->status( 'running' ) );
		$this->assertSame( 'cancel_requested', $this->store->get( self::ID_1 )['state'] );

		$this->saved[ JobStore::OPTION ][0]['state'] = 'cancel_failed';
		$this->store->apply_status( self::ID_1, $this->status( 'running' ) );
		$this->assertSame( 'cancel_failed', $this->store->get( self::ID_1 )['state'] );
	}

	public function testCancelMarksShouldBeRefusedFromFinalAndAbandoned() {
		foreach ( [ 'final', 'abandoned', 'starting', 'cancel_requested' ] as $state ) {
			$this->saved = [];
			$this->running();
			$this->saved[ JobStore::OPTION ][0]['state'] = $state;

			if ( 'cancel_requested' !== $state ) {
				$this->assertFalse( $this->store->mark_cancel_requested( self::ID_1 ), $state );
			}
			$this->assertFalse( $this->store->mark_cancel_failed( self::ID_1 ), $state );
			$this->assertSame( $state, $this->store->get( self::ID_1 )['state'] );
		}
	}

	public function testCancelMarksShouldWorkFromRunningAndCancelFailed() {
		$this->running();

		$this->assertTrue( $this->store->mark_cancel_failed( self::ID_1 ) );
		$this->assertSame( 'cancel_failed', $this->store->get( self::ID_1 )['state'] );
		$this->assertTrue( $this->store->mark_cancel_requested( self::ID_1 ), 'Cancel can be retried.' );
		$this->assertSame( 'cancel_requested', $this->store->get( self::ID_1 )['state'] );
		$this->assertFalse( $this->store->mark_cancel_requested( 'CONFIG--01HZX0000000000000000000ZZ' ) );
	}

	public function testTrackExistingShouldTurnTheStartingRecordIntoTheServiceJob() {
		$this->store->save_starting( 7, self::URL, 1000 );

		$this->assertTrue( $this->store->track_existing( self::ID_1, 5000 ) );

		$jobs = $this->store->all();
		$this->assertCount( 1, $jobs );
		$this->assertSame( self::ID_1, $jobs[0]['id'] );
		$this->assertSame( 0, $jobs[0]['user_id'] );
		$this->assertSame( 5000, $jobs[0]['started'] );
		$this->assertSame( 'running', $jobs[0]['state'] );
	}

	public function testTrackExistingShouldReuseTheRecordThatAlreadyHasTheId() {
		$this->running( self::ID_1, 1000 );
		$this->store->apply_status( self::ID_1, $this->status( 'succeeded' ) );
		$this->store->save_starting( 7, self::URL, 2000 );

		$this->assertTrue( $this->store->track_existing( self::ID_1, 5000 ) );

		$jobs = $this->store->all();
		$this->assertCount( 1, $jobs, 'The starting record is dropped, not duplicated.' );
		$this->assertSame( self::ID_1, $jobs[0]['id'] );
		$this->assertSame( 0, $jobs[0]['user_id'] );
		$this->assertSame( 5000, $jobs[0]['started'] );
		$this->assertSame( 'running', $jobs[0]['state'] );
	}

	public function testTrackExistingShouldRefuseAnInvalidId() {
		$this->store->save_starting( 7, self::URL, 1000 );

		$this->assertFalse( $this->store->track_existing( '3f2504e0-4f89-11d3-9a0c-0305e82c3301', 5000 ) );
		$this->assertSame( 'starting', $this->store->all()[0]['state'] );
	}

	public function testAbandonStaleShouldReportOnlyRealMoves() {
		$this->running( self::ID_1, 1000 );

		$this->assertSame( [], $this->store->abandon_stale( 1000 + 3599 ) );
		$this->assertFalse( $this->store->has_stale( 1000 + 3599 ) );
		$this->assertSame( 0, $this->writes );

		$this->assertTrue( $this->store->has_stale( 1000 + 3600 ) );
		$moved = $this->store->abandon_stale( 1000 + 3600 );
		$this->assertCount( 1, $moved );
		$this->assertSame( self::ID_1, $moved[0]['id'] );
		$this->assertSame( 'abandoned', $this->store->get( self::ID_1 )['state'] );

		$this->writes = 0;
		$this->assertSame( [], $this->store->abandon_stale( 99999 ), 'A second call changes nothing.' );
		$this->assertFalse( $this->store->has_stale( 99999 ) );
		$this->assertSame( 0, $this->writes );
	}

	public function testAbandonStaleShouldAbandonAStaleStartingJobAndLeaveFinalOnesAlone() {
		$this->running( self::ID_1, 1000 );
		$this->store->apply_status( self::ID_1, $this->status( 'succeeded' ) );
		$this->store->save_starting( 7, self::URL, 1000 );

		$moved = $this->store->abandon_stale( 1000 + 3600 );

		$this->assertCount( 1, $moved );
		$this->assertSame( 'final', $this->store->all()[0]['state'] );
		$this->assertSame( 'abandoned', $this->store->all()[1]['state'] );
	}

	public function testShouldReadFreshAndNeverTrustTheObjectCache() {
		$deleted = [];
		Functions\when( 'wp_cache_delete' )->alias(
			function ( $key, $group ) use ( &$deleted ) {
				$deleted[] = $group . ':' . $key;

				return true;
			}
		);

		$this->store->all();

		$this->assertContains( 'options:rocket_auto_config_jobs', $deleted );
		$this->assertContains( 'options:notoptions', $deleted );
	}

	public function testShouldSurviveAnOptionThatIsNotAnArray() {
		$this->saved[ JobStore::OPTION ] = 'garbage';

		$this->assertSame( [], $this->store->all() );
		$this->assertNull( $this->store->active() );
	}
}
