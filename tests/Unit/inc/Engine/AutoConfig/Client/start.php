<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Client;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Client::start
 *
 * @group AutoConfig
 */
class Start extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$result = $this->client->start( 'admin', $config['token'] ?? self::TOKEN, $config['targets'] ?? [], $config['options'] ?? [], $config['context'] ?? [] );

		$this->assertResult( $result, $expected );
	}
}
