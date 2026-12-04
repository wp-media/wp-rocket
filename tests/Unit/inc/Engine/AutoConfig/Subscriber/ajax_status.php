<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Subscriber;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Subscriber::ajax_status
 *
 * @group AutoConfig
 */
class AjaxStatus extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertAjax( 'ajax_status', $config, $expected );
	}
}
