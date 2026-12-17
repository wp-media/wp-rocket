<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordManager;
use WP_Rocket\Dependencies\GroupOne\WapClient\WapClient;

/**
 * The Application Password the service uses to reach the site, and the consent that allows creating it.
 *
 * The password is never stored or logged here: provision() hands back the plaintext once.
 */
class Credentials {
	/**
	 * Product name. The library keys the password, the consent and the cached token on it, so this feature never
	 * shares the support agent's. wp-rocket.me's configurator token route accepts only this name.
	 *
	 * @var string
	 */
	const PRODUCT = 'wprocket-ai-config';

	/**
	 * User meta holding the consent.
	 *
	 * @var string
	 */
	const CONSENT_META = 'rocket_auto_config_consent';

	/**
	 * Application Password manager, created on first use.
	 *
	 * @var AppPasswordManager|null
	 */
	private $manager;

	/**
	 * Constructor.
	 *
	 * @param AppPasswordManager|null $manager Manager, for tests. Created on first use when omitted.
	 */
	public function __construct( ?AppPasswordManager $manager = null ) {
		$this->manager = $manager;
	}

	/**
	 * Creates a fresh Application Password for a user. The previous one of the same user and product is revoked by the library.
	 *
	 * @param int    $user_id User ID.
	 * @param string $label   Name of the password, shown in Users > Profile.
	 *
	 * @return string|\WP_Error The plaintext password, or the library's error (for example wap_client_consent_required).
	 */
	public function mint( int $user_id, string $label = '' ) {
		if ( '' === $label ) {
			$label = __( 'WP Rocket auto-config test', 'rocket' );
		}

		$this->manager = $this->manager ?? new AppPasswordManager();

		return $this->manager->provision( $user_id, self::PRODUCT, $label );
	}

	/**
	 * Revokes this feature's Application Passwords. Uses core's API, so it works without a logged-in user and under WP-CLI.
	 *
	 * @return void
	 */
	public function revoke(): void {
		WapClient::revoke_app_passwords( self::PRODUCT );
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
	 * Filters wap_client_consent_granted: this feature owns its consent, so it answers for its product only.
	 *
	 * @param bool   $granted Value computed by the library.
	 * @param int    $user_id User ID.
	 * @param string $product Product name.
	 *
	 * @return bool
	 */
	public function filter_consent_granted( $granted, $user_id, $product ) {
		if ( self::PRODUCT !== $product ) {
			return $granted;
		}

		return $this->has_consent( (int) $user_id );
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

		if ( metadata_exists( 'user', $user->ID, self::CONSENT_META ) ) {
			delete_user_meta( $user->ID, self::CONSENT_META );
			$response['items_removed'] = true;
		}

		return $response;
	}
}
