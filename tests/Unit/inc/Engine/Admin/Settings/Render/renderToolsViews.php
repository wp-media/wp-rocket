<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Admin\Settings\Render;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Dependencies\WPMedia\PluginFamily\Model\PluginFamily;
use WP_Rocket\Engine\Admin\Settings\Render;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Renders the real Tools views: their "More info" links open the support chat with the view title.
 *
 * @covers \WP_Rocket\Abstract_Render::generate
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 *
 * @group SettingsPage
 */
class Test_RenderToolsViews extends TestCase {
	protected function setUp(): void {
		parent::setUp();

		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();
		Functions\when( 'esc_url' )->returnArg();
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
		$render = new Render( dirname( __DIR__, 7 ) . '/views', Mockery::mock( PluginFamily::class ) );

		$html = $render->generate( $config['template'], $config['data'] );

		$this->assertSame( $expected['count'], substr_count( $html, 'data-wap-prompt="' . $expected['prompt'] . '"' ) );
		$this->assertStringContainsString( 'data-wpr_track_button="Documentation Link"', $html );
		$this->assertStringNotContainsString( 'data-beacon-article', $html );
	}
}
