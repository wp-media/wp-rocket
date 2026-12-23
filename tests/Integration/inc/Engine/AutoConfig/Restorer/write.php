<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Restorer;

use WP_Rocket\Admin\Options;
use WP_Rocket\Engine\Abilities\Options\AllowedOptions;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\Restorer;
use WP_Rocket\Engine\AutoConfig\Snapshot;
use WP_Rocket\Tests\Integration\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Restorer::write
 *
 * The settings are registered with a spy sanitizer standing for WP Rocket's settings-page sanitizer: it counts its
 * calls and reports "Settings saved." like the real one.
 *
 * A scenario 'config' holds the 'stored' settings row, the 'values' written, the keys to 'unset', an 'older_error' left
 * in $wpdb, whether a filter 'readds' an unset key, and
 * whether a filter 'reverts' every key, the database 'fails' the write, the row is 'deleted' before the write, holds
 * a 'scalar' or reads 'empty' after it. Its 'expected' holds the 'result' of write(), the 'stored' keys of the row after it or the
 * exact 'row' (null when missing), the keys 'missing' from the row after it, and the number of 'writes'.
 *
 * @group AdminOnly
 * @group AutoConfig
 */
class Test_Write extends TestCase {
	private $options_api;
	private $restorer;
	private $original;
	private $sanitized;

	public function set_up() {
		parent::set_up();

		$registered       = get_registered_settings();
		$this->original   = $registered['wp_rocket_settings'] ?? null;
		$this->sanitized  = 0;
		$this->options_api = new Options( 'wp_rocket_' );
		$this->restorer   = new Restorer( $this->options_api, new JobStore(), new Snapshot( $this->options_api, new AllowedOptions() ) );

		if ( null !== $this->original ) {
			unregister_setting( $this->original['group'], 'wp_rocket_settings' );
		}

		register_setting( 'wp_rocket', 'wp_rocket_settings', [ 'sanitize_callback' => [ $this, 'sanitize' ] ] );
		$GLOBALS['wp_settings_errors'] = [];
	}

	public function tear_down() {
		global $wpdb;

		remove_filter( 'pre_update_option_wp_rocket_settings', [ $this, 'revert' ] );
		remove_filter( 'query', [ $this, 'fail_settings_update' ] );
		$wpdb->suppress_errors( false );
		$wpdb->last_error = '';
		unregister_setting( 'wp_rocket', 'wp_rocket_settings' );

		if ( null !== $this->original ) {
			register_setting( $this->original['group'], 'wp_rocket_settings', $this->original );
		}

		$GLOBALS['wp_settings_errors'] = [];

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		global $wpdb;

		$this->options_api->set( 'settings', $config['stored'] );

		if ( isset( $config['scalar'] ) ) {
			// Straight to the database: WP Rocket's own update hooks only accept an array.
			$wpdb->update( $wpdb->options, [ 'option_value' => $config['scalar'] ], [ 'option_name' => 'wp_rocket_settings' ] );
			wp_cache_delete( 'wp_rocket_settings', 'options' );
			wp_cache_delete( 'alloptions', 'options' );
		}

		if ( ! empty( $config['deleted'] ) ) {
			$this->options_api->delete( 'settings' );
		}

		if ( ! empty( $config['empty'] ) ) {
			add_action( 'update_option_wp_rocket_settings', [ $this, 'empty_reads' ] );
		}

		$writes = did_action( 'update_option_wp_rocket_settings' ) + did_action( 'add_option_wp_rocket_settings' );

		if ( ! empty( $config['readds'] ) ) {
			add_filter( 'pre_update_option_wp_rocket_settings', [ $this, 'readd' ] );
		}

		if ( ! empty( $config['reverts'] ) ) {
			add_filter( 'pre_update_option_wp_rocket_settings', [ $this, 'revert' ], 10, 2 );
		}

		if ( ! empty( $config['fails'] ) ) {
			$wpdb->suppress_errors( true );
			add_filter( 'query', [ $this, 'fail_settings_update' ] );
		}

		$this->sanitized              = 0;
		$GLOBALS['wp_settings_errors'] = [];
		$wpdb->last_error             = $config['older_error'] ?? '';

		$result = $this->restorer->write( $config['values'], $config['unset'] ?? [] );

		remove_filter( 'query', [ $this, 'fail_settings_update' ] );
		remove_filter( 'pre_update_option_wp_rocket_settings', [ $this, 'readd' ] );
		$writes = did_action( 'update_option_wp_rocket_settings' ) + did_action( 'add_option_wp_rocket_settings' ) - $writes;
		remove_action( 'update_option_wp_rocket_settings', [ $this, 'empty_reads' ] );
		remove_filter( 'option_wp_rocket_settings', '__return_empty_array' );

		$this->assertSame( $expected['result'], $result );

		if ( isset( $expected['writes'] ) ) {
			$this->assertSame( $expected['writes'], $writes );
		}

		if ( array_key_exists( 'row', $expected ) ) {
			$this->assertSame( $expected['row'], $this->options_api->get( 'settings', null ), 'The row is left as it was.' );
		} else {
			// WP Rocket's own hooks add keys such as minify_js_key to the row: only the keys of the scenario are compared.
			$this->assertSame( $expected['stored'], array_intersect_key( (array) $this->options_api->get( 'settings' ), $expected['stored'] ) );
		}

		foreach ( $expected['missing'] ?? [] as $key ) {
			$this->assertArrayNotHasKey( $key, (array) $this->options_api->get( 'settings' ) );
		}

		$this->assertSame( 0, $this->sanitized, 'The settings-page sanitizer is skipped.' );
		$this->assertSame( [], get_settings_errors(), 'No "Settings saved." notice.' );

		$registered = get_registered_settings();

		$this->assertSame( [ $this, 'sanitize' ], $registered['wp_rocket_settings']['sanitize_callback'] ?? null, 'The setting is registered again.' );
		$this->assertSame( 10, has_filter( 'sanitize_option_wp_rocket_settings', [ $this, 'sanitize' ] ) );
	}

	/**
	 * Stands for WP Rocket's settings-page sanitizer.
	 *
	 * @param mixed $input Submitted value.
	 *
	 * @return mixed
	 */
	public function sanitize( $input ) {
		++$this->sanitized;
		add_settings_error( 'general', 'settings_updated', 'Settings saved.', 'updated' );

		return $input;
	}

	/**
	 * Puts lazyload_css_bg_img back in the row, as another plugin could.
	 *
	 * @param mixed $value New value.
	 *
	 * @return mixed
	 */
	public function readd( $value ) {
		return array_merge( (array) $value, [ 'lazyload_css_bg_img' => 1 ] );
	}

	/**
	 * Makes the row read empty from now on, as a row another request deleted would.
	 */
	public function empty_reads() {
		add_filter( 'option_wp_rocket_settings', '__return_empty_array' );
	}

	/**
	 * Reverts every key, as another plugin could.
	 *
	 * @param mixed $value     New value.
	 * @param mixed $old_value Stored value.
	 *
	 * @return mixed
	 */
	public function revert( $value, $old_value ) {
		return $old_value;
	}

	/**
	 * Breaks the write of the settings row, as a database failure would.
	 *
	 * @param string $query SQL query.
	 *
	 * @return string
	 */
	public function fail_settings_update( $query ) {
		global $wpdb;

		if ( 0 === strpos( $query, "UPDATE `{$wpdb->options}`" ) && false !== strpos( $query, "'wp_rocket_settings'" ) ) {
			return "UPDATE `{$wpdb->prefix}rocket_no_such_table` SET a = 1";
		}

		return $query;
	}
}
