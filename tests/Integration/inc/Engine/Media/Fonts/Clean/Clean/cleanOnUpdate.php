<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\Media\Fonts\Clean\Clean;

use WP_Rocket\Engine\Media\Fonts\Clean\Clean;
use WP_Rocket\Engine\Media\Fonts\Filesystem;
use WP_Rocket\Tests\Integration\FilesystemTestCase;

/**
 * Test class covering \WP_Rocket\Engine\Media\Fonts\Clean\Clean::clean_on_update
 *
 * @group HostFontsLocally
 */
class Test_CleanOnUpdate extends FilesystemTestCase {
	protected $path_to_test_data = '/inc/Engine/Media/Fonts/Clean/Clean/cleanOnUpdateFilesystem.php';

	/**
	 * @dataProvider providerTestData
	 */
	public function testShouldDoExpected( $old_version, $expected ) {
		$clean = new Clean( new Filesystem( $this->filesystem ) );

		$this->generateEntriesShouldExistAfter( $expected['cleaned'] );

		$clean->clean_on_update( '3.24.4', $old_version );

		$this->checkEntriesDeleted( $expected['cleaned'] );
		$this->checkShouldNotDeleteEntries();

		foreach ( $this->shouldNotClean as $entry ) {
			$this->assertTrue( $this->filesystem->exists( $entry ), $entry );
		}
	}
}
