<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::is_saveable
 *
 * @group AutoConfig
 */
class Test_IsSaveable extends StateTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		// The caller's array always claims a saveable job: only the stored job counts.
		$caller = [
			'id'            => $config['id'] ?? self::ID_1,
			'state'         => 'final',
			'service_state' => 'succeeded',
			'saved'         => false,
			'settings'      => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ],
		];

		$this->assertSame( $expected, $this->store->is_saveable( $caller ) );
	}
}
