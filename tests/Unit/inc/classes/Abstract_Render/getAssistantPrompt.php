<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\classes\Abstract_Render;

use Brain\Monkey\Functions;
use WP_Rocket\Abstract_Render;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Abstract_Render::get_assistant_prompt and ::get_more_info_attributes
 *
 * @covers \WP_Rocket\Abstract_Render::get_assistant_prompt
 * @covers \WP_Rocket\Abstract_Render::get_more_info_attributes
 *
 * @group AbstractRender
 */
class Test_GetAssistantPrompt extends TestCase {
	protected function setUp(): void {
		parent::setUp();

		Functions\stubTranslationFunctions();
		Functions\when( 'esc_attr' )->alias(
			function ( $text ) {
				return htmlspecialchars( $text, ENT_QUOTES );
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
		$render = new class( 'vfs://views' ) extends Abstract_Render {};

		$prompt = $render->get_assistant_prompt( $config['page'], $config['feature'] );

		$this->assertSame( $expected['prompt'], $prompt );
		$this->assertSame(
			[
				'data-wap-prompt'        => $prompt,
				'data-wpr_track_button'  => 'Documentation Link',
				'data-wpr_track_context' => 'General',
			],
			$render->get_more_info_attributes( $prompt )
		);
	}
}
