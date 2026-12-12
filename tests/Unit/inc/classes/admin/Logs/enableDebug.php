<?php

namespace WP_Rocket\Tests\Unit\inc\classes\admin\Logs;

use WP_Rocket\Admin\Logs;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Admin\Logs::enable_debug
 *
 * @group Logs
 */
class Test_EnableDebug extends TestCase {
	protected function tearDown(): void {
		$_POST = [];

		parent::tearDown();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnNonArrayValueUnchanged( $config, $expected ) {
		$_POST = [ 'option_page' => 'wprocket' ];

		$this->assertSame( $expected, ( new Logs() )->enable_debug( $config['value'], [] ) );
	}
}
