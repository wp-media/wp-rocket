<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Engine\AutoConfig\Access\Issuer;
use WP_Error;

/**
 * The sign-in token the service asks for: an ai-config token from wp-rocket.me, obtained through Issuer.
 *
 * A token to start a job carries the Application Password, sealed to the service's wrap key. A token to read or
 * cancel a job carries none, so asking for one never creates or replaces a password. Both are cached per user, apart
 * from each other, until a minute before they expire.
 *
 * The token itself is never logged here.
 */
class Token {
	/**
	 * Prefix of the transient caching a start token, followed by the user ID.
	 *
	 * @var string
	 */
	const START_PREFIX = AppPassword::TOKEN_START_PREFIX;

	/**
	 * Prefix of the transient caching a read token, followed by the user ID.
	 *
	 * @var string
	 */
	const READ_PREFIX = 'rocket_auto_config_token_read_';

	/**
	 * Seconds before its expiry a cached token is dropped.
	 *
	 * @var int
	 */
	const EXPIRY_SLACK = 60;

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
	 * Issuer.
	 *
	 * @var Issuer
	 */
	private $issuer;

	/**
	 * Password manager.
	 *
	 * @var AppPassword
	 */
	private $password;

	/**
	 * Credentials.
	 *
	 * @var Credentials
	 */
	private $credentials;

	/**
	 * Constructor.
	 *
	 * @param Config       $config      Config.
	 * @param Options_Data $options     Options.
	 * @param Issuer       $issuer      Issuer.
	 * @param AppPassword  $password    Password manager.
	 * @param Credentials  $credentials Credentials, for the consent.
	 */
	public function __construct( Config $config, Options_Data $options, Issuer $issuer, AppPassword $password, Credentials $credentials ) {
		$this->config      = $config;
		$this->options     = $options;
		$this->issuer      = $issuer;
		$this->password    = $password;
		$this->credentials = $credentials;
	}

	/**
	 * Gets a token to start a job: it carries the user's Application Password, sealed to the service.
	 *
	 * The cached token is served while it is valid and its password is still the user's current one. Call forget()
	 * first to get a new one (and so a new password); keep the cached one to retry a create that timed out, so the
	 * service recognises it.
	 *
	 * @param int $user_id User the service will act as.
	 *
	 * @return string|WP_Error The token, or an error (for example auto_config_consent_required).
	 */
	public function for_start( int $user_id ) {
		return $this->get( $user_id, true );
	}

	/**
	 * Gets a token to read or cancel a job: it carries no Application Password, so none is created or replaced.
	 *
	 * @param int    $user_id    User the token is asked for.
	 * @param string $user_login Login of that user. A read token carries no credential, so it is not used.
	 *
	 * @return string|WP_Error The token, or an error.
	 */
	public function for_read( int $user_id, string $user_login = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		return $this->get( $user_id, false );
	}

	/**
	 * Checks if a usable start token is cached for the user: one for_start() would serve without creating a new
	 * Application Password.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return bool
	 */
	public function has_cached_start( int $user_id ): bool {
		return null !== $this->cached( self::START_PREFIX . $user_id, $user_id, true );
	}

	/**
	 * Drops the user's cached start token, so the next for_start() asks wp-rocket.me again.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return void
	 */
	public function forget( int $user_id ): void {
		delete_transient( self::START_PREFIX . $user_id );
	}

	/**
	 * Drops the cached wrap key of the service, so the next start token seals the password with a fresh one.
	 *
	 * @return void
	 */
	public function forget_wrap_key(): void {
		$server_url = $this->config->get_url();

		if ( '' !== $server_url ) {
			$this->issuer->forget_wrap_key( $server_url );
		}
	}

	/**
	 * Gets a token, from the cache or from wp-rocket.me.
	 *
	 * @param int  $user_id     User ID.
	 * @param bool $credentials Whether the token carries the Application Password.
	 *
	 * @return string|WP_Error
	 */
	private function get( int $user_id, bool $credentials ) {
		$server_url = $this->config->get_url();

		if ( '' === $server_url ) {
			return new WP_Error( 'auto_config_no_service', __( 'The service address is not configured.', 'rocket' ) );
		}

		$key   = trim( (string) $this->options->get( 'consumer_key', '' ) );
		$email = trim( (string) $this->options->get( 'consumer_email', '' ) );

		if ( '' === $key || '' === $email ) {
			return new WP_Error( 'auto_config_no_licence', __( 'The WP Rocket license email and key are needed to start a test.', 'rocket' ) );
		}

		// Before the cache, so a cached token is not served once the consent is withdrawn.
		if ( ! $this->credentials->has_consent( $user_id ) ) {
			return new WP_Error( 'auto_config_consent_required', __( 'Terms & Conditions consent is required before the test can run.', 'rocket' ) );
		}

		$cache_key = ( $credentials ? self::START_PREFIX : self::READ_PREFIX ) . $user_id;
		$cached    = $this->cached( $cache_key, $user_id, $credentials );

		if ( null !== $cached ) {
			return $cached;
		}

		$result = $this->issuer->issue( $user_id, $credentials, $server_url, $key . '|' . $email );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$expires_at = (int) $result['expires_at'];

		set_transient(
			$cache_key,
			[
				'grnd'       => $result['grnd'],
				'expires_at' => $expires_at,
			],
			max( 1, $expires_at - self::EXPIRY_SLACK - time() )
		);

		return $result['grnd'];
	}

	/**
	 * Gets a cached token that is still fresh and, for a start token, still has its password.
	 *
	 * @param string $cache_key   Transient name.
	 * @param int    $user_id     User ID.
	 * @param bool   $credentials Whether the token carries the Application Password.
	 *
	 * @return string|null
	 */
	private function cached( string $cache_key, int $user_id, bool $credentials ): ?string {
		$cached = get_transient( $cache_key );

		if ( ! is_array( $cached ) || empty( $cached['grnd'] ) ) {
			return null;
		}

		if ( (int) ( $cached['expires_at'] ?? 0 ) - self::EXPIRY_SLACK <= time() ) {
			return null;
		}

		if ( $credentials && ! $this->password->has_password( $user_id ) ) {
			return null;
		}

		return (string) $cached['grnd'];
	}
}
