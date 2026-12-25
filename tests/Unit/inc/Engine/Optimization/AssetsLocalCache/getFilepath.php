<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Optimization\AssetsLocalCache;

use WP_Rocket\Engine\Optimization\AssetsLocalCache;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\AssetsLocalCache::get_filepath
 *
 * @group  Optimize
 * @group  AssetsLocalCache
 */
class Test_GetFilepath extends TestCase {
	public function setUp(): void {
		parent::setUp();

		$this->stubWpParseUrl();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpectedPath( $config, $expected ) {
		$local_cache = new AssetsLocalCache( 'wp-content/cache/min/', null, false, $config['extension'] );

		$this->assertSame( $expected, $local_cache->get_filepath( $config['url'] ) );
	}
}
