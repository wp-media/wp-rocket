<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

use WP_Rocket\Engine\AutoConfig\JobStore;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::lock
 *
 * @group AutoConfig
 */
class Lock extends WpdbTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$this->assertSame( $expected, ( new JobStore() )->lock( $config['now'] ) );
	}
}
