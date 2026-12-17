<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\LogsPage;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\LogsPage;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\LogsPage.
 *
 * The site timezone is simulated by wp_date(): the test shifts the timestamp by the 'offset' (in seconds) of the scenario.
 */
abstract class TestCase extends UnitTestCase {
	const OFFSET = 7200;

	protected $store;
	protected $page;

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
		Functions\when( 'get_option' )->alias(
			function ( $name ) {
				return [
					'date_format' => 'Y-m-d',
					'time_format' => 'H:i',
				][ $name ];
			}
		);
		Functions\when( 'wp_date' )->alias(
			function ( $format, $timestamp ) {
				return gmdate( str_replace( 'T', '\C\E\S\T', $format ), $timestamp + self::OFFSET );
			}
		);

		$this->store = Mockery::mock( JobStore::class );
		$this->page  = new LogsPage( '/templates/', $this->store );
	}
}
