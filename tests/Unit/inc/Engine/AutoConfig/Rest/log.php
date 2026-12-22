<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Rest;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Rest::log
 *
 * A scenario 'config' holds the 'params' of the request. Its 'expected' holds the 'id' asked to the log action, its
 * 'format' asked to the log action (json by default), its 'answer' and the 'status' and 'body' of the response. The _fields argument of core is never left on the request, as
 * core would filter the text as if it were an array.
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

		$this->log->shouldReceive( 'build' )->once()->with( $expected['id'], $expected['format'] ?? 'json' )->andReturn( $expected['answer'] );
		$response = $this->rest->log( $request );

		$this->assertSame( $expected['status'], $response->get_status() );
		$this->assertSame( $expected['body'], $response->get_data() );
		$this->assertFalse( isset( $request['_fields'] ) );
	}
}
