<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Config;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Config::missing
 *
 * @group AutoConfig
 */
class Missing extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$missing = $this->makeConfig( $config )->missing();

		$this->assertSame( $expected['has_missing'], [] !== $missing );

		if ( isset( $expected['count'] ) ) {
			$this->assertCount( $expected['count'], $missing );
			$this->assertStringContainsString( $expected['contains'], $missing[0] );
		}
	}
}
