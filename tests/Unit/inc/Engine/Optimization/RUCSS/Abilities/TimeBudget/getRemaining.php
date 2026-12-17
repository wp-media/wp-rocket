<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Optimization\RUCSS\Abilities\TimeBudget;

use Mockery;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\TimeBudget;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\RUCSS\Abilities\TimeBudget::get_remaining, can_start and elapsed_ms
 *
 * @group RUCSS
 * @group Abilities
 * @group RUCSSFastLane
 */
class Test_GetRemaining extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$budget = Mockery::mock( TimeBudget::class )->makePartial();
		$budget->shouldReceive( 'now' )->andReturn( $config['now'] );

		$remaining = $budget->get_remaining( $config['start'], $config['budget'] );

		$this->assertEqualsWithDelta( $expected['remaining'], $remaining, 0.0001 );
		$this->assertSame( $expected['can_start'], $budget->can_start( $remaining ) );
		$this->assertSame( $expected['elapsed_ms'], $budget->elapsed_ms( $config['start'] ) );
	}
}
