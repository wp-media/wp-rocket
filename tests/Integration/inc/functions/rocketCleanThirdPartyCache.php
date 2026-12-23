<?php

namespace WP_Rocket\Tests\Integration\inc\functions;

use WP_Rocket\Tests\Integration\FilesystemTestCase;

/**
 * Test class covering ::rocket_clean_third_party_cache
 * @uses  ::rocket_direct_filesystem
 *
 * @group Functions
 * @group Files
 * @group vfs
 */
class Test_RocketCleanThirdPartyCache extends FilesystemTestCase {
	protected $path_to_test_data = '/inc/functions/rocketCleanThirdPartyCache.php';

	/**
	 * @dataProvider providerTestData
	 */
	public function testShouldDeleteThirdPartyEntries( $config, $expected ) {
		foreach ( $config['remove'] as $entry ) {
			$this->filesystem->delete( $entry, true );
		}

		rocket_clean_third_party_cache();

		foreach ( $expected['deleted'] as $entry ) {
			$this->assertFalse( $this->filesystem->exists( $entry ) );
		}

		foreach ( $expected['kept'] as $entry ) {
			$this->assertTrue( $this->filesystem->exists( $entry ) );
		}
	}
}
