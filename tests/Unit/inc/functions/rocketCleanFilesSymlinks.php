<?php

namespace WP_Rocket\Tests\Unit\inc\functions;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering ::rocket_clean_files with symlinks and refused paths.
 * @uses  ::_rocket_get_wp_rocket_cache_path
 * @uses  ::_rocket_get_cache_dirs
 * @uses  ::_rocket_normalize_path
 * @uses  ::_rocket_is_windows_fs
 * @uses  ::_rocket_is_path_inside
 * @uses  ::_rocket_has_dot_segment
 * @uses  ::_rocket_is_symlinked_host_path
 * @uses  ::rocket_rrmdir
 *
 * @group Functions
 * @group Files
 */
class Test_RocketCleanFilesSymlinks extends TestCase {
	/**
	 * Temporary directory on the real filesystem, since symlinks are not supported by vfsStream.
	 *
	 * @var string
	 */
	private $root;

	protected function setUp(): void {
		parent::setUp();

		$this->root = sys_get_temp_dir() . '/wpr-clean-files-' . uniqid();

		// The host folder is a symlink to a RAM disk, outside the cache root.
		mkdir( $this->root . '/cache/wp-rocket', 0777, true );
		mkdir( $this->root . '/ram/example.com/page', 0777, true );
		mkdir( $this->root . '/outside' );
		file_put_contents( $this->root . '/ram/example.com/page/index.html', '' );
		file_put_contents( $this->root . '/outside/keep.txt', '' );
		symlink( $this->root . '/ram/example.com', $this->root . '/cache/wp-rocket/example.com' );
		symlink( $this->root . '/outside', ( $this->root . '/ram/example.com/escape' ) );

		// WP_ROCKET_CACHE_PATH and WP_ROCKET_CONFIG_PATH are built from the content directory by the constants stub.
		$this->wp_content_dir                         = $this->root;
		$this->constants['WP_ROCKET_CACHE_ROOT_PATH'] = $this->root . '/cache/'; // Production layout: cache/wp-rocket/ is WP_ROCKET_CACHE_PATH.

		_rocket_get_cache_dirs( '', '', true );

		Filters\expectApplied( 'rocket_url_no_dots' )->zeroOrMoreTimes()->andReturn( false );
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'wp_delete_file' )->alias( 'unlink' );
		Functions\when( 'home_url' )->justReturn( 'http://example.com' );
		Functions\when( 'get_rocket_option' )->justReturn( 'secretkey1' );
		$this->stubGetRocketParseUrl();
	}

	protected function tearDown(): void {
		_rocket_get_cache_dirs( '', '', true );

		foreach ( [ '/ram/example.com/escape', '/cache/wp-rocket/example.com', '/ram/example.com/page/index.html', '/outside/keep.txt' ] as $file ) {
			if ( is_link( $this->root . $file ) || is_file( $this->root . $file ) ) {
				unlink( $this->root . $file );
			}
		}

		foreach ( [ '/ram/example.com/page', '/ram/example.com', '/ram', '/cache/wp-rocket', '/cache', '/outside', '' ] as $dir ) {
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
				if ( is_link( $path ) ) {
					return unlink( $path );
				}

				return is_dir( $path ) ? @rmdir( $path ) : unlink( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			}
		};
	}

	public function testShouldCleanHostFolderSymlinkedToAnotherDisk() {
		$url = 'http://example.com/page/';

		$this->assertSame(
			[ $url => true ],
			rocket_clean_files( [ $url ], $this->filesystem(), false )
		);
		$this->assertFileDoesNotExist( $this->root . '/ram/example.com/page/index.html' );
	}

	public function testShouldNotCleanSymlinkLeavingTheHostFolder() {
		$url = 'http://example.com/escape/';

		$this->assertSame(
			[ $url => false ],
			rocket_clean_files( [ $url ], $this->filesystem(), false )
		);
		$this->assertFileExists( $this->root . '/outside/keep.txt' );
	}

	public function testShouldNotCleanDotSegments() {
		$url = 'http://example.com/../../outside/';

		$this->assertSame(
			[ $url => false ],
			rocket_clean_files( [ $url ], $this->filesystem(), false )
		);
		$this->assertFileExists( $this->root . '/outside/keep.txt' );
	}

	public function testShouldNotReportClearedWhenFolderIsRefused() {
		$url = 'http://example.com/page/';

		Functions\expect( 'rocket_rrmdir' )->once()->andReturn( false );

		$this->assertSame(
			[ $url => false ],
			rocket_clean_files( [ $url ], $this->filesystem(), false )
		);
	}
}
