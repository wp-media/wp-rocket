<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Rest;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\Rest;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Rest::serve_text
 *
 * A scenario 'config' can hold:
 * - 'own': false when the response served is not the one of the log.
 * - 'method': HTTP method of the request.
 * - 'headers': false when the plain text headers could not be sent, so the text is escaped.
 *
 * Its 'expected' holds the 'served' value returned, the 'output' printed and the number of 'header_calls'. When 'again'
 * is set, the same response is served a second time and 'again' is the value returned.
 *
 * @group AutoConfig
 */
class ServeText extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		Functions\when( 'esc_html' )->alias( 'htmlspecialchars' );

		$rest = Mockery::mock( Rest::class, [ $this->actions, $this->log, $this->save_action ] )->makePartial();
		$rest->shouldAllowMockingProtectedMethods();
		$rest->shouldReceive( 'send_text_headers' )->times( $expected['header_calls'] )->andReturn( $config['headers'] ?? true );

		$this->log->shouldReceive( 'build' )->andReturn( [ 'status' => 200, 'body' => $config['body'] ] );

		$request = Mockery::mock( 'WP_REST_Request' );
		$request->shouldReceive( 'get_method' )->andReturn( $config['method'] ?? 'GET' );

		$response = $rest->log( new \WP_REST_Request() );
		$served   = ( $config['own'] ?? true ) ? $response : new \WP_REST_Response( 'other' );

		ob_start();
		$result = $rest->serve_text( false, $served, $request );
		$output = ob_get_clean();

		$this->assertSame( $expected['served'], $result );
		$this->assertSame( $expected['output'], $output );

		if ( isset( $expected['again'] ) ) {
			$this->assertSame( $expected['again'], $rest->serve_text( false, $served, $request ) );
		}
	}

	public function testTheTextHeadersShouldBePlainTextWithNosniffAndNoStore() {
		// The constant is known to the analyser: the point of this test is to pin its value.
		$this->assertSame( // @phpstan-ignore method.alreadyNarrowedType
			[ 'Content-Type: text/plain; charset=utf-8', 'X-Content-Type-Options: nosniff', 'Cache-Control: no-store' ],
			Rest::TEXT_HEADERS
		);
	}
}
