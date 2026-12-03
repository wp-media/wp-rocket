<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Credentials;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\Credentials;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Credentials
 *
 * @group AutoConfig
 */
class TestCredentials extends TestCase {
	private $credentials;

	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();

		$this->credentials = new Credentials();
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testMintShouldProvisionUnderItsProduct() {
		$manager = Mockery::mock( 'overload:WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordManager' );
		$manager->shouldReceive( 'provision' )->once()->with( 7, 'wpr-ai-auto-config', 'My label' )->andReturn( 'secret-value' );

		$this->assertSame( 'secret-value', $this->credentials->mint( 7, 'My label' ) );
	}

	public function testConsentShouldBeWithdrawn() {
		Functions\expect( 'delete_user_meta' )->once()->with( 7, 'rocket_auto_config_consent' );

		$this->credentials->withdraw_consent( 7 );
	}

	public function testMintShouldUseTheInjectedManager() {
		$manager = Mockery::mock( \WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordManager::class );
		$manager->shouldReceive( 'provision' )->once()->with( 7, 'wpr-ai-auto-config', 'Label' )->andReturn( 'injected-secret' );

		$this->assertSame( 'injected-secret', ( new Credentials( $manager ) )->mint( 7, 'Label' ) );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testMintShouldReturnTheLibraryError() {
		$error   = Mockery::mock( 'WP_Error' );
		$manager = Mockery::mock( 'overload:WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordManager' );
		$manager->shouldReceive( 'provision' )->once()->andReturn( $error );

		$this->assertSame( $error, $this->credentials->mint( 7 ) );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testRevokeShouldRevokeItsProductOnly() {
		$wap_client = Mockery::mock( 'alias:WP_Rocket\Dependencies\GroupOne\WapClient\WapClient' );
		$wap_client->shouldReceive( 'revoke_app_passwords' )->once()->with( 'wpr-ai-auto-config' );

		$this->credentials->revoke();
	}

	public function testShouldSaveAndReadTheConsent() {
		Functions\expect( 'update_user_meta' )->once()->with( 7, 'rocket_auto_config_consent', 1 );
		Functions\expect( 'get_user_meta' )->with( 7, 'rocket_auto_config_consent', true )->andReturn( '1', '' );

		$this->credentials->grant_consent( 7 );

		$this->assertTrue( $this->credentials->has_consent( 7 ) );
		$this->assertFalse( $this->credentials->has_consent( 7 ) );
	}

	public function testConsentFilterShouldAnswerFromItsOwnConsentForItsProduct() {
		Functions\expect( 'get_user_meta' )->with( 7, 'rocket_auto_config_consent', true )->andReturn( '1', '' );

		$this->assertTrue( $this->credentials->filter_consent_granted( false, 7, 'wpr-ai-auto-config' ) );
		$this->assertFalse( $this->credentials->filter_consent_granted( true, 7, 'wpr-ai-auto-config' ) );
	}

	public function testConsentFilterShouldReturnTheDefaultForAnyOtherProduct() {
		Functions\expect( 'get_user_meta' )->never();

		$this->assertTrue( $this->credentials->filter_consent_granted( true, 7, 'wprocket' ) );
		$this->assertFalse( $this->credentials->filter_consent_granted( false, 7, 'wprocket' ) );
	}

	public function testShouldRegisterTheEraser() {
		$erasers = $this->credentials->register_eraser( [ 'other' => [ 'callback' => 'x' ] ] );

		$this->assertArrayHasKey( 'other', $erasers );
		$this->assertArrayHasKey( 'wp-rocket-auto-config', $erasers );
		$this->assertSame( [ $this->credentials, 'erase_personal_data' ], $erasers['wp-rocket-auto-config']['callback'] );
	}

	public function testEraserShouldDeleteTheConsent() {
		$user     = (object) [ 'ID' => 7 ];

		Functions\expect( 'get_user_by' )->once()->with( 'email', 'a@example.com' )->andReturn( $user );
		Functions\expect( 'metadata_exists' )->once()->with( 'user', 7, 'rocket_auto_config_consent' )->andReturn( true );
		Functions\expect( 'delete_user_meta' )->once()->with( 7, 'rocket_auto_config_consent' );

		$this->assertSame(
			[
				'items_removed'  => true,
				'items_retained' => false,
				'messages'       => [],
				'done'           => true,
			],
			$this->credentials->erase_personal_data( 'a@example.com' )
		);
	}

	public function testEraserShouldDoNothingForAnUnknownEmail() {
		Functions\expect( 'get_user_by' )->once()->andReturn( false );
		Functions\expect( 'delete_user_meta' )->never();

		$result = $this->credentials->erase_personal_data( 'nobody@example.com' );

		$this->assertFalse( $result['items_removed'] );
		$this->assertTrue( $result['done'] );
	}

	public function testEraserShouldReportNothingRemovedWithoutConsent() {
		Functions\expect( 'get_user_by' )->once()->andReturn( (object) [ 'ID' => 7 ] );
		Functions\expect( 'metadata_exists' )->once()->andReturn( false );
		Functions\expect( 'delete_user_meta' )->never();

		$this->assertFalse( $this->credentials->erase_personal_data( 'a@example.com' )['items_removed'] );
	}
}
