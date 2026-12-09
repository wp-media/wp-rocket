<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::active
 *
 * @group AutoConfig
 */
class Active extends StateTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$active = $this->store->active();

		if ( null === $expected ) {
			$this->assertNull( $active );

			return;
		}

		$this->assertSame( $expected, $active['state'] );
	}
}
