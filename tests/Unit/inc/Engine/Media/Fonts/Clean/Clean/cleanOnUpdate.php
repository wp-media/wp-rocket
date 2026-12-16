<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Media\Fonts\Clean\Clean;

use Mockery;
use Brain\Monkey\Functions;
use WP_Rocket\Engine\Media\Fonts\Clean\Clean;
use WP_Rocket\Engine\Media\Fonts\Filesystem;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * @covers \WP_Rocket\Engine\Media\Fonts\Clean\Clean::clean_on_update
 * @group  HostFontsLocally
 */
class Test_CleanOnUpdate extends TestCase {
	private $filesystem;
	private $clean;

	public function setUp(): void {
		parent::setUp();

		Functions\when( 'get_current_blog_id' )->justReturn( 1 );

		$this->constants['WP_ROCKET_CACHE_ROOT_PATH'] = 'vfs://public/wp-content/cache/';

		$this->filesystem = Mockery::mock( Filesystem::class );
		$this->clean      = new Clean( $this->filesystem );
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldDoExpected( $old_version, $expected ) {
		if ( $expected ) {
			$this->filesystem->shouldReceive( 'delete_all_files_from_directory' )
				->once()
				->with( 'vfs://public/wp-content/cache/fonts/1/' );
		} else {
			$this->filesystem->shouldNotReceive( 'delete_all_files_from_directory' );
		}

		$this->clean->clean_on_update( '3.24.5', $old_version );
	}
}
