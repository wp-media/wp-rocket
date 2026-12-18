<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\DashboardSubscriber;

use Brain\Monkey\Functions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\DashboardSubscriber::render_block
 *
 * @group AutoConfig
 */
class RenderBlock extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		Functions\expect( 'current_user_can' )->times( $expected['checks'] )->with( 'rocket_manage_options' )->andReturn( $config['capable'] );
		$this->block->shouldReceive( 'render' )->times( $expected['renders'] );

		for ( $call = 0; $call < $config['calls']; $call++ ) {
			$this->subscriber->render_block();
		}
	}
}
