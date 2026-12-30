<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Access\AppPassword;

use WP_Application_Passwords;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Access\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Access\AppPassword with core's real Application Passwords.
 *
 * @group AutoConfig
 * @group AutoConfigAccess
 */
class Test_Lifecycle extends TestCase {
	/**
	 * Creates a password with the app_id and the label, tracks it and schedules the hourly sweep.
	 */
	public function testShouldCreateAndTrackThePassword() {
		$password = $this->create_password();
		$uuid     = $this->tracked_uuid();
		$item     = WP_Application_Passwords::get_user_application_password( $this->user_id, $uuid );

		$this->assertNotSame( '', $password );
		$this->assertSame( AppPassword::APP_ID, $item['app_id'] );
		$this->assertSame( 'WP Rocket auto-config test', $item['name'] );
		$this->assertTrue( $this->manager->owns( $this->user_id, $uuid ) );
		$this->assertTrue( $this->manager->has_password( $this->user_id ) );

		$next = wp_next_scheduled( AppPassword::SWEEP_EVENT );
		$this->assertGreaterThan( time() + 3500, $next );
		$this->assertSame( 'hourly', wp_get_schedule( AppPassword::SWEEP_EVENT ) );
	}

	/**
	 * A new password replaces the previous one of the user, and drops the start token that carried it.
	 */
	public function testShouldReplaceThePreviousPassword() {
		$this->create_password();
		$first = $this->tracked_uuid();
		set_transient( AppPassword::TOKEN_START_PREFIX . $this->user_id, 'token', HOUR_IN_SECONDS );

		$this->create_password();
		$second = $this->tracked_uuid();

		$this->assertNotSame( $first, $second );
		$this->assertNull( WP_Application_Passwords::get_user_application_password( $this->user_id, $first ) );
		$this->assertNotNull( WP_Application_Passwords::get_user_application_password( $this->user_id, $second ) );
		$this->assertFalse( $this->manager->owns( $this->user_id, $first ) );
		$this->assertFalse( get_transient( AppPassword::TOKEN_START_PREFIX . $this->user_id ) );
		$this->assertCount( 1, WP_Application_Passwords::get_user_application_passwords( $this->user_id ) );
	}

	/**
	 * Keeps the passwords of anything else when it replaces or revokes its own.
	 */
	public function testShouldKeepThePasswordsOfAnythingElse() {
		[ , $own ]       = $this->create_other_password();
		[ , $assistant ] = $this->create_other_password( self::OTHER_APP_ID );

		$this->create_password();
		$this->create_password();
		$this->manager->revoke_user( $this->user_id );

		$this->assertNotNull( WP_Application_Passwords::get_user_application_password( $this->user_id, $own ) );
		$this->assertNotNull( WP_Application_Passwords::get_user_application_password( $this->user_id, $assistant ) );
		$this->assertSame( '', $this->tracked_uuid() );
		$this->assertFalse( $this->manager->has_password( $this->user_id ) );
	}

	/**
	 * Revokes the passwords of every user, finds them by their app_id even when the tracked uuid is lost, and stops the sweep.
	 */
	public function testShouldRevokeEveryPasswordOfThisFeature() {
		$other_user = self::factory()->user->create( [ 'role' => 'administrator' ] );
		$this->create_password();
		$this->manager->create( $other_user, 'WP Rocket auto-config test' );
		[ , $assistant ] = $this->create_other_password( self::OTHER_APP_ID );

		// The tracked uuid of the second user is lost: the app_id still finds the password.
		delete_user_meta( $other_user, AppPassword::meta_key() );

		$this->manager->revoke_all();

		$this->assertSame( [], $this->items_of( AppPassword::APP_ID, $this->user_id ) );
		$this->assertSame( [], $this->items_of( AppPassword::APP_ID, $other_user ) );
		$this->assertNotNull( WP_Application_Passwords::get_user_application_password( $this->user_id, $assistant ) );
		$this->assertFalse( wp_next_scheduled( AppPassword::SWEEP_EVENT ) );
	}

	/**
	 * Sweeps only the expired passwords of this feature, and keeps the sweep while a fresh one remains.
	 */
	public function testShouldSweepOnlyItsOwnExpiredPasswords() {
		$other_user = self::factory()->user->create( [ 'role' => 'administrator' ] );
		$this->create_password();
		$this->manager->create( $other_user, 'WP Rocket auto-config test' );
		[ , $assistant ] = $this->create_other_password( self::OTHER_APP_ID );
		[ , $own ]       = $this->create_other_password();

		foreach ( [ $assistant, $own, $this->tracked_uuid() ] as $uuid ) {
			$this->age_password( $uuid, 7200 );
		}

		$this->manager->sweep_expired();

		$this->assertSame( [], $this->items_of( AppPassword::APP_ID, $this->user_id ) );
		$this->assertSame( '', $this->tracked_uuid() );
		$this->assertCount( 1, $this->items_of( AppPassword::APP_ID, $other_user ), 'a fresh password stays' );
		$this->assertNotNull( WP_Application_Passwords::get_user_application_password( $this->user_id, $assistant ), 'the AI Assistant\'s stays' );
		$this->assertNotNull( WP_Application_Passwords::get_user_application_password( $this->user_id, $own ), 'the user\'s own stays' );
		$this->assertNotFalse( wp_next_scheduled( AppPassword::SWEEP_EVENT ) );

		$this->age_password_of( $other_user, 7200 );
		$this->manager->sweep_expired();

		$this->assertSame( [], $this->items_of( AppPassword::APP_ID, $other_user ) );
		$this->assertFalse( wp_next_scheduled( AppPassword::SWEEP_EVENT ), 'nothing is left to expire' );
	}

	/**
	 * Gives the passwords of a user made with an app_id.
	 *
	 * @param string $app_id  Application ID.
	 * @param int    $user_id User ID.
	 *
	 * @return array
	 */
	private function items_of( string $app_id, int $user_id ): array {
		return array_values(
			array_filter(
				WP_Application_Passwords::get_user_application_passwords( $user_id ),
				static function ( $item ) use ( $app_id ) {
					return $app_id === $item['app_id'];
				}
			)
		);
	}

	/**
	 * Makes the passwords of another user older.
	 *
	 * @param int $user_id User ID.
	 * @param int $age     Seconds since the creation.
	 */
	private function age_password_of( int $user_id, int $age ): void {
		$items = WP_Application_Passwords::get_user_application_passwords( $user_id );

		foreach ( $items as &$item ) {
			$item['created'] = time() - $age;
		}

		unset( $item );
		update_user_meta( $user_id, WP_Application_Passwords::USERMETA_KEY_APPLICATION_PASSWORDS, $items );
	}
}
