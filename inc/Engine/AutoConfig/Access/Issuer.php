<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig\Access;

use WP_Error;

/**
 * Gets the sign-in token of the service from wp-rocket.me.
 *
 * A token to start a job carries the user's Application Password, sealed to the service's wrap key: wp-rocket.me
 * copies the sealed password into the token and never sees it. A token to read or cancel a job carries none, so asking
 * for one never creates a password. The password, the sealed password and the token are never logged or put in an error.
 */
class Issuer {
	/**
	 * Built-in address of the configurator token route of wp-rocket.me.
	 *
	 * @var string
	 */
	const ISSUER_URL = 'https://wp-rocket.me/wp-json/grnd/v1/configurator/token';

	/**
	 * Name of the constant overriding the issuer address. Its host must be wp-rocket.me or a subdomain of it, as the
	 * licence is sent there.
	 *
	 * @var string
	 */
	const ISSUER_URL_CONSTANT = 'WP_ROCKET_AI_CONFIG_ISSUER_URL';

	/**
	 * Product name wp-rocket.me's configurator token route accepts.
	 *
	 * @var string
	 */
	const PRODUCT = 'wprocket-ai-config';

	/**
	 * User meta holding the reference of the user sent to wp-rocket.me.
	 *
	 * @var string
	 */
	const USER_REF_META = 'rocket_auto_config_user_ref';

	/**
	 * Tag of the token's jti.
	 *
	 * @var string
	 */
	const JTI_TAG = 'ai-config';

	/**
	 * Prefix of the transient caching the wrap key, followed by a hash of the service address.
	 *
	 * @var string
	 */
	const WRAP_KEY_PREFIX = 'rocket_auto_config_wrap_key_';

	/**
	 * Prefix of the transient remembering a wrap key failure, followed by a hash of the service address.
	 *
	 * @var string
	 */
	const WRAP_KEY_BACKOFF_PREFIX = 'rocket_auto_config_wrap_key_backoff_';

	/**
	 * Prefix of the transient remembering an issuer failure, followed by the user ID.
	 *
	 * @var string
	 */
	const BACKOFF_PREFIX = 'rocket_auto_config_backoff_';

	/**
	 * Seconds before a request to the service or to wp-rocket.me gives up. It must stay equal to the service's
	 * CREDENTIAL_ISSUE_DELAY_MS.
	 *
	 * @var int
	 */
	const TIMEOUT = 15;

	/**
	 * Seconds the cached wrap key is dropped before it expires.
	 *
	 * @var int
	 */
	const EXPIRY_SLACK = 300;

	/**
	 * Seconds the wrap key is cached when the service gives no expiry.
	 *
	 * @var int
	 */
	const DEFAULT_TTL = 900;

	/**
	 * Length of a wrap key, in bytes.
	 *
	 * @var int
	 */
	const KEY_BYTES = 32;

	/**
	 * First wait after an outage, in seconds. It doubles up to OUTAGE_MAX.
	 *
	 * @var int
	 */
	const OUTAGE_INITIAL = 30;

	/**
	 * Longest wait after an outage, in seconds.
	 *
	 * @var int
	 */
	const OUTAGE_MAX = 600;

	/**
	 * Wait after a refusal, in seconds.
	 *
	 * @var int
	 */
	const FLAT_DELAY = 30;

	/**
	 * Kind of failure that may go away by itself: network, 408, 429, 5xx.
	 *
	 * @var string
	 */
	const KIND_OUTAGE = 'outage';

	/**
	 * Kind of failure that a new request will not change soon: any other refusal.
	 *
	 * @var string
	 */
	const KIND_FLAT = 'flat';

	/**
	 * Longest jti, in characters.
	 *
	 * @var int
	 */
	const JTI_MAX_LENGTH = 256;

	/**
	 * Password manager.
	 *
	 * @var AppPassword
	 */
	private $password;

	/**
	 * Lock around the creation of the user reference.
	 *
	 * @var PasswordLock
	 */
	private $lock;

	/**
	 * Constructor.
	 *
	 * @param AppPassword  $password Password manager.
	 * @param PasswordLock $lock     Lock.
	 */
	public function __construct( AppPassword $password, PasswordLock $lock ) {
		$this->password = $password;
		$this->lock     = $lock;
	}

