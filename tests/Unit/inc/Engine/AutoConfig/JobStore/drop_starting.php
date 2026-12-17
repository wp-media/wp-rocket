<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::drop_starting
 *
 * @group AutoConfig
 */
class DropStarting extends StateTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$this->store->drop_starting();

		$this->assertSame( $expected, $this->store->all() );
	}
}
