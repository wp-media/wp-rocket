<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\LogAction;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\LogAction::expired
 *
 * @group AutoConfig
 */
class Expired extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected, $this->action->expired() );
	}
}
