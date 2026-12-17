<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Credentials;

use Brain\Monkey\Functions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Credentials::grant_consent
 *
 * @group AutoConfig
 */
class GrantConsent extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		Functions\expect( 'update_user_meta' )->once()->with( $config['user_id'], $expected['meta_key'], $expected['meta_value'] );

		$this->credentials->grant_consent( $config['user_id'] );
	}
}
