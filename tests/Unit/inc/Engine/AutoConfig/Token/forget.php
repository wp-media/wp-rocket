<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Token;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Token::forget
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
}
