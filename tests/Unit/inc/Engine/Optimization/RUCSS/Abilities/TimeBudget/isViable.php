<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Optimization\RUCSS\Abilities\TimeBudget;

use WP_Rocket\Engine\Optimization\RUCSS\Abilities\TimeBudget;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\RUCSS\Abilities\TimeBudget::is_viable
 *
 * @group RUCSS
 * @group Abilities
 * @group RUCSSFastLane
 */
class Test_IsViable extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected, ( new TimeBudget() )->is_viable( $config['budget'] ) );
	}
}
