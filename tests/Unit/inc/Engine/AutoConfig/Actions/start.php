<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Actions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Actions::start
 *
 * @group AutoConfig
 */
class Start extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config['mocks'] );

		if ( isset( $expected['exception'] ) ) {
			$this->expectException( $expected['exception'] );
			$this->actions->start( 7, 'admin', '', '' );

			return;
		}

		$response = $this->actions->start( 7, 'admin', $config['options_text'] ?? '', $config['pages_text'] ?? '' );

		$this->assertResponse( $response, $expected );
	}
}
