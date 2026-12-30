<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access\AppPassword;

use Brain\Monkey\Functions;
use Mockery;
use WP_Error;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Access\AppPassword::create
 *
 * @group AutoConfig
 */
class Create extends TestCase {
	/**
	 * Creates the password with this feature's app_id and the label, tracks it and schedules the sweep.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldCreateTheTrackedPasswordAndScheduleTheSweep() {
		Functions\when( 'wp_is_application_passwords_available_for_user' )->justReturn( true );
		Functions\when( 'get_user_meta' )->justReturn( '' );
		Functions\when( 'delete_user_meta' )->justReturn( true );
		Functions\when( 'delete_transient' )->justReturn( true );
		Functions\expect( 'update_user_meta' )->once()->with( 7, 'rocket_auto_config_password_uuid', 'new-uuid' );
		Functions\expect( 'wp_next_scheduled' )->once()->with( 'rocket_auto_config_revoke_expired_passwords' )->andReturn( false );
		Functions\expect( 'wp_schedule_event' )->once()->with( Mockery::type( 'int' ), 'hourly', 'rocket_auto_config_revoke_expired_passwords' );

		$this->core->shouldReceive( 'create_new_application_password' )->once()
			->with(
				7,
				[
					'name'   => 'WP Rocket auto-config test',
					'app_id' => self::OURS,
				]
				)
			->andReturn( [ 'secret password', [ 'uuid' => 'new-uuid' ] ] );

		$this->assertSame( 'secret password', $this->manager->create( 7, 'WP Rocket auto-config test' ) );
	}

	/**
	 * Replaces the previous password of the user: it is deleted first, with its cached start token.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldRevokeThePreviousPasswordFirst() {
		Functions\when( 'wp_is_application_passwords_available_for_user' )->justReturn( true );
		Functions\when( 'get_user_meta' )->justReturn( 'old-uuid' );
		Functions\when( 'update_user_meta' )->justReturn( true );
		Functions\when( 'wp_next_scheduled' )->justReturn( 123 );
		Functions\expect( 'delete_user_meta' )->once()->with( 7, 'rocket_auto_config_password_uuid' );
		Functions\expect( 'delete_transient' )->once()->with( 'rocket_auto_config_token_start_7' );

		$order = [];
		$this->core->shouldReceive( 'get_user_application_password' )->with( 7, 'old-uuid' )->andReturn( $this->item( 'old-uuid', self::OURS, 60 ) );
		$this->core->shouldReceive( 'delete_application_password' )->once()->with( 7, 'old-uuid' )->andReturnUsing(
			static function () use ( &$order ) {
				$order[] = 'delete';
			}
		);
		$this->core->shouldReceive( 'create_new_application_password' )->once()->andReturnUsing(
			static function () use ( &$order ) {
				$order[] = 'create';

				return [ 'pw', [ 'uuid' => 'new-uuid' ] ];
			}
		);

		$this->assertSame( 'pw', $this->manager->create( 7, 'label' ) );
		$this->assertSame( [ 'delete', 'create' ], $order );
	}

	/**
	 * A tracked uuid that points at a password of someone else is never deleted.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldNotDeleteAPasswordOfAnotherApp() {
		Functions\when( 'wp_is_application_passwords_available_for_user' )->justReturn( true );
		Functions\when( 'get_user_meta' )->justReturn( 'other-uuid' );
		Functions\when( 'update_user_meta' )->justReturn( true );
		Functions\when( 'delete_user_meta' )->justReturn( true );
		Functions\when( 'delete_transient' )->justReturn( true );
		Functions\when( 'wp_next_scheduled' )->justReturn( 123 );

		$this->core->shouldReceive( 'get_user_application_password' )->with( 7, 'other-uuid' )->andReturn( $this->item( 'other-uuid', self::OTHERS, 60 ) );
		$this->core->shouldReceive( 'delete_application_password' )->never();
		$this->core->shouldReceive( 'create_new_application_password' )->once()->andReturn( [ 'pw', [ 'uuid' => 'new-uuid' ] ] );

		$this->assertSame( 'pw', $this->manager->create( 7, 'label' ) );
	}

	/**
	 * Keeps the sweep that is already scheduled.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldNotScheduleTheSweepTwice() {
		Functions\when( 'wp_is_application_passwords_available_for_user' )->justReturn( true );
		Functions\when( 'get_user_meta' )->justReturn( '' );
		Functions\when( 'update_user_meta' )->justReturn( true );
		Functions\when( 'delete_user_meta' )->justReturn( true );
		Functions\when( 'delete_transient' )->justReturn( true );
		Functions\when( 'wp_next_scheduled' )->justReturn( 123 );
		Functions\expect( 'wp_schedule_event' )->never();

		$this->core->shouldReceive( 'create_new_application_password' )->once()->andReturn( [ 'pw', [ 'uuid' => 'new-uuid' ] ] );

		$this->manager->create( 7, 'label' );
	}

	/**
	 * Tracks the password per site on a multisite network.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldTrackThePasswordPerSiteOnMultisite() {
		Functions\when( 'is_multisite' )->justReturn( true );
		Functions\when( 'get_current_blog_id' )->justReturn( 3 );
		Functions\when( 'wp_is_application_passwords_available_for_user' )->justReturn( true );
		Functions\when( 'get_user_meta' )->justReturn( '' );
		Functions\when( 'delete_user_meta' )->justReturn( true );
		Functions\when( 'delete_transient' )->justReturn( true );
		Functions\when( 'wp_next_scheduled' )->justReturn( 123 );
		Functions\expect( 'update_user_meta' )->once()->with( 7, 'rocket_auto_config_password_uuid@3', 'new-uuid' );

		$this->core->shouldReceive( 'create_new_application_password' )->once()->andReturn( [ 'pw', [ 'uuid' => 'new-uuid' ] ] );

		$this->manager->create( 7, 'label' );
	}

	/**
	 * Creates nothing for a user who cannot have Application Passwords.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldReturnAnErrorWhenPasswordsAreUnavailableForTheUser() {
		Functions\when( 'wp_is_application_passwords_available_for_user' )->justReturn( false );

		$this->core->shouldReceive( 'create_new_application_password' )->never();

		$result = $this->manager->create( 7, 'label' );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'auto_config_password_unavailable', $result->get_error_code() );
	}

	/**
	 * Maps the errors of core.
	 *
	 * @dataProvider provideCoreErrors
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 *
	 * @param string $core_code Code of core's error.
	 * @param string $expected  Code of ours.
	 */
	public function testShouldMapTheErrorsOfCore( $core_code, $expected ) {
		Functions\when( 'wp_is_application_passwords_available_for_user' )->justReturn( true );
		Functions\when( 'get_user_meta' )->justReturn( '' );
		Functions\when( 'delete_user_meta' )->justReturn( true );
		Functions\when( 'delete_transient' )->justReturn( true );
		Functions\expect( 'update_user_meta' )->never();
		Functions\expect( 'wp_schedule_event' )->never();

		$this->core->shouldReceive( 'create_new_application_password' )->once()->andReturn( new WP_Error( $core_code, 'Core says no.' ) );

		$result = $this->manager->create( 7, 'label' );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( $expected, $result->get_error_code() );
	}

	/**
	 * Core's error codes and the code each one becomes.
	 *
	 * @return array
	 */
	public function provideCoreErrors() {
		return [
			'disabled'              => [ 'application_passwords_disabled', 'auto_config_password_unavailable' ],
			'disabled for the user' => [ 'application_passwords_disabled_for_user', 'auto_config_password_unavailable' ],
			'any other'             => [ 'application_password_duplicate_name', 'auto_config_password_failed' ],
		];
	}

	/**
	 * Gives the lock's error back and creates nothing when the lock cannot be taken.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldReturnTheErrorOfTheLock() {
		Functions\when( 'wp_is_application_passwords_available_for_user' )->justReturn( true );

		$this->lock->shouldReceive( 'run' )->once()->andReturn( new WP_Error( 'auto_config_password_busy', 'Busy' ) );
		$this->core->shouldReceive( 'create_new_application_password' )->never();

		$result = $this->manager->create( 7, 'label' );

		$this->assertSame( 'auto_config_password_busy', $result->get_error_code() );
	}
}
