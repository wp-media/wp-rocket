<?php

namespace WP_Rocket\Tests\Unit\inc\admin;

use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering ::rocket_reject_non_array_settings
 *
 * @group admin
 * @group Options
 * @group SaveOptions
 */
class Test_RocketRejectNonArraySettings extends TestCase {
	protected $mock_rocket_get_constant = false;

	protected function setUp(): void {
		parent::setUp();

		if ( ! defined( 'WP_ROCKET_SLUG' ) ) {
			define( 'WP_ROCKET_SLUG', 'wp_rocket_settings' );
		}

		if ( ! defined( 'WP_ROCKET_PLUGIN_SLUG' ) ) {
			define( 'WP_ROCKET_PLUGIN_SLUG', 'wprocket' );
		}

		require_once WP_ROCKET_PLUGIN_ROOT . 'inc/admin/options.php';
	}

	/**
	 * @dataProvider nonArrayValueProvider
	 */
	public function testShouldReturnOldValueWhenNewValueIsNotAnArray( $value ) {
		$old = [ 'cdn' => 1, 'consumer_key' => 'key' ];

		$this->assertSame( $old, rocket_reject_non_array_settings( $value, $old ) );
	}

	public function testShouldReturnNewValueWhenArray() {
		$new = [ 'cdn' => 0 ];

		$this->assertSame( $new, rocket_reject_non_array_settings( $new, [ 'cdn' => 1 ] ) );
	}

	public function nonArrayValueProvider(): array {
		return [
			'false' => [ false ],
			'null'   => [ null ],
			'string' => [ 'abc' ],
		];
	}
}
