<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Media\PreloadFonts\Frontend\Controller;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\Common\PerformanceHints\Frontend\PageHosts;
use WP_Rocket\Engine\Media\PreloadFonts\Context\Context;
use WP_Rocket\Engine\Media\PreloadFonts\Database\Queries\PreloadFonts as PreloadFontsQuery;
use WP_Rocket\Engine\Media\PreloadFonts\Frontend\Controller;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Media\PreloadFonts\Frontend\Controller::add_preload_fonts_in_head
 *
 * @group PreloadFonts
 */
class Test_AddPreloadFontsInHead extends TestCase {
	private $wp;

	protected function setUp(): void {
		parent::setUp();

		$this->wp      = $GLOBALS['wp'] ?? null;
		$GLOBALS['wp'] = (object) [ 'request' => '' ];
	}

	protected function tearDown(): void {
		$GLOBALS['wp'] = $this->wp;

		parent::tearDown();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$query      = $this->createPartialMock( PreloadFontsQuery::class, [ 'get_row' ] );
		$context    = Mockery::mock( Context::class );
		$page_hosts = Mockery::mock( PageHosts::class );

		$this->stubEscapeFunctions();

		Functions\when( 'home_url' )->justReturn( 'http://example.org' );
		Functions\when( 'add_query_arg' )->justReturn( '' );
		Functions\when( 'untrailingslashit' )->alias(
			function ( $value ) {
				return rtrim( $value, '/\\' );
			}
		);
		Functions\when( 'wp_parse_args' )->alias(
			function ( $args, $defaults ) {
				return array_merge( $defaults, $args );
			}
		);

		$context->shouldReceive( 'is_allowed' )->andReturn( $config['is_allowed'] );
		$context->shouldReceive( 'is_mobile_allowed' )->andReturn( false );

		$query->method( 'get_row' )
			->with( 'http://example.org', false )
			->willReturn( null === $config['row'] ? false : (object) $config['row'] );

		$page_hosts->shouldReceive( 'is_allowed' )
			->andReturnUsing(
				function ( $font ) use ( $config ) {
					return ! in_array( $font, $config['disallowed'] ?? [], true );
				}
			);

		$controller = new Controller( Mockery::mock( Options_Data::class ), $query, $context, $page_hosts );

		$this->assertSame( $expected, $controller->add_preload_fonts_in_head( $config['items'] ) );
	}
}
