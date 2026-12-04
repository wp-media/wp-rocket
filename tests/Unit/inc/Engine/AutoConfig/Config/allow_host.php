<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Config;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Config::allow_host
 *
 * @group AutoConfig
 */
class AllowHost extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected, $this->makeConfig( $config )->allow_host( $config['external'], $config['host'] ) );
	}
}
