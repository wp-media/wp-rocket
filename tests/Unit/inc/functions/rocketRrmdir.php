<?php

namespace WP_Rocket\Tests\Unit\inc\functions;

use Brain\Monkey\Functions;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering ::rocket_rrmdir
 * @uses  ::_rocket_is_path_inside
 * @uses  ::_rocket_has_dot_segment
 * @uses  ::_rocket_is_symlinked_host_path
 *
 * @group Functions
 * @group Files
 */
class Test_RocketRrmdir extends TestCase {
	/**
	 * Temporary directory on the real filesystem, since symlinks are not supported by vfsStream.
	 *
	 * @var string
	 */
	private $root;

	protected function setUp(): void {
		parent::setUp();

		$this->root = sys_get_temp_dir() . '/wpr-rrmdir-' . uniqid();

		mkdir( $this->root . '/cache/wp-rocket/example.org', 0777, true );
		mkdir( $this->root . '/outside' );
		file_put_contents( $this->root . '/outside/keep.txt', '' );
		file_put_contents( $this->root . '/cache/wp-rocket/example.org/index.html', '' );
		symlink( $this->root . '/outside', $this->root . '/cache/wp-rocket/example.org/escape' );

		// Production layout: the cache root is wp-content/cache/ and WP_ROCKET_CACHE_PATH (cache/wp-rocket/) is built from the content directory.
		$this->wp_content_dir                         = $this->root;
		$this->constants['WP_ROCKET_CACHE_ROOT_PATH'] = $this->root . '/cache/';
		$this->constants['WP_ROCKET_CONFIG_PATH']     = $this->root . '/cache/config/';

		Functions\when( 'wp_delete_file' )->alias( 'unlink' );
		Functions\when( 'home_url' )->justReturn( 'http://example.com' );
		Functions\when( 'get_rocket_option' )->justReturn( 'secretkey1' );
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
	}

	protected function tearDown(): void {
		foreach ( [ '/cache/wp-rocket/example.org/escape', '/outside/keep.txt', '/cache/wp-rocket/example.org/index.html' ] as $file ) {
			if ( is_link( $this->root . $file ) || is_file( $this->root . $file ) ) {
				unlink( $this->root . $file );
			}
		}

		foreach ( [ '/cache/wp-rocket/example.org', '/cache/wp-rocket', '/cache', '/outside', '' ] as $dir ) {
			if ( is_dir( $this->root . $dir ) ) {
				rmdir( $this->root . $dir );
			}
		}

		parent::tearDown();
	}

