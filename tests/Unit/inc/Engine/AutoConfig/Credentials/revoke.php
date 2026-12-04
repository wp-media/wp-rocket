<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Credentials;

use Mockery;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Credentials::revoke
 *
 * @group AutoConfig
 */
class Revoke extends TestCase {
	/**
	 * @dataProvider configTestData
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$wap_client = Mockery::mock( 'alias:WP_Rocket\Dependencies\GroupOne\WapClient\WapClient' );
		$wap_client->shouldReceive( 'revoke_app_passwords' )->once()->with( $expected['product'] );

		$this->credentials->revoke();
	}
}
