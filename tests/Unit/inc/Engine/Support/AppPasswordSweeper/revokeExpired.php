<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Support\AppPasswordSweeper;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Dependencies\GroupOne\WapClient\TokenManager;
use WP_Rocket\Engine\Support\AppPasswordSweeper;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Support\AppPasswordSweeper::revoke_expired
 *
 * Covers the network-wide throttle. The sweep itself is covered by the integration test.
 *
 * @group Support
 */
class Test_RevokeExpired extends TestCase {
	private $wpdb;

	public static function set_up_before_class() {
		parent::set_up_before_class();

		require_once WP_ROCKET_TESTS_FIXTURES_DIR . '/WP_Application_Passwords.php';
	}

	public function set_up() {
		parent::set_up();

		$this->wpdb           = Mockery::mock( 'wpdb' );
		$this->wpdb->usermeta = 'wp_usermeta';
		$GLOBALS['wpdb']      = $this->wpdb;

		Functions\when( 'sanitize_key' )->returnArg();
	}

	public function tear_down() {
		unset( $GLOBALS['wpdb'] );

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldDoExpected( $config, $expected ): void {
		Functions\when( 'is_multisite' )->justReturn( $config['multisite'] );
		Functions\when( 'get_site_transient' )->justReturn( $config['last_run'] );

		if ( $expected['throttle_set'] ) {
			Functions\expect( 'set_site_transient' )
				->once()
				->with( 'rocket_wap_sweep_last_run', Mockery::type( 'int' ), $expected['throttle_seconds'] );
		} else {
			Functions\expect( 'set_site_transient' )->never();
		}

		if ( $expected['swept'] ) {
			$this->wpdb->shouldReceive( 'esc_like' )->once()->andReturnUsing(
				static function ( $text ) {
					return $text;
				}
			);
			$this->wpdb->shouldReceive( 'prepare' )->once()->andReturn( 'query' );
			$this->wpdb->shouldReceive( 'get_col' )->once()->with( 'query' )->andReturn( [] );
		} else {
			$this->wpdb->shouldReceive( 'get_col' )->never();
		}

		( new AppPasswordSweeper( Mockery::mock( TokenManager::class ) ) )->revoke_expired( 'wprocket' );
	}
}
