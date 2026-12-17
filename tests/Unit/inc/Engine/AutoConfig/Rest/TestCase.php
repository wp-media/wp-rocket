<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Rest;

require_once WP_ROCKET_TESTS_FIXTURES_DIR . '/WP_REST_Request.php';
require_once WP_ROCKET_TESTS_FIXTURES_DIR . '/WP_REST_Response.php';

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\Actions;
use WP_Rocket\Engine\AutoConfig\LogAction;
use WP_Rocket\Engine\AutoConfig\Rest;
use WP_Rocket\Engine\AutoConfig\SaveAction;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\Rest.
 *
 * A handler scenario 'config' can hold:
 * - 'params': the parameters of the request.
 * - 'display': true when the answer holds job rows, so the functions building their display fields are stubbed.
 *
 * A handler scenario 'expected' holds:
 * - 'status': HTTP status of the response.
 * - 'action': ['method', 'args', 'return', 'target' (default 'actions', or 'save_action')] of the call made to the Actions, its return being the body of the response.
 * - 'log_address': the body is not the return as is: its job and jobs[0] carry the same log_url holding this text, and
 *   jobs[1] has an empty log_url.
 */
abstract class TestCase extends UnitTestCase {
	protected $actions;
	protected $log;
	protected $save_action;
	protected $rest;

	public function set_up() {
		parent::set_up();

		Functions\when( 'wp_check_invalid_utf8' )->returnArg();
		Functions\when( '__' )->returnArg();
		Functions\when( 'sanitize_key' )->alias(
			function ( $key ) {
				return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) );
			}
		);

		$this->actions     = Mockery::mock( Actions::class );
		$this->log         = Mockery::mock( LogAction::class );
		$this->save_action = Mockery::mock( SaveAction::class );
		$this->rest        = new Rest( $this->actions, $this->log, $this->save_action );
	}

	/**
	 * Calls a handler of the controller and asserts what a scenario expects.
	 *
	 * @param string $handler  Handler name.
	 * @param array  $config   Scenario config.
	 * @param array  $expected Scenario expected.
	 */
	protected function assertHandler( string $handler, array $config, array $expected ): void {
		Functions\when( 'get_current_user_id' )->justReturn( 7 );
		Functions\when( 'wp_get_current_user' )->justReturn( (object) [ 'user_login' => 'admin' ] );

		$request = new \WP_REST_Request();

		foreach ( $config['params'] ?? [] as $name => $value ) {
			$request->set_param( $name, $value );
		}

		$action = $expected['action'];
		$target = $action['target'] ?? 'actions';
		$this->$target->shouldReceive( $action['method'] )->once()->with( ...$action['args'] )->andReturn( $action['return'] );

		if ( ! empty( $config['display'] ) ) {
			$this->stubDisplayFunctions();
		}

		$response = $this->rest->$handler( $request );
		$data     = $response->get_data();

		$this->assertSame( $expected['status'], $response->get_status() );

		if ( isset( $expected['log_address'] ) ) {
			$this->assertStringContainsString( $expected['log_address'], $data['job']['log_url'] );
			$this->assertSame( $data['job']['log_url'], $data['jobs'][0]['log_url'] );
			$this->assertSame( '', $data['jobs'][1]['log_url'] );
		} else {
			$this->assertSame( $action['return'], $data );
		}
	}

	/**
	 * Stubs the WordPress functions that build the display fields of a job row.
	 */
	private function stubDisplayFunctions(): void {
		Functions\when( 'rest_url' )->returnArg();
		Functions\when( 'wp_create_nonce' )->justReturn( 'abc123' );
		Functions\when( 'esc_url_raw' )->returnArg();
		Functions\when( 'wp_date' )->justReturn( '2026-01-01 10:00' );
		Functions\when( 'add_query_arg' )->alias(
			function ( $name, $value, $url ) {
				return $url . '?' . $name . '=' . $value;
			}
		);
	}
}
