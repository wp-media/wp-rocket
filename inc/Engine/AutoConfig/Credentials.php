<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Engine\AutoConfig\Access\Issuer;

/**
 * The Application Password the service uses to reach the site, and the consent that allows creating it.
 *
 * The password itself is created and sealed by Issuer when Token asks for a start token; it is never seen here.
 */
class Credentials {
	/**
	 * Product name wp-rocket.me's configurator token route accepts.
	 *
	 * @var string
	 */
	const PRODUCT = Issuer::PRODUCT;

	/**
	 * User meta holding the consent.
	 *
	 * @var string
	 */
	const CONSENT_META = 'rocket_auto_config_consent';

	/**
	 * User meta holding the reference of the user sent to wp-rocket.me.
	 *
	 * @var string
	 */
	const USER_REF_META = Issuer::USER_REF_META;

	/**
	 * Application Password manager.
	 *
	 * @var AppPassword
	 */
	private $password;

	/**
	 * Constructor.
	 *
	 * @param AppPassword $password Application Password manager.
	 */
	public function __construct( AppPassword $password ) {
		$this->password = $password;
	}

	/**
	 * Revokes this feature's Application Passwords. Uses core's API, so it works without a logged-in user and under WP-CLI.
	 *
	 * @return void
	 */
	public function revoke(): void {
		$this->password->revoke_all();
	}

	/**
	 * Revokes one user's Application Password of this feature, and keeps the other users'. Used when a start is
	 * refused: the password just created for it is not used by any job.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return void
	 */
	public function revoke_user( int $user_id ): void {
		$this->password->revoke_user( $user_id );
	}

	/**
	 * Saves the consent of a user.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return void
	 */
	public function grant_consent( int $user_id ): void {
		update_user_meta( $user_id, self::CONSENT_META, 1 );
	}

	/**
	 * Withdraws the consent of a user. Passwords already created are not touched.
	 *
	 * @param int $user_id User id.
	 *
	 * @return void
	 */
	public function withdraw_consent( int $user_id ): void {
		delete_user_meta( $user_id, self::CONSENT_META );
	}

	/**
	 * Checks if a user gave the consent.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return bool
	 */
	public function has_consent( int $user_id ): bool {
		return (bool) get_user_meta( $user_id, self::CONSENT_META, true );
	}

	/**
	 * Filters wp_privacy_personal_data_erasers: adds the eraser of the consent.
	 *
	 * @param array $erasers Registered erasers.
	 *
	 * @return array
	 */
	public function register_eraser( $erasers ) {
		$erasers['wp-rocket-auto-config'] = [
			'eraser_friendly_name' => __( 'WP Rocket auto-config test', 'rocket' ),
			'callback'             => [ $this, 'erase_personal_data' ],
		];

		return $erasers;
	}

	/**
	 * Deletes the consent of the user with this email.
	 *
	 * @param string $email Email address of the user.
	 * @param int    $page  Page of the eraser. Everything is done in one.
	 *
	 * @return array
	 */
	public function erase_personal_data( $email, $page = 1 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$response = [
			'items_removed'  => false,
			'items_retained' => false,
			'messages'       => [],
			'done'           => true,
		];

		$user = get_user_by( 'email', (string) $email );

		if ( ! $user ) {
			return $response;
		}

		foreach ( [ self::CONSENT_META, self::USER_REF_META ] as $meta_key ) {
			if ( metadata_exists( 'user', $user->ID, $meta_key ) ) {
				delete_user_meta( $user->ID, $meta_key );
				$response['items_removed'] = true;
			}
		}

		return $response;
	}
}
