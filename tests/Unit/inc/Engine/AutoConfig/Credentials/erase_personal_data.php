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

		$stored = [
			'rocket_auto_config_consent'             => $config['has_consent'] ?? false,
			'wap_client_user_ref_wprocket-ai-config' => $config['has_user_ref'] ?? false,
		];

		if ( $user ) {
			foreach ( $stored as $meta_key => $exists ) {
				Functions\expect( 'metadata_exists' )->once()->with( 'user', $user->ID, $meta_key )->andReturn( $exists );
			}
		}

		$deleted = $user ? array_keys( array_filter( $stored ) ) : [];

		if ( [] === $deleted ) {
			Functions\expect( 'delete_user_meta' )->never();
		}

		foreach ( $deleted as $meta_key ) {
			Functions\expect( 'delete_user_meta' )->once()->with( $user->ID, $meta_key );
		}

		$this->assertSame( $expected, $this->credentials->erase_personal_data( $config['email'] ) );
	}
}
