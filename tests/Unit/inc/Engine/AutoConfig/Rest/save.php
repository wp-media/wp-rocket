<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Rest;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Rest::save
 *
 * @group AutoConfig
 */
class Test_Save extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertHandler( 'save', $config, $expected );
	}
}
