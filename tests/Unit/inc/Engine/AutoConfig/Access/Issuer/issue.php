<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access\Issuer;

use WP_Error;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Access\Issuer::issue
 *
 * @group AutoConfig
 */
class Issue extends TestCase {
	/**
	 * A read token carries the licence, the site, the product and the user reference, and no password.
	 */
	public function testShouldAskForAReadTokenWithoutCredentials() {
		$this->password->shouldReceive( 'create' )->never();
		$this->responses = [ $this->issuerAnswer() ];

		$result = $this->issuer->issue( 7, false, self::SERVER, self::LICENCE );

		$this->assertIsArray( $result );
		$this->assertCount( 1, $this->requests );

		[ $method, $url, $args ] = $this->requests[0];
		$body                    = json_decode( $args['body'], true );

		$this->assertSame( 'POST', $method );
		$this->assertSame( 'https://wp-rocket.me/wp-json/grnd/v1/configurator/token', $url );
		$this->assertSame( 15, $args['timeout'] );
		$this->assertSame( 0, $args['redirection'] );
		$this->assertSame( 'application/json', $args['headers']['Content-Type'] );
		$this->assertSame( [ 'license_key', 'site_url', 'product', 'user_ref' ], array_keys( $body ) );
		$this->assertSame( self::LICENCE, $body['license_key'] );
		$this->assertSame( 'https://example.org', $body['site_url'] );
		$this->assertSame( 'wprocket-ai-config', $body['product'] );
		$this->assertMatchesRegularExpression( '/^[0-9a-f]{32}$/', $body['user_ref'] );
	}

	/**
	 * Keeps the user reference: it is created once, then sent each time.
	 */
	public function testShouldCreateTheUserReferenceOnceAndKeepIt() {
		$this->password->shouldReceive( 'create' )->never();
		$this->responses = [ $this->issuerAnswer(), $this->issuerAnswer() ];

		$this->issuer->issue( 7, false, self::SERVER, self::LICENCE );
		$this->issuer->issue( 7, false, self::SERVER, self::LICENCE );

		$first  = json_decode( $this->requests[0][2]['body'], true );
		$second = json_decode( $this->requests[1][2]['body'], true );

		$this->assertSame( $first['user_ref'], $second['user_ref'] );
		$this->assertSame( $first['user_ref'], $this->metas[7]['rocket_auto_config_user_ref'] );
	}

	/**
	 * Replaces a stored reference that is not 32 hexadecimal characters.
	 */
	public function testShouldReplaceAMalformedUserReference() {
		$this->metas[7]['rocket_auto_config_user_ref'] = 'not-a-reference';
		$this->responses                               = [ $this->issuerAnswer() ];

		$this->issuer->issue( 7, false, self::SERVER, self::LICENCE );

		$this->assertMatchesRegularExpression( '/^[0-9a-f]{32}$/', $this->metas[7]['rocket_auto_config_user_ref'] );
	}

	/**
	 * A start token is made in order: wrap key, password, seal, exchange. The service opens the sealed password.
	 */
	public function testShouldAskForAStartTokenWithTheSealedPassword() {
		$this->password->shouldReceive( 'create' )->once()->with( 7, 'WP Rocket auto-config test' )->andReturn( 'p4ss w0rd' );
		$this->responses = [ $this->wrapKeyAnswer(), $this->issuerAnswer() ];

		$result = $this->issuer->issue( 7, true, self::SERVER, self::LICENCE );

		$this->assertIsArray( $result );
		$this->assertCount( 2, $this->requests );

		[ $method, $url, $args ] = $this->requests[0];
		$this->assertSame( 'GET', $method );
		$this->assertSame( self::SERVER . '/api/v1/auth/wrap-key', $url );
		$this->assertSame( 15, $args['timeout'] );
		$this->assertSame( 0, $args['redirection'] );
		$this->assertSame( '3.25', $args['headers']['X-WP-Rocket-Version'] );

		$this->assertSame( 0, $this->requests[1][2]['redirection'] );

		$body = json_decode( $this->requests[1][2]['body'], true );
		$this->assertSame( 'key-1', $body['wrap_key_id'] );
		$this->assertSame(
			'admin:p4ss w0rd',
			sodium_crypto_box_seal_open( base64_decode( $body['wrapped_app_token'] ), sodium_crypto_box_keypair_from_secretkey_and_publickey( $this->secret_key, base64_decode( $this->public_key_b64 ) ) )
		);
		$this->assertStringNotContainsString( 'p4ss w0rd', $this->requests[1][2]['body'] );
	}

	/**
	 * Fetches the wrap key again after forget_wrap_key(), and only then: the cached one is used otherwise.
	 */
	public function testShouldFetchTheWrapKeyAgainOnceForgotten() {
		$this->password->shouldReceive( 'create' )->times( 3 )->andReturn( 'p4ss w0rd' );
		$this->responses = [ $this->wrapKeyAnswer(), $this->issuerAnswer(), $this->issuerAnswer(), $this->wrapKeyAnswer(), $this->issuerAnswer() ];

		$this->issuer->issue( 7, true, self::SERVER, self::LICENCE );
		$this->issuer->issue( 7, true, self::SERVER, self::LICENCE );
		$this->issuer->forget_wrap_key( self::SERVER . '/' );
		$this->issuer->issue( 7, true, self::SERVER, self::LICENCE );

		$this->assertSame( [ 'GET', 'POST', 'POST', 'GET', 'POST' ], array_column( $this->requests, 0 ) );
	}