	/**
	 * Minimal filesystem handler working on the real disk, as WP_Filesystem_Direct does for the calls made here.
	 *
	 * @return object
	 */
	private function filesystem() {
		return new class() {
			public function is_dir( $path ) {
				return is_dir( $path );
			}

			public function exists( $path ) {
				return file_exists( $path );
			}

			public function delete( $path ) {
				return is_dir( $path ) ? @rmdir( $path ) : unlink( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- WP_Filesystem_Direct silences it too.
			}
		};
	}

	public function testShouldUnlinkSymlinkWithoutFollowingIt() {
		rocket_rrmdir( $this->root . '/cache/wp-rocket/example.org', [], $this->filesystem() );

		$this->assertFileExists( $this->root . '/outside/keep.txt', 'The symlink target should not be deleted.' );
		$this->assertFalse( is_link( $this->root . '/cache/wp-rocket/example.org/escape' ), 'The symlink should be removed.' );
		$this->assertDirectoryDoesNotExist( $this->root . '/cache/wp-rocket/example.org', 'The folder should be removed.' );
	}

	public function testShouldNotDeleteOutsideWPRocketFolders() {
		$this->assertFalse( rocket_rrmdir( $this->root . '/outside', [], $this->filesystem() ) );

		$this->assertFileExists( $this->root . '/outside/keep.txt' );
	}

	public function testShouldEmptyFolderSymlinkedToAnotherDisk() {
		// The host folder is a symlink to a RAM disk, outside the cache root.
		mkdir( $this->root . '/ram/example.com/page', 0777, true );
		file_put_contents( $this->root . '/ram/example.com/page/index.html', '' );
		symlink( $this->root . '/ram/example.com', $this->root . '/cache/wp-rocket/example.com' );

		$this->assertNotFalse( rocket_rrmdir( $this->root . '/cache/wp-rocket/example.com/page', [], $this->filesystem() ) );
		$this->assertFileDoesNotExist( $this->root . '/ram/example.com/page/index.html' );
		$this->assertDirectoryDoesNotExist( $this->root . '/ram/example.com/page' );
		$this->assertTrue( is_link( $this->root . '/cache/wp-rocket/example.com' ), 'The link to the other disk is kept.' );

		unlink( $this->root . '/cache/wp-rocket/example.com' );
		rmdir( $this->root . '/ram/example.com' );
		rmdir( $this->root . '/ram' );
	}

	public function testShouldEmptyFolderWhenWholeCacheFolderIsSymlinked() {
		// cache/wp-rocket itself is a symlink to another disk.
		mkdir( $this->root . '/ram2/example.com/page', 0777, true );
		file_put_contents( $this->root . '/ram2/example.com/page/index.html', '' );
		rename( $this->root . '/cache/wp-rocket', $this->root . '/cache/wp-rocket-real' );
		symlink( $this->root . '/ram2', $this->root . '/cache/wp-rocket' );

		$this->assertNotFalse( rocket_rrmdir( $this->root . '/cache/wp-rocket/example.com/page', [], $this->filesystem() ) );
		$this->assertDirectoryDoesNotExist( $this->root . '/ram2/example.com/page' );

		unlink( $this->root . '/cache/wp-rocket' );
		rename( $this->root . '/cache/wp-rocket-real', $this->root . '/cache/wp-rocket' );
		rmdir( $this->root . '/ram2/example.com' );
		rmdir( $this->root . '/ram2' );
	}

	/**
	 * Creates a top-level symlink in the cache pointing outside it, then calls rocket_rrmdir() on it.
	 *
	 * @param string $name Name of the symlink in cache/wp-rocket/.
	 *
	 * @return bool|null
	 */
	private function rrmdirTopLevelSymlink( $name ) {
		symlink( $this->root . '/outside', $this->root . '/cache/wp-rocket/' . $name );

		return rocket_rrmdir( $this->root . '/cache/wp-rocket/' . $name, [], $this->filesystem() );
	}

	public function testShouldUnlinkTopLevelSymlinkStartingWithTheHostWithoutFollowingIt() {
		$this->rrmdirTopLevelSymlink( 'example.com-something' );

		$this->assertFileExists( $this->root . '/outside/keep.txt', 'The symlink target should not be deleted.' );
		$this->assertFalse( is_link( $this->root . '/cache/wp-rocket/example.com-something' ), 'The symlink should be removed.' );
	}

	public function testShouldUnlinkUserFolderSymlinkWithAnotherSecretKey() {
		$this->rrmdirTopLevelSymlink( 'example.com-bob-wrongkey' );

		$this->assertFileExists( $this->root . '/outside/keep.txt', 'The symlink target should not be deleted.' );
		$this->assertFalse( is_link( $this->root . '/cache/wp-rocket/example.com-bob-wrongkey' ), 'The symlink should be removed.' );
	}

	public function testShouldEmptyUserFolderSymlinkedToAnotherDisk() {
		$this->rrmdirTopLevelSymlink( 'example.com-bob-secretkey1' );

		$this->assertFileDoesNotExist( $this->root . '/outside/keep.txt', 'A symlinked user cache folder is emptied like the host folder.' );
		$this->assertTrue( is_link( $this->root . '/cache/wp-rocket/example.com-bob-secretkey1' ), 'The link to the other disk is kept.' );

		unlink( $this->root . '/cache/wp-rocket/example.com-bob-secretkey1' );
	}

	public function testShouldUnlinkTopLevelSymlinkOfAnotherHostWithoutFollowingIt() {
		symlink( $this->root . '/outside', $this->root . '/cache/wp-rocket/other.org-something' );

		$this->assertFalse( rocket_rrmdir( $this->root . '/cache/wp-rocket/other.org-something', [], $this->filesystem() ) );

		$this->assertFileExists( $this->root . '/outside/keep.txt', 'The symlink target should not be deleted.' );
		$this->assertFalse( is_link( $this->root . '/cache/wp-rocket/other.org-something' ), 'The symlink should be removed.' );
	}

	/**
	 * Dot segments must not let a path escape WP Rocket folders.
	 */
	public function testShouldNotAcceptDotSegmentsLeavingWPRocketFolders() {
		$this->assertFalse( rocket_rrmdir( $this->root . '/cache/wp-rocket/../../outside', [], $this->filesystem() ) );

		$this->assertFileExists( $this->root . '/outside/keep.txt' );
	}
}
