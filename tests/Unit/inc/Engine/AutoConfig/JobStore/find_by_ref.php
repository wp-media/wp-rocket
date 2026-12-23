<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::find_by_ref
 *
 * @group AutoConfig
 */
class FindByRef extends StateTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$job = $this->store->find_by_ref( $config['ref'] );

		$this->assertSame( $expected, null === $job ? null : $job['id'] );
	}
}
