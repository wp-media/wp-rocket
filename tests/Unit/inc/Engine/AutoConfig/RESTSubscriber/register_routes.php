<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\RESTSubscriber;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\RESTSubscriber::register_routes
 *
 * @group AutoConfig
 */
class RegisterRoutes extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->rest->shouldReceive( 'register_routes' )->times( $expected['calls'] );

		$this->subscriber->register_routes();
	}
}
