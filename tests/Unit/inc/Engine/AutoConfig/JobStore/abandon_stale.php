<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::abandon_stale
 *
 * @group AutoConfig
 */
class AbandonStale extends StateTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		if ( isset( $config['prime_now'] ) ) {
			$this->store->abandon_stale( $config['prime_now'] );
			$this->writes = 0;
		}

		$moved = $this->store->abandon_stale( $config['now'] );

		$this->assertSame( $expected['moved'], array_column( $moved, 'id' ) );
		$this->assertSame( $expected['states'], array_column( $this->store->all(), 'state' ) );

		if ( isset( $expected['writes'] ) ) {
			$this->assertSame( $expected['writes'], $this->writes );
		}
	}
}
