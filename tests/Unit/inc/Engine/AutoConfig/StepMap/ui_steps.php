<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\StepMap;

use WP_Rocket\Engine\AutoConfig\StepMap;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\StepMap::ui_steps
 *
 * @group AutoConfig
 */
class Test_UiSteps extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected, StepMap::ui_steps( $config['steps'], $config['state'] ) );
	}
}
