<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\Admin\Settings\Page;

use Brain\Monkey\Functions;
use WP_Rocket\Tests\Integration\IsolateHookTrait;
use WP_Rocket\Tests\Integration\TestCase;

/**
 * Test class covering the "More info" links of the rendered settings page
 *
 * @uses \WP_Rocket\Engine\Admin\Settings\Render::render_fields
 * @uses \WP_Rocket\Engine\Admin\Settings\Render::render_settings_fields
 * @uses ::rocket_valid_key
 *
 * @group AdminOnly
 * @group SettingsPage
 */
class Test_PageMoreInfoLinks extends TestCase {
	use IsolateHookTrait;

	public function set_up() {
		parent::set_up();

		// The radio sub-fields are printed by the Page that registered this hook: keep the one under test.
		$this->unregisterAllCallbacks( 'rocket_after_settings_radio_options' );
	}

	public function tear_down() {
		$this->restoreWpHook( 'rocket_after_settings_radio_options' );

		parent::tear_down();
	}

	public function testShouldConvertEveryMoreInfoLinkAndLeaveNoMarker() {
		Functions\when( 'rocket_valid_key' )->justReturn( true );

		$container = apply_filters( 'rocket_container', null );
		$page      = $container->get( 'settings_page' );

		add_action(
			'rocket_after_settings_radio_options',
			function ( $args ) use ( $page ) {
				$page->display_radio_options_sub_fields( $args['sub_fields'] );
			}
		);

		ob_start();
		$page->render_page();
		$html = ob_get_clean();

		$this->assertStringNotContainsString( 'data-wpr-more-info', $html );
		$this->assertStringContainsString( '&gt; &#039;Combine JavaScript files', $html );
		$this->assertStringContainsString( '&gt; &#039;Fallback critical CSS&#039;"', $html );
		$this->assertStringContainsString( 'data-wpr_track_button="Documentation Link"', $html );
		$this->assertStringNotContainsString( 'data-wap-prompt="I need help with &#039;&#039;', $html );
	}
}
