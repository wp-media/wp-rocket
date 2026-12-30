<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Access\PasswordCheck;

use WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordGuard;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Access\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Access\PasswordCheck::check, hooked on core's real authentication
 * of an Application Password.
 *
 * @group AutoConfig
 * @group AutoConfigAccess
 */
class Test_Check extends TestCase {
	/**
	 * Allows the password on the run route of each of the six abilities.
	 *
	 * @dataProvider provideAllowedAbilities
	 *
	 * @param string $ability Ability name.
	 */
	public function testShouldAuthenticateOnTheRunRouteOfAnAbility( $ability ) {
		$password = $this->create_password();

		$this->assertTrue( $this->authenticate( $password, $this->run_route( $ability ) ) );
		$this->assertSame( $this->user_id, get_current_user_id() );
	}

	/**
	 * The six abilities.
	 *
	 * @return array
	 */
	public function provideAllowedAbilities() {
		return array_map(
			static function ( $name ) {
				return [ $name ];
			},
			AppPassword::ABILITIES
		);
	}

	/**
	 * Refuses the password anywhere else, whatever the request: 403 rocket_auto_config_password_scope.
	 *
	 * @dataProvider provideRefusedRequests
	 *
	 * @param string $route Route core dispatches on.
	 * @param array  $get   $_GET.
	 * @param array  $post  $_POST.
	 * @param bool   $rest  Whether it is a REST request.
	 */
	public function testShouldRefuseTheRestOfTheSite( $route, $get, $post, $rest ) {
		$password = $this->create_password();

		$result = $this->authenticate( $password, $route, $get, $post, $rest );

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'rocket_auto_config_password_scope', $result->get_error_code() );
		$this->assertSame( 403, $result->get_error_data()['status'] );
		$this->assertSame( 0, get_current_user_id() );
	}

	/**
	 * Requests to refuse.
	 *
	 * @return array
	 */
	public function provideRefusedRequests() {
		$allowed = '/wp-abilities/v1/abilities/wp-rocket/get-options/run';

		return [
			'the current user'            => [ '/wp/v2/users/me', [], [], true ],
			'the batch route'             => [ '/batch/v1', [], [], true ],
			'the REST index'              => [ '/', [], [], true ],
			'the list of abilities'       => [ '/wp-abilities/v1/abilities', [], [], true ],
			'another ability'             => [ '/wp-abilities/v1/abilities/wp-rocket/other/run', [], [], true ],
			'a core ability'              => [ '/wp-abilities/v1/abilities/core/get-site-info/run', [], [], true ],
			'a trailing slash'            => [ $allowed . '/', [], [], true ],
			'another case'                => [ '/wp-abilities/v1/abilities/WP-Rocket/get-options/run', [], [], true ],
			'a rest_route GET parameter'  => [ $allowed, [ 'rest_route' => $allowed ], [], true ],
			'a rest_route POST parameter' => [ $allowed, [], [ 'rest_route' => $allowed ], true ],
			'XML-RPC'                     => [ '', [], [], false ],
		];
	}

	/**
	 * Refuses a password older than an hour at once, without the cron sweep, and allows one a second short of it.
	 */
	public function testShouldEnforceTheHourWithoutTheSweep() {
		$password = $this->create_password();
		$route    = $this->run_route( 'wp-rocket/get-options' );

		$this->age_password( $this->tracked_uuid(), 3599 );
		$this->assertTrue( $this->authenticate( $password, $route ) );

		$this->age_password( $this->tracked_uuid(), 3601 );
		$result = $this->authenticate( $password, $route );

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'rocket_auto_config_password_expired', $result->get_error_code() );
		$this->assertSame( 401, $result->get_error_data()['status'] );
	}

	/**
	 * Refuses a password of this feature that is no longer the user's current one, as when a start replaced it.
	 */
	public function testShouldRefuseAReplacedPassword() {
		$route = $this->run_route( 'wp-rocket/get-options' );
		$first = $this->create_password();

		// A write that lost a race brings the first password back next to the second.
		$first_item = \WP_Application_Passwords::get_user_application_passwords( $this->user_id )[0];
		$second     = $this->create_password();
		$items      = \WP_Application_Passwords::get_user_application_passwords( $this->user_id );
		update_user_meta( $this->user_id, \WP_Application_Passwords::USERMETA_KEY_APPLICATION_PASSWORDS, array_merge( [ $first_item ], $items ) );

		$result = $this->authenticate( $first, $route );

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'rocket_auto_config_password_revoked', $result->get_error_code() );
		$this->assertTrue( $this->authenticate( $second, $route ) );
	}

	/**
	 * Refuses the password of another site of the network: the tracked uuid is per site.
	 */
	public function testShouldRefuseAPasswordThatIsNotTrackedForThisSite() {
		$password = $this->create_password();

		delete_user_meta( $this->user_id, AppPassword::meta_key() );

		$result = $this->authenticate( $password, $this->run_route( 'wp-rocket/get-options' ) );

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'rocket_auto_config_password_revoked', $result->get_error_code() );
	}

	/**
	 * Ignores the passwords it did not create: the user's own and the AI Assistant's work everywhere core allows.
	 *
	 * @dataProvider provideOtherApps
	 *
	 * @param string $app_id Application ID.
	 */
	public function testShouldIgnoreAPasswordItDidNotCreate( $app_id ) {
		[ $password ] = $this->create_other_password( $app_id );

		$this->assertTrue( $this->authenticate( $password, '/wp/v2/users/me' ) );
		$this->assertTrue( $this->authenticate( $password, '/wp/v2/users/me', [ 'rest_route' => '/wp/v2/users/me' ] ) );
		$this->assertTrue( $this->authenticate( $password, '', [], [], false ) );
	}

	/**
	 * Application IDs.
	 *
	 * @return array
	 */
	public function provideOtherApps() {
		return [
			'the user\'s own password' => [ '' ],
			'another plugin\'s'        => [ '11111111-2222-4333-8444-555555555555' ],
		];
	}

	/**
	 * Adds none of its errors to the AI Assistant's password. The library the Assistant uses has its own rules.
	 */
	public function testShouldLeaveTheAssistantsPasswordToItsLibrary() {
		[ $password, $uuid ] = $this->create_other_password( self::OTHER_APP_ID );

		update_user_meta( $this->user_id, AppPasswordGuard::build_meta_key( 'wprocket' ), $uuid );

		$result = $this->authenticate( $password, '/wp/v2/users/me' );

		$codes = $result instanceof \WP_Error ? $result->get_error_codes() : [];

		$this->assertSame( [ 'wap_app_password_scope' ], $codes, 'only the library speaks' );
	}
}
