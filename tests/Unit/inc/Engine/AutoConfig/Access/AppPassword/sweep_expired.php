<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access\AppPassword;

use Brain\Monkey\Functions;
use WP_Error;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Access\AppPassword::sweep_expired
 *
 * @group AutoConfig
 */
class SweepExpired extends TestCase {
	/**
	 * Deletes only the expired passwords of this feature, and stops the sweep when none is left.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldDeleteOnlyOurExpiredPasswordsAndUnschedule() {
		$this->findUsers( [ 7 ] );
		Functions\expect( 'delete_user_meta' )->once()->with( 7, 'rocket_auto_config_password_uuid', 'old-ours' );
		Functions\expect( 'delete_transient' )->once()->with( 'rocket_auto_config_token_start_7' );
		Functions\expect( 'wp_clear_scheduled_hook' )->once()->with( 'rocket_auto_config_revoke_expired_passwords' );

		$this->core->shouldReceive( 'get_user_application_passwords' )->with( 7 )->andReturn(
			[
				$this->item( 'old-ours', self::OURS, 3600 ),
				$this->item( 'old-assistant', self::OTHERS, 99999 ),
				[
					'uuid'    => 'old-users',
					'app_id'  => '',
					'created' => 1,
				],
			]
		);
		$this->core->shouldReceive( 'delete_application_password' )->once()->with( 7, 'old-ours' );

		$this->manager->sweep_expired();
	}

	/**
	 * A password without a creation time counts as expired.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldDeleteAPasswordWithoutCreationTime() {
		$this->findUsers( [ 7 ] );
		Functions\when( 'delete_user_meta' )->justReturn( true );
		Functions\when( 'delete_transient' )->justReturn( true );
		Functions\when( 'wp_clear_scheduled_hook' )->justReturn( true );

		$this->core->shouldReceive( 'get_user_application_passwords' )->with( 7 )->andReturn(
			[
				[
					'uuid'   => 'no-date',
					'app_id' => self::OURS,
				],
			]
			);
		$this->core->shouldReceive( 'delete_application_password' )->once()->with( 7, 'no-date' );

		$this->manager->sweep_expired();
	}

	/**
	 * Keeps the sweep scheduled while a password of this feature has not expired.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldKeepTheSweepWhileAPasswordRemains() {
		$this->findUsers( [ 7 ] );
		Functions\expect( 'wp_clear_scheduled_hook' )->never();

		$this->core->shouldReceive( 'get_user_application_passwords' )->with( 7 )->andReturn( [ $this->item( 'fresh', self::OURS, 60 ) ] );
		$this->core->shouldReceive( 'delete_application_password' )->never();

		$this->manager->sweep_expired();
	}

	/**
	 * Skips a user whose lock is busy, never sweeps unlocked, and keeps the sweep for the next run.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldSkipAUserWhoseLockIsBusy() {
		$this->findUsers( [ 7 ] );
		Functions\expect( 'wp_clear_scheduled_hook' )->never();

		$this->lock->shouldReceive( 'run' )->once()->andReturn( new WP_Error( 'auto_config_password_busy', 'Busy' ) );
		$this->core->shouldReceive( 'get_user_application_passwords' )->never();
		$this->core->shouldReceive( 'delete_application_password' )->never();

		$this->manager->sweep_expired();
	}

	/**
	 * Unschedules when no user has a password of this feature.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldUnscheduleWhenNoUserHasOne() {
		$this->findUsers( [] );
		Functions\expect( 'wp_clear_scheduled_hook' )->once()->with( 'rocket_auto_config_revoke_expired_passwords' );

		$this->manager->sweep_expired();
	}
}
