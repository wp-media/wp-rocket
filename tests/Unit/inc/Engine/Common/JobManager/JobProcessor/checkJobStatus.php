<?php
declare( strict_types=1 );

namespace WP_Rocket\Tests\Unit\inc\Engine\Common\JobManager\JobProcessor;

use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\Common\Clock\WPRClock;
use WP_Rocket\Engine\Common\JobManager\AbstractFactory\SaasFactory;
use WP_Rocket\Engine\Common\JobManager\APIHandler\AbstractAPIClient;
use WP_Rocket\Engine\Common\JobManager\JobProcessor;
use WP_Rocket\Engine\Common\JobManager\Managers\ManagerInterface;
use WP_Rocket\Engine\Common\JobManager\Queue\Queue;
use WP_Rocket\Engine\Common\JobManager\Strategy\Factory\StrategyFactory;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Common\JobManager\JobProcessor::check_job_status
 *
 * @group JobManager
 */
class Test_CheckJobStatus extends TestCase {
	/**
	 * Runs each fixture scenario.
	 *
	 * @dataProvider configTestData
	 *
	 * @param array $config   Test configuration.
	 * @param array $expected Expected result.
	 */
	public function testShouldUnlockPreloadBeforeCompleteHook( $config, $expected ) {
		$calls   = [];
		$row     = (object) $config['row'];
		$api     = Mockery::mock( AbstractAPIClient::class );
		$manager = Mockery::mock( ManagerInterface::class );
		$factory = Mockery::mock( SaasFactory::class );
		$clock   = Mockery::mock( WPRClock::class );

		$factory->shouldReceive( 'api' )->andReturn( $api );
		$factory->shouldReceive( 'manager' )->andReturn( $manager );
		$clock->shouldReceive( 'current_time' )->andReturn( '2026-01-01 00:00:00' );
		$api->shouldReceive( 'get_queue_job_status' )->andReturn( $config['response'] );
		$manager->shouldReceive( 'get_single_job' )->andReturn( $row );
		$manager->shouldReceive( 'validate_and_fail' );
		$manager->shouldReceive( 'process' )->andReturnUsing(
			function () use ( &$calls ) {
				$calls[] = 'process';
			}
		);

		Functions\when( 'home_url' )->justReturn( 'https://example.org' );
		Functions\when( 'rocket_do_action_and_deprecated' )->alias(
			function ( $hook ) use ( &$calls ) {
				if ( 'rocket_saas_complete_job_status' === $hook ) {
					$calls[] = $hook;
				}
			}
		);
		Actions\expectDone( 'rocket_preload_unlock_url' )->once()->with( $row->url )->whenHappen(
			function () use ( &$calls ) {
				$calls[] = 'rocket_preload_unlock_url';
			}
		);

		$processor = new JobProcessor(
			[ 'rucss' => $factory ],
			Mockery::mock( Queue::class ),
			Mockery::mock( StrategyFactory::class ),
			$clock
		);

		$processor->check_job_status( $row->url, $row->is_mobile, 'rucss' );

		$this->assertSame( $expected, $calls );
	}
}
