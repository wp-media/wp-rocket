<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Actions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Actions::cancel
 *
 * @group AutoConfig
 */
class Cancel extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config['mocks'] );

		$response = $this->actions->cancel( $config['job_id'] );

		$this->assertResponse( $response, $expected );
	}
}
