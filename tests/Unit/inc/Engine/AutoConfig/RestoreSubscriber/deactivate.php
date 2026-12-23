<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\RestoreSubscriber;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\RestoreSubscriber::deactivate
 *
 * @group AutoConfig
 */
class Deactivate extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->expectCalls( $expected['calls'] );

		$this->subscriber->deactivate();
	}
}
