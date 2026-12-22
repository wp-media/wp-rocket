<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Snapshot;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Snapshot::get
 *
 * @group AutoConfig
 */
class Get extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$this->assertSame( $expected['result'], $this->snapshot->get( $config['now'] ) );
		$this->assertSame( $expected['kept'], array_key_exists( self::OPTION, $this->db ) );
		$this->assertSame( [ 'cache_delete:options:wp_rocket_auto_config_snapshot', 'cache_delete:options:notoptions' ], array_slice( $this->calls, 0, 2 ) );
	}
}
