<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Token;

use Mockery;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Token::has_cached_start
 *
 * @group AutoConfig
 */
class HasCachedStart extends TestCase {
	/**
	 * Reads the library's cached start token of this product, the one that carries the password.
	 *
	 * @dataProvider cachedTokens
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 *
	 * @param string|null $cached   What the library caches.
	 * @param bool        $expected Expected answer.
	 */
	public function testShouldSayIfTheLibraryCachesAStartToken( $cached, $expected ) {
		$manager = Mockery::mock( 'overload:WP_Rocket\Dependencies\GroupOne\WapClient\TokenManager' );
		$manager->shouldReceive( 'cached' )->once()->with( 7, 'wprocket-ai-config' )->andReturn( $cached );

		$this->assertSame( $expected, $this->makeToken( [] )->has_cached_start( 7 ) );
	}

	/**
	 * Cached tokens.
	 *
	 * @return array
	 */
	public function cachedTokens() {
		return [
			'a cached token'                          => [ 'header.payload.signature', true ],
			'none, or its password is due to rotate' => [ null, false ],
		];
	}
}
