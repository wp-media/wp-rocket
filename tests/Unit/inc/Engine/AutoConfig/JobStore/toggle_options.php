<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\OptionList;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::TOGGLE_OPTIONS
 *
 * @group AutoConfig
 */
class Test_ToggleOptions extends TestCase {
	public function testShouldNeverSwitchOffAnOptionTheTestLeavesOut() {
		$this->assertSame( [], array_values( array_intersect( JobStore::TOGGLE_OPTIONS, OptionList::REFUSED_OPTIONS ) ) );
		$this->assertSame( [], array_values( array_intersect( JobStore::TOGGLE_OPTIONS, OptionList::COMING_SOON_OPTIONS ) ) );
		$this->assertNotContains( 'consumer_key', JobStore::TOGGLE_OPTIONS );
	}
}
