<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\Optimization\Minify\AdminSubscriber;

use WP_Rocket\Tests\Integration\FilesystemTestCase;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\Minify\AdminSubscriber::clean_minify_on_update
 *
 * @uses ::rocket_clean_minify
 * @uses ::rocket_direct_filesystem
 *
 * @group Optimize
 * @group Minify
 * @group AdminSubscriber
 * @group AdminOnly
 */
class Test_CleanMinifyOnUpdate extends FilesystemTestCase {
	protected $path_to_test_data = '/inc/Engine/Optimization/Minify/AdminSubscriber/cleanMinifyOnUpdateFilesystem.php';

	public function set_up() {
		parent::set_up();

		$this->unregisterAllCallbacksExcept( 'wp_rocket_upgrade', 'clean_minify_on_update' );
	}

	public function tear_down() {
		$this->restoreWpHook( 'wp_rocket_upgrade' );

		parent::tear_down();
	}

	/**
	 * @dataProvider providerTestData
	 */
	public function testShouldDoExpected( $old_version, $expected ) {
		$this->generateEntriesShouldExistAfter( $expected['cleaned'] );

		do_action( 'wp_rocket_upgrade', '3.24.4', $old_version );

		$this->checkEntriesDeleted( $expected['cleaned'] );
		$this->checkShouldNotDeleteEntries();

		foreach ( $this->shouldNotClean as $entry ) {
			$this->assertTrue( $this->filesystem->exists( $entry ), $entry );
		}
	}
}
