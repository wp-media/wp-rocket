<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Media\PreconnectExternalDomains\Frontend\Controller;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\Media\PreconnectExternalDomains\Context\Context;
use WP_Rocket\Engine\Media\PreconnectExternalDomains\Database\Queries\PreconnectExternalDomains as PreconnectQuery;
use WP_Rocket\Engine\Media\PreconnectExternalDomains\Database\Row\PreconnectExternalDomains as PreconnectRow;
use WP_Rocket\Engine\Media\PreconnectExternalDomains\Frontend\Controller;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering WP_Rocket\Engine\Media\PreconnectExternalDomains\Frontend\Controller::can_cdn_insert_resource_hints
 *
 * @group PreconnectExternalDomains
 */
class Test_CanCdnInsertResourceHints extends TestCase {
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
	 * @dataProvider rows
	 */
	public function testShouldReturnExpected( $row, $expected ) {
		$query   = $this->createPartialMock( PreconnectQuery::class, [ 'get_row' ] );
		$context = Mockery::mock( Context::class );

		$this->stubWpParseUrl();

		Functions\when( 'home_url' )->justReturn( 'http://example.org' );
		Functions\when( 'add_query_arg' )->justReturn( '' );
		Functions\when( 'untrailingslashit' )->alias(
			function ( $value ) {
				return rtrim( $value, '/\\' );
			}
		);

		$context->shouldReceive( 'is_allowed' )->andReturn( true );
		$context->shouldReceive( 'is_mobile_allowed' )->andReturn( false );

		$query->method( 'get_row' )
			->with( 'http://example.org', false )
			->willReturn( null === $row ? false : new PreconnectRow( (object) $row ) );

		$controller = new Controller( $query, $context );

		$this->assertSame( $expected, $controller->can_cdn_insert_resource_hints( true ) );
	}

	public function rows(): array {
		return [
			'no row'                           => [ null, true ],
			'row with a valid origin'          => [
				[
					'status'  => 'completed',
					'domains' => json_encode( [ 'https://fonts.example.com' ] ),
				],
				false,
			],
			'row with only invalid entries'    => [
				[
					'status'  => 'completed',
					'domains' => json_encode( [ 'https://fonts.example.com/css?family=x', 'javascript:alert(1)', 'not a url' ] ),
				],
				true,
			],
			'row with an invalid and a valid'  => [
				[
					'status'  => 'completed',
					'domains' => json_encode( [ 'not a url', 'https://cdn.example.net' ] ),
				],
				false,
			],
		];
	}
}
