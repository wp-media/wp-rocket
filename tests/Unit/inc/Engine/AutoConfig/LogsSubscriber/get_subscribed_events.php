<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\LogsSubscriber;

use WP_Rocket\Engine\AutoConfig\LogsSubscriber;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\LogsSubscriber::get_subscribed_events
 *
 * @group AutoConfig
 */
class GetSubscribedEvents extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected, LogsSubscriber::get_subscribed_events() );
	}
}
