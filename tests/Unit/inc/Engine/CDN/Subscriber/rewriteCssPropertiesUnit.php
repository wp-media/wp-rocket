<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\CDN\Subscriber;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\CDN\Cache;
use WP_Rocket\Engine\CDN\CDN;
use WP_Rocket\Engine\CDN\CdnStateBridge;
use WP_Rocket\Engine\CDN\Drivers\DriverInterface;
use WP_Rocket\Engine\CDN\RocketCDN\Database\Queries\RocketCDN;
use WP_Rocket\Engine\CDN\RocketCDN\SubscriptionController;
use WP_Rocket\Engine\CDN\Subscriber;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\CDN\Subscriber::rewrite_css_properties
 * @group  CDN
 */
class Test_RewriteCssPropertiesUnit extends TestCase {

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldRewriteCssOnlyWhenAllowed( array $config, array $expected ) {
		Functions\when( 'home_url' )->justReturn( 'https://example.org' );
		Functions\when( 'add_query_arg' )->justReturn( '' );
		Filters\expectApplied( 'do_rocket_cdn_css_properties' )->andReturn( $config['rewrite_filter'] );

		$driver = Mockery::mock( DriverInterface::class );
		$driver->shouldReceive( 'should_rewrite_url' )->andReturn( $config['driver_returns'] );

		$options = Mockery::mock( Options_Data::class );
		$options->shouldReceive( 'get' )->with( 'cdn', 0 )->andReturn( $config['cdn_enabled'] );

		$cdn = Mockery::mock( CDN::class );
		$cdn->shouldReceive( 'rewrite_css_properties' )->andReturn( 'rewritten' );

		$subscription_controller = Mockery::mock( SubscriptionController::class );
		$subscription_controller->shouldReceive( 'has_active_subscription' )->andReturn( false );

		$subscriber = new Subscriber(
			$options,
			$cdn,
			Mockery::mock( Options::class ),
			$subscription_controller,
			Mockery::mock( Cache::class ),
			$this->createMock( RocketCDN::class ),
			Mockery::mock( CdnStateBridge::class ),
			$driver
		);

		$this->assertSame( $expected['css'], $subscriber->rewrite_css_properties( 'original' ) );
	}
}
