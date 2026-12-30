<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Token;

use WP_Error;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Token::for_start and ::for_read
 *
 * @group AutoConfig
 */
class Get extends TestCase {
	/**
	 * Asks the issuer, or returns the error before calling it.
	 *
	 * @dataProvider configTestData
	 *
	 * @param array $config   Scenario config, with 'method' (for_start or for_read) and an optional 'user_login'.
	 * @param array $expected Expected 'issue' arguments given to the issuer, or 'error' code returned without calling it.
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$token = $this->makeToken( $config );

		if ( isset( $expected['error'] ) ) {
			$this->issuer->shouldNotReceive( 'issue' );
		} else {
			$this->issuer->shouldReceive( 'issue' )->once()->with( 7, $expected['credentials'], $expected['server_url'], $expected['license_key'] )->andReturn( $this->issued() );
		}

		$result = isset( $config['user_login'] ) ? $token->{$config['method']}( 7, $config['user_login'] ) : $token->{$config['method']}( 7 );

		if ( isset( $expected['error'] ) ) {
			$this->assertInstanceOf( WP_Error::class, $result );
			$this->assertSame( $expected['error'], $result->get_error_code() );

			return;
		}

		$this->assertSame( self::TOKEN, $result );
	}

	/**
	 * Caches a start token until a minute before it expires, apart from the read token.
	 */
	public function testShouldCacheTheStartTokenUntilAMinuteBeforeItExpires() {
		$token = $this->makeToken();
		$this->issuer->shouldReceive( 'issue' )->once()->andReturn( $this->issued( 900 ) );

		$this->assertSame( self::TOKEN, $token->for_start( 7 ) );

		$this->assertArrayHasKey( 'rocket_auto_config_token_start_7', $this->transients );
		$this->assertArrayNotHasKey( 'rocket_auto_config_token_read_7', $this->transients );
		$this->assertGreaterThanOrEqual( 839, $this->transients['rocket_auto_config_token_start_7'][1] );
		$this->assertLessThanOrEqual( 840, $this->transients['rocket_auto_config_token_start_7'][1] );
	}

	/**
	 * Serves the cached start token, without asking again.
	 */
	public function testShouldServeTheCachedStartToken() {
		$token = $this->makeToken();
		$this->issuer->shouldReceive( 'issue' )->once()->andReturn( $this->issued() );

		$token->for_start( 7 );

		$this->assertSame( self::TOKEN, $token->for_start( 7 ) );
	}

	/**
	 * Asks again when the password the cached start token carries is no longer the user's.
	 */
	public function testShouldNotServeACachedStartTokenWhoseCredentialsAreGone() {
		$token = $this->makeToken( [ 'has_password' => false ] );
		$this->transients['rocket_auto_config_token_start_7'] = [
			[
				'grnd'       => 'old.token.here',
				'expires_at' => time() + 900,
			],
			800,
		];
		$this->issuer->shouldReceive( 'issue' )->once()->andReturn( $this->issued() );

		$this->assertSame( self::TOKEN, $token->for_start( 7 ) );
	}

	/**
	 * Asks again when the cached token is within a minute of its expiry.
	 */
	public function testShouldNotServeACachedTokenThatIsAboutToExpire() {
		$token = $this->makeToken();
		$this->transients['rocket_auto_config_token_start_7'] = [
			[
				'grnd'       => 'old.token.here',
				'expires_at' => time() + 59,
			],
			1,
		];
		$this->issuer->shouldReceive( 'issue' )->once()->andReturn( $this->issued() );

		$this->assertSame( self::TOKEN, $token->for_start( 7 ) );
	}

	/**
	 * A read token has its own cache and does not need a password.
	 */
	public function testShouldCacheTheReadTokenApartAndWithoutAPassword() {
		$token = $this->makeToken( [ 'has_password' => false ] );
		$this->issuer->shouldReceive( 'issue' )->once()->with( 7, false, 'https://service.example.com', 'abc123|owner@example.com' )->andReturn( $this->issued() );

		$this->assertSame( self::TOKEN, $token->for_read( 7 ) );
		$this->assertSame( self::TOKEN, $token->for_read( 7 ) );
		$this->assertArrayHasKey( 'rocket_auto_config_token_read_7', $this->transients );
		$this->assertArrayNotHasKey( 'rocket_auto_config_token_start_7', $this->transients );
	}

	/**
	 * Does not serve a cached token once the consent is withdrawn.
	 */
	public function testShouldNotServeACachedTokenWithoutConsent() {
		$token = $this->makeToken( [ 'consent' => false ] );
		$this->transients['rocket_auto_config_token_start_7'] = [
			[
				'grnd'       => 'old.token.here',
				'expires_at' => time() + 900,
			],
			800,
		];
		$this->issuer->shouldNotReceive( 'issue' );

		$result = $token->for_start( 7 );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'auto_config_consent_required', $result->get_error_code() );
	}

	/**
	 * Gives the issuer's error and caches nothing.
	 */
	public function testShouldReturnTheErrorOfTheIssuerAndCacheNothing() {
		$token = $this->makeToken();
		$this->issuer->shouldReceive( 'issue' )->once()->andReturn( new WP_Error( 'auto_config_issuer_unreachable', 'No.' ) );

		$result = $token->for_start( 7 );

		$this->assertSame( 'auto_config_issuer_unreachable', $result->get_error_code() );
		$this->assertSame( [], $this->transients );
	}
}
