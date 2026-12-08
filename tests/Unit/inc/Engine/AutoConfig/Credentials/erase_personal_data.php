<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Credentials;

use Brain\Monkey\Functions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Credentials::erase_personal_data
 *
 * @group AutoConfig
 */
class ErasePersonalData extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$user = false === $config['user'] ? false : (object) $config['user'];

		Functions\expect( 'get_user_by' )->once()->with( 'email', $config['email'] )->andReturn( $user );

		if ( $user && array_key_exists( 'has_consent', $config ) ) {
			Functions\expect( 'metadata_exists' )->once()->with( 'user', $user->ID, 'rocket_auto_config_consent' )->andReturn( $config['has_consent'] );
		}

		if ( $expected['items_removed'] ) {
			Functions\expect( 'delete_user_meta' )->once()->with( $user->ID, 'rocket_auto_config_consent' );
		} else {
			Functions\expect( 'delete_user_meta' )->never();
		}

		$this->assertSame( $expected, $this->credentials->erase_personal_data( $config['email'] ) );
	}
}
