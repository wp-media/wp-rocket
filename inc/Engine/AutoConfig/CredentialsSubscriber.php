<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Error;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Engine\AutoConfig\Access\PasswordCheck;
use WP_Rocket\Event_Management\Subscriber_Interface;
use WP_User;

/**
 * Common (not admin-only) hooks of the credentials: the revoke must also run on deactivation with WP-CLI, the check
 * of the password must run wherever core accepts an Application Password, and the sweep and the eraser run from cron
 * and the privacy tools.
 */
class CredentialsSubscriber implements Subscriber_Interface {
	/**
	 * Credentials.
	 *
	 * @var Credentials
	 */
	private $credentials;

	/**
	 * Password manager.
	 *
	 * @var AppPassword
	 */
	private $password;

	/**
	 * Password check.
	 *
	 * @var PasswordCheck
	 */
	private $check;

	/**
	 * Constructor.
	 *
	 * @param Credentials   $credentials Credentials.
	 * @param AppPassword   $password    Password manager.
	 * @param PasswordCheck $check       Password check.
	 */
	public function __construct( Credentials $credentials, AppPassword $password, PasswordCheck $check ) {
		$this->credentials = $credentials;
		$this->password    = $password;
		$this->check       = $check;
	}

	/**
	 * Returns an array of events this subscriber listens to.
	 *
	 * @return array
	 */
	public static function get_subscribed_events() {
		return [
			'rocket_deactivation'                         => 'revoke',
			'wp_authenticate_application_password_errors' => [ 'check_password', 10, 3 ],
			// Before core's rest_application_password_check_errors (90), so it reports why a password is refused.
			'rest_authentication_errors'                  => [ 'authenticate_early', 89 ],
			AppPassword::SWEEP_EVENT                      => 'sweep',
			'wp_privacy_personal_data_erasers'            => 'register_eraser',
		];
	}

	/**
	 * Revokes the Application Passwords on deactivation.
	 *
	 * @return void
	 */
	public function revoke(): void {
		$this->credentials->revoke();
	}

	/**
	 * Limits the Application Password of this feature when core checks it.
	 *
	 * @param WP_Error $error Errors of the authentication so far.
	 * @param WP_User  $user  User the password belongs to.
	 * @param array    $item  Password item of core.
	 *
	 * @return void
	 */
	public function check_password( WP_Error $error, WP_User $user, array $item ): void {
		$this->check->check( $error, $user, $item );
	}

	/**
	 * Looks the user up early on the ability routes, so core reports Application Password errors.
	 *
	 * @param mixed $result Result of the authentication so far.
	 *
	 * @return mixed The result, unchanged.
	 */
	public function authenticate_early( $result ) {
		return $this->check->authenticate_early( $result );
	}

	/**
	 * Deletes the expired Application Passwords of this feature.
	 *
	 * @return void
	 */
	public function sweep(): void {
		$this->password->sweep_expired();
	}

	/**
	 * Registers the privacy eraser.
	 *
	 * @param array $erasers Registered erasers.
	 *
	 * @return array
	 */
	public function register_eraser( $erasers ) {
		return $this->credentials->register_eraser( $erasers );
	}
}
