<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Rest;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Rest::sanitize_key_list
 *
 * @group AutoConfig
 */
class Test_SanitizeKeyList extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected, $this->rest->sanitize_key_list( $config['value'] ) );
	}
}
