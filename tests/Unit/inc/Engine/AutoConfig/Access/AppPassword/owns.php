<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access\AppPassword;

use Brain\Monkey\Functions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Access\AppPassword::owns and ::has_password
 *
 * @group AutoConfig
 */
class Owns extends TestCase {
	/**
	 * Owns the password only when it is the tracked one and carries this feature's app_id.
	 *
	 * @dataProvider provideCases
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 *
	 * @param string      $tracked  Uuid in the user meta.
	 * @param string|null $item_app App ID of the password found in core, null when it does not exist.
	 * @param string      $uuid     Uuid asked about.
	 * @param int         $user_id  User ID.
	 * @param bool        $expected Expected answer.
	 */
	public function testShouldReturnExpected( $tracked, $item_app, $uuid, $user_id, $expected ) {
		Functions\when( 'get_user_meta' )->justReturn( $tracked );

		$this->core->shouldReceive( 'get_user_application_password' )->andReturn( null === $item_app ? null : $this->item( $uuid, $item_app, 60 ) );

		$this->assertSame( $expected, $this->manager->owns( $user_id, $uuid ) );
	}

	/**
	 * Scenarios.
	 *
	 * @return array
	 */
	public function provideCases() {
		return [
			'tracked and ours'                => [ 'u1', self::OURS, 'u1', 7, true ],
			'not the tracked one'             => [ 'u2', self::OURS, 'u1', 7, false ],
			'nothing tracked'                 => [ '', self::OURS, 'u1', 7, false ],
			'tracked but made by another app' => [ 'u1', self::OTHERS, 'u1', 7, false ],
			'tracked but gone from core'      => [ 'u1', null, 'u1', 7, false ],
			'empty uuid'                      => [ '', self::OURS, '', 7, false ],
			'no user'                         => [ 'u1', self::OURS, 'u1', 0, false ],
		];
	}

	/**
	 * Has a password when the tracked one is still owned.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldHaveAPasswordWhenTheTrackedOneExists() {
		Functions\when( 'get_user_meta' )->justReturn( 'u1' );

		$this->core->shouldReceive( 'get_user_application_password' )->andReturn( $this->item( 'u1', self::OURS, 60 ) );

		$this->assertTrue( $this->manager->has_password( 7 ) );
	}

	/**
	 * Has none when the tracked one is past its lifetime, even if the sweep has not removed it yet.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldNotHaveAPasswordWhenTheTrackedOneExpired() {
		Functions\when( 'get_user_meta' )->justReturn( 'u1' );

		$this->core->shouldReceive( 'get_user_application_password' )->andReturn( $this->item( 'u1', self::OURS, HOUR_IN_SECONDS ) );

		$this->assertFalse( $this->manager->has_password( 7 ) );
	}

	/**
	 * Has none when nothing is tracked.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldNotHaveAPasswordWhenNothingIsTracked() {
		Functions\when( 'get_user_meta' )->justReturn( '' );

		$this->core->shouldReceive( 'get_user_application_password' )->never();

		$this->assertFalse( $this->manager->has_password( 7 ) );
	}
}
