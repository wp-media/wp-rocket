<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordManager;
use WP_Rocket\Logger\Logger;

/**
 * Where the AI configurator service lives and whether the feature can run on this site.
 *
 * The address is built in (DEFAULT_URL). The WP_ROCKET_AUTOCONFIG_URL constant overrides it. There is no
 * secret constant: the service runs with its secret check off, so nothing here (or in the client) sends a service secret.
 */
class Config {
	/**
	 * Name of the constant overriding the service address.
	 *
	 * @var string
	 */
	const URL_CONSTANT = 'WP_ROCKET_AUTOCONFIG_URL';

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
			case 'multisite':
				return __( 'The auto-config test needs WP Rocket to be network-activated on a multisite network.', 'rocket' );
			case 'https':
				return __( 'The auto-config test requires HTTPS to use WordPress Application Passwords.', 'rocket' );
			case 'mcp_adapter':
				return __( 'The auto-config test needs the MCP Adapter plugin to be installed and active.', 'rocket' );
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
	 * Gets the code of why the site cannot run the feature: multisite, https, disabled, mcp_adapter, or '' when it can.
	 *
	 * @return string
	 */
	private function unavailable_code(): string {
		$code = AppPasswordManager::unavailable_reason();

		if ( '' !== $code ) {
			return $code;
		}

		return class_exists( 'WP\MCP\Core\McpAdapter' ) ? '' : 'mcp_adapter';
	}
}
