<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Restorer;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Restorer::clear_leftover
 *
 * @group AutoConfig
 */
class ClearLeftover extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$this->assertExpected( $this->restorer->clear_leftover( $config['now'] ), $expected );
	}
}
