<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordGuard;

/**
 * Tells whether the current request comes from the AI auto-configuration service.
 *
 * The service authenticates with the Application Password minted for its own product, so a cookie session or
 * the Application Password of another product (such as the support agent's) is not the auto-configuration caller.
 */
class CallerGuard {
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

		return Credentials::PRODUCT === AppPasswordGuard::product_for_uuid( $user_id, $uuid );
	}
}
