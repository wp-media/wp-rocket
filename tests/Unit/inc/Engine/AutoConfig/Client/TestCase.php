<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Client;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\AutoConfig\Client;
use WP_Rocket\Engine\AutoConfig\ClientResult;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Engine\License\API\User;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\Client.
 *
 * A scenario 'config' can hold:
 * - 'service_url': value of WP_ROCKET_AUTOCONFIG_URL, null to leave it undefined.
 * - 'email': licence email returned by the options.
 * - 'answer': ['code', 'body' (string or array to encode), 'headers', 'pad_to' (length to pad the body with spaces)].
 * - 'error': message of the WP_Error returned instead of an answer.
 *
 * A scenario 'expected' only asserts the keys it holds, see assertResult().
 */
abstract class TestCase extends UnitTestCase {
	const SERVICE  = 'https://service.example.com';
	const JOB_ID   = 'CONFIG--01HZX0000000000000000000AA';
	const PASSWORD = 'pass word 1234 abcd';
	const KEY      = 'LICENSEKEY123456';

	protected $options;
	protected $client;
	protected $calls = [];
	protected $response;
	protected $filters_seen = [];

	public function set_up() {
		parent::set_up();

		if ( ! defined( 'DAY_IN_SECONDS' ) ) {
			define( 'DAY_IN_SECONDS', 86400 );
		}

		$this->constants['WP_ROCKET_AUTOCONFIG_URL'] = self::SERVICE;
		$this->calls                                 = [];
		$this->filters_seen                          = [];

		$this->options = Mockery::mock( Options_Data::class );
		$this->options->shouldReceive( 'get' )->with( 'consumer_email', '' )->andReturn( 'owner@example.com' )->byDefault();
		$this->options->shouldReceive( 'get' )->with( 'consumer_key', '' )->andReturn( self::KEY )->byDefault();

		Functions\when( '__' )->returnArg();
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'home_url' )->alias(
			function ( $path = '' ) {
				return 'https://site.example.com' . $path;
			}
		);
		Functions\when( 'trailingslashit' )->alias(
			function ( $value ) {
				return rtrim( $value, '/' ) . '/';
			}
		);
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		Functions\when( 'wp_strip_all_tags' )->alias( 'strip_tags' );
		Functions\when( 'is_wp_error' )->alias(
			function ( $thing ) {
				return $thing instanceof \WP_Error;
			}
		);
		Functions\when( 'wp_remote_retrieve_response_code' )->alias(
			function ( $response ) {
				return $response['response']['code'];
			}
		);
		Functions\when( 'wp_remote_retrieve_body' )->alias(
			function ( $response ) {
				return $response['body'];
			}
		);
		Functions\when( 'wp_remote_retrieve_header' )->alias(
			function ( $response, $name ) {
				return $response['headers'][ $name ] ?? '';
			}
		);

		$recorder = function ( $method ) {
			return function ( $url, $args ) use ( $method ) {
				$this->calls[]      = [
					'method' => $method,
					'url'    => $url,
					'args'   => $args,
				];
				$this->filters_seen = [
					'host' => false !== has_filter( 'http_request_host_is_external' ),
					'port' => false !== has_filter( 'http_allowed_safe_ports' ),
				];

				return $this->response;
			};
		};

		Functions\when( 'wp_safe_remote_post' )->alias( $recorder( 'POST' ) );
		Functions\when( 'wp_safe_remote_get' )->alias( $recorder( 'GET' ) );

