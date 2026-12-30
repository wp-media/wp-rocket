<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Config;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Config::is_available
 *
 * @group AutoConfig
 */
class IsAvailable extends TestCase {
	/**
	 * @dataProvider configTestData
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected, $this->makeConfig( $config )->is_available() );
	}
}
