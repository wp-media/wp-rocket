<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Restorer;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Restorer::discard
 *
 * @group AutoConfig
 */
class Discard extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$this->restorer->discard();

		$this->assertExpected( null, $expected );
	}
}
