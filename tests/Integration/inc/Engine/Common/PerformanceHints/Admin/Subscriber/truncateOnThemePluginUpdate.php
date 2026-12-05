<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\Common\PerformanceHints\Admin\Subscriber;

use WP_Rocket\Tests\Integration\TestCase;

/**
 * Test class covering WP_Rocket\Engine\Common\PerformanceHints\Admin\Subscriber::truncate_on_theme_plugin_update
 *
 * @group PerformanceHints
 */
class Test_TruncateOnThemePluginUpdate extends TestCase {
	protected $config;

	public static function set_up_before_class() {
		parent::set_up_before_class();

		// Install in set_up_before_class because of exists() requiring not temporary table.
		self::installAtfTable();
		self::installLrcTable();
		self::installPreloadFontsTable();
		self::installPreconnectExternalDomainsTable();
	}

	public static function tear_down_after_class() {
		self::uninstallAtfTable();
		self::uninstallLrcTable();
		self::uninstallPreloadFontsTable();
		self::uninstallPreconnectDomainsTable();

		parent::tear_down_after_class();
	}

	public function set_up() {
		parent::set_up();

		// Core also hooks wp_version_check(), wp_update_plugins() and wp_update_themes() on this
		// action, which would send unmocked HTTP requests to WordPress.org.
		$this->unregisterAllCallbacksExcept( 'upgrader_process_complete', 'truncate_on_theme_plugin_update' );
	}

	public function tear_down() {
		$this->restoreWpHook( 'upgrader_process_complete' );

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldDoAsExpected( $config, $expected ) {
		$this->config = $config;
		$container    = apply_filters( 'rocket_container', null );

		foreach ( $config['rows'] as $row ) {
			self::addLcp( $row );
		}

		update_option( 'active_plugins', [ 'foo/foo.php' ] );

		$items = [
			'active_theme'   => get_stylesheet(),
			'inactive_theme' => 'some-inactive-theme',
			'active_plugin'  => 'foo/foo.php',
		];
		$item  = $items[ $config['item'] ];

		add_filter(
			'rocket_performance_hints_clean_on_update',
			function ( $truncate, $type, $slug ) use ( $config, $item ) {
				return $config['type'] === $type && $item === $slug ? $config['opt_in'] : $truncate;
			},
			10,
			3
		);

		do_action(
			'upgrader_process_complete',
			null,
			[
				'action'              => 'update',
				'type'                => $config['type'],
				$config['type'] . 's' => [ $item ],
			]
		);

		$this->assertCount( $expected, $container->get( 'atf_query' )->query() );
		$this->assertSame( $expected ? 0 : 1, did_action( 'rocket_after_clear_performance_hints_data' ) );
	}
}
