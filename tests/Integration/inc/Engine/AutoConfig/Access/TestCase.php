<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Access;

use WP_Application_Passwords;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Tests\Integration\TestCase as IntegrationTestCase;

/**
 * Base of the integration tests of the auto-config Application Password, which use core's real passwords: creating,
 * authenticating (wp_validate_application_password() runs core's own check, and ours with it) and dispatching.
 */
abstract class TestCase extends IntegrationTestCase {
	const OTHER_APP_ID = 'bce5143f-4c09-4737-b5a4-ada947c2e7ec';

	/**
	 * Minimum WordPress version required for the Abilities API.
	 */
	const MIN_WP_VERSION = '6.9';

	/**
	 * Administrator the passwords belong to.
	 *
	 * @var int
	 */
	protected $user_id;

	/**
	 * Login of the administrator.
	 *
	 * @var string
	 */
	protected $login;

	/**
	 * Password manager under test.
	 *
	 * @var AppPassword
	 */
	protected $manager;

	/**
	 * Installs the tables of the plugin.
	 */
	public static function set_up_before_class() {
		parent::set_up_before_class();

		// Outside set_up() so the tables are real ones: changing the permalink structure touches every SaaS table.
		self::installFresh();
	}

	/**
	 * Removes the tables of the plugin.
	 */
	public static function tear_down_after_class() {
		self::uninstallAll();

		parent::tear_down_after_class();
	}

	/**
	 * Prepares the site, an administrator and the password manager.
	 */
	public function set_up() {
		global $wp_version;

		parent::set_up();

		if ( version_compare( $wp_version, self::MIN_WP_VERSION, '<' ) ) {
			$this->markTestSkipped( 'WordPress Abilities API requires WordPress ' . self::MIN_WP_VERSION . ' or higher.' );
		}

		add_filter( 'wp_is_application_passwords_available', '__return_true' );
		add_filter( 'application_password_is_api_request', '__return_true' );
		$this->set_permalink_structure( '/%postname%/' );
		get_role( 'administrator' )->add_cap( 'rocket_manage_options' );

		$this->user_id = self::factory()->user->create( [ 'role' => 'administrator' ] );
		$this->login   = get_userdata( $this->user_id )->user_login;
		$this->manager = new AppPassword();
	}

	/**
	 * Restores the site.
	 */
	public function tear_down() {
		remove_filter( 'wp_is_application_passwords_available', '__return_true' );
		remove_filter( 'application_password_is_api_request', '__return_true' );
		$this->forget_request();
		$this->set_permalink_structure( '' );
		wp_clear_scheduled_hook( AppPassword::SWEEP_EVENT );

		parent::tear_down();
	}

	/**
	 * Creates the auto-config password of the administrator.
	 *
	 * @return string The password.
	 */
	protected function create_password(): string {
		$password = $this->manager->create( $this->user_id, 'WP Rocket auto-config test' );

		$this->assertIsString( $password );

		return $password;
	}

	/**
	 * Gives the uuid of the auto-config password of the administrator.
	 *
	 * @return string
	 */
	protected function tracked_uuid(): string {
		return (string) get_user_meta( $this->user_id, AppPassword::meta_key(), true );
	}

	/**
	 * Creates a password that is not the auto-config's.
	 *
	 * @param string $app_id Application ID, empty for one the user made in their profile.
	 *
	 * @return array [ password, uuid ].
	 */
	protected function create_other_password( string $app_id = '' ): array {
		$args = [ 'name' => 'Other ' . wp_generate_password( 4, false ) ];

		if ( '' !== $app_id ) {
			$args['app_id'] = $app_id;
		}

		$created = WP_Application_Passwords::create_new_application_password( $this->user_id, $args );

		$this->assertIsArray( $created );

		return [ $created[0], $created[1]['uuid'] ];
	}

	/**
	 * Makes a password older than the given seconds, in the user's records.
	 *
	 * @param string $uuid Password uuid.
	 * @param int    $age  Seconds since its creation.
	 */
	protected function age_password( string $uuid, int $age ): void {
		$items = get_user_meta( $this->user_id, WP_Application_Passwords::USERMETA_KEY_APPLICATION_PASSWORDS, true );

		foreach ( $items as &$item ) {
			if ( $item['uuid'] === $uuid ) {
				$item['created'] = time() - $age;
			}
		}

		unset( $item );
		update_user_meta( $this->user_id, WP_Application_Passwords::USERMETA_KEY_APPLICATION_PASSWORDS, $items );
	}

	/**
	 * Authenticates a request the way WordPress does for a REST request with Basic authentication: core checks the
	 * password (and so does the check under test), against the route WordPress would dispatch on.
	 *
	 * @param string $password Password.
	 * @param string $route    Route of the request (what core reads from the rest_route query variable).
	 * @param array  $get      $_GET.
	 * @param array  $post     $_POST.
	 * @param bool   $rest     Whether it is a REST request, false for an XML-RPC one.
	 *
	 * @return \WP_Error|true True when authenticated, the error core answers with otherwise.
	 */
	protected function authenticate( string $password, string $route, array $get = [], array $post = [], bool $rest = true ) {
		$this->forget_request();

		$this->rest_request                      = $rest;
		$_GET                                    = $get;
		$_POST                                   = $post;
		$_SERVER['PHP_AUTH_USER']                = $this->login;
		$_SERVER['PHP_AUTH_PW']                  = $password;
		$GLOBALS['wp']->query_vars['rest_route'] = $route;

		$user_id = wp_validate_application_password( false );

		if ( $user_id ) {
			wp_set_current_user( (int) $user_id );

			return true;
		}

		return $GLOBALS['wp_rest_application_password_status'];
	}

	/**
	 * Gives back a clean request.
	 */
	protected function forget_request(): void {
		$this->rest_request = false;
		$_GET               = [];
		$_POST              = [];
		unset( $_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW'], $GLOBALS['wp_rest_application_password_status'], $GLOBALS['wp_rest_application_password_uuid'] );
		wp_set_current_user( 0 );

		if ( isset( $GLOBALS['wp'] ) ) {
			unset( $GLOBALS['wp']->query_vars['rest_route'] );
		}
	}

	/**
	 * Gives the run route of an ability.
	 *
	 * @param string $name Ability name, such as wp-rocket/get-options.
	 *
	 * @return string
	 */
	protected function run_route( string $name ): string {
		return '/wp-abilities/v1/abilities/' . $name . '/run';
	}
}
