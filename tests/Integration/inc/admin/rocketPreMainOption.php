<?php

namespace WP_Rocket\Tests\Integration\inc\admin;

use WP_Rocket\Tests\Integration\TestCase;

/**
 * Test class covering ::rocket_pre_main_option
 *
 * @group admin
 * @group AdminOnly
 * @group Options
 */
class Test_RocketPreMainOption extends TestCase {
	public function set_up() {
		parent::set_up();

		$_POST['option_page'] = WP_ROCKET_PLUGIN_SLUG;
	}

	public function tear_down() {
		unset( $_POST['option_page'] );
		$GLOBALS['wp_settings_errors'] = [];

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldDoExpected( $config, $expected ) {
		$GLOBALS['wp_settings_errors'] = [];

		rocket_pre_main_option( $config['newvalue'], [] );

		$message = '';
		foreach ( get_settings_errors( 'general' ) as $error ) {
			if ( 'invalid_patterns' === $error['code'] ) {
				$message = $error['message'];
			}
		}

		foreach ( $expected['contains'] as $string ) {
			$this->assertStringContainsString( $string, $message );
		}

		foreach ( $expected['not_contains'] as $string ) {
			$this->assertStringNotContainsString( $string, $message );
		}
	}
}
