<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Admin\RocketInsights\Recommendations\Render;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\Admin\Beacon\Beacon;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\DataManager;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\Overrides\Overrides;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\Render;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering the "More info" chat prompt of \WP_Rocket\Engine\Admin\RocketInsights\Recommendations\Render
 *
 * @covers \WP_Rocket\Engine\Admin\RocketInsights\Recommendations\Render::get_recommendations_widget
 * @covers \WP_Rocket\Engine\Admin\RocketInsights\Recommendations\Render::get_dashboard_recommendations
 *
 * @group RocketInsights
 * @group Recommendations
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class Test_GetRecommendationsMoreInfo extends TestCase {
	protected function setUp(): void {
		parent::setUp();

		Functions\stubEscapeFunctions();
		Functions\stubTranslationFunctions();
		Functions\when( 'esc_url' )->returnArg();
		Functions\when( 'sanitize_key' )->returnArg();
		Functions\when( 'wp_parse_args' )->alias(
			function ( $args, $defaults = [] ) {
				return array_merge( $defaults, (array) $args );
			}
		);
		Functions\when( 'wp_strip_all_tags' )->alias(
			function ( $text ) {
				return trim( strip_tags( $text ) );
			}
		);

		$filesystem = Mockery::mock();
		$filesystem->shouldReceive( 'is_readable' )->andReturn( true );
		Functions\when( 'rocket_direct_filesystem' )->justReturn( $filesystem );
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldDoExpected( $config, $expected ): void {
		$data_manager = Mockery::mock( DataManager::class );
		$beacon       = Mockery::mock( Beacon::class );

		$data_manager->shouldReceive( 'has_tracked_pages' )->andReturn( true );
		$data_manager->shouldReceive( 'get_section_from_option_slug' )->andReturn( 'file_optimization' );
		$beacon->shouldReceive( 'get_suggest' )->andReturn(
			[
				'id'  => 'abc',
				'url' => 'https://docs.example.org/help',
			]
		);

		$render = new Render( dirname( __DIR__, 8 ) . '/views/settings', $data_manager, new Overrides(), $beacon );

		$html = 'dashboard' === $config['view']
			? $render->get_dashboard_recommendations( $config['recommendations'] )
			: $render->get_recommendations_widget( $config['recommendations'] );

		$this->assertStringContainsString( $expected['prompt'], $html );
		$this->assertStringContainsString( 'data-wpr_track_button="Documentation Link"', $html );
	}
}
