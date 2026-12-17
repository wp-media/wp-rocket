<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Credentials;

use Brain\Monkey\Functions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Credentials::withdraw_consent
 *
 * @group AutoConfig
 */
class WithdrawConsent extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		Functions\expect( 'delete_user_meta' )->once()->with( $config['user_id'], $expected['meta_key'] );

		$this->credentials->withdraw_consent( $config['user_id'] );
	}
}
