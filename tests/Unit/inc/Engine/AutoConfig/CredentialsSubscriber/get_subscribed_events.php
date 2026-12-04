<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\CredentialsSubscriber;

use WP_Rocket\Engine\AutoConfig\CredentialsSubscriber;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\CredentialsSubscriber::get_subscribed_events
 *
 * @group AutoConfig
 */
class GetSubscribedEvents extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected, CredentialsSubscriber::get_subscribed_events() );
	}
}
