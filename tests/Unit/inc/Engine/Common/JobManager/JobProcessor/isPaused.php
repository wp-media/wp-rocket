<?php
declare( strict_types=1 );

namespace WP_Rocket\Tests\Unit\inc\Engine\Common\JobManager\JobProcessor;

use Mockery;
use WP_Rocket\Engine\Common\Clock\WPRClock;
use WP_Rocket\Engine\Common\JobManager\APIHandler\AbstractAPIClient;
use WP_Rocket\Engine\Common\JobManager\AbstractFactory\SaasFactory;
use WP_Rocket\Engine\Common\JobManager\JobProcessor;
use WP_Rocket\Engine\Common\JobManager\Queue\Queue;
use WP_Rocket\Engine\Common\JobManager\Strategy\Factory\StrategyFactory;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Common\JobManager\JobProcessor::is_paused
 *
 * @group JobManager
 */
class Test_IsPaused extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$factories = [];

		foreach ( $config['paused'] as $name => $paused ) {
			$api     = Mockery::mock( AbstractAPIClient::class );
			$factory = Mockery::mock( SaasFactory::class );

			$api->shouldReceive( 'is_feature_disabled' )->andReturn( $paused );
			$factory->shouldReceive( 'api' )->andReturn( $api );

			$factories[ $name ] = $factory;
		}

		$processor = new JobProcessor(
			$factories,
			Mockery::mock( Queue::class ),
			Mockery::mock( StrategyFactory::class ),
			Mockery::mock( WPRClock::class )
		);

		$this->assertSame( $expected, $processor->is_paused( $config['type'] ) );
	}
}
