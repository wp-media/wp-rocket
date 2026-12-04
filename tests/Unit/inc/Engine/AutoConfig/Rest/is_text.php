<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Rest;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Rest::is_text
 *
 * @group AutoConfig
 */
class IsText extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected, $this->rest->is_text( $config['value'] ) );
	}
}
