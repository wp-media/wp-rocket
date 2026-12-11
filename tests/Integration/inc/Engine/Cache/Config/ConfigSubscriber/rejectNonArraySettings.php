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
		$this->assertSame( 1, has_filter( 'pre_update_option_wp_rocket_settings', [ $this->get_config_subscriber(), 'reject_non_array_settings' ] ) );

		delete_option( 'wp_rocket_settings' ); // @phpstan-ignore-line

		if ( false !== $config['old_value'] ) {
			add_option( 'wp_rocket_settings', $config['old_value'] );
		}

		$stored = $this->get_stored_settings();

		$this->assertFalse( update_option( 'wp_rocket_settings', $config['value'] ) ); // @phpstan-ignore-line
		$this->assertSame( $stored, $this->get_stored_settings() );
	}

	/**
	 * Gets the ConfigSubscriber instance registered by the plugin.
	 *
	 * @return object
	 */
	private function get_config_subscriber() {
		$container = apply_filters( 'rocket_container', null );

		return $container->get( 'cache_config' );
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
