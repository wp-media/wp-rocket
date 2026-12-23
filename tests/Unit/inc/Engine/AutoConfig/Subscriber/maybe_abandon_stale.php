<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Subscriber;

use Brain\Monkey\Functions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Subscriber::maybe_abandon_stale
 *
 * A scenario 'config' holds whether the user is 'capable', what Actions::maybe_abandon_stale() answers ('changed'),
 * the request 'method', whether it runs under 'wp_cli' and whether the headers were 'sent'. Its 'expected' holds the
 * number of 'calls' to Actions and whether the page is 'redirected'.
 *
 * @group AutoConfig
 */
class MaybeAbandonStale extends TestCase {
	private $method;

	public function set_up() {
		parent::set_up();

		$this->method = $_SERVER['REQUEST_METHOD'] ?? null;
	}

	public function tear_down() {
		if ( null === $this->method ) {
			unset( $_SERVER['REQUEST_METHOD'] );
		} else {
			$_SERVER['REQUEST_METHOD'] = $this->method;
		}

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$_SERVER['REQUEST_METHOD'] = $config['method'] ?? 'GET';
		$this->constants           = [
			'WP_CLI'               => $config['wp_cli'] ?? false,
			'WP_ROCKET_IS_TESTING' => true,
		];

		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'add_query_arg' )->justReturn( '/wp-admin/options-general.php?page=wprocket' );
		Functions\expect( 'current_user_can' )->once()->with( 'rocket_manage_options' )->andReturn( $config['capable'] );

		$this->actions->shouldReceive( 'maybe_abandon_stale' )->times( $expected['calls'] )->andReturn( $config['changed'] ?? false );
		$this->subscriber->shouldReceive( 'headers_sent' )->andReturn( $config['sent'] ?? false );

		if ( $expected['redirected'] ) {
			Functions\expect( 'wp_safe_redirect' )->once()->with( '/wp-admin/options-general.php?page=wprocket' );
			Functions\expect( 'wp_die' )->once();
		} else {
			Functions\expect( 'wp_safe_redirect' )->never();
			Functions\expect( 'wp_die' )->never();
		}

		$this->subscriber->maybe_abandon_stale();
	}
}
