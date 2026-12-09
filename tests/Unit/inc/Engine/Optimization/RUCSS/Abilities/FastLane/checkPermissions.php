<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Optimization\RUCSS\Abilities\FastLane;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\AutoConfig\CallerGuard;
use WP_Rocket\Engine\Common\JobManager\JobProcessor;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\FastLane;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\RowUrlResolver;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\RowWriter;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\SyncClient;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\TimeBudget;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\RUCSS\Abilities\FastLane::check_permissions
 *
 * @group RUCSS
 * @group Abilities
 * @group RUCSSFastLane
 */
class Test_CheckPermissions extends UnitTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		Functions\expect( 'current_user_can' )
			->once()
			->with( 'rocket_manage_options' )
			->andReturn( $config['can'] );

		$guard = Mockery::mock( CallerGuard::class );

		if ( $config['can'] ) {
			$guard->shouldReceive( 'is_auto_config_caller' )->once()->andReturn( $config['auto_config_caller'] );
		} else {
			$guard->shouldNotReceive( 'is_auto_config_caller' );
		}

		$fast_lane = new FastLane(
			static function () {
				return null;
			},
			Mockery::mock( SyncClient::class ),
			Mockery::mock( Options_Data::class ),
			Mockery::mock( JobProcessor::class ),
			$guard,
			Mockery::mock( RowUrlResolver::class ),
			Mockery::mock( TimeBudget::class ),
			Mockery::mock( RowWriter::class )
		);

		$this->assertSame( $expected, $fast_lane->check_permissions() );
	}
}
