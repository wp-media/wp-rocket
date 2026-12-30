<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Token;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Token::forget and ::forget_wrap_key
 *
 * @group AutoConfig
 */
class Forget extends TestCase {
	/**
	 * Drops the user's cached start token only, never the read token or another user's.
	 */
	public function testShouldForgetTheStartTokenOfTheUser() {
		$this->transients['rocket_auto_config_token_start_7'] = [ 'a', 100 ];
		$this->transients['rocket_auto_config_token_read_7']  = [ 'b', 100 ];
		$this->transients['rocket_auto_config_token_start_8'] = [ 'c', 100 ];

		$this->makeToken()->forget( 7 );

		$this->assertSame( [ 'rocket_auto_config_token_read_7', 'rocket_auto_config_token_start_8' ], array_keys( $this->transients ) );
	}

	/**
	 * Asks the issuer to drop the wrap key of the configured service.
	 */
	public function testShouldForgetTheWrapKeyOfTheService() {
		$token = $this->makeToken();
		$this->issuer->shouldReceive( 'forget_wrap_key' )->once()->with( 'https://service.example.com' );

		$token->forget_wrap_key();
	}

	/**
	 * Does nothing without a service address.
	 */
	public function testShouldNotForgetAWrapKeyWithoutAService() {
		$token = $this->makeToken( [ 'service_url' => '' ] );
		$this->issuer->shouldReceive( 'forget_wrap_key' )->never();

		$token->forget_wrap_key();
	}
}
