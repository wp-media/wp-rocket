<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\Common\PerformanceHints\Admin\Subscriber;

use WP_Rocket\Tests\Integration\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Common\PerformanceHints\Admin\Subscriber::clear_beacon_data_on_upgrade
 *
 * @group PerformanceHints
 */
class Test_ClearBeaconDataOnUpgrade extends TestCase {
	public static function set_up_before_class() {
		parent::set_up_before_class();

		// Install in set_up_before_class because of exists() requiring not temporary table.
		self::installAtfTable();
		self::installLrcTable();
	}

	public static function tear_down_after_class() {
		self::uninstallAtfTable();
		self::uninstallLrcTable();

		parent::tear_down_after_class();
	}

	public function tear_down() {
		remove_filter( 'rocket_above_the_fold_optimization', '__return_false' );
		remove_filter( 'rocket_lrc_optimization', '__return_false' );

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldEmptyTables( $config, $expected ) {
		if ( ! $config['features_enabled'] ) {
			add_filter( 'rocket_above_the_fold_optimization', '__return_false' );
			add_filter( 'rocket_lrc_optimization', '__return_false' );

			$this->assertFalse( rocket_valid_key() );
		}

		foreach ( $config['atf_rows'] as $row ) {
			self::addLcp( $row );
		}

		foreach ( $config['lrc_rows'] as $row ) {
			self::addLrc( $row );
		}

		$container = apply_filters( 'rocket_container', null );

		$this->assertNotEmpty( $container->get( 'atf_query' )->query() );
		$this->assertNotEmpty( $container->get( 'lrc_query' )->query() );

		$warm_up_count = did_action( 'rocket_after_clear_performance_hints_data' );

		do_action( 'wp_rocket_upgrade', '3.24.5', '3.24.4' );

		$this->assertCount( $expected['atf_count'], $container->get( 'atf_query' )->query() );
		$this->assertCount( $expected['lrc_count'], $container->get( 'lrc_query' )->query() );
		$this->assertSame( $warm_up_count, did_action( 'rocket_after_clear_performance_hints_data' ) );
	}
}
