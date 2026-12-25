<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Preload\Subscriber;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Dependencies\Detection\MobileDetect;
use WP_Rocket\Engine\Preload\Activation\Activation;
use WP_Rocket\Engine\Preload\Controller\ClearCache;
use WP_Rocket\Engine\Preload\Controller\LoadInitialSitemap;
use WP_Rocket\Engine\Preload\Controller\Queue;
use WP_Rocket\Engine\Preload\Database\Queries\Cache;
use WP_Rocket\Engine\Preload\Subscriber;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Preload\Subscriber::clean_full_cache
 *
 * @group Preload
 */
class Test_CleanFullCache extends TestCase {
	/**
	 * Runs each fixture scenario.
	 *
	 * @dataProvider configTestData
	 *
	 * @param array $config   Test configuration.
	 */
	public function testShouldDoAsExpected( $config ) {
		$options     = Mockery::mock( Options_Data::class );
		$query       = $this->createMock( Cache::class );
		$clear_cache = Mockery::mock( ClearCache::class );
		$queue       = Mockery::mock( Queue::class );

		$options->shouldReceive( 'get' )->with( 'manual_preload', 0 )->andReturn( $config['manual_preload'] );
		$query->expects( $this->once() )->method( 'unlock_without_used_css_job' );
		Functions\when( 'set_transient' )->justReturn( true );
		$queue->shouldReceive( 'add_job_preload_job_check_finished_async' )->times( $config['manual_preload'] ? 1 : 0 );
		$clear_cache->shouldReceive( 'full_clean' )->times( $config['manual_preload'] ? 1 : 0 );

		$subscriber = new Subscriber(
			$options,
			Mockery::mock( LoadInitialSitemap::class ),
			$query,
			Mockery::mock( Activation::class ),
			Mockery::mock( MobileDetect::class ),
			$clear_cache,
			$queue
		);

		$subscriber->clean_full_cache();
	}
}
