<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\DashboardBlock;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\DashboardBlock::get_strings
 *
 * @group AutoConfig
 */
class GetStrings extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected, array_keys( $this->block->get_strings() ) );
	}
}
