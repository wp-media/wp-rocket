<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access\PasswordLock;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access\WpdbDouble;
use WP_Rocket\Engine\AutoConfig\Access\PasswordLock;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\Access\PasswordLock.
 */
abstract class TestCase extends UnitTestCase {
	/**
	 * Database mock.
	 *
	 * @var \Mockery\MockInterface
	 */
	protected $wpdb;

	/**
	 * Lock under test.
	 *
	 * @var PasswordLock
	 */
	protected $lock;

	/**
	 * Sets a database mock that echoes the SQL and its arguments, and never really waits.
	 */
	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();
		Functions\when( 'is_wp_error' )->alias(
			static function ( $thing ) {
				return $thing instanceof \WP_Error;
			}
		);
		Functions\when( 'wp_generate_password' )->justReturn( 'random' );
		Functions\when( 'wp_cache_delete' )->justReturn( true );
		Functions\when( 'usleep' )->justReturn( null );

		$this->wpdb              = Mockery::mock( WpdbDouble::class );
		$this->wpdb->base_prefix = 'wp_';
		$this->wpdb->last_error  = 'Deadlock';
		$this->wpdb->shouldReceive( 'suppress_errors' )->andReturn( false );
		$this->wpdb->shouldReceive( 'prepare' )->andReturnUsing(
			static function ( $sql, ...$args ) {
				return $sql . ' | ' . implode( ' | ', $args );
			}
		);
		$GLOBALS['wpdb'] = $this->wpdb;

		$this->lock = new PasswordLock();
	}

	/**
	 * Removes the database mock.
	 */
	public function tear_down() {
		unset( $GLOBALS['wpdb'] );

		parent::tear_down();
	}
}
