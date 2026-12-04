<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\LogAction;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\LogAction::forbidden
 *
 * @group AutoConfig
 */
class Forbidden extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected, $this->action->forbidden() );
	}
}
