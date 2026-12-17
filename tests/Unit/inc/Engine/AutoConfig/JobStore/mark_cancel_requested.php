<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::mark_cancel_requested
 *
 * @group AutoConfig
 */
class MarkCancelRequested extends StateTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$this->assertSame( $expected['result'], $this->store->mark_cancel_requested( $config['id'] ?? self::ID_1 ) );

		if ( isset( $expected['state'] ) ) {
			$this->assertJob( self::ID_1, [ 'state' => $expected['state'] ] );
		}
	}
}