	/**
	 * Gets a token from wp-rocket.me.
	 *
	 * With credentials, the wrap key comes first, then the user's password is created, so no password is created
	 * when the key is unavailable. A password created for a token that is then refused is revoked.
	 *
	 * @param int    $user_id     User the service acts as.
	 * @param bool   $credentials Whether the token carries the sealed Application Password.
	 * @param string $server_url  Address of the service, which serves the wrap key.
	 * @param string $license_key Licence key and email, joined by a pipe.
	 *
	 * @return array|WP_Error `[ 'grnd' => token, 'expires_at' => timestamp ]`, or an error.
	 */
	public function issue( int $user_id, bool $credentials, string $server_url, string $license_key ) {
		$issuer_url = $this->get_issuer_url();

		if ( '' === $issuer_url ) {
			return new WP_Error( 'auto_config_issuer_failed', __( 'The address of wp-rocket.me is not allowed.', 'rocket' ) );
		}

		$backoff = $this->active_backoff( $this->backoff_name( $user_id ) );

		if ( null !== $backoff ) {
			return $backoff;
		}

		$ref = $this->user_ref( $user_id );

		if ( is_wp_error( $ref ) ) {
			return $ref;
		}

		$payload = [
			'license_key' => $license_key,
			'site_url'    => (string) home_url(),
			'product'     => self::PRODUCT,
		];

		if ( ! $credentials ) {
			$payload['user_ref'] = $ref;

			return $this->exchange( $issuer_url, $payload, $user_id );
		}

		$wrap_key = $this->get_wrap_key( $server_url );

		if ( is_wp_error( $wrap_key ) ) {
			return $wrap_key;
		}

		$user = get_userdata( $user_id );

		if ( ! $user ) {
			return new WP_Error( 'auto_config_issuer_failed', __( 'The user does not exist.', 'rocket' ) );
		}

		$password = $this->password->create( $user_id, __( 'WP Rocket auto-config test', 'rocket' ) );

		if ( is_wp_error( $password ) ) {
			return $password;
		}

		$sealed = $this->seal( $user->user_login . ':' . $password, $wrap_key['public_key'] );

		if ( is_wp_error( $sealed ) ) {
			$this->password->revoke_user( $user_id );

			return $sealed;
		}

		$payload['wrapped_app_token'] = $sealed;
		$payload['wrap_key_id']       = $wrap_key['key_id'];
		$payload['user_ref']          = $ref;

		$result = $this->exchange( $issuer_url, $payload, $user_id );

		if ( is_wp_error( $result ) ) {
			$this->password->revoke_user( $user_id );
		}

		return $result;
	}

	/**
	 * Checks the structure of a token: three parts, EdDSA, a jti of this feature and a positive expiry.
	 *
	 * @param string $token Token.
	 *
	 * @return true|WP_Error
	 */
	public static function sanity_check( string $token ) {
		$parts = explode( '.', $token );

		if ( 3 !== count( $parts ) ) {
			return self::invalid( 'not a three-part token' );
		}

		$header  = self::decode_segment( $parts[0] );
		$payload = self::decode_segment( $parts[1] );

		if ( null === $header || null === $payload ) {
			return self::invalid( 'a part is not base64url-encoded JSON' );
		}

		$type = (string) ( $header['typ'] ?? '' );

		if ( '' !== $type && 'JWT' !== $type ) {
			return self::invalid( 'the header type is not JWT' );
		}

		if ( 'EdDSA' !== (string) ( $header['alg'] ?? '' ) ) {
			return self::invalid( 'the algorithm is not EdDSA' );
		}

		$jti = $payload['jti'] ?? null;

		if ( ! is_string( $jti ) || strlen( $jti ) > self::JTI_MAX_LENGTH || 1 !== preg_match( '#^grn:2@int:grnd:[a-z0-9._-]*:' . preg_quote( self::JTI_TAG, '#' ) . '/.+$#', $jti ) ) {
			return self::invalid( 'the jti is not one of this feature' );
		}

		if ( ! isset( $payload['exp'] ) || ! is_numeric( $payload['exp'] ) || (int) $payload['exp'] <= 0 ) {
			return self::invalid( 'the expiry is missing' );
		}

		return true;
	}

