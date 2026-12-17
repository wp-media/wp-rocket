<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Token;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Engine\AutoConfig\Token;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\Token.
 *
 * A scenario 'config' may hold 'service_url' (what Config::get_url() answers), 'key' and 'email' (the saved licence),
 * and 'issuer' (the value of WP_ROCKET_AI_CONFIG_ISSUER_URL, undefined when absent).
 */
abstract class TestCase extends UnitTestCase {
	/**
	 * Builds the Token from a scenario config.
	 *
	 * @param array $config Scenario config.
	 *
	 * @return Token
	 */
	protected function makeToken( array $config ): Token {
		Functions\when( '__' )->returnArg();
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );

		if ( array_key_exists( 'issuer', $config ) ) {
			$this->constants['WP_ROCKET_AI_CONFIG_ISSUER_URL'] = $config['issuer'];
		}

		$service = Mockery::mock( Config::class );
		$service->shouldReceive( 'get_url' )->andReturn( $config['service_url'] ?? 'https://service.example.com' );

		$options = Mockery::mock( Options_Data::class );
		$options->shouldReceive( 'get' )->with( 'consumer_key', '' )->andReturn( $config['key'] ?? 'abc123' );
		$options->shouldReceive( 'get' )->with( 'consumer_email', '' )->andReturn( $config['email'] ?? 'owner@example.com' );

		return new Token( $service, $options );
	}
}
