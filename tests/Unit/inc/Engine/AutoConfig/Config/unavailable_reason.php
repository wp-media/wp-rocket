<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Config;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Config::unavailable_reason
 *
 * @group AutoConfig
 */
class UnavailableReason extends TestCase {
	/**
	 * @dataProvider configTestData
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertStringContainsString( $expected, $this->makeConfig( $config )->unavailable_reason() );
	}
}
