<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\DashboardSubscriber;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\DashboardBlock;
use WP_Rocket\Engine\AutoConfig\DashboardSubscriber;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\DashboardSubscriber
 *
 * @group AutoConfig
 */
class TestRenderBlock extends TestCase {
	public function testShouldSubscribeAfterTheRecommendations() {
		$this->assertSame(
			[ 'rocket_dashboard_content' => [ 'render_block', 21 ] ],
			DashboardSubscriber::get_subscribed_events()
		);
	}

	public function testShouldRenderTheBlockForAUserWhoCanManageTheOptions() {
		$block = Mockery::mock( DashboardBlock::class );
		Functions\expect( 'current_user_can' )->once()->with( 'rocket_manage_options' )->andReturn( true );
		$block->shouldReceive( 'render' )->once();

		( new DashboardSubscriber( $block ) )->render_block();
	}

	public function testShouldRenderNothingForOtherUsers() {
		$block = Mockery::mock( DashboardBlock::class );
		Functions\expect( 'current_user_can' )->once()->with( 'rocket_manage_options' )->andReturn( false );
		$block->shouldReceive( 'render' )->never();

		( new DashboardSubscriber( $block ) )->render_block();
	}
}
