<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Subscriber;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\Actions;
use WP_Rocket\Engine\AutoConfig\LogAction;
use WP_Rocket\Engine\AutoConfig\Subscriber;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\Subscriber.
 *
 * An ajax scenario 'config' can hold:
 * - 'nonce': false when the nonce check fails.
 * - 'capable': false when the user lacks the capability.
 * - 'post': the posted fields.
 * - 'display': true when the answer holds job rows, so the functions building their display fields are stubbed.
 *
 * An ajax scenario 'expected' can hold:
 * - 'exception': message of the exception ending the request.
 * - 'forbidden': HTTP status of the forbidden answer sent.
 * - 'action': ['method', 'args', 'return'] of the call made to the Actions, its return being sent as a success or an error.
 * - 'log_address': the sent answer is not the return as is: its job and jobs[0] carry the same log_url holding this text, and jobs[1] has an empty log_url.
 */
abstract class TestCase extends UnitTestCase {
	protected $actions;
	protected $log;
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
		$this->log        = Mockery::mock( LogAction::class );
		$this->subscriber = new Subscriber( $this->actions, $this->log );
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

			if ( ! empty( $config['display'] ) ) {
				$this->stubDisplayFunctions();
			}

			if ( isset( $expected['log_address'] ) ) {
				$address = $expected['log_address'];

				Functions\expect( 'wp_send_json_success' )->once()->with(
					Mockery::on(
						function ( $data ) use ( $address ) {
							return false !== strpos( $data['job']['log_url'], $address )
								&& $data['jobs'][0]['log_url'] === $data['job']['log_url']
								&& '' === $data['jobs'][1]['log_url'];
						}
					)
				);
				Functions\expect( 'wp_send_json_error' )->never();
			} elseif ( $action['return']['success'] ) {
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
	 * Stubs the WordPress functions that build the display fields of a job row.
	 */
	private function stubDisplayFunctions(): void {
		Functions\when( 'admin_url' )->returnArg();
		Functions\when( 'wp_create_nonce' )->justReturn( 'abc123' );
		Functions\when( 'esc_url_raw' )->returnArg();
		Functions\when( 'wp_date' )->justReturn( '2026-01-01 10:00' );
		Functions\when( 'add_query_arg' )->alias(
			function ( $args, $url ) {
				return $url . '?' . http_build_query( $args );
			}
		);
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
