<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Admin\Options;
use WP_Rocket\Engine\License\API\User;
use WP_Rocket\Logger\Logger;

/**
 * Where the AI configurator service lives and whether the feature can run on this site.
 *
 * The address is built in (DEFAULT_URL). The WP_ROCKET_AUTOCONFIG_URL constant overrides it. There is no secret
 * constant: the service runs with its secret check off, so nothing here (or in the client) sends a service secret.
 */
class Config {
	/**
	 * Name of the constant overriding the service address.
	 *
	 * @var string
	 */
	const URL_CONSTANT = 'WP_ROCKET_AUTOCONFIG_URL';

	/**
	 * Name of the testing constant that skips the licence check, for test sites whose licence data does not carry
	 * can_use_ai_configurator yet. Only boolean true counts. wp-rocket.me still refuses the token to a licence
	 * without the right, so this never grants the feature, it only shows it.
	 *
	 * @var string
	 */
	const FORCE_ENTITLED_CONSTANT = 'WP_ROCKET_AUTOCONFIG_FORCE_ENTITLED';

	/**
	 * Built-in service address, used when the constant is not defined. Empty until the service is published.
	 *
	 * @var string
	 */
	const DEFAULT_URL = '';

	/**
	 * Resolved service address, once per instance so an invalid override is logged once.
	 *
	 * @var string|null
	 */
	private $url;

	/**
	 * Licence data, for the entitlement.
	 *
	 * @var User
	 */
	private $user;

	/**
	 * Constructor.
	 *
	 * @param User $user Licence data.
	 */
	public function __construct( User $user ) {
		$this->user = $user;
	}

	/**
	 * Gets the service address: the valid override, else the built-in one, else an empty string.
	 *
	 * An invalid override gives an empty string, never the built-in address.
	 *
	 * @return string
	 */
	public function get_url(): string {
		if ( null === $this->url ) {
			$this->url = $this->resolve_url();
		}

		return $this->url;
	}

	/**
	 * Resolves the service address from the override or the built-in one.
	 *
	 * @return string
	 */
	private function resolve_url(): string {
		$override = rocket_get_constant( self::URL_CONSTANT, '' );

		if ( '' === $override ) {
			return $this->normalize_url( self::DEFAULT_URL );
		}

		$url = is_string( $override ) ? $this->normalize_url( $override ) : '';

		if ( '' === $url ) {
			// The constant name only: its value may hold credentials.
			Logger::debug( 'Auto-config: ignored invalid ' . self::URL_CONSTANT . '.' );
		}

		return $url;
	}

	/**
	 * Keeps a valid https address without credentials, or gives an empty string.
	 *
	 * @param string $url Address to check.
	 *
	 * @return string
	 */
	private function normalize_url( string $url ): string {
		if ( '' === $url ) {
			return '';
		}

		$parts = wp_parse_url( $url );

		if (
			! is_array( $parts )
			|| empty( $parts['scheme'] )
			|| 'https' !== strtolower( $parts['scheme'] )
			|| empty( $parts['host'] )
			|| isset( $parts['user'] )
			|| isset( $parts['pass'] )
		) {
			return '';
		}

		// Keep only scheme, host, port and path: a query string or fragment would break the paths appended to it.
		return 'https://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' ) . rtrim( $parts['path'] ?? '', '/' );
	}

	/**
	 * Checks if the feature can run on this site.
	 *
	 * @return bool
	 */
	public function is_available(): bool {
		return '' !== $this->get_url() && '' === $this->unavailable_code();
	}

	/**
	 * Gets this feature's own message for why the site cannot run it, or an empty string when it can.
	 *
	 * @return string
	 */
	public function unavailable_reason(): string {
		switch ( $this->unavailable_code() ) {
			case '':
				return '';
			case 'not_entitled':
				return __( 'The auto-config test needs an active WP Rocket licence that includes AI features. It is not available for an expired licence or a licence provided through a reseller.', 'rocket' );
			case 'multisite':
				return __( 'The auto-config test needs WP Rocket to be network-activated on a multisite network.', 'rocket' );
			case 'wordpress_version':
				return __( 'The auto-config test needs WordPress 6.9 or later.', 'rocket' );
			case 'https':
				return __( 'The auto-config test requires HTTPS to use WordPress Application Passwords.', 'rocket' );
			case 'permalinks':
				return __( 'The auto-config test needs pretty permalinks. Choose any permalink structure other than Plain in Settings > Permalinks.', 'rocket' );
			default:
				return __( 'The auto-config test is unavailable because WordPress Application Passwords have been disabled on this site, for example by a security plugin.', 'rocket' );
		}
	}

	/**
	 * Filters http_request_host_is_external: lets the safe HTTP functions reach the configured host only.
	 *
	 * @param bool   $external Whether the host is external.
	 * @param string $host     Host of the request.
	 *
	 * @return bool
	 */
	public function allow_host( $external, $host ) {
		$config_host = $this->get_part( 'host' );

		if ( '' !== $config_host && strtolower( $host ) === strtolower( $config_host ) ) {
			return true;
		}

		return $external;
	}

	/**
	 * Filters http_allowed_safe_ports: adds the configured port.
	 *
	 * @param int[] $ports Allowed ports.
	 *
	 * @return int[]
	 */
	public function allow_port( $ports ) {
		$port = $this->get_part( 'port' );

		if ( '' !== $port && ! in_array( (int) $port, $ports, true ) ) {
			$ports[] = (int) $port;
		}

		return $ports;
	}

	/**
	 * Gets one part of the configured address, as a string, or an empty string.
	 *
	 * @param string $part host or port.
	 *
	 * @return string
	 */
	private function get_part( string $part ): string {
		$url = $this->get_url();

		if ( '' === $url ) {
			return '';
		}

		$parts = wp_parse_url( $url );

		return isset( $parts[ $part ] ) ? (string) $parts[ $part ] : '';
	}

	/**
	 * Gets the code of why the site cannot run the feature: not_entitled, multisite, wordpress_version, https, disabled,
	 * permalinks, or '' when it can. The licence comes first: no site setting can make up for it.
	 *
	 * @return string
	 */
	private function unavailable_code(): string {
		if ( ! $this->is_entitled() ) {
			return 'not_entitled';
		}

		if ( is_multisite() && ! $this->is_network_activated() ) {
			return 'multisite';
		}

		// The abilities are served over REST by WordPress itself since 6.9.
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return 'wordpress_version';
		}

		if ( ! wp_is_application_passwords_available() ) {
			return is_ssl() ? 'disabled' : 'https';
		}

		// The service calls /wp-json/..., which plain permalinks do not serve.
		if ( '' === (string) ( new Options() )->get( 'permalink_structure', '' ) ) {
			return 'permalinks';
		}

		return '';
	}

	/**
	 * Checks if WP Rocket is network-activated: the password check must apply to every site of the network.
	 *
	 * @return bool
	 */
	private function is_network_activated(): bool {
		$plugins = (array) get_site_option( 'active_sitewide_plugins', [] );

		return isset( $plugins[ plugin_basename( rocket_get_constant( 'WP_ROCKET_FILE', '' ) ) ] );
	}

	/**
	 * Checks the licence: its can_use_ai_configurator right, or the testing constant set to true.
	 *
	 * @return bool
	 */
	private function is_entitled(): bool {
		if ( true === rocket_get_constant( self::FORCE_ENTITLED_CONSTANT, false ) ) {
			return true;
		}

		return $this->user->can_use_ai_configurator();
	}
}
