<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access\PasswordCheck;

use Mockery;
use WP_Error;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Access\PasswordCheck::check
 *
 * @group AutoConfig
 */
class Check extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->rest_request = $config['rest'];
		$GLOBALS['wp']      = (object) [ 'query_vars' => null === $config['route'] ? [] : [ 'rest_route' => $config['route'] ] ];
		$_GET               = $config['get'];
		$_POST              = $config['post'];

		$this->password->shouldReceive( 'owns' )->with( 7, 'uuid-1' )->andReturn( $config['owns'] );

		$user     = Mockery::mock( 'WP_User' );
		$user->ID = 7;
		$item     = [
			'uuid'   => 'uuid-1',
			'app_id' => $config['app_id'],
		];

		if ( null !== $config['age'] ) {
			$item['created'] = time() - $config['age'];
		}

		$error = new WP_Error();

		if ( $config['existing'] ) {
			$error->add( 'incorrect_password', 'Nope.' );
		}

		$this->check->check( $error, $user, $item );

		$this->assertSame( $expected['codes'], array_values( $error->get_error_codes() ) );

		if ( null !== $expected['status'] ) {
			$this->assertSame( [ 'status' => $expected['status'] ], $error->get_error_data() );
		}
	}
}
