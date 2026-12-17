<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Event_Management\Subscriber_Interface;

/**
 * Common (not admin-only) hooks of the credentials: the revoke must also run on deactivation with WP-CLI,
 * and the consent filter and the eraser run wherever the library or the privacy tools call them.
 */
class CredentialsSubscriber implements Subscriber_Interface {
	/**
	 * Credentials.
	 *
	 * @var Credentials
	 */
	private $credentials;

	/**
	 * Constructor.
	 *
	 * @param Credentials $credentials Credentials.
	 */
	public function __construct( Credentials $credentials ) {
		$this->credentials = $credentials;
	}

	/**
	 * Returns an array of events this subscriber listens to.
	 *
	 * @return array
	 */
	public static function get_subscribed_events() {
		return [
			'rocket_deactivation'              => 'revoke',
			'wap_client_consent_granted'       => [ 'filter_consent_granted', 10, 3 ],
			'wp_privacy_personal_data_erasers' => 'register_eraser',
		];
	}

	/**
	 * Revokes the Application Password on deactivation.
	 *
	 * @return void
	 */
	public function revoke(): void {
		$this->credentials->revoke();
	}

	/**
	 * Answers the library's consent gate for this feature's product.
	 *
	 * @param bool   $granted Value computed by the library.
	 * @param int    $user_id User ID.
	 * @param string $product Product name.
	 *
	 * @return bool
	 */
	public function filter_consent_granted( $granted, $user_id, $product ) {
		return $this->credentials->filter_consent_granted( $granted, $user_id, $product );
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
