<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

use WP_Rocket\Engine\AutoConfig\DashboardBlock;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::TOGGLE_OPTIONS
 *
 * @group AutoConfig
 */
class Test_ToggleOptions extends TestCase {
	public function testEveryTestedOptionShouldBeSwitchableOffExceptTheOnesNeverKept() {
		$testable = array_diff(
			DashboardBlock::DEFAULT_OPTIONS,
			[ 'delay_js', 'remove_unused_css' ],
			DashboardBlock::REFUSED_OPTIONS
		);

		$this->assertSame( [], array_values( array_diff( $testable, JobStore::TOGGLE_OPTIONS ) ) );
		$this->assertNotContains( 'delay_js', JobStore::TOGGLE_OPTIONS );
		$this->assertNotContains( 'consumer_key', JobStore::TOGGLE_OPTIONS );
	}
}
