<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Access\PasswordLock;

use WP_Rocket\Engine\AutoConfig\Access\PasswordLock;
use WP_Rocket\Tests\Integration\TestCase;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Access\PasswordLock::run, with the real database.
 *
 * @group AutoConfig
 * @group AutoConfigAccess
 */
class Test_Run extends TestCase {
	/**
	 * Holds the lock row while the callback runs, and deletes it after.
	 */
	public function testShouldHoldTheRowWhileRunning() {
		global $wpdb;

		$name   = PasswordLock::option_name( 31 );
		$during = null;

		$result = ( new PasswordLock() )->run(
			31,
			function () use ( $wpdb, $name, &$during ) {
				$during = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->base_prefix}options WHERE option_name = %s", $name ) );

				return 'done';
			}
		);

		$this->assertSame( 'done', $result );
		$this->assertMatchesRegularExpression( '/^\d+:[A-Za-z0-9]{12}$/', (string) $during );
		$this->assertNull( $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->base_prefix}options WHERE option_name = %s", $name ) ) );
	}

	/**
	 * Takes over a lock whose lease ran out, and runs.
	 */
	public function testShouldTakeOverAnExpiredLock() {
		global $wpdb;

		$name = PasswordLock::option_name( 32 );
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->base_prefix}options (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $name, ( time() - 10 ) . ':dead' ) );

		$result = ( new PasswordLock() )->run(
			32,
			static function () {
				return 'done';
			}
		);

		$this->assertSame( 'done', $result );
		$this->assertNull( $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->base_prefix}options WHERE option_name = %s", $name ) ) );
	}

	/**
	 * Leaves the lock of another request alone: its row stays after a takeover of a lock that was not expired is refused.
	 */
	public function testShouldNotDeleteTheRowOfAnotherHolder() {
		global $wpdb;

		$name = PasswordLock::option_name( 33 );
		$lock = new PasswordLock();

		$lock->run(
			33,
			function () use ( $wpdb, $name ) {
				// Another request takes the row over after our lease: ours must not delete it.
				$wpdb->update( "{$wpdb->base_prefix}options", [ 'option_value' => ( time() + 60 ) . ':other' ], [ 'option_name' => $name ] );
			}
		);

		$this->assertMatchesRegularExpression( '/:other$/', (string) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->base_prefix}options WHERE option_name = %s", $name ) ) );

		$wpdb->delete( "{$wpdb->base_prefix}options", [ 'option_name' => $name ] );
	}
}
