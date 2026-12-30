<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access\Issuer;

use WP_Rocket\Engine\AutoConfig\Access\Issuer;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Access\Issuer::sanity_check and ::token_expiry
 *
 * @group AutoConfig
 */
class SanityCheck extends TestCase {
	/**
	 * Accepts a token of this feature.
	 */
	public function testShouldAcceptAValidToken() {
		$this->assertTrue( Issuer::sanity_check( $this->makeToken() ) );
	}

	/**
	 * Accepts a header without a type.
	 */
	public function testShouldAcceptAHeaderWithoutType() {
		$this->assertTrue( Issuer::sanity_check( $this->makeToken( [], [ 'typ' => '' ] ) ) );
	}

	/**
	 * Refuses a token that is not one of this feature.
	 *
	 * @dataProvider provideBadTokens
	 *
	 * @param string $token Token.
	 */
	public function testShouldRefuseABadToken( $token ) {
		$result = Issuer::sanity_check( $token );

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'auto_config_token_invalid', $result->get_error_code() );
		$this->assertStringNotContainsString( $token, $result->get_error_message() );
	}

	/**
	 * Bad tokens.
	 *
	 * @return array
	 */
	public function provideBadTokens() {
		return [
			'two parts'         => [ 'a.b' ],
			'four parts'        => [ 'a.b.c.d' ],
			'header not json'   => [ '!!.' . 'e30' . '.sig' ],
			'payload not json'  => [ 'e30.!!.sig' ],
			'another algorithm' => [ $this->makeTokenOffline( [], [ 'alg' => 'HS256' ] ) ],
			'no algorithm'      => [ $this->makeTokenOffline( [], [ 'alg' => '' ] ) ],
			'another type'      => [ $this->makeTokenOffline( [], [ 'typ' => 'JOSE' ] ) ],
			'no jti'            => [ $this->makeTokenOffline( [ 'jti' => null ] ) ],
			'another tag'       => [ $this->makeTokenOffline( [ 'jti' => 'grn:2@int:grnd:wp-rocket:wap/abc' ] ) ],
			'no nonce'          => [ $this->makeTokenOffline( [ 'jti' => 'grn:2@int:grnd:wp-rocket:ai-config/' ] ) ],
			'jti too long'      => [ $this->makeTokenOffline( [ 'jti' => 'grn:2@int:grnd:wp-rocket:ai-config/' . str_repeat( 'a', 300 ) ] ) ],
			'no expiry'         => [ $this->makeTokenOffline( [ 'exp' => null ] ) ],
			'zero expiry'       => [ $this->makeTokenOffline( [ 'exp' => 0 ] ) ],
			'text expiry'       => [ $this->makeTokenOffline( [ 'exp' => 'soon' ] ) ],
		];
	}

	/**
	 * Gives the expiry of a token, or zero when it has none.
	 */
	public function testShouldGiveTheExpiry() {
		$this->assertSame( 12345, Issuer::token_expiry( $this->makeToken( [ 'exp' => 12345 ] ) ) );
		$this->assertSame( 0, Issuer::token_expiry( 'not-a-token' ) );
		$this->assertSame( 0, Issuer::token_expiry( 'a.b.c' ) );
	}

	/**
	 * Builds a token from a data provider, where $this is not set up yet.
	 *
	 * @param array $payload Claims replacing the defaults, null removes one.
	 * @param array $header  Header fields replacing the defaults.
	 *
	 * @return string
	 */
	public static function makeTokenOffline( array $payload = [], array $header = [] ): string {
		$header  = array_merge(
			[
				'alg' => 'EdDSA',
				'typ' => 'JWT',
			],
			$header
			);
		$payload = array_filter(
			array_merge(
				[
					'jti' => 'grn:2@int:grnd:wp-rocket:ai-config/01HZX',
					'exp' => time() + 900,
				],
				$payload
				),
			static function ( $value ) {
				return null !== $value;
			}
		);
		$encode  = static function ( array $part ) {
			return rtrim( strtr( base64_encode( (string) json_encode( $part ) ), '+/', '-_' ), '=' );
		};

		return $encode( $header ) . '.' . $encode( $payload ) . '.signature';
	}
}
