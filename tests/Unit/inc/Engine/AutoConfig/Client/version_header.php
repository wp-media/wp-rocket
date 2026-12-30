<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Client;

/**
 * Test class covering the version header every call of \WP_Rocket\Engine\AutoConfig\Client sends
 *
 * @group AutoConfig
 */
class VersionHeader extends TestCase {
	/**
	 * Sends the plugin version, and keeps the Accept and Authorization headers, on every call to the service.
	 *
	 * @dataProvider provideCalls
	 *
	 * @param string $method Method of the client.
	 */
	public function testShouldSendTheVersionOnEveryCall( $method ) {
		$this->rocket_version = '3.25';
		$this->arrange(
			[
				'answer' => [
					'code' => 200,
					'body' => [
						'id'    => self::JOB_ID,
						'state' => 'running',
					],
				],
			]
			);

		if ( 'start' === $method ) {
			$this->client->start( 'admin', self::TOKEN, [], [ 'minify_css' ], [] );
		} else {
			$this->client->$method( self::SERVICE, self::JOB_ID, self::TOKEN );
		}

		$this->assertCount( 1, $this->calls );

		$headers = $this->calls[0]['args']['headers'];

		$this->assertSame( '3.25', $headers['X-WP-Rocket-Version'] );
		$this->assertArrayHasKey( 'Accept', $headers );
		$this->assertSame( 'Bearer ' . self::TOKEN, $headers['Authorization'] );
	}

	/**
	 * Client methods.
	 *
	 * @return array
	 */
	public function provideCalls() {
		return [
			'start'  => [ 'start' ],
			'status' => [ 'status' ],
			'cancel' => [ 'cancel' ],
			'job'    => [ 'job' ],
			'log'    => [ 'log' ],
		];
	}
}
