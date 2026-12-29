<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\Admin\Settings\Page;

use Brain\Monkey\Functions;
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

	/**
	 * Home URL of the scenario, empty to keep the test site one.
	 *
	 * @var string
	 */
	private $home_url = '';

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
		delete_transient( 'rocketcdn_status' );
		remove_filter( 'home_url', [ $this, 'home_url_cb' ] );
		$this->restoreWpHook( 'rocket_after_settings_radio_options' );

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldConvertEveryMoreInfoLinkAndLeaveNoMarker( $config, $expected ) {
		$this->config = $config;

		Functions\when( 'rocket_valid_key' )->justReturn( true );
		Functions\when( 'wp_get_environment_type' )->justReturn( $config['environment'] );

		// The RocketCDN section only shows on a live site.
		if ( ! empty( $config['home_url'] ) ) {
			$this->home_url = $config['home_url'];
			add_filter( 'home_url', [ $this, 'home_url_cb' ] );
		}

		$container = apply_filters( 'rocket_container', null );
		$page      = $container->get( 'settings_page' );

		$this->render                 = $this->getNonPublicPropertyValue( 'render', Page::class, $page );
		$this->original_plugin_family = $this->getNonPublicPropertyValue( 'plugin_family', Render::class, $this->render );

		// PluginFamily includes its data file with require_once, which returns true from the second render of the process on.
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
			function ( $args ) use ( $page ): void {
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
	 * Returns the home URL of the scenario.
	 *
	 * @return string
	 */
	public function home_url_cb(): string {
		return $this->home_url;
	}

	/**
	 * Sets the plugin family of the Render under test.
	 *
	 * @param PluginFamily $plugin_family Plugin family.
	 */
	private function setPluginFamily( PluginFamily $plugin_family ) {
		$this->set_reflective_property( $plugin_family, 'plugin_family', $this->render );
	}
}
