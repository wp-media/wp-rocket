<?php

namespace WP_Rocket\Tests\Unit\inc\ThirdParty\Plugins\Ads\Adthrive;

use Brain\Monkey\Functions;
use WP_Rocket\ThirdParty\Plugins\Ads\Adthrive;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\ThirdParty\Plugins\Ads\Adthrive::maybe_add_delay_js_exclusion
 *
 * @group Adthrive
 * @group ThirdParty
 */
class Test_MaybeAddDelayJsExclusion extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldDoExpected( $settings, $expected ) {
		$adthrive = new Adthrive();

		Functions\when('is_plugin_active')->justReturn( $settings['plugin_active'] );

		$this->assertSame(
			$expected,
			$adthrive->maybe_add_delay_js_exclusion( $settings['value'], $settings['old_value'] )
		);
	}

	/**
	 * @dataProvider nonArrayInputProvider
	 */
	public function testShouldReturnNonArrayValueUnchanged( $config, $expected ) {
		$adthrive = new Adthrive();

		Functions\when( 'is_plugin_active' )->justReturn( true );

		$this->assertSame( $expected, $adthrive->maybe_add_delay_js_exclusion( $config['value'], [ 'delay_js' => 0 ] ) );
	}

	public function nonArrayInputProvider() {
		return $this->getTestData( __DIR__, 'non-array-input' );
	}
}
