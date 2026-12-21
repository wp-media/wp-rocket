<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::last
 *
 * @group AutoConfig
 */
class Test_Last extends StateTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$last = $this->store->last();

		$this->assertSame( $expected['id'], null === $last ? null : $last['id'] );
	}
}
