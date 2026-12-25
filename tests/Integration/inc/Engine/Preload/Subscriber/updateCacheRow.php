<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\Preload\Subscriber;

use WP_Rocket\Tests\Integration\AdminTestCase;

/**
 * Test class covering \WP_Rocket\Engine\Preload\Subscriber::update_cache_row
 *
 * @group Preload
 */
class Test_UpdateCacheRow extends AdminTestCase {
	protected $config;
	private $request;

	public function set_up() {
		parent::set_up();

		$this->request = $GLOBALS['wp']->request;

		// Install the preload cache table.
		self::installPreloadCacheTable();

		add_filter( 'rocket_preload_exclude_urls', [ $this, 'excluded' ] );
		add_filter( 'pre_get_rocket_option_manual_preload', [ $this, 'manual_preload' ] );
	}

	public function tear_down() {
		// Uninstall the preload cache table.
		self::uninstallPreloadCacheTable();

		remove_filter( 'rocket_preload_exclude_urls', [ $this, 'excluded' ] );
		remove_filter( 'pre_get_rocket_option_manual_preload', [ $this, 'rucss' ] );

		$GLOBALS['wp']->request = $this->request;

		parent::tear_down();
	}

	/**
	 * @dataProvider providerTestData
	 */
	public function testShouldDoAsExpected( $config, $expected ) {
		$this->config = $config;

		$GLOBALS['wp']->request = $config['request'] ?? '';

		foreach ( $config['links'] as $link ) {
			self::addCache( $link );
		}

		do_action( 'rocket_after_process_buffer' );

		if ($config['is_preloaded'] ) {
			$this->assertGreaterThan( 0, did_action( 'rocket_preload_completed' ) );
		}

		foreach ( $expected['links'] as $link ) {
			$this->assertSame( $expected['exists'], self::cacheFound( $link ) );
		}
	}

	public function providerTestData() {
		return $this->getTestData( __DIR__, 'updateCacheRow' );
	}

	public function excluded( $regexes ): array {
		return array_merge( $regexes, $this->config['regexes'] );
	}

	public function manual_preload() {
		return $this->config['manual_preload'];
	}
}