		$this->client = new Client( new Config( $this->entitledUser() ), $this->options );
	}

	/**
	 * Sets the site and the service answer from a scenario 'config'.
	 *
	 * @param array $config Scenario config.
	 */
	protected function arrange( array $config ): void {
		if ( array_key_exists( 'service_url', $config ) ) {
			if ( null === $config['service_url'] ) {
				unset( $this->constants['WP_ROCKET_AUTOCONFIG_URL'] );
			} else {
				$this->constants['WP_ROCKET_AUTOCONFIG_URL'] = $config['service_url'];
			}
		}

		if ( isset( $config['email'] ) ) {
			$this->options->shouldReceive( 'get' )->with( 'consumer_email', '' )->andReturn( $config['email'] );
		}

		if ( isset( $config['error'] ) ) {
			$error = Mockery::mock( 'WP_Error' );
			$error->shouldReceive( 'get_error_message' )->andReturn( $config['error'] );
			$this->response = $error;

			return;
		}

		if ( isset( $config['answer'] ) ) {
			$answer = $config['answer'];
			$body   = $answer['body'] ?? '';
			$body   = is_array( $body ) ? json_encode( $body ) : $body;

			if ( isset( $answer['pad_to'] ) ) {
				$body .= str_repeat( ' ', $answer['pad_to'] - strlen( $body ) );
			}

			$this->response = [
				'response' => [ 'code' => $answer['code'] ],
				'body'     => $body,
				'headers'  => $answer['headers'] ?? [],
			];
		}
	}

	/**
	 * Asserts what a scenario 'expected' holds about the result and the request sent.
	 *
	 * @param ClientResult $result   Result of the call.
	 * @param array        $expected Scenario expected.
	 */
	protected function assertResult( ClientResult $result, array $expected ): void {
		$getters = [
			'ok'          => 'is_ok',
			'kind'        => 'kind',
			'http_status' => 'http_status',
			'job_id'      => 'job_id',
			'retry_after' => 'retry_after',
			'options'     => 'options',
			'unreadable'  => 'is_unreadable',
			'data'        => 'data',
		];

		foreach ( $getters as $key => $getter ) {
			if ( array_key_exists( $key, $expected ) ) {
				$this->assertSame( $expected[ $key ], $result->$getter(), $key );
			}
		}

		foreach ( [ 'summary', 'ui_steps', 'settings' ] as $field ) {
			if ( isset( $expected[ $field ] ) ) {
				$this->assertSame( $expected[ $field ], $result->data()[ $field ], $field );
			}
		}

		if ( isset( $expected['settings_count'] ) ) {
			$this->assertCount( $expected['settings_count'], $result->data()['settings'] );
		}

		if ( ! empty( $expected['has_message'] ) ) {
			$this->assertNotSame( '', $result->message() );
		}

		if ( isset( $expected['message_contains'] ) ) {
			$this->assertStringContainsString( $expected['message_contains'], $result->message() );
		}

		foreach ( $expected['message_excludes'] ?? [] as $text ) {
			$this->assertStringNotContainsString( $text, $result->message() );
		}

		foreach ( $expected['data_excludes'] ?? [] as $text ) {
			$this->assertStringNotContainsString( $text, json_encode( $result->data() ) );
		}

		foreach ( $expected['data_clean'] ?? [] as $path => $forbidden ) {
			$value = $result->data();
			foreach ( explode( '.', $path ) as $segment ) {
				$value = $value[ $segment ];
			}
			foreach ( $forbidden as $text ) {
				$this->assertStringNotContainsString( $text, $value );
			}
		}

		foreach ( $expected['json_safe'] ?? [] as $field ) {
			$this->assertNotFalse( json_encode( $result->data()[ $field ] ) );
		}

		foreach ( $expected['max_bytes'] ?? [] as $field => $max ) {
			$this->assertLessThanOrEqual( $max, strlen( $result->data()[ $field ] ) );
		}

		if ( ! empty( $expected['no_calls'] ) ) {
			$this->assertSame( [], $this->calls );
		}

		if ( isset( $expected['request'] ) ) {
			$this->assertRequest( $expected['request'] );
		}

		if ( ! empty( $expected['filters_only_around_call'] ) ) {
			$this->assertTrue( $this->filters_seen['host'] );
			$this->assertTrue( $this->filters_seen['port'] );
			$this->assertFalse( has_filter( 'http_request_host_is_external' ) );
			$this->assertFalse( has_filter( 'http_allowed_safe_ports' ) );
		}
	}

	/**
	 * Asserts the first request sent.
	 *
	 * @param array $expected Keys: method, url, args, headers, headers_missing, header_names_exclude, body_raw, body, body_missing.
	 */
	private function assertRequest( array $expected ): void {
		$call = $this->calls[0];

		foreach ( [ 'method', 'url' ] as $key ) {
			if ( isset( $expected[ $key ] ) ) {
				$this->assertSame( $expected[ $key ], $call[ $key ] );
			}
		}

		foreach ( $expected['args'] ?? [] as $name => $value ) {
			$this->assertSame( $value, $call['args'][ $name ] );
		}

		foreach ( $expected['headers'] ?? [] as $name => $value ) {
			$this->assertSame( $value, $call['args']['headers'][ $name ] );
		}

		foreach ( $expected['headers_missing'] ?? [] as $name ) {
			$this->assertArrayNotHasKey( $name, $call['args']['headers'] );
		}

		if ( isset( $expected['header_names_exclude'] ) ) {
			foreach ( array_keys( $call['args']['headers'] ) as $name ) {
				$this->assertStringNotContainsStringIgnoringCase( $expected['header_names_exclude'], $name );
			}
		}

		if ( isset( $expected['body_raw'] ) ) {
			$this->assertSame( $expected['body_raw'], $call['args']['body'] );
		}

		$body = isset( $call['args']['body'] ) ? json_decode( $call['args']['body'], true ) : [];

		foreach ( $expected['body'] ?? [] as $name => $value ) {
			$this->assertSame( $value, $body[ $name ] );
		}

		foreach ( $expected['body_missing'] ?? [] as $name ) {
			$this->assertArrayNotHasKey( $name, $body );
		}
	}

	/**
	 * A licence allowed to use the feature: the client never asks, but Config needs one.
	 *
	 * @return User
	 */
	protected function entitledUser(): User {
		$user = Mockery::mock( User::class );
		$user->shouldReceive( 'can_use_ai_configurator' )->andReturn( true )->byDefault();

		return $user;
	}
}
