<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Actions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Actions::consent
 *
 * @group AutoConfig
 */
class Consent extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config['mocks'] );

		$response = $this->actions->consent( $config['user_id'], $config['given'] );

		$this->assertResponse( $response, $expected );
	}
}
