<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Credentials;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Credentials::revoke
 *
 * @group AutoConfig
 */
class Revoke extends TestCase {
	/**
	 * Revokes the passwords of every user through the password manager.
	 */
	public function testShouldRevokeEveryPassword() {
		$this->password->shouldReceive( 'revoke_all' )->once();
		$this->password->shouldReceive( 'revoke_user' )->never();

		$this->credentials->revoke();
	}
}
