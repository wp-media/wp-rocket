<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\CallerGuard;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Engine\AutoConfig\CallerGuard;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\CallerGuard::is_auto_config_caller
 *
 * @group AutoConfig
 */
class IsAutoConfigCaller extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		Functions\when( 'rest_get_authenticated_app_password' )->justReturn( $config['uuid'] );
		Functions\when( 'get_current_user_id' )->justReturn( $config['user_id'] );

		$password = Mockery::mock( AppPassword::class );

		if ( $config['asks_to_own'] ) {
			$password->shouldReceive( 'owns' )->once()->with( $config['user_id'], $config['uuid'] )->andReturn( $config['owns'] );
		} else {
			$password->shouldNotReceive( 'owns' );
		}

		$this->assertSame( $expected, ( new CallerGuard( $password ) )->is_auto_config_caller() );
	}
}
