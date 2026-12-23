<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Actions;

use Brain\Monkey\Functions;
use WP_Rocket\Engine\AutoConfig\Restorer;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Actions::maybe_abandon_stale
 *
 * @group AutoConfig
 */
class MaybeAbandonStale extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config['mocks'] );

		Functions\expect( 'wp_clear_scheduled_hook' )->times( $expected['cleared'] ?? 0 )->with( Restorer::HOOK );

		$this->assertSame( $expected['changed'] ?? false, $this->actions->maybe_abandon_stale() );
	}
}
