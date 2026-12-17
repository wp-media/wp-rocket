<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Credentials;

use Mockery;
use WP_Rocket\Engine\AutoConfig\Credentials;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Credentials::mint
 *
 * @group AutoConfig
 */
class Mint extends TestCase {
	/**
	 * @dataProvider configTestData
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$provisioned = $expected['error'] ? Mockery::mock( 'WP_Error' ) : $config['provision'];
		$credentials = $this->credentials;

		if ( $config['injected'] ) {
			$manager     = Mockery::mock( \WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordManager::class );
			$credentials = new Credentials( $manager );
		} else {
			$manager = Mockery::mock( 'overload:WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordManager' );
		}

		$manager->shouldReceive( 'provision' )->once()->with( 7, 'wpr-ai-auto-config', $expected['label'] )->andReturn( $provisioned );

		$this->assertSame( $provisioned, $credentials->mint( 7, $config['label'] ) );
	}
}
