<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Dependencies\GroupOne\WapClient\TokenManager;
use WP_Rocket\Dependencies\GroupOne\WapClient\WapClient;
use WP_Error;

/**
 * The sign-in token the service asks for: an ai-config token from wp-rocket.me, fetched through the WAP client library.
 *
 * A token to start a job carries the Application Password: the library creates it and seals it to the service's wrap
 * key, and wp-rocket.me copies it into the token. A token to read or cancel a job carries none, so asking for one never
 * creates or replaces a password. The library caches both, per user, apart from each other.
 *
 * The token itself is never stored or logged here.
 */
class Token {
	/**
	 * Built-in address of the configurator token route of wp-rocket.me.
	 *
	 * @var string
	 */
	const ISSUER_URL = 'https://wp-rocket.me/wp-json/grnd/v1/configurator/token';

	/**
	 * Name of the constant overriding the issuer address. Its host must be wp-rocket.me or a subdomain of it, or the
	 * library refuses to send the licence there (see filter_allowed_issuer_hosts()).
	 *
	 * @var string
	 */
	const ISSUER_URL_CONSTANT = 'WP_ROCKET_AI_CONFIG_ISSUER_URL';

	/**
	 * Tag of the token's jti. wp-rocket.me's configurator route mints this tag, and the library checks it.
	 *
	 * @var string
	 */
	const JTI_TAG = 'ai-config';

	/**
	 * Config.
	 *
	 * @var Config
	 */
	private $config;

	/**
	 * Options.
	 *
	 * @var Options_Data
	 */
	private $options;

	/**
	 * Constructor.
	 *
	 * @param Config       $config  Config.
	 * @param Options_Data $options Options.
	 */
	public function __construct( Config $config, Options_Data $options ) {
		$this->config  = $config;
		$this->options = $options;
	}

	/**
	 * Gets a token to start a job: it carries the user's Application Password, sealed to the service.
	 *
	 * The library serves its cached token while it is valid. Call forget() first to get a new one (and so a new
	 * password); keep the cached one to retry a create that timed out, so the service recognises it.
	 *
	 * @param int $user_id User the service will act as.
	 *
	 * @return string|WP_Error The token, or the library's error (for example wap_client_consent_required).
	 */
	public function for_start( int $user_id ) {
		return $this->get( $user_id, true );
	}

	/**
	 * Gets a token to read or cancel a job: it carries no Application Password, so none is created or replaced.
	 *
	 * @param int    $user_id    User the token is asked for.
	 * @param string $user_login Login of that user. Needed when it is not the current user: without it, the library
	 *                           asks as the current user.
	 *
	 * @return string|WP_Error The token, or the library's error.
	 */
	public function for_read( int $user_id, string $user_login = '' ) {
		return $this->get( $user_id, false, $user_login );
	}

	/**
	 * Checks if the library still caches a usable start token for the user: one for_start() would serve without
	 * minting a new Application Password.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return bool
	 */
	public function has_cached_start( int $user_id ): bool {
		return null !== ( new TokenManager() )->cached( $user_id, Credentials::PRODUCT );
	}

	/**
	 * Drops the user's cached start token, so the next for_start() asks wp-rocket.me again.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return void
	 */
	public function forget( int $user_id ): void {
		WapClient::invalidate_grnd( Credentials::PRODUCT, $user_id );
	}

	/**
	 * Callback of the `wap_client_allowed_issuer_hosts` filter: the licence key of this feature is only sent to
	 * wp-rocket.me, or to the override's host when it is a subdomain of wp-rocket.me.
	 *
	 * @param array|mixed $hosts   Allowed hosts.
	 * @param string      $product Library product.
	 *
	 * @return array|mixed
	 */
	public function filter_allowed_issuer_hosts( $hosts, $product = '' ) {
		if ( Credentials::PRODUCT !== $product ) {
			return $hosts;
		}

		$default_host  = $this->get_url_host( self::ISSUER_URL );
		$allowed       = [ $default_host ];
		$override_host = $this->get_url_host( $this->get_issuer_url() );

		if ( $this->is_host_in_domain( $override_host, $default_host ) ) {
			$allowed[] = $override_host;
		}

		return array_values( array_unique( array_filter( $allowed ) ) );
	}

	/**
	 * Asks the library for a token.
	 *
	 * @param int    $user_id     User ID.
	 * @param bool   $credentials Whether the token carries the Application Password.
	 * @param string $user_login  Login of the user, empty for the current user's.
	 *
	 * @return string|WP_Error
	 */
	private function get( int $user_id, bool $credentials, string $user_login = '' ) {
		$server_url = $this->config->get_url();

		if ( '' === $server_url ) {
			return new WP_Error( 'auto_config_no_service', __( 'The service address is not configured.', 'rocket' ) );
		}

		$key   = trim( (string) $this->options->get( 'consumer_key', '' ) );
		$email = trim( (string) $this->options->get( 'consumer_email', '' ) );

		if ( '' === $key || '' === $email ) {
			return new WP_Error( 'auto_config_no_licence', __( 'The WP Rocket license email and key are needed to start a test.', 'rocket' ) );
		}

		$args = [
			'product'       => Credentials::PRODUCT,
			// The service also serves the wrap key the library seals the password to.
			'server_url'    => $server_url,
			'issuer_url'    => $this->get_issuer_url(),
			'license_key'   => $key . '|' . $email,
			'user_id'       => $user_id,
			// wp-rocket.me requires it: the service records which admin started a job.
			'send_user_ref' => true,
			'jti_tag'       => self::JTI_TAG,
			'credentials'   => $credentials,
		];

		if ( '' !== $user_login ) {
			$args['user_login'] = $user_login;
		}

		if ( $credentials ) {
			$args['password_label'] = __( 'WP Rocket auto-config test', 'rocket' );
		}

		return WapClient::get_grnd_token( $args );
	}

	/**
	 * Gets the issuer address: the constant when it is a non-empty string (trimmed), the built-in one otherwise.
	 *
	 * @return string
	 */
	private function get_issuer_url(): string {
		$override = rocket_get_constant( self::ISSUER_URL_CONSTANT, false );

		if ( is_string( $override ) && '' !== trim( $override ) ) {
			return trim( $override );
		}

		return self::ISSUER_URL;
	}

	/**
	 * Gets the lowercase host of a URL.
	 *
	 * @param string $url URL.
	 *
	 * @return string The host, or an empty string when the URL has none.
	 */
	private function get_url_host( string $url ): string {
		$host = wp_parse_url( $url, PHP_URL_HOST );

		return is_string( $host ) ? strtolower( $host ) : '';
	}

	/**
	 * Checks if a host is a domain or one of its subdomains.
	 *
	 * @param string $host   Host.
	 * @param string $domain Domain.
	 *
	 * @return bool
	 */
	private function is_host_in_domain( string $host, string $domain ): bool {
		if ( '' === $host || '' === $domain ) {
			return false;
		}

		$suffix = '.' . $domain;

		return $host === $domain || substr( $host, -strlen( $suffix ) ) === $suffix;
	}
}
