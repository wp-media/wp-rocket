<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access\PasswordCheck;

use Brain\Monkey\Functions;
use WP_Error;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Access\PasswordCheck::authenticate_early
 *
 * @group AutoConfig
 */
class AuthenticateEarly extends TestCase {
	/**
	 * Looks the user up only on WP Rocket's ability routes and while no result is set, and never changes the result.
	 *
	 * @dataProvider provideCases
	 *
	 * @param string|null $route  Dispatched rest_route, null when there is none.
	 * @param mixed       $result Result of the authentication so far.
	 * @param bool        $lookup Whether the user should be looked up.
	 */
	public function testShouldLookTheUserUpOnlyOnTheAbilityRoutes( $route, $result, $lookup ) {
		if ( null !== $route ) {
			$GLOBALS['wp'] = (object) [ 'query_vars' => [ 'rest_route' => $route ] ];
		}

		Functions\expect( 'wp_get_current_user' )->times( $lookup ? 1 : 0 );

		$this->assertSame( $result, $this->check->authenticate_early( $result ) );
	}

	/**
	 * Scenarios.
	 *
	 * @return array
	 */
	public function provideCases() {
		$error = new WP_Error( 'earlier', 'Earlier.' );

		return [
			'run route of an ability'          => [ '/wp-abilities/v1/abilities/wp-rocket/get-options/run', null, true ],
			'another WP Rocket ability route'  => [ '/wp-abilities/v1/abilities/wp-rocket/unknown/run', null, true ],
			'a core route'                     => [ '/wp/v2/users/me', null, false ],
			'another plugin\'s ability'        => [ '/wp-abilities/v1/abilities/other/thing/run', null, false ],
			'the abilities list'               => [ '/wp-abilities/v1/abilities', null, false ],
			'no REST route'                    => [ null, null, false ],
			'an earlier error is kept'         => [ '/wp-abilities/v1/abilities/wp-rocket/get-options/run', $error, false ],
			'an earlier success is kept'       => [ '/wp-abilities/v1/abilities/wp-rocket/get-options/run', true, false ],
		];
	}
}
