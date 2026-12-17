<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Subscriber;

use Brain\Monkey\Functions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Subscriber::maybe_abandon_stale
 *
 * @group AutoConfig
 */
class MaybeAbandonStale extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		Functions\expect( 'current_user_can' )->once()->with( 'rocket_manage_options' )->andReturn( $config['capable'] );
		$this->actions->shouldReceive( 'maybe_abandon_stale' )->times( $expected['calls'] );

		$this->subscriber->maybe_abandon_stale();
	}
}
