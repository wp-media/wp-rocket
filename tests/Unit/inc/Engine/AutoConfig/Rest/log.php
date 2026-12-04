<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Rest;

use Brain\Monkey\Filters;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Rest::log
 *
 * A scenario 'config' holds the 'params' of the request. Its 'expected' holds the 'id' asked to the log action, its
 * 'answer' and the 'status' and 'body' of the response.
 *
 * @group AutoConfig
 */
class Log extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$request = new \WP_REST_Request();

		foreach ( $config['params'] as $name => $value ) {
			$request->set_param( $name, $value );
		}

		$this->log->shouldReceive( 'build' )->once()->with( $expected['id'] )->andReturn( $expected['answer'] );
		Filters\expectAdded( 'rest_pre_serve_request' )->once();

		$response = $this->rest->log( $request );

		$this->assertSame( $expected['status'], $response->get_status() );
		$this->assertSame( $expected['body'], $response->get_data() );
	}
}
