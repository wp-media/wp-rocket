<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Rest;

require_once WP_ROCKET_TESTS_FIXTURES_DIR . '/WP_REST_Request.php';
require_once WP_ROCKET_TESTS_FIXTURES_DIR . '/WP_REST_Response.php';

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\Actions;
use WP_Rocket\Engine\AutoConfig\Rest;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\Rest.
 *
 * A handler scenario 'config' can hold:
 * - 'params': the parameters of the request.
 *
 * A handler scenario 'expected' holds:
 * - 'status': HTTP status of the response.
 * - 'action': ['method', 'args', 'return'] of the call made to the Actions, its return being the body of the response.
 */
abstract class TestCase extends UnitTestCase {
	protected $actions;
	protected $rest;

	public function set_up() {
		parent::set_up();

		Functions\when( 'wp_check_invalid_utf8' )->returnArg();

		$this->actions = Mockery::mock( Actions::class );
		$this->rest    = new Rest( $this->actions );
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
		$this->actions->shouldReceive( $action['method'] )->once()->with( ...$action['args'] )->andReturn( $action['return'] );

		$response = $this->rest->$handler( $request );

		$this->assertSame( $expected['status'], $response->get_status() );
		$this->assertSame( $action['return'], $response->get_data() );
	}
}
