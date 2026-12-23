<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Client;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Client::log
 *
 * @group AutoConfig
 */
class Log extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$result = $this->client->log( $config['saved_url'] ?? self::SERVICE, $config['job_id'] ?? self::JOB_ID, $config['token'] ?? self::TOKEN );

		$this->assertResult( $result, $expected );
	}
}
