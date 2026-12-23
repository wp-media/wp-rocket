<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Actions;

use Brain\Monkey\Functions;
use WP_Rocket\Engine\AutoConfig\Restorer;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Actions::deactivate
 *
 * @group AutoConfig
 */
class Deactivate extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config['mocks'] );

		Functions\expect( 'wp_clear_scheduled_hook' )->once()->with( Restorer::HOOK );

		$this->actions->deactivate();
	}
}
