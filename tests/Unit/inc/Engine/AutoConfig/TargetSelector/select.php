<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\TargetSelector;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\TargetSelector::select
 *
 * @group AutoConfig
 */
class Select extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$this->assertSame( $expected, $this->selector->select() );
		$this->assertSame( $expected, $this->selector->select(), 'Two runs on the same content must give the same list.' );
	}
}
