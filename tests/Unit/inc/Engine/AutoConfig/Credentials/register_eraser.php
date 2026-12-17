<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Credentials;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Credentials::register_eraser
 *
 * @group AutoConfig
 */
class RegisterEraser extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$erasers = $this->credentials->register_eraser( $config['erasers'] );

		foreach ( $expected['keys'] as $key ) {
			$this->assertArrayHasKey( $key, $erasers );
		}

		$this->assertSame( [ $this->credentials, $expected['callback'] ], $erasers[ $expected['eraser'] ]['callback'] );
	}
}
