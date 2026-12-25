<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Optimization\Minify\JS\Minify;

use Brain\Monkey\Functions;
use Brain\Monkey\Filters;
use Mockery;
use WP_Rocket\Engine\Optimization\AssetsLocalCache;
use WP_Rocket\Engine\Optimization\DynamicLists\DynamicLists;
use WP_Rocket\Engine\Optimization\Minify\JS\Minify;
use WP_Rocket\Tests\Unit\inc\Engine\Optimization\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\Minify\JS\Minify::optimize
 *
 * @group  Optimize
 * @group  MinifyJS
 * @group  Minify
 */
class Test_Optimize extends TestCase {
	protected $path_to_test_data = '/inc/Engine/Optimization/Minify/JS/Minify/optimize.php';
	protected $minify;
	private $local_cache;
	private $dynamic_lists;

	public function setUp() : void {
		parent::setUp();

		$GLOBALS['wp_scripts'] = (object) [
			'registered' => [
				'jquery-core' => (object) [
					'src' => 'wp-includes/js/jquery/jquery.js',
				],
			],
		];

		$this->options
			->shouldReceive( 'get' )
			->andReturnArg( 1 );

		$this->local_cache = Mockery::mock( AssetsLocalCache::class );
		$this->dynamic_lists = Mockery::mock( DynamicLists::class );
		$this->minify = new Minify( $this->options, $this->local_cache, $this->dynamic_lists );
	}

	/**
	 * @dataProvider providerTestData
	 */
	public function testShouldMinifyJS( $original, $expected, $cdn_hosts, $cdn_url, $site_url, $external_url, $has_integrity = false, $valid_integrity = true ) {
		Filters\expectApplied( 'rocket_disable_meta_generator' )
			->atMost()
			->once()
			->andReturn( true );

		Filters\expectApplied( 'rocket_minify_excluded_external_js' )
			->andReturn( ['cse.google.com/cse.js'] );

		Filters\expectApplied( 'rocket_cdn_hosts' )
			->zeroOrMoreTimes()
			->with( [], [ 'all', 'css_and_js', 'js' ] )
			->andReturn( $cdn_hosts );

		Filters\expectApplied( 'rocket_asset_url' )
			->zeroOrMoreTimes()
			->andReturnUsing( function ( $url ) use ( $cdn_url, $site_url ) {
				return str_replace( $cdn_url, $site_url, $url );
			} );

		Filters\expectApplied( 'rocket_js_url' )
			->zeroOrMoreTimes()
			->andReturnUsing( function ( $url, $original_url ) use ( $cdn_url ) {
				return str_replace( 'http://example.org', $cdn_url, $url );
			} );

		$this->local_cache
			->shouldReceive( 'get_filepath' )
			->zeroOrMoreTimes()
			->with( $external_url )
			->andReturnUsing(function () use ($external_url) {
				$url_parts = parse_url($external_url);
				return'wp-content/cache/min/3rd-party/' .
					$url_parts['host'] . str_replace( '/', '-', $url_parts['path'] );
			});

		$this->local_cache
			->shouldReceive( 'get_content' )
			->zeroOrMoreTimes()
			->with( $external_url )
			->andReturn( 'console.log("hello world");' );

		$this->local_cache
			->shouldReceive( 'validate_integrity' )
			->zeroOrMoreTimes()
			->andReturnUsing( function ( $asset_match ) use ($has_integrity, $valid_integrity) {
				if ( $has_integrity ) {
					if ( ! $valid_integrity ) {
						return false;
					}

					return preg_replace( '#integrity\s*=[\'"](.*)-(.*)[\'"]#Ui', '', $asset_match[0] );
				}
				return $asset_match[0];
			} );

		$this->dynamic_lists->shouldReceive('get_exclude_js_templates')
			->andReturn(['data-minify', 'data-no-minify']);

		Functions\expect( 'add_query_arg' )->andReturnUsing( function ( $key, $value, $url ) {
			return $url . '?' . $key . '=' . $value;
		} );

		$optimized_html = $this->minify->optimize( $original );

		foreach ($expected['files'] as $file) {
			$file_mtime = $this->filesystem->mtime( $file );
			if ( $file_mtime ) {
				// Local file URLs are encoded per segment, external ones keep "@" as is.
				foreach ( array_unique( [ implode( '/', array_map( 'rawurlencode', explode( '/', $file ) ) ), $file ] ) as $url_path ) {
					$expected['html'] = str_replace( $url_path . "?ver={{mtime}}", $url_path . "?ver=" . $file_mtime, $expected['html'] );
				}
			}
		}

		$this->assertSame(
			$this->format_the_html( $expected['html'] ),
			$this->format_the_html( $optimized_html )
		);

		$this->assertFilesExists( $expected['files'] );

		foreach ( $expected['not_files'] ?? [] as $file ) {
			$this->assertFalse( $this->filesystem->exists( $file ) );
		}

		foreach ( $expected['files'] as $file ) {
			if ( false !== strpos( $file, '/3rd-party/' ) ) {
				$this->assertMatchesRegularExpression( '#/3rd-party/[a-f0-9]{32}/(?:[A-Za-z0-9_@-]+(?:\.(?:\d[A-Za-z0-9_@-]*|min|slim))*/)*[A-Za-z0-9_@-]+(?:\.(?:\d[A-Za-z0-9_@-]*|min|slim))*\.js(?:\.gz)?$#', $file );
			}
		}

		foreach ( $expected['exclusions_matching'] ?? [] as $exclusion ) {
			$this->assertMatchesRegularExpression( '#(' . preg_quote( $exclusion, '#' ) . ')#i', $optimized_html );
		}
	}
}
