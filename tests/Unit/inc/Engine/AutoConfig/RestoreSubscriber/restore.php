<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\RestoreSubscriber;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\RestoreSubscriber::restore
 *
 * @group AutoConfig
 */
class Restore extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->expectCalls( $expected['calls'] );

		$this->subscriber->restore();
	}
}
