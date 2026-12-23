<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Token;

use Mockery;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Token::for_start and ::for_read
 *
 * @group AutoConfig
 */
class Get extends TestCase {
	/**
	 * Checks the arguments given to the library, or the error returned before calling it.
	 *
	 * @dataProvider configTestData
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 *
	 * @param array $config   Scenario config, with 'method' (for_start or for_read) and an optional 'user_login'.
	 * @param array $expected Expected 'args' sent to the library, or 'error' code returned without calling it.
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$wap_client = Mockery::mock( 'alias:WP_Rocket\Dependencies\GroupOne\WapClient\WapClient' );

		if ( isset( $expected['error'] ) ) {
			$wap_client->shouldNotReceive( 'get_grnd_token' );
		} else {
			$wap_client->shouldReceive( 'get_grnd_token' )->once()->with( $expected['args'] )->andReturn( 'header.payload.signature' );
		}

		$token  = $this->makeToken( $config );
		$result = isset( $config['user_login'] ) ? $token->{$config['method']}( 7, $config['user_login'] ) : $token->{$config['method']}( 7 );

		if ( isset( $expected['error'] ) ) {
			$this->assertInstanceOf( \WP_Error::class, $result );
			$this->assertSame( $expected['error'], $result->get_error_code() );

			return;
		}

		$this->assertSame( 'header.payload.signature', $result );
	}
}
