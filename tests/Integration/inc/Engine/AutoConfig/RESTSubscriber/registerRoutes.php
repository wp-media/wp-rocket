<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\RESTSubscriber;

use WP_Rocket\Engine\AutoConfig\JobStore;
use WPMedia\PHPUnit\Integration\RESTfulTestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\RESTSubscriber::register_routes
 *
 * @group AutoConfig
 */
class Test_RegisterRoutes extends RESTfulTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldRegisterTheRouteWithItsMethods( $config, $expected ) {
		$routes = $this->server->get_routes();
		$route  = str_replace( '{job_id}', JobStore::JOB_ID_REGEX, $config['route'] );

		$this->assertArrayHasKey( $route, $routes );

		$registered = [];

		foreach ( $routes[ $route ] as $handler ) {
			$registered = array_merge( $registered, array_keys( $handler['methods'] ) );
		}

		$this->assertEqualsCanonicalizing( $expected['methods'], $registered );
	}
}
