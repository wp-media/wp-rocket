<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

use WP_Rocket\Engine\AutoConfig\JobStore;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::unlock
 *
 * @group AutoConfig
 */
class Unlock extends WpdbTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$store = new JobStore();
		$locks = [];

		foreach ( $config['locks'] as $now ) {
			$locks[] = $store->lock( $now );
		}

		for ( $i = 0; $i < $config['unlocks']; $i++ ) {
			$store->unlock();
		}

		$this->assertSame( $expected, $locks );
	}
}
