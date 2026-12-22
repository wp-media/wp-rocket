<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\LogsSubscriber;

use Brain\Monkey\Functions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\LogsSubscriber::add_menu_item
 *
 * @group AutoConfig
 */
class AddMenuItem extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		Functions\expect( 'current_user_can' )->once()->with( 'rocket_manage_options' )->andReturn( $config['capable'] );

		Functions\when( 'rocket_valid_key' )->justReturn( $config['valid_key'] );

		$this->assertSame( $expected, $this->subscriber->add_menu_item( $config['navigation'] ) );
	}
}
