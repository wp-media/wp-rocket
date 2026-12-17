<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Config;

use Mockery;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Config::get_url
 *
 * @group AutoConfig
 */
class GetUrl extends TestCase {
	/**
	 * @dataProvider configTestData
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$logger = Mockery::mock( 'alias:WP_Rocket\Logger\Logger' );
		$logger->shouldReceive( 'debug' )
			->times( $expected['logs'] )
			->with( 'Auto-config: ignored invalid WP_ROCKET_AUTOCONFIG_URL.' );

		$service = $this->makeConfig( $config );

		$this->assertSame( $expected['url'], $service->get_url() );
		$this->assertSame( $expected['url'], $service->get_url() );
	}
}
