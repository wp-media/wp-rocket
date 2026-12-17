<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Credentials;

use Brain\Monkey\Functions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Credentials::filter_consent_granted
 *
 * @group AutoConfig
 */
class FilterConsentGranted extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		if ( array_key_exists( 'meta', $config ) ) {
			Functions\expect( 'get_user_meta' )->with( $config['user_id'], 'rocket_auto_config_consent', true )->andReturn( $config['meta'] );
		} else {
			Functions\expect( 'get_user_meta' )->never();
		}

		$this->assertSame( $expected, $this->credentials->filter_consent_granted( $config['granted'], $config['user_id'], $config['product'] ) );
	}
}