	/**
	 * Gets the expiry of a token.
	 *
	 * @param string $token Token.
	 *
	 * @return int Timestamp, or 0 when the token has none.
	 */
	public static function token_expiry( string $token ): int {
		$parts = explode( '.', $token );

		if ( 3 !== count( $parts ) ) {
			return 0;
		}

		$payload = self::decode_segment( $parts[1] );

		return null === $payload ? 0 : (int) ( $payload['exp'] ?? 0 );
	}

	/**
	 * Gets the issuer address: the constant when it is allowed, the built-in one without it.
	 *
	 * @return string The address, or an empty string when the constant holds an address that is not allowed.
	 */
	public function get_issuer_url(): string {
		$override = rocket_get_constant( self::ISSUER_URL_CONSTANT, false );

		if ( ! is_string( $override ) || '' === trim( $override ) ) {
			return self::ISSUER_URL;
		}

		$override = trim( $override );
		$parts    = wp_parse_url( $override );
		$host     = is_array( $parts ) && isset( $parts['host'] ) ? strtolower( (string) $parts['host'] ) : '';

		if (
			! is_array( $parts )
			|| 'https' !== strtolower( (string) ( $parts['scheme'] ?? '' ) )
			|| isset( $parts['user'] )
			|| isset( $parts['pass'] )
			|| ! $this->is_host_in_domain( $host, (string) wp_parse_url( self::ISSUER_URL, PHP_URL_HOST ) )
		) {
			return '';
		}

		return $override;
	}

