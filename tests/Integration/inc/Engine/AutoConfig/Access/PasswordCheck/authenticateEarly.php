<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Access\PasswordCheck;

use WP_Error;
use WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Access\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Access\PasswordCheck::authenticate_early, through core's real
 * rest_authentication_errors chain as WP_REST_Server::serve_request() runs it: the anonymous user of the first lookup
 * is forgotten, then the authentication errors are asked for, before any route handler looks the user up.
 *
 * @group AutoConfig
 * @group AutoConfigAccess
 */
class Test_AuthenticateEarly extends TestCase {
	/**
	 * Gives the answer of the REST authentication for a request with Basic authentication.
	 *
	 * @param string $password Password sent.
	 * @param string $route    Route core dispatches on.
	 *
	 * @return mixed What rest_authentication_errors answers: true, null or a WP_Error.
	 */
	private function serve( string $password, string $route ) {
		$this->forget_request();

		$this->rest_request                      = true;
		$_SERVER['PHP_AUTH_USER']                = $this->login;
		$_SERVER['PHP_AUTH_PW']                  = $password;
		$GLOBALS['wp']->query_vars['rest_route'] = $route;

		// What serve_request() does with the anonymous user of WP::init(), when Application Passwords were skipped.
		$GLOBALS['current_user'] = null;

		return rest_get_server()->check_authentication();
	}

	/**
	 * Authenticates the password on an allowed run route.
	 */
	public function testShouldAuthenticateOnAnAllowedRoute() {
		$password = $this->create_password();

		$this->assertTrue( $this->serve( $password, $this->run_route( 'wp-rocket/get-options' ) ) );
		$this->assertSame( $this->user_id, get_current_user_id() );
	}

	/**
	 * Reports why the password is refused on WP Rocket's routes, instead of answering as an anonymous request.
	 *
	 * @dataProvider provideRefusals
	 *
	 * @param string $case   Which refusal: scope, expired or wrong.
	 * @param string $code   Expected error code.
	 * @param int    $status Expected HTTP status.
	 */
	public function testShouldReportWhyThePasswordIsRefused( $case, $code, $status ) {
		$password = $this->create_password();
		$route    = $this->run_route( 'wp-rocket/get-options' );

		if ( 'scope' === $case ) {
			$route = '/wp-abilities/v1/abilities/wp-rocket/unknown/run';
		} elseif ( 'expired' === $case ) {
			$this->age_password( $this->tracked_uuid(), 3601 );
		} else {
			$password = 'wrong password value';
		}

		$result = $this->serve( $password, $route );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( $code, $result->get_error_code() );
		$this->assertSame( $status, $result->get_error_data()['status'] );
		$this->assertSame( 0, get_current_user_id() );
	}

	/**
	 * Refusals on WP Rocket's routes.
	 *
	 * @return array
	 */
	public function provideRefusals() {
		return [
			'another WP Rocket route' => [ 'scope', 'rocket_auto_config_password_scope', 403 ],
			'an expired password'     => [ 'expired', 'rocket_auto_config_password_expired', 401 ],
			'a wrong password'        => [ 'wrong', 'incorrect_password', 401 ],
		];
	}

	/**
	 * Leaves other routes as core has them: no early lookup, so no error is reported and the request goes on as an
	 * anonymous one (rest_cookie_check_errors answers true when no nonce is sent). The password is still refused.
	 */
	public function testShouldLeaveOtherRoutesAsCoreHasThem() {
		$password = $this->create_password();

		$this->assertTrue( $this->serve( $password, '/wp/v2/users/me' ) );
		$this->assertSame( 0, get_current_user_id() );
	}
}
