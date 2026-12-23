<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Event_Management\Subscriber_Interface;

/**
 * Common (not admin-only) hooks of the credentials: the revoke must also run on deactivation with WP-CLI,
 * and the consent and issuer hosts filters and the eraser run wherever the library or the privacy tools call them.
 */
class CredentialsSubscriber implements Subscriber_Interface {
	/**
	 * Credentials.
	 *
	 * @var Credentials
	 */
	private $credentials;

	/**
	 * Token.
	 *
	 * @var Token
	 */
	private $token;

	/**
	 * Constructor.
	 *
	 * @param Credentials $credentials Credentials.
	 * @param Token       $token       Token.
	 */
	public function __construct( Credentials $credentials, Token $token ) {
		$this->credentials = $credentials;
		$this->token       = $token;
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
			'wap_client_allowed_issuer_hosts'  => [ 'filter_allowed_issuer_hosts', 10, 2 ],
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
	 * Restricts the hosts the library sends this feature's licence key to.
	 *
	 * @param array|mixed $hosts   Allowed hosts.
	 * @param string      $product Library product.
	 *
	 * @return array|mixed
	 */
	public function filter_allowed_issuer_hosts( $hosts, $product = '' ) {
		return $this->token->filter_allowed_issuer_hosts( $hosts, $product );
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
