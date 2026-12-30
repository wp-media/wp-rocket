<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access\Issuer;

use WP_Error;

/**
 * Test class covering the failures and the backoff of \WP_Rocket\Engine\AutoConfig\Access\Issuer::issue
 *
 * @group AutoConfig
 */
class Failures extends TestCase {
	/**
	 * Maps what wp-rocket.me answers to a code and a kind of wait.
	 *
	 * @dataProvider provideAnswers
	 *
	 * @param mixed  $answer   HTTP answer or WP_Error, built by buildAnswer().
	 * @param string $code     Expected error code.
	 * @param string $kind     Expected kind of wait.
	 * @param int    $delay    Expected wait in seconds.
	 */
	public function testShouldMapTheAnswerOfTheIssuer( $answer, $code, $kind, $delay ) {
		$this->responses = [ $this->buildAnswer( $answer ) ];

		$result = $this->issuer->issue( 7, false, self::SERVER, self::LICENCE );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( $code, $result->get_error_code() );

		$state = $this->transients['rocket_auto_config_backoff_7'][0];
		$this->assertSame( $kind, $state['kind'] );
		$this->assertSame( $code, $state['code'] );
		$this->assertSame( $delay, $state['until'] - time() );
	}

	/**
	 * Answers and what they become.
	 *
	 * @return array
	 */
	public function provideAnswers() {
		return [
			'network error'    => [ 'network', 'auto_config_issuer_unreachable', 'outage', 30 ],
			'unauthorized'     => [ 401, 'auto_config_not_entitled', 'flat', 30 ],
			'forbidden'        => [ 403, 'auto_config_not_entitled', 'flat', 30 ],
			'server error'     => [ 500, 'auto_config_issuer_failed', 'outage', 30 ],
			'bad gateway'      => [ 502, 'auto_config_issuer_failed', 'outage', 30 ],
			'timeout'          => [ 408, 'auto_config_issuer_failed', 'outage', 30 ],
			'too many'         => [ 429, 'auto_config_issuer_failed', 'outage', 30 ],
			'bad request'      => [ 400, 'auto_config_issuer_failed', 'flat', 30 ],
			'not found'        => [ 404, 'auto_config_issuer_failed', 'flat', 30 ],
			'no token in body' => [ 200, 'auto_config_issuer_failed', 'flat', 30 ],
			'not json'         => [ 'html', 'auto_config_issuer_failed', 'flat', 30 ],
			'bad token'        => [ 'badtoken', 'auto_config_token_invalid', 'flat', 30 ],
		];
	}

	/**
	 * Builds the answer of a scenario.
	 *
	 * @param mixed $answer Scenario.
	 *
	 * @return mixed
	 */
	private function buildAnswer( $answer ) {
		if ( 'network' === $answer ) {
			return new WP_Error( 'http_request_failed', 'cURL error 28: timed out' );
		}

		if ( 'html' === $answer ) {
			return $this->http( 200, '<html>Oops</html>' );
		}

		if ( 'badtoken' === $answer ) {
			return $this->http( 200, [ 'grnd' => 'a.b.c' ] );
		}

		return $this->http( $answer, 200 === $answer ? [ 'other' => 'x' ] : [ 'message' => 'no' ] );
	}

	/**
	 * Waits instead of asking again, and tells why with the code of the last failure.
	 */
	public function testShouldAnswerFromTheBackoffWithoutAskingAgain() {
		$this->transients['rocket_auto_config_backoff_7'] = [
			[
				'failures' => 1,
				'until'    => time() + 20,
				'kind'     => 'flat',
				'code'     => 'auto_config_not_entitled',
			],
			700,
		];
		$this->password->shouldReceive( 'create' )->never();

		$result = $this->issuer->issue( 7, true, self::SERVER, self::LICENCE );

		$this->assertSame( 'auto_config_issuer_backoff', $result->get_error_code() );
		$data = $result->get_error_data();
		$this->assertLessThanOrEqual( 20, $data['retry_after'] );
		$this->assertGreaterThan( 0, $data['retry_after'] );
		$this->assertSame( 'flat', $data['kind'] );
		$this->assertSame( 'auto_config_not_entitled', $data['cause'] );
		$this->assertSame( [], $this->requests );
	}

	/**
	 * Asks again once the wait is over, and forgets the failure on success.
	 */
	public function testShouldAskAgainAfterTheWaitAndClearTheBackoff() {
		$this->transients['rocket_auto_config_backoff_7'] = [
			[
				'failures' => 1,
				'until'    => time() - 1,
				'kind'     => 'outage',
				'code'     => 'x',
			],
			700,
		];
		$this->responses                                  = [ $this->issuerAnswer() ];

		$this->assertIsArray( $this->issuer->issue( 7, false, self::SERVER, self::LICENCE ) );
		$this->assertArrayNotHasKey( 'rocket_auto_config_backoff_7', $this->transients );
	}

	/**
	 * An outage doubles the wait, from 30 seconds up to 600.
	 */
	public function testShouldDoubleTheWaitAfterEachOutageUpToTheLimit() {
		$delays = [];

		for ( $i = 0; $i < 7; $i++ ) {
			$this->responses = [ $this->http( 500, '' ) ];
			$this->issuer->issue( 7, false, self::SERVER, self::LICENCE );

			$state    = $this->transients['rocket_auto_config_backoff_7'][0];
			$delays[] = $state['until'] - time();
			$this->transients['rocket_auto_config_backoff_7'][0]['until'] = time() - 1;
		}

		$this->assertSame( [ 30, 60, 120, 240, 480, 600, 600 ], $delays );
	}

