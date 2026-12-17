<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobPresenter;

use Brain\Monkey\Functions;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\JobPresenter.
 */
abstract class TestCase extends UnitTestCase {
	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();
		Functions\when( 'rest_url' )->alias(
			function ( $path ) {
				return 'https://site.example.com/wp-json/' . $path;
			}
		);
		Functions\when( 'wp_create_nonce' )->justReturn( 'abc123' );
		Functions\when( 'esc_url_raw' )->returnArg();
		Functions\when( 'add_query_arg' )->alias(
			function ( $name, $value, $url ) {
				return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . $name . '=' . $value;
			}
		);
		Functions\when( 'wp_date' )->alias(
			function ( $format, $timestamp ) {
				return gmdate( $format, $timestamp );
			}
		);
	}
}
