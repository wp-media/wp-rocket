<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\Cache\Config\ConfigSubscriber;

use WP_Rocket\Tests\Integration\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Cache\Config\ConfigSubscriber::reject_non_array_settings
 *
 * Saves the option through update_option() with every callback on pre_update_option_wp_rocket_settings registered.
 *
 * @group Config
 */
class Test_RejectNonArraySettings extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldNotChangeStoredSettings( $config, $expected ) {
		delete_option( 'wp_rocket_settings' );

		if ( false !== $config['old_value'] ) {
			add_option( 'wp_rocket_settings', $config['old_value'] );
		}

		$stored = $this->get_stored_settings();

		$this->assertFalse( update_option( 'wp_rocket_settings', $config['value'] ) );
		$this->assertSame( $stored, $this->get_stored_settings() );
		$this->assertSame( $expected, false === $stored ? false : maybe_unserialize( $stored ) );
	}

	/**
	 * Reads the option row from the database, bypassing the object cache and the option_wp_rocket_settings filter.
	 *
	 * @return string|false The serialized value, false if there is no row.
	 */
	private function get_stored_settings() {
		global $wpdb;

		$value = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", 'wp_rocket_settings' ) );

		return null === $value ? false : $value;
	}
}
