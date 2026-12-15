<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

/**
 * Reads the two text areas of the test: the options to test and the extra pages.
 *
 * Both methods return `values` and `error`: a non-empty `error` is a plain message for the tester and the values must not be used.
 */
class InputParser {
	/**
	 * How many pages can be added next to the homepage. A first guess, to adjust after the first measured run:
	 * the service accepts 40 targets, but each page adds work against the 1-hour password.
	 *
	 * @var int
	 */
	const MAX_PAGES = 3;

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
	 * Longest page line kept, in characters.
	 *
	 * @var int
	 */
	const MAX_LINE_LENGTH = 2000;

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
	 * Reads the extra pages, one per line: a path or a full URL on the same host and port as the site.
	 *
	 * The homepage is always tested, so it is dropped here. A path is resolved against the site address (so on a
	 * subdirectory install `/about/` becomes `https://example.com/blog/about/`), the fragment is dropped, the host
	 * is lowercased and duplicates are removed.
	 *
	 * @param string $text     Text of the pages field.
	 * @param string $home_url Site address, as home_url() returns it.
	 *
	 * @return array{values: string[], error: string}
	 */
	public function parse_pages( string $text, string $home_url ): array {
		$home = $this->normalize( $home_url );

		if ( null === $home ) {
			return $this->refused( __( 'The site address could not be read.', 'rocket' ) );
		}

		$home_key = rtrim( $home['url'], '/' );
		$pages    = [];
		$lines    = preg_split( '/\r\n|\r|\n/', $text );

		foreach ( false === $lines ? [] : $lines as $index => $line ) {
			$line = trim( $line );

			if ( '' === $line ) {
				continue;
			}

			$number = $index + 1;

			if ( $this->has_control_character( $line ) ) {
				return $this->line_error( $number, __( 'the line has a character that is not allowed.', 'rocket' ) );
			}

			if ( strlen( $line ) > self::MAX_LINE_LENGTH ) {
				return $this->line_error( $number, __( 'the line is too long.', 'rocket' ) );
			}

			$url = $this->resolve( $line, $home );

			if ( null === $url ) {
				return $this->line_error( $number, __( 'write a path starting with / or a full http(s) address.', 'rocket' ) );
			}

			$parts = $this->normalize( $url );

			if ( null === $parts ) {
				return $this->line_error( $number, __( 'the address cannot be read.', 'rocket' ) );
			}

			if ( ! empty( $parts['userinfo'] ) ) {
				return $this->line_error( $number, __( 'an address with a user name or password is not allowed.', 'rocket' ) );
			}

			if ( $parts['scheme'] !== $home['scheme'] || $parts['host'] !== $home['host'] || $parts['port'] !== $home['port'] ) {
				return $this->line_error( $number, __( 'the page is on another protocol, host or port than this site.', 'rocket' ) );
			}

			$base = rtrim( $home['path'], '/' );

			if ( '' !== $base && $parts['path'] !== $base && 0 !== strpos( $parts['path'], $base . '/' ) ) {
				return $this->line_error( $number, __( 'the page is outside this site.', 'rocket' ) );
			}

			$key = rtrim( $parts['url'], '/' );

			if ( $key === $home_key || isset( $pages[ $key ] ) ) {
				continue;
			}

			$pages[ $key ] = $parts['url'];
		}

		if ( count( $pages ) > self::MAX_PAGES ) {
			return $this->refused(
				sprintf(
					// translators: %d = number of pages.
					__( 'Too many pages: you can add at most %d next to the homepage.', 'rocket' ),
					self::MAX_PAGES
				)
			);
		}

		return [
			'values' => array_values( $pages ),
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

		if ( $parts['scheme'] !== $home['scheme'] || $parts['host'] !== $home['host'] || $parts['port'] !== $home['port'] ) {
			return null;
		}

		$base = rtrim( $home['path'], '/' );

		if ( '' !== $base && $parts['path'] !== $base && 0 !== strpos( $parts['path'], $base . '/' ) ) {
			return null;
		}

		return $parts['url'];
	}

	/**
	 * Turns a line into an address, or null when it is neither a path nor an http(s) address.
	 *
	 * @param string $line Trimmed line.
	 * @param array  $home Parsed site address.
	 *
	 * @return string|null
	 */
	private function resolve( string $line, array $home ): ?string {
		if ( 0 === strpos( $line, '//' ) ) {
			return $home['scheme'] . ':' . $line;
		}

		if ( 0 === strpos( $line, '/' ) ) {
			return rtrim( $home['url'], '/' ) . $line;
		}

		if ( 1 === preg_match( '#^https?://#i', $line ) ) {
			return $line;
		}

		return null;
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
	 * Builds a refusal for one line of the pages field.
	 *
	 * @param int    $number Line number, from 1.
	 * @param string $reason Plain reason.
	 *
	 * @return array{values: string[], error: string}
	 */
	private function line_error( int $number, string $reason ): array {
		return $this->refused(
			sprintf(
				// translators: %1$d = line number, %2$s = reason.
				__( 'Pages, line %1$d: %2$s', 'rocket' ),
				$number,
				$reason
			)
		);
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