	/**
	 * A refusal waits 30 seconds, however often it repeats.
	 */
	public function testShouldWaitAFlatDelayAfterARefusal() {
		for ( $i = 0; $i < 3; $i++ ) {
			$this->responses = [ $this->http( 400, '' ) ];
			$this->issuer->issue( 7, false, self::SERVER, self::LICENCE );

			$state = $this->transients['rocket_auto_config_backoff_7'][0];
			$this->assertSame( 30, $state['until'] - time() );
			$this->transients['rocket_auto_config_backoff_7'][0]['until'] = time() - 1;
		}
	}

	/**
	 * No password is created when the wrap key cannot be had, and the failure is remembered.
	 *
	 * @dataProvider provideWrapKeyFailures
	 *
	 * @param mixed  $answer HTTP answer or WP_Error.
	 * @param string $kind   Expected kind of wait.
	 */
	public function testShouldCreateNoPasswordWithoutAWrapKey( $answer, $kind ) {
		$this->password->shouldReceive( 'create' )->never();
		$this->responses = [ $answer ];

		$result = $this->issuer->issue( 7, true, self::SERVER, self::LICENCE );

		$this->assertSame( 'auto_config_wrap_key_unavailable', $result->get_error_code() );
		$this->assertCount( 1, $this->requests );
		$this->assertSame( $kind, $this->transients[ 'rocket_auto_config_wrap_key_backoff_' . md5( self::SERVER ) ][0]['kind'] );
	}

	/**
	 * Wrap key failures.
	 *
	 * @return array
	 */
	public function provideWrapKeyFailures() {
		$wrong_length = base64_encode( str_repeat( 'a', 16 ) );

		return [
			'network error'  => [ new WP_Error( 'http_request_failed', 'timed out' ), 'outage' ],
			'server error'   => [
				[
					'response' => [ 'code' => 503 ],
					'body'     => '',
				],
				'outage',
			],
			'not found'      => [
				[
					'response' => [ 'code' => 404 ],
					'body'     => '{}',
				],
				'flat',
			],
			'no key'         => [
				[
					'response' => [ 'code' => 200 ],
					'body'     => '{"key_id":"k"}',
				],
				'flat',
			],
			'key too short'  => [
				[
					'response' => [ 'code' => 200 ],
					'body'     => json_encode(
					[
						'key_id'     => 'k',
						'public_key' => $wrong_length,
					]
			),
				],
				'flat',
			],
			'key not base64' => [
				[
					'response' => [ 'code' => 200 ],
					'body'     => json_encode(
					[
						'key_id'     => 'k',
						'public_key' => '***',
					]
			),
				],
				'flat',
			],
		];
	}

	/**
	 * Waits before asking the service for the wrap key again.
	 */
	public function testShouldAnswerFromTheWrapKeyBackoff() {
		$this->transients[ 'rocket_auto_config_wrap_key_backoff_' . md5( self::SERVER ) ] = [
			[
				'failures' => 2,
				'until'    => time() + 40,
				'kind'     => 'outage',
				'code'     => 'auto_config_wrap_key_unavailable',
			],
			700,
		];
		$this->password->shouldReceive( 'create' )->never();

		$result = $this->issuer->issue( 7, true, self::SERVER, self::LICENCE );

		$this->assertSame( 'auto_config_issuer_backoff', $result->get_error_code() );
		$this->assertSame( 'auto_config_wrap_key_unavailable', $result->get_error_data()['cause'] );
		$this->assertSame( [], $this->requests );
	}

	/**
	 * Caches the wrap key until five minutes before it expires, at least a minute, and does not fetch it again.
	 */
	public function testShouldCacheTheWrapKey() {
		$this->password->shouldReceive( 'create' )->twice()->andReturn( 'pw' );
		$this->responses = [ $this->wrapKeyAnswer( [ 'expires_at' => time() + 3600 ] ), $this->issuerAnswer(), $this->issuerAnswer() ];

		$this->issuer->issue( 7, true, self::SERVER, self::LICENCE );
		$this->issuer->issue( 7, true, self::SERVER, self::LICENCE );

		$this->assertCount( 3, $this->requests );
		$this->assertSame( 'GET', $this->requests[0][0] );
		$this->assertSame( 'POST', $this->requests[1][0] );
		$this->assertSame( 'POST', $this->requests[2][0] );

		$ttl = $this->transients[ 'rocket_auto_config_wrap_key_' . md5( self::SERVER ) ][1];
		$this->assertGreaterThanOrEqual( 3295, $ttl );
		$this->assertLessThanOrEqual( 3300, $ttl );
	}

	/**
	 * Never gives the password, the sealed password or the token in an error.
	 */
	public function testShouldNotLeakSecretsInErrors() {
		$this->password->shouldReceive( 'create' )->once()->andReturn( 'p4ss w0rd' );
		$this->password->shouldReceive( 'revoke_user' )->once();
		$this->responses = [ $this->wrapKeyAnswer(), $this->http( 500, 'p4ss w0rd ' . self::LICENCE ) ];

		$result = $this->issuer->issue( 7, true, self::SERVER, self::LICENCE );
		$text   = $result->get_error_message() . json_encode( $result->get_error_data() );

		$this->assertStringNotContainsString( 'p4ss w0rd', $text );
		$this->assertStringNotContainsString( 'key123', $text );
	}
}
