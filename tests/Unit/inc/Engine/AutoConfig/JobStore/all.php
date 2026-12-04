<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

use Brain\Monkey\Functions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::all
 *
 * @group AutoConfig
 */
class All extends StateTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$this->assertSame( $expected, $this->store->all() );
	}

	public function testShouldReadFreshAndNeverTrustTheObjectCache() {
		$deleted = [];
		Functions\when( 'wp_cache_delete' )->alias(
			function ( $key, $group ) use ( &$deleted ) {
				$deleted[] = $group . ':' . $key;

				return true;
			}
		);

		$this->store->all();

		$this->assertContains( 'options:rocket_auto_config_jobs', $deleted );
		$this->assertContains( 'options:notoptions', $deleted );
	}
}
