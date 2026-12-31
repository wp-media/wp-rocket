<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Admin\Settings\Render;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Dependencies\WPMedia\PluginFamily\Model\PluginFamily;
use WP_Rocket\Engine\Admin\Settings\Render;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Admin\Settings\Render::render_fields
 *
 * @covers \WP_Rocket\Engine\Admin\Settings\Render::render_fields
 *
 * @group SettingsPage
 */
class Test_RenderFields extends TestCase {
	protected function setUp(): void {
		parent::setUp();

		Functions\stubTranslationFunctions();
		Functions\when( 'wp_parse_args' )->alias(
			function ( $args, $defaults = [] ) {
				return array_merge( $defaults, (array) $args );
			}
		);
		Functions\when( 'sanitize_html_class' )->returnArg();
		Functions\when( 'sanitize_key' )->returnArg();
		Functions\when( 'esc_attr' )->alias(
			function ( $text ) {
				return htmlspecialchars( (string) $text, ENT_QUOTES );
			}
		);
		Functions\when( 'wp_strip_all_tags' )->alias(
			function ( $text ) {
				return trim( strip_tags( $text ) );
			}
		);
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldDoExpected( $config, $expected ): void {
		$received = [];

		/** @var \Mockery\MockInterface&Render $render The field templates are not part of this test. */
		$render = Mockery::mock( Render::class, [ 'vfs://views', Mockery::mock( PluginFamily::class ) ] )->makePartial();
		$render->shouldReceive( $config['field']['type'] )->once()->andReturnUsing(
			function ( $args ) use ( &$received ): void {
				$received = $args;
			}
		);

		$render->set_settings( $config['settings'] );
		$render->render_fields( [ 'field_id' => $config['field'] ], $config['page'] ?? '', $config['section'] ?? '' );

		foreach ( $expected as $key => $value ) {
			$this->assertSame( $value, $received[ $key ], $key );
		}

		$this->assertStringNotContainsString( 'data-wpr-more-info', wp_json_encode( $received ) );
	}
}
