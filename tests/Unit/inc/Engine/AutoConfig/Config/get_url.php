<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Config;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Config::get_url
 *
 * @group AutoConfig
 */
class GetUrl extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected, $this->makeConfig( $config )->get_url() );
	}
}
