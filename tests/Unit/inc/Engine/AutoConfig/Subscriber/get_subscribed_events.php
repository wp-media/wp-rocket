<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Subscriber;

use WP_Rocket\Engine\AutoConfig\Subscriber;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Subscriber::get_subscribed_events
 *
 * @group AutoConfig
 */
class GetSubscribedEvents extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected, Subscriber::get_subscribed_events() );
	}
}
