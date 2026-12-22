<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Restorer;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Restorer::settle
 *
 * @group AutoConfig
 */
class Settle extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$this->assertExpected( $this->restorer->settle( $config['job'], $config['now'] ), $expected );
	}
}