	/**
	 * Sends the exchange to wp-rocket.me and reads the answer.
	 *
	 * @param string $issuer_url Issuer address.
	 * @param array  $payload    Fields of the request.
	 * @param int    $user_id    User ID, for the backoff.
	 *
	 * @return array|WP_Error
	 */
	private function exchange( string $issuer_url, array $payload, int $user_id ) {
		$name     = $this->backoff_name( $user_id );
		$response = wp_remote_post(
			$issuer_url,
			[
				'headers'     => [ 'Content-Type' => 'application/json' ],
				'body'        => wp_json_encode( $payload ),
				'timeout'     => self::TIMEOUT,
				// A redirect would send the licence key and the sealed password to another address.
				'redirection' => 0,
			]
		);

		if ( is_wp_error( $response ) ) {
			return $this->fail(
				$name,
				new WP_Error( 'auto_config_issuer_unreachable', __( 'wp-rocket.me could not be reached.', 'rocket' ) ),
				self::KIND_OUTAGE
			);
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$body   = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( 401 === $status || 403 === $status ) {
			return $this->fail(
				$name,
				new WP_Error(
					'auto_config_not_entitled',
					__( 'wp-rocket.me refused the license: it must be active and include AI features.', 'rocket' ),
					[ 'status' => $status ]
				),
				self::KIND_FLAT
			);
		}

		if ( $status < 200 || $status >= 300 || ! is_array( $body ) || empty( $body['grnd'] ) || ! is_string( $body['grnd'] ) ) {
			return $this->fail(
				$name,
				new WP_Error(
					'auto_config_issuer_failed',
					// translators: %d = HTTP status.
					sprintf( __( 'wp-rocket.me could not give a token (HTTP %d).', 'rocket' ), $status ),
					[ 'status' => $status ]
				),
				$this->is_outage_status( $status ) ? self::KIND_OUTAGE : self::KIND_FLAT
			);
		}

		$token = $body['grnd'];
		$check = self::sanity_check( $token );

		if ( is_wp_error( $check ) ) {
			return $this->fail( $name, $check, self::KIND_FLAT );
		}

		// The expiry wp-rocket.me gives can only shorten the life of the token, never extend it past its own.
		$expires_at = self::token_expiry( $token );
		$issuer_exp = (int) ( $body['expires_at'] ?? 0 );

		if ( $issuer_exp > 0 && $issuer_exp < $expires_at ) {
			$expires_at = $issuer_exp;
		}

		delete_transient( $name );

		return [
			'grnd'       => $token,
			'expires_at' => $expires_at,
		];
	}

	/**
	 * Gets the wrap key of the service: the cached one, or a new one fetched.
	 *
	 * @param string $server_url Address of the service.
	 *
	 * @return array|WP_Error `[ 'key_id' => string, 'public_key' => base64 string ]`, or an error.
	 */
	private function get_wrap_key( string $server_url ) {
		$server_url = rtrim( $server_url, '/' );
		$cache_key  = self::WRAP_KEY_PREFIX . md5( $server_url );
		$cached     = get_transient( $cache_key );

		if ( is_array( $cached ) && ! empty( $cached['key_id'] ) && ! empty( $cached['public_key'] ) ) {
			return [
				'key_id'     => (string) $cached['key_id'],
				'public_key' => (string) $cached['public_key'],
			];
		}

		$name    = self::WRAP_KEY_BACKOFF_PREFIX . md5( $server_url );
		$backoff = $this->active_backoff( $name );

		if ( null !== $backoff ) {
			return $backoff;
		}

		$response = wp_remote_get(
			$server_url . '/api/v1/auth/wrap-key',
			[
				'headers'     => [
					'Accept'              => 'application/json',
					'X-WP-Rocket-Version' => (string) rocket_get_constant( 'WP_ROCKET_VERSION', '' ),
				],
				'timeout'     => self::TIMEOUT,
				// The key must come from the service itself, not from where a redirect points.
				'redirection' => 0,
			]
		);

		if ( is_wp_error( $response ) ) {
			return $this->fail( $name, $this->wrap_key_error(), self::KIND_OUTAGE );
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$body   = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if (
			$status < 200 || $status >= 300 || ! is_array( $body )
			|| empty( $body['key_id'] ) || ! is_string( $body['key_id'] )
			|| empty( $body['public_key'] ) || ! is_string( $body['public_key'] )
		) {
			return $this->fail( $name, $this->wrap_key_error(), $this->is_outage_status( $status ) ? self::KIND_OUTAGE : self::KIND_FLAT );
		}

		$raw = base64_decode( $body['public_key'], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

		if ( false === $raw || self::KEY_BYTES !== strlen( $raw ) ) {
			return $this->fail( $name, $this->wrap_key_error(), self::KIND_FLAT );
		}

		$key        = [
			'key_id'     => $body['key_id'],
			'public_key' => $body['public_key'],
		];
		$expires_at = (int) ( $body['expires_at'] ?? 0 );
		$ttl        = $expires_at > 0 ? max( 60, $expires_at - self::EXPIRY_SLACK - time() ) : self::DEFAULT_TTL;

		set_transient( $cache_key, $key, $ttl );
		delete_transient( $name );

		return $key;
	}

	/**
	 * Drops the cached wrap key of the service, so the next start fetches it again.
	 *
	 * @param string $server_url Address of the service.
	 *
	 * @return void
	 */
	public function forget_wrap_key( string $server_url ): void {
		delete_transient( self::WRAP_KEY_PREFIX . md5( rtrim( $server_url, '/' ) ) );
	}

	/**
	 * Builds the error of a wrap key that could not be had.
	 *
	 * @return WP_Error
	 */
	private function wrap_key_error(): WP_Error {
		return new WP_Error( 'auto_config_wrap_key_unavailable', __( 'The service could not give the key that protects the password.', 'rocket' ) );
	}

	/**
	 * Seals a credential to the wrap key: only the service can open it.
	 *
	 * @param string $credential     Credential to seal.
	 * @param string $public_key_b64 Wrap key, base64.
	 *
	 * @return string|WP_Error The sealed credential, base64, or an error.
	 */
	private function seal( string $credential, string $public_key_b64 ) {
		$error = new WP_Error( 'auto_config_seal_failed', __( 'The password could not be protected for the service.', 'rocket' ) );

		if ( ! function_exists( 'sodium_crypto_box_seal' ) ) {
			return $error;
		}

		$key = base64_decode( $public_key_b64, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

		if ( false === $key || SODIUM_CRYPTO_BOX_PUBLICKEYBYTES !== strlen( $key ) ) {
			return $error;
		}

		try {
			$sealed = sodium_crypto_box_seal( $credential, $key );
		} catch ( \SodiumException $e ) {
			return $error;
		}

		return base64_encode( $sealed ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Gets the reference of the user sent to wp-rocket.me, and creates it on first use.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return string|WP_Error
	 */
	private function user_ref( int $user_id ) {
		$result = $this->lock->run(
			$user_id,
			function () use ( $user_id ) {
				$stored = get_user_meta( $user_id, self::USER_REF_META, true );

				if ( is_string( $stored ) && 1 === preg_match( '/^[0-9a-f]{32}\z/', $stored ) ) {
					return $stored;
				}

				try {
					$new = bin2hex( random_bytes( 16 ) );
				} catch ( \Throwable $e ) {
					return false;
				}

				update_user_meta( $user_id, self::USER_REF_META, $new );

				return $new;
			}
		);

		if ( is_string( $result ) ) {
			return $result;
		}

		return is_wp_error( $result ) ? $result : new WP_Error( 'auto_config_issuer_failed', __( 'The user reference could not be created.', 'rocket' ) );
	}

	/**
	 * Remembers a failure, so the next requests wait instead of asking again, and gives the error back.
	 *
	 * An outage doubles the wait from OUTAGE_INITIAL to OUTAGE_MAX, a refusal waits FLAT_DELAY. A failure while a wait
	 * is running does not change it.
	 *
	 * @param string   $name  Transient name.
	 * @param WP_Error $error Error to remember.
	 * @param string   $kind  KIND_OUTAGE or KIND_FLAT.
	 *
	 * @return WP_Error The same error.
	 */
	private function fail( string $name, WP_Error $error, string $kind ): WP_Error {
		$now   = time();
		$state = get_transient( $name );

		if ( is_array( $state ) && $now < (int) ( $state['until'] ?? 0 ) ) {
			return $error;
		}

		$failures = is_array( $state ) ? (int) ( $state['failures'] ?? 0 ) : 0;

		if ( self::KIND_OUTAGE === $kind ) {
			++$failures;
			$delay = min( self::OUTAGE_MAX, self::OUTAGE_INITIAL * ( 1 << min( max( $failures - 1, 0 ), 20 ) ) );
		} else {
			$kind  = self::KIND_FLAT;
			$delay = self::FLAT_DELAY;
		}

		// Kept past the end of the wait, so the count of an outage survives the request that follows it.
		set_transient(
			$name,
			[
				'failures' => $failures,
				'until'    => $now + $delay,
				'kind'     => $kind,
				'code'     => $error->get_error_code(),
			],
			$delay + self::OUTAGE_MAX
		);

		return $error;
	}

	/**
	 * Gets the error of a wait that is running.
	 *
	 * @param string $name Transient name.
	 *
	 * @return WP_Error|null Null when no wait is running.
	 */
	private function active_backoff( string $name ): ?WP_Error {
		$state = get_transient( $name );

		if ( ! is_array( $state ) ) {
			return null;
		}

		$left = (int) ( $state['until'] ?? 0 ) - time();

		if ( $left <= 0 ) {
			return null;
		}

		return new WP_Error(
			'auto_config_issuer_backoff',
			__( 'The last request failed a moment ago.', 'rocket' ),
			[
				'retry_after' => $left,
				'kind'        => (string) ( $state['kind'] ?? self::KIND_FLAT ),
				'cause'       => (string) ( $state['code'] ?? '' ),
			]
		);
	}

	/**
	 * Gets the name of the transient holding a user's issuer failure.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return string
	 */
	private function backoff_name( int $user_id ): string {
		return self::BACKOFF_PREFIX . $user_id;
	}

	/**
	 * Checks if an HTTP status is an outage: a request or a wait later may work.
	 *
	 * @param int $status HTTP status.
	 *
	 * @return bool
	 */
	private function is_outage_status( int $status ): bool {
		return $status >= 500 || 408 === $status || 429 === $status;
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

	/**
	 * Builds the error of a token that did not pass the structure check.
	 *
	 * @param string $reason Why, in a few words. Never a part of the token.
	 *
	 * @return WP_Error
	 */
	private static function invalid( string $reason ): WP_Error {
		return new WP_Error(
			'auto_config_token_invalid',
			// translators: %s = reason.
			sprintf( __( 'The token of wp-rocket.me was refused: %s.', 'rocket' ), $reason )
		);
	}

	/**
	 * Decodes a base64url JSON segment of a token.
	 *
	 * @param string $segment Segment.
	 *
	 * @return array|null
	 */
	private static function decode_segment( string $segment ): ?array {
		$binary = base64_decode( strtr( $segment, '-_', '+/' ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

		if ( false === $binary ) {
			return null;
		}

		$decoded = json_decode( $binary, true );

		return is_array( $decoded ) ? $decoded : null;
	}
}
