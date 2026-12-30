<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\CredentialsSubscriber;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\CredentialsSubscriber::sweep
 *
 * @group AutoConfig
 */
class Sweep extends TestCase {
	/**
	 * Deletes the expired passwords.
	 */
	public function testShouldSweepTheExpiredPasswords() {
		$this->password->shouldReceive( 'sweep_expired' )->once();

		$this->subscriber->sweep();
	}
}
