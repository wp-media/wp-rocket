<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\DashboardSubscriber;

use Brain\Monkey\Functions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\DashboardSubscriber::add_localize_script_data
 *
 * @group AutoConfig
 */
class AddLocalizeScriptData extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		Functions\expect( 'current_user_can' )->once()->with( 'rocket_manage_options' )->andReturn( $config['capable'] );
		$this->block->shouldReceive( 'get_strings' )->times( $config['capable'] ? 1 : 0 )->andReturn( [ 'working' => 'Working...' ] );

		$this->assertSame( $expected, $this->subscriber->add_localize_script_data( $config['data'] ) );
	}
}
