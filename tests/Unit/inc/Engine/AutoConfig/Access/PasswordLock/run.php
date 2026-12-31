<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access\PasswordLock;

use Brain\Monkey\Functions;
use Mockery;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Access\PasswordLock::run
 *
 * @group AutoConfig
 */
class Run extends TestCase {
	/**
	 * Takes the lock with the insert, runs the callback and releases the row it inserted.
	 */
	public function testShouldRunTheCallbackUnderTheLockAndReleaseIt() {
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/^INSERT IGNORE INTO `wp_options`.*_rocket_auto_config_password_lock_7 \| \d+:random$/' ) )->andReturn( 1 );
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/^DELETE FROM `wp_options`.*_rocket_auto_config_password_lock_7 \| \d+:random$/' ) )->andReturn( 1 );

		$this->assertSame(
			'done',
			$this->lock->run(
			7,
			static function () {
				return 'done';
			}
			)
			);
	}

	/**
	 * Releases the lock when the callback throws.
	 */
	public function testShouldReleaseTheLockWhenTheCallbackThrows() {
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/^INSERT IGNORE/' ) )->andReturn( 1 );
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/^DELETE FROM/' ) )->andReturn( 1 );

		$this->expectException( \RuntimeException::class );

		$this->lock->run(
			7,
			static function () {
				throw new \RuntimeException( 'boom' );
			}
			);
	}

	/**
	 * A lock the request holds is taken again without touching the database, and released once, at the outermost end.
	 */
	public function testShouldBeReentrant() {
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/^INSERT IGNORE/' ) )->andReturn( 1 );
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/^DELETE FROM/' ) )->andReturn( 1 );

		$result = $this->lock->run(
			7,
			function () {
				return $this->lock->run(
				7,
				static function () {
					return 'inner';
				}
				);
			}
			);

		$this->assertSame( 'inner', $result );
	}

	/**
	 * Takes over the lock of a request whose lease ran out.
	 */
	public function testShouldTakeOverAnExpiredLease() {
		$expired = (string) ( time() - 5 ) . ':old';

		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/^INSERT IGNORE/' ) )->andReturn( 0 );
		$this->wpdb->shouldReceive( 'get_var' )->once()->andReturn( $expired );
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/^UPDATE `wp_options` SET.*\| ' . preg_quote( $expired, '/' ) . '$/' ) )->andReturn( 1 );
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/^DELETE FROM/' ) )->andReturn( 1 );

		$this->assertSame(
			'done',
			$this->lock->run(
			7,
			static function () {
				return 'done';
			}
			)
			);
	}

	/**
	 * Waits for a lock that is held, then takes it once released.
	 */
	public function testShouldWaitForABusyLock() {
		$held = (string) ( time() + 60 ) . ':other';

		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/^INSERT IGNORE/' ) )->andReturn( 0 );
		$this->wpdb->shouldReceive( 'get_var' )->once()->andReturn( $held );
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/^INSERT IGNORE/' ) )->andReturn( 1 );
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/^DELETE FROM/' ) )->andReturn( 1 );

		$this->assertSame(
			'done',
			$this->lock->run(
			7,
			static function () {
				return 'done';
			}
			)
			);
	}

	/**
	 * Gives up after the wait, without running the callback.
	 */
	public function testShouldReturnAnErrorWhenTheLockStaysBusy() {
		$ticks = [ 1000.0, 1000.0, 1030.0 ];
		Functions\when( 'microtime' )->alias(
			static function () use ( &$ticks ) {
				return count( $ticks ) > 1 ? array_shift( $ticks ) : $ticks[0];
			}
		);

		$this->wpdb->shouldReceive( 'query' )->andReturn( 0 );
		$this->wpdb->shouldReceive( 'get_var' )->andReturn( (string) ( time() + 60 ) . ':other' );

		$ran    = false;
		$result = $this->lock->run(
			7,
			static function () use ( &$ran ) {
				$ran = true;
			}
			);

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'auto_config_password_busy', $result->get_error_code() );
		$this->assertFalse( $ran );
	}

	/**
	 * A database error that does not go away fails fast.
	 */
	public function testShouldReturnAnErrorOnAPersistentDatabaseError() {
		$this->wpdb->shouldReceive( 'query' )->times( 10 )->andReturn( false );

		$result = $this->lock->run(
			7,
			static function () {
				return 'never';
			}
			);

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'auto_config_password_lock_failed', $result->get_error_code() );
	}

	/**
	 * Gives the option name of a user's lock.
	 */
	public function testShouldNameTheOptionAfterTheUser() {
		$this->assertSame( '_rocket_auto_config_password_lock_12', $this->lock::option_name( 12 ) );
	}
}
