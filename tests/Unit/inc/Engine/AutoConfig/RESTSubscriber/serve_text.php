<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\RESTSubscriber;

require_once WP_ROCKET_TESTS_FIXTURES_DIR . '/WP_REST_Request.php';
require_once WP_ROCKET_TESTS_FIXTURES_DIR . '/WP_REST_Response.php';

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\RESTSubscriber::serve_text
 *
 * @group AutoConfig
 */
class ServeText extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$result  = new \WP_REST_Response( 'text' );
		$request = new \WP_REST_Request();

		$this->rest->shouldReceive( 'serve_text' )->once()->with( $config['served'], $result, $request )->andReturn( $config['answer'] );

		$this->assertSame( $expected['result'], $this->subscriber->serve_text( $config['served'], $result, $request ) );
	}
}
