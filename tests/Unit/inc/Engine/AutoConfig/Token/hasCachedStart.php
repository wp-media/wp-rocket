<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Token;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Token::has_cached_start
 *
 * @group AutoConfig
 */
class HasCachedStart extends TestCase {
	/**
	 * Says whether a start token is cached that is fresh and still has its password.
	 *
	 * @dataProvider provideCases
	 *
	 * @param array|null $cached       The cached transient, null for none.
	 * @param bool       $has_password Whether the user has a current password.
	 * @param bool       $expected     Expected answer.
	 */
	public function testShouldSayIfAStartTokenIsCached( $cached, $has_password, $expected ) {
		if ( null !== $cached ) {
			$this->transients['rocket_auto_config_token_start_7'] = [ $cached, 100 ];
		}

		$this->assertSame( $expected, $this->makeToken( [ 'has_password' => $has_password ] )->has_cached_start( 7 ) );
	}

	/**
	 * Scenarios.
	 *
	 * @return array
	 */
	public function provideCases() {
		return [
			'a fresh token with its password' => [
				[
					'grnd'       => 'a.b.c',
					'expires_at' => time() + 900,
				],
				true,
				true,
			],
			'nothing cached'                  => [ null, true, false ],
			'its password is gone'            => [
				[
					'grnd'       => 'a.b.c',
					'expires_at' => time() + 900,
				],
				false,
				false,
			],
			'within a minute of its expiry'   => [
				[
					'grnd'       => 'a.b.c',
					'expires_at' => time() + 30,
				],
				true,
				false,
			],
			'a malformed entry'               => [ [ 'other' => 1 ], true, false ],
		];
	}
}
