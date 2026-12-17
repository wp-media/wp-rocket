<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\CallerGuard;

use Brain\Monkey\Functions;
use Mockery;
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
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		Functions\when( 'rest_get_authenticated_app_password' )->justReturn( $config['uuid'] );
		Functions\when( 'get_current_user_id' )->justReturn( $config['user_id'] );

		$guard = Mockery::mock( 'alias:WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordGuard' );

		if ( $config['looks_up_uuid'] ) {
			$guard->shouldReceive( 'product_for_uuid' )
				->once()
				->with( $config['user_id'], $config['uuid'] )
				->andReturn( $config['product'] );
		} else {
			$guard->shouldNotReceive( 'product_for_uuid' );
		}

		$this->assertSame( $expected, ( new CallerGuard() )->is_auto_config_caller() );
	}
}
