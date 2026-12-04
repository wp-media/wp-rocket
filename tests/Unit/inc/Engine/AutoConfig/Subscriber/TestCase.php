<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Subscriber;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\Actions;
use WP_Rocket\Engine\AutoConfig\Subscriber;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\Subscriber.
 *
 * An ajax scenario 'config' can hold:
 * - 'nonce': false when the nonce check fails.
 * - 'capable': false when the user lacks the capability.
 * - 'post': the posted fields.
 *
 * An ajax scenario 'expected' can hold:
 * - 'exception': message of the exception ending the request.
 * - 'forbidden': HTTP status of the forbidden answer sent.
 * - 'action': ['method', 'args', 'return'] of the call made to the Actions, its return being sent as a success or an error.
 */
abstract class TestCase extends UnitTestCase {
	protected $actions;
	protected $subscriber;

	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();
		Functions\when( 'wp_unslash' )->alias(
			function ( $value ) {
				// The real function also takes arrays and leaves other values alone.
				return is_string( $value ) ? stripslashes( $value ) : $value;
			}
		);
		Functions\when( 'wp_check_invalid_utf8' )->returnArg();

		$this->actions    = Mockery::mock( Actions::class );
		$this->subscriber = new Subscriber( $this->actions );
	}

	public function tear_down() {
		$_POST = [];

		parent::tear_down();
	}

	/**
	 * Calls an ajax handler of the subscriber and asserts what a scenario expects.
	 *
	 * @param string $handler  Handler name.
	 * @param array  $config   Scenario config.
	 * @param array  $expected Scenario expected.
	 */
	protected function assertAjax( string $handler, array $config, array $expected ): void {
		if ( false === ( $config['nonce'] ?? true ) ) {
			Functions\expect( 'check_ajax_referer' )->once()->with( 'rocket-ajax' )->andReturnUsing( $this->ending( 'bad nonce' ) );
			Functions\expect( 'current_user_can' )->never();
			Functions\expect( 'wp_send_json_success' )->never();
			Functions\expect( 'wp_send_json_error' )->never();
			$this->actions->shouldReceive( 'consent', 'start', 'status', 'cancel' )->never();
		} elseif ( false === ( $config['capable'] ?? true ) ) {
			Functions\expect( 'check_ajax_referer' )->once()->with( 'rocket-ajax' );
			Functions\expect( 'current_user_can' )->once()->with( 'rocket_manage_options' )->andReturn( false );
			Functions\expect( 'wp_send_json_error' )->once()->with(
				Mockery::on(
					function ( $data ) {
						return 'forbidden' === $data['code'];
					}
				),
				$expected['forbidden']
			)->andReturnUsing( $this->ending( $expected['exception'] ) );
			Functions\expect( 'wp_send_json_success' )->never();
			$this->actions->shouldReceive( 'consent', 'start', 'status', 'cancel' )->never();
		} else {
			Functions\expect( 'check_ajax_referer' )->once()->with( 'rocket-ajax' );
			Functions\expect( 'current_user_can' )->once()->with( 'rocket_manage_options' )->andReturn( true );
			Functions\when( 'get_current_user_id' )->justReturn( 7 );
			Functions\when( 'wp_get_current_user' )->justReturn( (object) [ 'user_login' => 'admin' ] );

			$_POST = $config['post'] ?? [];

			$action = $expected['action'];
			$this->actions->shouldReceive( $action['method'] )->once()->with( ...$action['args'] )->andReturn( $action['return'] );

			if ( $action['return']['success'] ) {
				Functions\expect( 'wp_send_json_success' )->once()->with( $action['return'] );
				Functions\expect( 'wp_send_json_error' )->never();
			} else {
				Functions\expect( 'wp_send_json_error' )->once()->with( $action['return'] );
				Functions\expect( 'wp_send_json_success' )->never();
			}
		}

		if ( isset( $expected['exception'] ) ) {
			$this->expectException( \RuntimeException::class );
			$this->expectExceptionMessage( $expected['exception'] );
		}

		$this->subscriber->$handler();
	}

	/**
	 * Gets a stub throwing as the real functions do when they end the request.
	 *
	 * @param string $message Message of the exception.
	 *
	 * @return callable
	 */
	private function ending( string $message ): callable {
		return function () use ( $message ) {
			throw new \RuntimeException( $message );
		};
	}
}
