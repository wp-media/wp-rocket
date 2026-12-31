<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Credentials;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Credentials::revoke_user
 *
 * @group AutoConfig
 */
class RevokeUser extends TestCase {
	/**
	 * Revokes the password of that user only, never the passwords of every user.
	 */
	public function testShouldRevokeThisUsersPasswordOnly() {
		$this->password->shouldReceive( 'revoke_user' )->once()->with( 7 );
		$this->password->shouldReceive( 'revoke_all' )->never();

		$this->credentials->revoke_user( 7 );
	}
}
