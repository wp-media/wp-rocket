<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Engine\AutoConfig\Access\AppPassword;

/**
 * Tells whether the current request comes from the AI auto-configuration service.
 *
 * The service authenticates with the Application Password created for this feature, so a cookie session or the
 * Application Password of anything else (the user's own, the AI Assistant's) is not the auto-configuration caller.
 */
class CallerGuard {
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
	 * Whether the request is authenticated with the auto-configuration Application Password of the current user.
	 *
	 * @return bool
	 */
	public function is_auto_config_caller(): bool {
		$uuid    = (string) rest_get_authenticated_app_password();
		$user_id = get_current_user_id();

		if ( '' === $uuid || 0 === $user_id ) {
			return false;
		}

		return $this->password->owns( $user_id, $uuid );
	}
}
