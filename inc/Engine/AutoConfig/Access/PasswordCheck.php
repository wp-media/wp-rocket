<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig\Access;

use WP_Error;
use WP_User;

/**
 * Limits the Application Password of the auto-configuration: one hour, and only the run routes of the six abilities.
 *
 * It runs when core checks a password, whatever the request is (REST, XML-RPC, any other context core accepts
 * Application Passwords in), and ignores every password that is not this feature's.
 */
class PasswordCheck {
	/**
	 * Password manager.
	 *
	 * @var AppPassword
	 */
	private $password;

	/**
	 * Constructor.
	 *
	 * @param AppPassword $password Password manager.
	 */
	public function __construct( AppPassword $password ) {
		$this->password = $password;
	}

	/**
	 * Adds an error when the password of this feature is stale, replaced, or used outside its routes.
	 *
	 * @param WP_Error $error Errors of the authentication so far.
	 * @param WP_User  $user  User the password belongs to.
	 * @param array    $item  Password item of core.
	 *
	 * @return void
	 */
	public function check( WP_Error $error, WP_User $user, array $item ): void {
		if ( $error->has_errors() || AppPassword::APP_ID !== ( $item['app_id'] ?? '' ) ) {
			return;
		}

		$uuid = (string) ( $item['uuid'] ?? '' );

		// Replaced by a newer one, or made on another site of the network.
		if ( ! $this->password->owns( $user->ID, $uuid ) ) {
			$error->add(
				'rocket_auto_config_password_revoked',
				__( 'This Application Password is no longer valid.', 'rocket' ),
				[ 'status' => 401 ]
			);

			return;
		}

		if ( AppPassword::is_expired( $item ) ) {
			$error->add(
				'rocket_auto_config_password_expired',
				__( 'This Application Password has expired.', 'rocket' ),
				[ 'status' => 401 ]
			);

			return;
		}

		if ( ! $this->is_allowed_request() ) {
			$error->add(
				'rocket_auto_config_password_scope',
				__( 'This Application Password may only be used to run the WP Rocket abilities.', 'rocket' ),
				[ 'status' => 403 ]
			);
		}
	}

	/**
	 * Checks if the request is a REST request for the run route of one of the six abilities.
	 *
	 * The route is read from the query variable core dispatches on, so the route checked is the route served. A
	 * rest_route parameter is refused: only the /wp-json/ path form is accepted.
	 *
	 * @return bool
	 */
	private function is_allowed_request(): bool {
		if ( true !== rocket_get_constant( 'REST_REQUEST', false ) ) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing
		if ( isset( $_GET['rest_route'] ) || isset( $_POST['rest_route'] ) ) {
			return false;
		}

		$wp    = $GLOBALS['wp'] ?? null;
		$route = is_object( $wp ) && isset( $wp->query_vars['rest_route'] ) ? $wp->query_vars['rest_route'] : null;

		return is_string( $route ) && in_array( $route, AppPassword::allowed_routes(), true );
	}
}
