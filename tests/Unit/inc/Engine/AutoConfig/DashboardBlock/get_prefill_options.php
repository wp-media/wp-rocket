<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\DashboardBlock;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\DashboardBlock::get_prefill_options
 *
 * @group AutoConfig
 */
class GetPrefillOptions extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->givenConfig( $config );

		$this->assertSame( $expected, $this->block->get_prefill_options() );
	}
}
