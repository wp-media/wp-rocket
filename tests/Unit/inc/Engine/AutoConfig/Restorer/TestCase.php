<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Restorer;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\Restorer;
use WP_Rocket\Engine\AutoConfig\Snapshot;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering the decisions of \WP_Rocket\Engine\AutoConfig\Restorer, with write() mocked.
 *
 * A scenario 'config' can hold:
 * - 'now': the current time.
 * - 'snapshot': the record Snapshot::get() returns, null or absent for none.
 * - 'found': the job JobStore::find_by_ref() returns for the copy's ref.
 * - 'job': the job passed to settle().
 * - 'write': what write() returns, absent when no write is expected.
 * - 'written': the values write() receives, when not the copy's values.
 * - 'unset': the keys write() removes, none by default.
 * - 'failures': what Snapshot::record_failure() returns.
 * - 'next_scheduled': what wp_next_scheduled() returns.
 * - 'reads': how many times the copy is read, 1 by default.
 *
 * A scenario 'expected' holds the 'outcome', whether the copy was 'deleted', the 'marked' [ref, exact] pair or null,
 * and the cron 'events' calls in order ('clear', or 'schedule:<time>').
 */
abstract class TestCase extends UnitTestCase {
	const REF = '0f8fad5b-d9cb-469f-a165-70867728950e';

	protected $store;
	protected $snapshot;
	protected $restorer;
	protected $events;
	protected $deleted;
	protected $marked;

	public function set_up() {
		parent::set_up();

		if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
			define( 'MINUTE_IN_SECONDS', 60 );
		}

		if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
			define( 'HOUR_IN_SECONDS', 3600 );
		}

		$this->events  = [];
		$this->deleted = false;
		$this->marked  = null;

		$this->store    = Mockery::mock( JobStore::class );
		$this->snapshot = Mockery::mock( Snapshot::class );
		$this->restorer = Mockery::mock( Restorer::class, [ Mockery::mock( Options::class ), $this->store, $this->snapshot ] )->makePartial();
	}

	/**
	 * Sets the collaborators from a scenario 'config'.
	 *
	 * @param array $config Scenario config.
	 */
	protected function arrange( array $config ): void {
		// Each public entry point reads the copy once and passes it on.
		$this->snapshot->shouldReceive( 'get' )->times( $config['reads'] ?? 1 )->andReturn( $config['snapshot'] ?? null );
		$this->snapshot->shouldReceive( 'delete' )->andReturnUsing(
			function () {
				$this->deleted = true;
			}
		);
		$this->snapshot->shouldReceive( 'record_failure' )->with( $config['now'] ?? 0 )->andReturn( $config['failures'] ?? 1 );
		$this->store->shouldReceive( 'find_by_ref' )->andReturn( $config['found'] ?? null );
		$this->store->shouldReceive( 'mark_plugin_restored' )->andReturnUsing(
			function ( $ref, $exact ) {
				$this->marked = [ $ref, $exact ];

				return true;
			}
		);

		if ( array_key_exists( 'write', $config ) ) {
			$this->restorer->shouldReceive( 'write' )->once()->with( $config['written'] ?? $config['snapshot']['values'], $config['unset'] ?? [] )->andReturn( $config['write'] );
		} else {
			$this->restorer->shouldReceive( 'write' )->never();
		}

		Functions\when( 'wp_next_scheduled' )->justReturn( $config['next_scheduled'] ?? false );
		Functions\when( 'wp_clear_scheduled_hook' )->alias(
			function ( $hook ) {
				$this->assertSame( Restorer::HOOK, $hook );
				$this->events[] = 'clear';
			}
		);
		Functions\when( 'wp_schedule_single_event' )->alias(
			function ( $time, $hook ) {
				$this->assertSame( Restorer::HOOK, $hook );
				$this->events[] = 'schedule:' . $time;

				return true;
			}
		);
	}

	/**
	 * Asserts what a scenario 'expected' holds.
	 *
	 * @param string $outcome  Outcome returned.
	 * @param array  $expected Scenario expected.
	 */
	protected function assertExpected( $outcome, array $expected ): void {
		$this->assertSame( $expected['outcome'], $outcome );
		$this->assertSame( $expected['deleted'], $this->deleted, 'deleted' );
		$this->assertSame( $expected['marked'] ?? null, $this->marked, 'marked' );
		$this->assertSame( $expected['events'], $this->events, 'events' );
	}
}