	/**
	 * Gives the token and its expiry, which the issuer's own expiry can only shorten.
	 *
	 * @dataProvider provideExpiries
	 *
	 * @param int|null $issuer_offset Seconds from now of the expires_at of the answer, null for none.
	 * @param int      $token_offset  Seconds from now of the exp of the token.
	 * @param int      $expected      Seconds from now of the expected expiry.
	 */
	public function testShouldGiveTheEarliestExpiry( $issuer_offset, $token_offset, $expected ) {
		$now   = time();
		$token = $this->makeToken( [ 'exp' => $now + $token_offset ] );
		$extra = [ 'grnd' => $token ];

		if ( null !== $issuer_offset ) {
			$extra['expires_at'] = $now + $issuer_offset;
		}

		$this->responses = [ $this->http( 200, $extra ) ];

		$result = $this->issuer->issue( 7, false, self::SERVER, self::LICENCE );

		$this->assertSame( $token, $result['grnd'] );
		$this->assertSame( $now + $expected, $result['expires_at'] );
	}

	/**
	 * Expiries.
	 *
	 * @return array
	 */
	public function provideExpiries() {
		return [
			'only the token' => [ null, 900, 900 ],
			'issuer sooner'  => [ 300, 900, 300 ],
			'issuer later'   => [ 5000, 900, 900 ],
		];
	}

	/**
	 * Refuses an issuer address that is not wp-rocket.me, before sending anything.
	 */
	public function testShouldSendNothingToAnIssuerThatIsNotAllowed() {
		$this->constants['WP_ROCKET_AI_CONFIG_ISSUER_URL'] = 'https://evil.example.com/token';
		$this->password->shouldReceive( 'create' )->never();

		$result = $this->issuer->issue( 7, true, self::SERVER, self::LICENCE );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'auto_config_issuer_failed', $result->get_error_code() );
		$this->assertSame( [], $this->requests );
	}

	/**
	 * Uses the override when it is a subdomain of wp-rocket.me.
	 */
	public function testShouldUseAnAllowedIssuerOverride() {
		$this->constants['WP_ROCKET_AI_CONFIG_ISSUER_URL'] = 'https://staging.wp-rocket.me/wp-json/grnd/v1/configurator/token';
		$this->responses                                   = [ $this->issuerAnswer() ];

		$this->issuer->issue( 7, false, self::SERVER, self::LICENCE );

		$this->assertSame( 'https://staging.wp-rocket.me/wp-json/grnd/v1/configurator/token', $this->requests[0][1] );
	}

	/**
	 * Refuses a user who does not exist, after the wrap key and before any password.
	 */
	public function testShouldRefuseAnUnknownUser() {
		$this->password->shouldReceive( 'create' )->never();
		$this->responses = [ $this->wrapKeyAnswer() ];

		$result = $this->issuer->issue( 99, true, self::SERVER, self::LICENCE );

		$this->assertSame( 'auto_config_issuer_failed', $result->get_error_code() );
	}

	/**
	 * Gives the error of the password manager, and sends nothing to wp-rocket.me.
	 */
	public function testShouldStopWhenThePasswordCannotBeCreated() {
		$this->password->shouldReceive( 'create' )->once()->andReturn( new WP_Error( 'auto_config_password_unavailable', 'No.' ) );
		$this->responses = [ $this->wrapKeyAnswer() ];

		$result = $this->issuer->issue( 7, true, self::SERVER, self::LICENCE );

		$this->assertSame( 'auto_config_password_unavailable', $result->get_error_code() );
		$this->assertCount( 1, $this->requests );
	}

	/**
	 * Revokes the password it created when the exchange fails.
	 */
	public function testShouldRevokeThePasswordWhenTheExchangeFails() {
		$this->password->shouldReceive( 'create' )->once()->andReturn( 'pw' );
		$this->password->shouldReceive( 'revoke_user' )->once()->with( 7 );
		$this->responses = [ $this->wrapKeyAnswer(), $this->http( 500, '' ) ];

		$result = $this->issuer->issue( 7, true, self::SERVER, self::LICENCE );

		$this->assertSame( 'auto_config_issuer_failed', $result->get_error_code() );
	}

	/**
	 * Revokes the password it created when it cannot be sealed.
	 */
	public function testShouldRevokeThePasswordWhenItCannotBeSealed() {
		$this->password->shouldReceive( 'create' )->once()->andReturn( 'pw' );
		$this->password->shouldReceive( 'revoke_user' )->once()->with( 7 );
		// A cached wrap key that is not base64 cannot seal.
		$this->transients[ 'rocket_auto_config_wrap_key_' . md5( self::SERVER ) ] = [
			[
				'key_id'     => 'k',
				'public_key' => '***',
			],
			60,
		];

		$result = $this->issuer->issue( 7, true, self::SERVER, self::LICENCE );

		$this->assertSame( 'auto_config_seal_failed', $result->get_error_code() );
		$this->assertSame( [], $this->requests );
	}
}
