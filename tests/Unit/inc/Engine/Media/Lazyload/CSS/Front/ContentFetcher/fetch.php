<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Media\Lazyload\CSS\Front\ContentFetcher;

use Brain\Monkey\Functions;
use Mockery;
use WP_Filesystem_Direct;
use WP_Rocket\Engine\Media\Lazyload\CSS\Front\ContentFetcher;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Media\Lazyload\CSS\Front\ContentFetcher::fetch
 *
 * @group LazyloadCSS
 */
class TestFetch extends TestCase {
	protected $filesystem;
	protected $contentfetcher;

	public function set_up() {
		parent::set_up();

		$this->filesystem = Mockery::mock( WP_Filesystem_Direct::class );

		$this->contentfetcher = new ContentFetcher( $this->filesystem );
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnAsExpected( $config, $expected ) {
		$this->wp_content_dir = $config['wp_content_dir'] ?? '/var/www/html/wp-content';
		$this->abspath        = $config['abspath'] ?? '/var/www/html/';

		Functions\when( 'wp_normalize_path' )->alias(
			function ( $path ) {
				$path = str_replace( '\\', '/', $path );

				return preg_replace( '|(?<=.)/+|', '/', $path );
			}
		);
		Functions\when( 'trailingslashit' )->alias(
			function ( $value ) {
				return rtrim( $value, '/\\' ) . '/';
			}
		);

		if ( isset( $config['realpath'] ) ) {
			// rocket_realpath() adds a leading slash outside Windows, which never matches a drive-letter path.
			Functions\when( 'rocket_realpath' )->alias(
				function ( $path ) use ( $config ) {
					return $path === $config['realpath']['in'] ? $config['realpath']['out'] : $path;
				}
			);
		}

		Functions\expect( 'wp_http_validate_url' )
			->with( $config['path'] )
			->andReturn( $config['is_url'] );

		$this->configure_filesystem( $config );
		$this->configure_url( $config );
		$this->configure_import( $config );

		$this->assertSame(
			$expected,
			$this->contentfetcher->fetch( $config['path'], $config['destination'] )
		);
	}

	protected function configure_filesystem( $config ) {
		if ( $config['is_url'] ) {
			return;
		}

		if ( ! isset( $config['local_path'] ) ) {
			$this->filesystem->shouldReceive( 'get_contents' )->never();

			return;
		}

		$this->filesystem->shouldReceive( 'get_contents' )->once()->with( $config['local_path'] )->andReturn( $config['content'] );
	}

	protected function configure_import( $config ) {
		if ( ! isset( $config['import'] ) ) {
			return;
		}

		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'site_url' )->justReturn( 'http://example.org' );
		Functions\when( 'get_rocket_i18n_uri' )->justReturn( [] );
		Functions\when( 'wp_check_filetype' )->justReturn( [ 'ext' => 'css', 'type' => 'text/css' ] );
		Functions\when( 'rocket_direct_filesystem' )->justReturn( $this->filesystem );
		Functions\expect( 'rocket_url_to_path' )
			->with( $config['import']['url'] )
			->andReturn( $config['import']['path'] );

		$this->filesystem->shouldReceive( 'is_readable' )->with( $config['import']['path'] )->andReturn( true );
		$this->filesystem->shouldReceive( 'get_contents' )->with( $config['import']['path'] )->andReturn( $config['import']['content'] );
	}

	protected function configure_url( $config ) {
		if ( ! $config['is_url'] ) {
			Functions\expect( 'wp_remote_get' )->never();

			return;
		}

		Functions\expect( 'wp_remote_get' )
			->with( $config['path'] )
			->andReturn( $config['response'] );
		Functions\expect( 'wp_remote_retrieve_response_code' )
			->with( $config['response'] )
			->andReturn( $config['code'] );
		Functions\when( 'wp_remote_retrieve_header' )->justReturn( $config['content_type'] ?? '' );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( $config['body'] );
	}
}
