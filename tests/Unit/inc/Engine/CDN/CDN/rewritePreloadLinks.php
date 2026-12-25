<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\CDN\CDN;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Mockery;
use ReflectionProperty;
use RuntimeException;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\CDN\CDN;

/**
 * Test class covering \WP_Rocket\Engine\CDN\CDN::rewrite_preload_links
 *
 * @group CDN
 */
class Test_RewritePreloadLinks extends TestCase {
	const PRELOAD_HTML     = '<link rel="preload" data-rocket-preload as="image" href="http://example.org/wp-content/uploads/a.jpg">';
	const CDN_PRELOAD_HTML = '<link rel="preload" data-rocket-preload as="image" href="https://cdn.example.org/wp-content/uploads/a.jpg">';

	private $cdn;
	private $options;

	public function setUp(): void {
		parent::setUp();

		$this->options = Mockery::mock( Options_Data::class );
		$this->cdn     = new CDN( $this->options );
	}

	/**
	 * @dataProvider providerTestData
	 */
	public function testShouldRewritePreloadLinksToCDN( $config, $html, $expected ) {
		$this->stubUrlFunctions();

		Filters\expectApplied( 'rocket_cdn_relative_paths' )
			->atMost()
			->once()
			->andReturn( $config['relative_paths'] );

		Filters\expectApplied( 'rocket_cdn_exclude_inline_scripts' )
			->zeroOrMoreTimes()
			->andReturn( $config['exclude_scripts'] );

		$options = [
			'cdn'              => [ 0, $config['cdn'] ],
			'cdn_cnames'       => [ [], $config['cnames'] ],
			'cdn_zone'         => [ [], $config['zones'] ],
			'cdn_reject_files' => [ [], $config['reject_files'] ],
		];

		foreach ( $options as $key => $option ) {
			$this->options->shouldReceive( 'get' )
				->with( $key, $option[0] )
				->andReturn( $option[1] );
		}

		$backtrack_limit = ini_get( 'pcre.backtrack_limit' );
		$jit             = ini_get( 'pcre.jit' );

		if ( null !== $config['backtrack_limit'] ) {
			ini_set( 'pcre.jit', '0' ); // phpcs:ignore WordPress.PHP.IniSet.Risky
			ini_set( 'pcre.backtrack_limit', (string) $config['backtrack_limit'] ); // phpcs:ignore WordPress.PHP.IniSet.Risky
		}

		try {
			$this->assertSame( $expected, $this->cdn->rewrite_preload_links( $html ) );
		} finally {
			ini_set( 'pcre.backtrack_limit', $backtrack_limit ); // phpcs:ignore WordPress.PHP.IniSet.Risky
			ini_set( 'pcre.jit', $jit ); // phpcs:ignore WordPress.PHP.IniSet.Risky
		}
	}

	public function testShouldClearCdnPrefixesWhenExclusionFilterThrows() {
		$this->stubUrlFunctions();
		$this->stubCdnOptions();

		Filters\expectApplied( 'rocket_cdn_relative_paths' )->zeroOrMoreTimes()->andReturn( true );
		Filters\expectApplied( 'rocket_cdn_exclude_inline_scripts' )->once()->andThrow( new RuntimeException( 'boom' ) );

		try {
			$this->cdn->rewrite_preload_links( self::PRELOAD_HTML );
			$this->fail( 'The exception thrown by the filter should reach the caller.' );
		} catch ( RuntimeException $exception ) {
			$this->assertSame( 'boom', $exception->getMessage() );
		}

		$prefixes = new ReflectionProperty( CDN::class, 'preload_cdn_prefixes' );
		$prefixes->setAccessible( true );

		$this->assertNull( $prefixes->getValue( $this->cdn ) );
	}

	public function testShouldReuseExclusionFilterValueReadByRewrite() {
		$this->stubUrlFunctions();
		$this->stubCdnOptions();

		Filters\expectApplied( 'rocket_cdn_relative_paths' )->zeroOrMoreTimes()->andReturn( true );
		// One call for each rewrite(), none for the preload pass: the same count as without the preload pass.
		Filters\expectApplied( 'rocket_cdn_exclude_inline_scripts' )->times( 2 )->andReturn( true );

		$this->assertSame( '<p>a</p>', $this->cdn->rewrite( '<p>a</p>' ) );
		$this->assertSame( '<p>b</p>', $this->cdn->rewrite( '<p>b</p>' ) );
		$this->assertSame( self::CDN_PRELOAD_HTML, $this->cdn->rewrite_preload_links( self::PRELOAD_HTML ) );
	}

	public function testShouldApplyExclusionFilterWhenRewriteDidNotRun() {
		$this->stubUrlFunctions();
		$this->stubCdnOptions();

		Filters\expectApplied( 'rocket_cdn_relative_paths' )->zeroOrMoreTimes()->andReturn( true );
		Filters\expectApplied( 'rocket_cdn_exclude_inline_scripts' )->once()->andReturn( true );

		$this->assertSame( self::CDN_PRELOAD_HTML, $this->cdn->rewrite_preload_links( self::PRELOAD_HTML ) );
	}

	public function providerTestData() {
		return $this->getTestData( __DIR__, 'rewritePreloadLinks' );
	}

	private function stubUrlFunctions() {
		Functions\when( 'home_url' )->justReturn( 'http://example.org' );
		Functions\when( 'content_url' )->justReturn( 'http://example.org/wp-content/' );
		Functions\when( 'includes_url' )->justReturn( 'http://example.org/wp-includes/' );
		Functions\when( 'wp_upload_dir' )->justReturn( [ 'baseurl' => 'http://example.org/wp-content/uploads' ] );
		Functions\when( 'rocket_add_url_protocol' )->alias(
			function ( $url ) {
				if ( 0 === strpos( $url, 'http' ) ) {
					return $url;
				}

				return 0 === strpos( $url, '//' ) ? 'http:' . $url : 'http://' . $url;
			}
		);
		Functions\when( 'rocket_remove_url_protocol' )->alias(
			function ( $url ) {
				return str_replace( [ 'http://', 'https://' ], '', $url );
			}
		);
	}

	private function stubCdnOptions() {
		$options = [
			'cdn'              => [ 0, 1 ],
			'cdn_cnames'       => [ [], [ 'https://cdn.example.org' ] ],
			'cdn_zone'         => [ [], [ 'all' ] ],
			'cdn_reject_files' => [ [], [] ],
		];

		foreach ( $options as $key => $option ) {
			$this->options->shouldReceive( 'get' )
				->with( $key, $option[0] )
				->andReturn( $option[1] );
		}
	}
}
