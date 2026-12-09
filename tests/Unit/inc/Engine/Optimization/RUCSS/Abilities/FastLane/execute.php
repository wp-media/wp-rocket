<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Optimization\RUCSS\Abilities\FastLane;

use Brain\Monkey\Actions;
use Brain\Monkey\Functions;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\RUCSS\Abilities\FastLane::execute
 *
 * @group RUCSS
 * @group Abilities
 * @group RUCSSFastLane
 */
class Test_Execute extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$fast_lane = $this->build_fast_lane( $config );

		Actions\expectDone( 'rocket_preload_unlock_url' )->times( $expected['hooks'] );
		Functions\expect( 'rocket_do_action_and_deprecated' )
			->times( $expected['hooks'] )
			->with( 'rocket_saas_complete_job_status', \Mockery::type( 'array' ), '3.16', 'rocket_rucss_complete_job_status' );

		$result = $fast_lane->execute( $config['input'] );

		$this->assertSame( $expected['pages'], $this->strip_elapsed( $result['pages'] ) );
		$this->assertSame( $expected['budget_ms'] ?? 38000, $result['budget_ms'] );
		$this->assertIsInt( $result['elapsed_ms'] );
		$this->assertSame( $expected['requests'] ?? [], $this->requests );
		$this->assertSame( $expected['rows'] ?? [], $this->row_statuses() );

		if ( isset( $expected['manager_calls'] ) ) {
			$this->assertSame( $expected['manager_calls'], $this->manager_calls );
		}

		if ( isset( $expected['managers'] ) ) {
			$this->assertSame( $expected['managers'], $this->managers, 'One fresh Manager per processed page.' );
		}
	}
}
