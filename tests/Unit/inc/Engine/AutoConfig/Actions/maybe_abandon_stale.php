<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Actions;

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

		$this->assertSame( $expected['changed'] ?? false, $this->actions->maybe_abandon_stale() );
	}
}
