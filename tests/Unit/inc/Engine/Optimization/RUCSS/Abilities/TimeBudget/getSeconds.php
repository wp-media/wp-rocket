<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Optimization\RUCSS\Abilities\TimeBudget;

use Brain\Monkey\Filters;
use Mockery;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\TimeBudget;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\RUCSS\Abilities\TimeBudget::get_seconds
 *
 * @group RUCSS
 * @group Abilities
 * @group RUCSSFastLane
 */
class Test_GetSeconds extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		if ( null !== $config['filter'] ) {
			Filters\expectApplied( 'rocket_rucss_fast_lane_time_budget' )->once()->with( 38 )->andReturn( $config['filter'] );
		}

		$budget = Mockery::mock( TimeBudget::class )->makePartial()->shouldAllowMockingProtectedMethods();
		$budget->shouldReceive( 'get_max_execution_time' )->andReturn( $config['max_execution_time'] );

		$this->assertSame( $expected, $budget->get_seconds() );
	}
}
