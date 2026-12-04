<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::has_stale
 *
 * @group AutoConfig
 */
class HasStale extends StateTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$this->assertSame( $expected['stale'], $this->store->has_stale( $config['now'] ) );
		$this->assertSame( $expected['writes'], $this->writes );
	}
}
