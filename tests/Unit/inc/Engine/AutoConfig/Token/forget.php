<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Token;

use Mockery;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Token::forget
 *
 * @group AutoConfig
 */
class Forget extends TestCase {
	/**
	 * Drops the user's cached token of this product only.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldForgetThisProductsTokenOfTheUser() {
		$wap_client = Mockery::mock( 'alias:WP_Rocket\Dependencies\GroupOne\WapClient\WapClient' );
		$wap_client->shouldReceive( 'invalidate_grnd' )->once()->with( 'wprocket-ai-config', 7 );

		$this->makeToken( [] )->forget( 7 );
	}
}
