<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

/**
 * Reads the options text area of the test and checks the addresses of the site.
 *
 * The options parser returns `values` and `error`: a non-empty `error` is a plain message for the tester and the values must not be used.
 */
class InputParser {
	/**
	 * Most option names the service accepts.
	 *
	 * @var int
	 */
	const MAX_OPTIONS = 100;

	/**
	 * Longest option name the service accepts.
	 *
	 * @var int
	 */
	const MAX_OPTION_LENGTH = 100;

	/**
	 * Splits the options on commas, spaces and new lines. Names are kept exactly as typed.
	 *
	 * @param string $text Text of the options field.
	 *
	 * @return array{values: string[], error: string}
	 */
	public function parse_options( string $text ): array {
		$names = preg_split( '/[\s,]+/', trim( $text ), -1, PREG_SPLIT_NO_EMPTY );
		$names = false === $names ? [] : array_values( array_unique( $names ) );

		foreach ( $names as $name ) {
			if ( $this->has_control_character( $name ) ) {
				return $this->refused( __( 'An option name has a character that is not allowed.', 'rocket' ) );
			}
		}

		if ( count( $names ) > self::MAX_OPTIONS ) {
			return $this->refused(
				sprintf(
					// translators: %d = number of options.
					__( 'Too many options: the service accepts at most %d names.', 'rocket' ),
					self::MAX_OPTIONS
				)
			);
		}

		foreach ( $names as $name ) {
			if ( strlen( $name ) > self::MAX_OPTION_LENGTH ) {
				return $this->refused(
					sprintf(
						// translators: %d = number of characters.
						__( 'An option name is too long: the service accepts at most %d characters.', 'rocket' ),
						self::MAX_OPTION_LENGTH
					)
				);
			}
		}

		return [
			'values' => $names,
			'error'  => '',
		];
	}

	/**
	 * Checks that an address belongs to this site and rebuilds it in a canonical form.
	 *
	 * The address must be an absolute http(s) one with the same scheme, host, port and subdirectory as the site and
	 * no user name or password. The fragment is dropped, the host is lowercased, a default port is removed and the
	 * query string is kept, because a site with plain permalinks addresses every page by its query string.
	 *
	 * @param string $url      Address to check.
	 * @param string $home_url Site address, as home_url() returns it.
	 *
	 * @return string|null The canonical address, or null when it is not a page of this site.
	 */
	public function normalize_site_url( string $url, string $home_url ): ?string {
		$url  = trim( $url );
		$home = $this->normalize( $home_url );

		if ( null === $home || '' === $url || $this->has_control_character( $url ) ) {
			return null;
		}

		$parts = $this->normalize( $url );

		if ( null === $parts || $parts['userinfo'] ) {
			return null;
		}

		if ( ! $this->is_in_site( $parts, $home ) ) {
			return null;
		}

		return $parts['url'];
	}

	/**
	 * Tells whether an address has the scheme, host and port of the site and sits under its subdirectory.
	 *
	 * @param array $parts Address, as normalize() returns it.
	 * @param array $home  Site address, as normalize() returns it.
	 *
	 * @return bool
	 */
	private function is_in_site( array $parts, array $home ): bool {
		if ( $parts['scheme'] !== $home['scheme'] || $parts['host'] !== $home['host'] || $parts['port'] !== $home['port'] ) {
			return false;
		}

		$base = rtrim( $home['path'], '/' );

		return '' === $base || $parts['path'] === $base || 0 === strpos( $parts['path'], $base . '/' );
	}

	/**
	 * Parses an http(s) address and rebuilds it without its fragment and with a lowercase host.
	 *
	 * @param string $url Address.
	 *
	 * @return array{url: string, scheme: string, host: string, port: int|null, path: string, userinfo: bool}|null
	 */
	private function normalize( string $url ): ?array {
		$parts = wp_parse_url( $url );

		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return null;
		}

		$scheme = strtolower( $parts['scheme'] );

		if ( ! in_array( $scheme, [ 'http', 'https' ], true ) ) {
			return null;
		}

		$host = strtolower( $parts['host'] );
		$port = isset( $parts['port'] ) ? (int) $parts['port'] : null;

		// The default port of the scheme is the same address as no port.
		if ( ( 'http' === $scheme && 80 === $port ) || ( 'https' === $scheme && 443 === $port ) ) {
			$port = null;
		}

		$path = isset( $parts['path'] ) && '' !== $parts['path'] ? $parts['path'] : '/';

		return [
			'url'      => $scheme . '://' . $host . ( null === $port ? '' : ':' . $port ) . $path . ( isset( $parts['query'] ) && '' !== $parts['query'] ? '?' . $parts['query'] : '' ),
			'scheme'   => $scheme,
			'host'     => $host,
			'port'     => $port,
			'path'     => $path,
			'userinfo' => isset( $parts['user'] ) || isset( $parts['pass'] ),
		];
	}

	/**
	 * Tells whether the text has a control character (null byte, escape, and so on). Spaces and new lines are not
	 * control characters here: they are split or trimmed before this runs.
	 *
	 * @param string $text Text to check.
	 *
	 * @return bool
	 */
	private function has_control_character( string $text ): bool {
		return 1 === preg_match( '/[\x00-\x1F\x7F]/', $text );
	}

	/**
	 * Builds a refusal.
	 *
	 * @param string $message Plain message.
	 *
	 * @return array{values: string[], error: string}
	 */
	private function refused( string $message ): array {
		return [
			'values' => [],
			'error'  => $message,
		];
	}
}
