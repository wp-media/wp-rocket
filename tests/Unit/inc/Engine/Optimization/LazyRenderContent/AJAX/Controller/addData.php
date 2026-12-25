<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Optimization\LazyRenderContent\AJAX\Controller;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\Media\AboveTheFold\Context\Context;
use WP_Rocket\Engine\Optimization\LazyRenderContent\AJAX\Controller;
use WP_Rocket\Engine\Optimization\LazyRenderContent\Database\Queries\LazyRenderContent;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering WP_Rocket\Engine\Optimization\LazyRenderContent\AJAX\Controller::add_data
 *
 * @group LazyRenderContent
 */
class Test_AddData extends TestCase {
	private $query;
	private $controller;
	private $context;

	private $temp_post = [];

	protected function setUp(): void {
		parent::setUp();
		$this->query      = $this->createPartialMock( LazyRenderContent::class, [ 'add_item' ] );
		$this->context    = Mockery::mock( Context::class );
		$this->controller = new Controller( $this->query, $this->context );
		$this->temp_post  = $_POST;


		$this->stubEscapeFunctions();
	}

	protected function tearDown(): void {
		unset( $_POST );
		$_POST = $this->temp_post;

		parent::tearDown();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->stubEscapeFunctions();
		$this->stubTranslationFunctions();

		$_POST = [
			'url'       => addslashes( $config['url'] ),
			'is_mobile' => addslashes( $config['is_mobile'] ),
			'results'   => addslashes( $config['results'] ),
			'status'    => addslashes( $config['status'] ?? 'success' ),
		];

		Functions\expect( 'check_ajax_referer' )
			->once()
			->with( 'rocket_beacon', 'rocket_beacon_nonce' )
			->andReturn( true );

		$this->context->shouldReceive( 'is_allowed' )
			->atMost()
			->once()
			->andReturn( $config['filter'] );

		Functions\when( 'sanitize_text_field' )->alias(
			function ( $value ) {
				return is_string( $value ) ? strip_tags( $value ) : $value;
			}
		);

		Functions\when( 'current_time' )
			->justReturn( $expected['item']['last_accessed'] );

		$this->query->method( 'add_item' )
			->with( $expected['item'] )
			->willReturn( $expected['result'] );

		Functions\when( 'wp_unslash' )->alias(
			function ( $value ) {
				return is_string( $value ) ? stripslashes( $value ) : $value;
			}
		);

		if ( isset( $config['max_number'] ) ) {
			Filters\expectApplied( 'rocket_lrc_hashes_number' )
				->once()
				->andReturn( $config['max_number'] );
		}

		$this->stubWpParseUrl();

		$this->assertSame( [ 'lrc' => $expected['message'] ], $this->controller->add_data() );
	}

	public function testShouldNotFailWhenPostedResultsIsAnArray() {
		$this->stubEscapeFunctions();
		$this->stubTranslationFunctions();

		$_POST = [
			'url'       => 'http://example.org/test-page/',
			'is_mobile' => 'false',
			'results'   => [ 'lrc' => [] ],
			'status'    => 'success',
		];

		Functions\expect( 'check_ajax_referer' )->once()->with( 'rocket_beacon', 'rocket_beacon_nonce' );

		$this->context->shouldReceive( 'is_allowed' )->once()->andReturn( true );
		$this->context->shouldReceive( 'get_extensions' )->andReturn( [ 'woff2' ] );
		$this->context->shouldReceive( 'get_exclusions' )->andReturn( [] );

		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'current_time' )->justReturn( null );
		$this->stubWpParseUrl();

		$this->query->method( 'add_item' )->willReturn( true );

		$this->assertIsArray( $this->controller->add_data() );
	}
}
