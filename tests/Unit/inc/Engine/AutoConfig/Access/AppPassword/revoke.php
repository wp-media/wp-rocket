<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access\AppPassword;

use Brain\Monkey\Functions;
use WP_Error;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Access\AppPassword::revoke_user and ::revoke_all
 *
 * @group AutoConfig
 */
class Revoke extends TestCase {
	/**
	 * Revokes the tracked password of the user and drops its cached start token.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldRevokeTheTrackedPasswordOfTheUser() {
		Functions\when( 'get_user_meta' )->justReturn( 'u1' );
		Functions\expect( 'delete_user_meta' )->once()->with( 7, 'rocket_auto_config_password_uuid' );
		Functions\expect( 'delete_transient' )->once()->with( 'rocket_auto_config_token_start_7' );

		$this->core->shouldReceive( 'get_user_application_password' )->with( 7, 'u1' )->andReturn( $this->item( 'u1', self::OURS, 60 ) );
		$this->core->shouldReceive( 'delete_application_password' )->once()->with( 7, 'u1' );

		$this->manager->revoke_user( 7 );
	}

	/**
	 * Revokes even when the lock is busy: a revocation is never skipped.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldRevokeWithoutTheLockWhenItIsBusy() {
		Functions\when( 'get_user_meta' )->justReturn( 'u1' );
		Functions\when( 'delete_user_meta' )->justReturn( true );
		Functions\when( 'delete_transient' )->justReturn( true );

		$this->lock->shouldReceive( 'run' )->once()->andReturn( new WP_Error( 'auto_config_password_busy', 'Busy' ) );
		$this->core->shouldReceive( 'get_user_application_password' )->andReturn( $this->item( 'u1', self::OURS, 60 ) );
		$this->core->shouldReceive( 'delete_application_password' )->once()->with( 7, 'u1' );

		$this->manager->revoke_user( 7 );
	}

	/**
	 * Revokes only the passwords of this feature, of every user, and stops the sweep.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldRevokeEveryPasswordOfThisFeatureOnly() {
		$this->findUsers( [ 7, 9 ] );
		Functions\when( 'delete_transient' )->justReturn( true );
		Functions\expect( 'delete_user_meta' )->once()->with( 7, 'rocket_auto_config_password_uuid' );
		Functions\expect( 'delete_user_meta' )->once()->with( 9, 'rocket_auto_config_password_uuid' );
		Functions\expect( 'wp_clear_scheduled_hook' )->once()->with( 'rocket_auto_config_revoke_expired_passwords' );

		$this->core->shouldReceive( 'get_user_application_passwords' )->with( 7 )->andReturn(
			[
				$this->item( 'ours-7', self::OURS, 60 ),
				$this->item( 'assistant-7', self::OTHERS, 60 ),
				[
					'uuid'    => 'users-7',
					'app_id'  => '',
					'created' => time(),
				],
			]
		);
		$this->core->shouldReceive( 'get_user_application_passwords' )->with( 9 )->andReturn( [ $this->item( 'ours-9', self::OURS, 99999 ) ] );
		$this->core->shouldReceive( 'delete_application_password' )->once()->with( 7, 'ours-7' );
		$this->core->shouldReceive( 'delete_application_password' )->once()->with( 9, 'ours-9' );

		$this->manager->revoke_all();
	}
}
