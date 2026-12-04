<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\Admin\Settings\Page;

use Brain\Monkey\Functions;
use ReflectionProperty;
use WP_Rocket\Dependencies\WPMedia\PluginFamily\Model\PluginFamily;
use WP_Rocket\Engine\Admin\Settings\Page;
use WP_Rocket\Engine\Admin\Settings\Render;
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

	/**
	 * Plugin family of the Render under test, put back after the test.
	 *
	 * @var PluginFamily
	 */
	private $original_plugin_family;

	/**
	 * Render under test.
	 *
	 * @var Render|null
	 */
	private $render;

	public function set_up() {
		parent::set_up();

		delete_transient( 'rocketcdn_pricing' );

		// The radio sub-fields are printed by the Page that registered this hook: keep the one under test.
		$this->unregisterAllCallbacks( 'rocket_after_settings_radio_options' );
	}

	public function tear_down() {
		if ( $this->render ) {
			$this->setPluginFamily( $this->original_plugin_family );
		}

		delete_transient( 'rocketcdn_pricing' );
		$this->restoreWpHook( 'rocket_after_settings_radio_options' );

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldConvertEveryMoreInfoLinkAndLeaveNoMarker( $config, $expected ) {
		$this->config = $config;

		Functions\when( 'rocket_valid_key' )->justReturn( true );

		$container = apply_filters( 'rocket_container', null );
		$page      = $container->get( 'settings_page' );

		$page_render = new ReflectionProperty( Page::class, 'render' );
		$page_render->setAccessible( true );
		$this->render = $page_render->getValue( $page );

		// PluginFamily includes its data file with require_once, which returns true from the second render of the process on.
		$plugin_family_property = new ReflectionProperty( Render::class, 'plugin_family' );
		$plugin_family_property->setAccessible( true );
		$this->original_plugin_family = $plugin_family_property->getValue( $this->render );
		$this->setPluginFamily(
			new class() extends PluginFamily {
				public function get_filtered_plugins( string $main_plugin ): array {
					return [
						'categorized'   => [],
						'uncategorized' => [],
					];
				}
			}
		);

		add_action(
			'rocket_after_settings_radio_options',
			function ( $args ) use ( $page ) {
				$page->display_radio_options_sub_fields( $args['sub_fields'] );
			}
		);

		ob_start();
		$page->render_page();
		$html = ob_get_clean();

		foreach ( $expected['contains'] as $string ) {
			$this->assertStringContainsString( $string, $html );
		}

		foreach ( $expected['not_contains'] as $string ) {
			$this->assertStringNotContainsString( $string, $html );
		}
	}

	/**
	 * Sets the plugin family of the Render under test.
	 *
	 * @param PluginFamily $plugin_family Plugin family.
	 */
	private function setPluginFamily( PluginFamily $plugin_family ) {
		$property = new ReflectionProperty( Render::class, 'plugin_family' );
		$property->setAccessible( true );
		$property->setValue( $this->render, $plugin_family );
	}
}
