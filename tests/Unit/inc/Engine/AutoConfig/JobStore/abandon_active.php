<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::abandon_active
 *
 * @group AutoConfig
 */
class AbandonActive extends StateTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$moved = $this->store->abandon_active();

		$this->assertSame( $expected['moved'], array_column( $moved, 'id' ) );
		$this->assertSame( $expected['states'], array_column( $this->store->all(), 'state' ) );
		$this->assertSame( $expected['writes'], $this->writes );
	}
}
