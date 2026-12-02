<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\CredentialsSubscriber;

use Mockery;
use WP_Rocket\Engine\AutoConfig\Credentials;
use WP_Rocket\Engine\AutoConfig\CredentialsSubscriber;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\CredentialsSubscriber
 *
 * @group AutoConfig
 */
class TestHooks extends TestCase {
	private $credentials;
	private $subscriber;

	public function set_up() {
		parent::set_up();

		$this->credentials = Mockery::mock( Credentials::class );
		$this->subscriber  = new CredentialsSubscriber( $this->credentials );
	}

	public function testShouldSubscribeToTheExpectedEvents() {
		$this->assertSame(
			[
				'rocket_deactivation'              => 'revoke',
				'wap_client_consent_granted'       => [ 'filter_consent_granted', 10, 3 ],
				'wp_privacy_personal_data_erasers' => 'register_eraser',
			],
			CredentialsSubscriber::get_subscribed_events()
		);
	}

	public function testShouldRevokeOnDeactivation() {
		$this->credentials->shouldReceive( 'revoke' )->once();

		$this->subscriber->revoke();
	}

	public function testShouldDelegateTheConsentFilter() {
		$this->credentials->shouldReceive( 'filter_consent_granted' )->once()->with( false, 7, 'wpr-ai-auto-config' )->andReturn( true );

		$this->assertTrue( $this->subscriber->filter_consent_granted( false, 7, 'wpr-ai-auto-config' ) );
	}

	public function testShouldDelegateTheEraser() {
		$this->credentials->shouldReceive( 'register_eraser' )->once()->with( [] )->andReturn( [ 'x' => 1 ] );

		$this->assertSame( [ 'x' => 1 ], $this->subscriber->register_eraser( [] ) );
	}
}
