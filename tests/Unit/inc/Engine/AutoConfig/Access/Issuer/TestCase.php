<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access\Issuer;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Engine\AutoConfig\Access\Issuer;
use WP_Rocket\Engine\AutoConfig\Access\PasswordLock;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\Access\Issuer.
 *
 * The HTTP functions are replaced: each request is recorded in $requests and answered from $responses, in order.
 * Transients live in $transients, as [ value, ttl ]. The wrap key is a real X25519 key made by the test.
 */
abstract class TestCase extends UnitTestCase {
	const SERVER  = 'https://service.example.com';
	const LICENCE = 'key123|owner@example.com';

	/**
	 * Password manager mock.
	 *
	 * @var \Mockery\MockInterface|AppPassword
	 */
	protected $password;

	/**
	 * Lock mock.
	 *
	 * @var \Mockery\MockInterface|PasswordLock
	 */
	protected $lock;

	/**
	 * Issuer under test.
	 *
	 * @var Issuer
	 */
	protected $issuer;

	/**
	 * Requests sent, as [ method, url, args ].
	 *
	 * @var array
	 */
	protected $requests = [];

	/**
	 * Answers to give, in order: an HTTP array or a WP_Error.
	 *
	 * @var array
	 */
	protected $responses = [];

	/**
	 * Transients.
	 *
	 * @var array
	 */
	protected $transients = [];

	/**
	 * User metas, by user and key.
	 *
	 * @var array
	 */
	protected $metas = [];

	/**
	 * Secret key of the wrap key made for the test.
	 *
	 * @var string
	 */
	protected $secret_key;

	/**
	 * Wrap key made for the test, base64.
	 *
	 * @var string
	 */
	protected $public_key_b64;

	/**
	 * Stubs WordPress and builds the issuer.
	 */
	public function set_up() {
		parent::set_up();

		$keypair              = sodium_crypto_box_keypair();
		$this->secret_key     = sodium_crypto_box_secretkey( $keypair );
		$this->public_key_b64 = base64_encode( sodium_crypto_box_publickey( $keypair ) );

		$this->rocket_version = '3.25';

		Functions\when( '__' )->returnArg();
		Functions\when( 'is_wp_error' )->alias(
			static function ( $thing ) {
				return $thing instanceof \WP_Error;
			}
		);
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'home_url' )->justReturn( 'https://example.org' );
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		Functions\when( 'wp_remote_retrieve_response_code' )->alias(
			static function ( $response ) {
				return $response['response']['code'];
			}
		);
		Functions\when( 'wp_remote_retrieve_body' )->alias(
			static function ( $response ) {
				return $response['body'];
			}
		);
		Functions\when( 'wp_remote_post' )->alias(
			function ( $url, $args ) {
				return $this->answer( 'POST', $url, $args );
			}
		);
		Functions\when( 'wp_remote_get' )->alias(
			function ( $url, $args ) {
				return $this->answer( 'GET', $url, $args );
			}
		);
		Functions\when( 'get_transient' )->alias(
			function ( $name ) {
				return isset( $this->transients[ $name ] ) ? $this->transients[ $name ][0] : false;
			}
		);
		Functions\when( 'set_transient' )->alias(
			function ( $name, $value, $ttl ) {
				$this->transients[ $name ] = [ $value, $ttl ];

				return true;
			}
		);
		Functions\when( 'delete_transient' )->alias(
			function ( $name ) {
				unset( $this->transients[ $name ] );

				return true;
			}
		);
		Functions\when( 'get_user_meta' )->alias(
			function ( $user_id, $key ) {
				return $this->metas[ $user_id ][ $key ] ?? '';
			}
		);
		Functions\when( 'update_user_meta' )->alias(
			function ( $user_id, $key, $value ) {
				$this->metas[ $user_id ][ $key ] = $value;

				return true;
			}
		);
		Functions\when( 'get_userdata' )->alias(
			static function ( $user_id ) {
				return 7 === $user_id ? (object) [ 'user_login' => 'admin' ] : false;
			}
		);

		$this->password = Mockery::mock( AppPassword::class );
		$this->lock     = Mockery::mock( PasswordLock::class );
		$this->lock->shouldReceive( 'run' )->andReturnUsing(
			static function ( $user_id, $callback ) {
				return $callback();
			}
		);

		$this->issuer = new Issuer( $this->password, $this->lock );
	}

	/**
	 * Records a request and gives the next answer.
	 *
	 * @param string $method HTTP method.
	 * @param string $url    URL.
	 * @param array  $args   Arguments.
	 *
	 * @return mixed
	 */
	private function answer( $method, $url, $args ) {
		$this->requests[] = [ $method, $url, $args ];

		return array_shift( $this->responses );
	}

	/**
	 * Builds a token the sanity check accepts.
	 *
	 * @param array $payload Claims replacing the defaults.
	 * @param array $header  Header fields replacing the defaults.
	 *
	 * @return string
	 */
	protected function makeToken( array $payload = [], array $header = [] ): string {
		$header  = array_merge(
			[
				'alg' => 'EdDSA',
				'typ' => 'JWT',
			],
			$header
			);
		$payload = array_merge(
			[
				'jti' => 'grn:2@int:grnd:wp-rocket:ai-config/01HZX',
				'exp' => time() + 900,
			],
			$payload
		);
		$encode  = static function ( array $part ) {
			return rtrim( strtr( base64_encode( (string) json_encode( $part ) ), '+/', '-_' ), '=' );
		};

		return $encode( $header ) . '.' . $encode( $payload ) . '.signature';
	}

	/**
	 * Builds an HTTP answer.
	 *
	 * @param int   $status HTTP status.
	 * @param mixed $body   Body: an array is encoded as JSON, a string is sent as is.
	 *
	 * @return array
	 */
	protected function http( int $status, $body ): array {
		return [
			'response' => [ 'code' => $status ],
			'body'     => is_array( $body ) ? (string) json_encode( $body ) : (string) $body,
		];
	}

	/**
	 * Builds the answer of the wrap key route.
	 *
	 * @param array $extra Fields replacing the defaults.
	 *
	 * @return array
	 */
	protected function wrapKeyAnswer( array $extra = [] ): array {
		return $this->http(
			200,
			array_merge(
				[
					'key_id'     => 'key-1',
					'public_key' => $this->public_key_b64,
					'expires_at' => time() + 3600,
				],
				$extra
			)
		);
	}

	/**
	 * Builds the answer of the issuer route.
	 *
	 * @param array $extra Fields replacing the defaults.
	 *
	 * @return array
	 */
	protected function issuerAnswer( array $extra = [] ): array {
		return $this->http( 200, array_merge( [ 'grnd' => $this->makeToken() ], $extra ) );
	}
}
