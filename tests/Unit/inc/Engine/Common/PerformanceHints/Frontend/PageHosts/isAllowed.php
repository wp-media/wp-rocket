<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Common\PerformanceHints\Frontend\PageHosts;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Mockery;
use WP_Filesystem_Direct;
use WP_Rocket\Engine\CDN\CDN;
use WP_Rocket\Engine\Common\PerformanceHints\Frontend\PageHosts;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Common\PerformanceHints\Frontend\PageHosts::is_allowed
 *
 * @group PerformanceHints
 */
class Test_IsAllowed extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		if ( ! empty( $config['requires_intl'] ) && ! function_exists( 'idn_to_ascii' ) ) {
			$this->markTestSkipped( 'The intl extension is required to convert internationalized host names.' );
		}

		$this->stubWpParseUrl();

		$this->wp_content_dir = '/var/www/wp-content';

		$site = $config['site_url'] ?? 'http://example.org';

		Functions\when( 'home_url' )->justReturn( $site );
		Functions\when( 'site_url' )->justReturn( $site );
		Functions\when( 'content_url' )->justReturn( $site . '/wp-content' );
		Functions\when( 'trailingslashit' )->alias(
			function ( $value ) {
				return rtrim( $value, '/\\' ) . '/';
			}
		);
		// Like the real function: only the site's own origin (port included) and root-relative URLs map to a file.
		$origin = preg_replace( '#^https?:#', '', $site );
		Functions\when( 'rocket_url_to_path' )->alias(
			function ( $url ) use ( $origin ) {
				$url = preg_replace( '#^https?:#', '', $url );

				if ( 0 === strpos( $url, $origin . '/' ) ) {
					return '/var/www/' . substr( $url, strlen( $origin ) + 1 );
				}

				// No host: relative to the site root.
				return 0 === strpos( $url, '//' ) ? $url : '/var/www/' . ltrim( $url, '/' );
			}
		);

		$cdn = Mockery::mock( CDN::class );
		$cdn->shouldReceive( 'get_cdn_urls' )
			->with( [ 'all', 'images', 'css_and_js', 'css', 'js' ] )
			->andReturn( $config['cdn'] ?? [] );

		$stylesheets = $config['stylesheets'] ?? [];
		$filesystem  = Mockery::mock( WP_Filesystem_Direct::class );

		$lookups = 0;
		$filesystem->shouldReceive( 'is_readable' )->andReturnUsing(
			function ( $file ) use ( $stylesheets, &$lookups ) {
				++$lookups;

				return isset( $stylesheets[ $file ] );
			}
		);
		$filesystem->shouldReceive( 'size' )->andReturnUsing(
			function ( $file ) use ( $stylesheets ) {
				return strlen( $stylesheets[ $file ] );
			}
		);
		$filesystem->shouldReceive( 'get_contents' )->andReturnUsing(
			function ( $file ) use ( $stylesheets ) {
				return $stylesheets[ $file ];
			}
		);

		// The filter runs when the page hosts are collected.
		if ( false === ( $config['should_collect'] ?? true ) ) {
			Filters\expectApplied( 'rocket_performance_hints_allowed_hosts' )->never();
		}

		if ( isset( $config['filter'] ) ) {
			Filters\expectApplied( 'rocket_performance_hints_allowed_hosts' )
				->andReturnUsing(
					function ( $hosts ) use ( $config ) {
						return array_merge( $hosts, $config['filter'] );
					}
				);
		}

		if ( isset( $config['limits'] ) ) {
			Filters\expectApplied( 'rocket_performance_hints_stylesheet_limits' )
				->andReturnUsing(
					function ( $limits ) use ( $config ) {
						return array_merge( $limits, $config['limits'] );
					}
				);
		}

		$page_hosts = new PageHosts( $cdn, $filesystem );
		$page_hosts->set_html( $config['html'] ?? '' );

		$this->assertSame( $expected, $page_hosts->is_allowed( $config['url'] ) );

		if ( isset( $config['max_lookups'] ) ) {
			$this->assertLessThanOrEqual( $config['max_lookups'], $lookups );
		}
	}
}
