<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\CredentialsSubscriber;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\CredentialsSubscriber::authenticate_early
 *
 * @group AutoConfig
 */
class AuthenticateEarly extends TestCase {
	/**
	 * Passes the result to the password check and gives back its answer.
	 */
	public function testShouldPassTheResultToTheCheck() {
		$this->check->shouldReceive( 'authenticate_early' )->once()->with( null )->andReturn( null );

		$this->assertNull( $this->subscriber->authenticate_early( null ) );
	}
}
