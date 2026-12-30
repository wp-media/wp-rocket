<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\CredentialsSubscriber;

use Mockery;
use WP_Error;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\CredentialsSubscriber::check_password
 *
 * @group AutoConfig
 */
class CheckPassword extends TestCase {
	/**
	 * Passes what core gives to the password check.
	 */
	public function testShouldPassTheArgumentsToTheCheck() {
		$error = new WP_Error();
		$user  = Mockery::mock( 'WP_User' );
		$item  = [ 'uuid' => 'u1' ];

		$this->check->shouldReceive( 'check' )->once()->with( $error, $user, $item );

		$this->subscriber->check_password( $error, $user, $item );
	}
}
