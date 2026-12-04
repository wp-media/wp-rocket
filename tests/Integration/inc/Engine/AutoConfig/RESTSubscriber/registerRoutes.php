<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\RESTSubscriber;

use WPMedia\PHPUnit\Integration\RESTfulTestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\RESTSubscriber::register_routes
 *
 * @group AutoConfig
 */
class Test_RegisterRoutes extends RESTfulTestCase {
	public function testShouldRegisterTheRoutesWithTheirMethods() {
		$routes = $this->server->get_routes();

		$expected = [
			'/wp-rocket/v1/auto-config/consent'                                 => [ 'POST' ],
			'/wp-rocket/v1/auto-config/jobs'                                    => [ 'POST' ],
			'/wp-rocket/v1/auto-config/jobs(?:/(?P<job_id>[^/]+))?'             => [ 'GET' ],
			'/wp-rocket/v1/auto-config/jobs(?:/(?P<job_id>[^/]+))?/cancel'      => [ 'POST' ],
			'/wp-rocket/v1/auto-config/jobs/(?P<job_id>[^/]+)/log'              => [ 'GET' ],
		];

		foreach ( $expected as $route => $methods ) {
			$this->assertArrayHasKey( $route, $routes );

			$registered = [];

			foreach ( $routes[ $route ] as $handler ) {
				$registered = array_merge( $registered, array_keys( $handler['methods'] ) );
			}

			$this->assertEqualsCanonicalizing( $methods, $registered, $route );
		}
	}
}
