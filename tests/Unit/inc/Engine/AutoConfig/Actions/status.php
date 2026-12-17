<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Actions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Actions::status
 *
 * @group AutoConfig
 */
class Status extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config['mocks'] );

		$response = $this->actions->status( $config['job_id'] );

		$this->assertResponse( $response, $expected );
	}
}
