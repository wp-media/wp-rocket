<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Optimization\RUCSS\Abilities\SyncResponseParser;

use Brain\Monkey\Functions;
use WP_Error;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\SyncResponseParser;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\RUCSS\Abilities\SyncResponseParser::parse
 *
 * @group RUCSS
 * @group Abilities
 * @group RUCSSFastLane
 */
class Test_Parse extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		Functions\when( 'is_wp_error' )->alias(
			static function ( $thing ) {
				return $thing instanceof WP_Error;
			}
		);
		Functions\when( 'wp_remote_retrieve_response_code' )->alias(
			static function ( $response ) {
				return $response['response']['code'];
			}
		);
		Functions\when( 'wp_remote_retrieve_body' )->alias(
			static function ( $response ) {
				return $response['body'];
			}
		);

		$response = isset( $config['error'] )
			? new WP_Error( 'http_request_failed', $config['error'] )
			: [
				'response' => [ 'code' => $config['http_code'] ],
				'body'     => is_array( $config['body'] ) ? json_encode( $config['body'] ) : $config['body'],
			];

		$result = ( new SyncResponseParser() )->parse( $response );

		$this->assertSame( $expected['outcome'], $result['outcome'] );
		$this->assertSame( $expected['code'], $result['code'] );
		$this->assertSame( $expected['job_details'], $result['job_details'] );
	}
}
