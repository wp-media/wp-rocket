<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Credentials;

use Brain\Monkey\Functions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Credentials::has_consent
 *
 * @group AutoConfig
 */
class HasConsent extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		Functions\expect( 'get_user_meta' )->with( $config['user_id'], 'rocket_auto_config_consent', true )->andReturn( $config['meta'] );

		$this->assertSame( $expected, $this->credentials->has_consent( $config['user_id'] ) );
	}
}
