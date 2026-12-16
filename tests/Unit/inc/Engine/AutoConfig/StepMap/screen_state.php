<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\StepMap;

use WP_Rocket\Engine\AutoConfig\StepMap;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\StepMap::screen_state
 *
 * @group AutoConfig
 */
class Test_ScreenState extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected, StepMap::screen_state( $config['service_state'], $config['error'] ) );
	}
}
