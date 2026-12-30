<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Token;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Engine\AutoConfig\Access\Issuer;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Engine\AutoConfig\Credentials;
use WP_Rocket\Engine\AutoConfig\Token;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\Token.
 *
 * Transients live in $transients, as [ value, ttl ].
 */
abstract class TestCase extends UnitTestCase {
	const TOKEN = 'header.payload.signature';

	/**
	 * Issuer mock.
	 *
	 * @var \Mockery\MockInterface|Issuer
	 */
	protected $issuer;

	/**
	 * Password manager mock.
	 *
	 * @var \Mockery\MockInterface|AppPassword
	 */
	protected $password;

	/**
	 * Credentials mock.
	 *
	 * @var \Mockery\MockInterface|Credentials
	 */
	protected $credentials;

	/**
	 * Transients.
	 *
	 * @var array
	 */
	protected $transients = [];

	/**
	 * Stubs the transients.
	 */
	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();
		Functions\when( 'is_wp_error' )->alias(
			static function ( $thing ) {
				return $thing instanceof \WP_Error;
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
	}

	/**
	 * Builds the Token from a scenario config.
	 *
	 * A scenario 'config' may hold 'service_url' (what Config::get_url() answers), 'key' and 'email' (the saved licence),
	 * 'consent' (whether the user gave it, true when absent) and 'has_password' (whether the user has a current
	 * Application Password, true when absent).
	 *
	 * @param array $config Scenario config.
	 *
	 * @return Token
	 */
	protected function makeToken( array $config = [] ): Token {
		$service = Mockery::mock( Config::class );
		$service->shouldReceive( 'get_url' )->andReturn( $config['service_url'] ?? 'https://service.example.com' );

		$options = Mockery::mock( Options_Data::class );
		$options->shouldReceive( 'get' )->with( 'consumer_key', '' )->andReturn( $config['key'] ?? 'abc123' );
		$options->shouldReceive( 'get' )->with( 'consumer_email', '' )->andReturn( $config['email'] ?? 'owner@example.com' );

		$this->issuer      = Mockery::mock( Issuer::class );
		$this->password    = Mockery::mock( AppPassword::class );
		$this->credentials = Mockery::mock( Credentials::class );

		$this->password->shouldReceive( 'has_password' )->andReturn( $config['has_password'] ?? true );
		$this->credentials->shouldReceive( 'has_consent' )->andReturn( $config['consent'] ?? true );

		return new Token( $service, $options, $this->issuer, $this->password, $this->credentials );
	}

	/**
	 * Gives the answer of the issuer: a token that expires in the given seconds.
	 *
	 * @param int $lifetime Seconds before the token expires.
	 *
	 * @return array
	 */
	protected function issued( int $lifetime = 900 ): array {
		return [
			'grnd'       => self::TOKEN,
			'expires_at' => time() + $lifetime,
		];
	}
}
