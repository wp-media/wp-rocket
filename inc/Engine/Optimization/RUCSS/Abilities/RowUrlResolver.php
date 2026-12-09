<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\Optimization\RUCSS\Abilities;

/**
 * Turns a page URL given to the RUCSS fast lane into the used CSS row URL the front end builds for it, or the
 * reason it is refused.
 *
 * The row URL is home_url() of the path relative to the home path, untrailingslashed, with the path
 * percent-encoded the way browsers send it (UsedCSS::treeshake() reads it from the raw request). Only http(s)
 * URLs of the home host, without query string, fragment or credentials, outside the admin are accepted.
 */
class RowUrlResolver {
	/**
	 * Gives the row URL of a page, or the reason it is refused.
	 *
	 * @param string $url Page URL as given.
	 *
	 * @return array{url: string, reason: string}
	 */
	public function resolve( string $url ): array {
		$parts = wp_parse_url( trim( $url ) );

		if ( ! $this->is_valid_url( $parts ) ) {
			return $this->refused( 'invalid_url' );
		}

		if ( strtolower( $parts['host'] ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
			return $this->refused( 'foreign_host' );
		}

		$path = trim( $this->encode_path( $parts['path'] ?? '' ), '/' );

		if ( false === filter_var( $parts['scheme'] . '://' . $parts['host'] . '/' . $path, FILTER_VALIDATE_URL ) ) {
			return $this->refused( 'invalid_url' );
		}

		$path = $this->get_relative_path( $path );

		if ( null === $path ) {
			return $this->refused( 'foreign_host' );
		}

		return $this->check_row_url( $path );
	}

	/**
	 * Whether the parsed URL is an http(s) URL with a host, without query string, fragment or credentials.
	 *
	 * @param mixed $parts Result of wp_parse_url().
	 *
	 * @return bool
	 */
	private function is_valid_url( $parts ): bool {
		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return false;
		}

		if ( ! in_array( strtolower( $parts['scheme'] ?? '' ), [ 'http', 'https' ], true ) ) {
			return false;
		}

		return [] === array_intersect_key( $parts, array_flip( [ 'query', 'fragment', 'user' ] ) );
	}

	/**
	 * Gives the path relative to the home path (subfolder install or multisite sub-directory), or null when the
	 * path is outside it.
	 *
	 * @param string $path Encoded path, slashes trimmed.
	 *
	 * @return string|null
	 */
	private function get_relative_path( string $path ) {
		$home_path = trim( $this->encode_path( (string) wp_parse_url( home_url(), PHP_URL_PATH ) ), '/' );

		if ( '' === $home_path ) {
			return $path;
		}

		if ( $path !== $home_path && 0 !== strpos( $path, $home_path . '/' ) ) {
			return null;
		}

		return trim( (string) substr( $path, strlen( $home_path ) ), '/' );
	}

	/**
	 * Builds the row URL of a path relative to the home path, refusing the admin and, with plain permalinks, any
	 * page other than the home.
	 *
	 * @param string $path Path relative to the home path.
	 *
	 * @return array{url: string, reason: string}
	 */
	private function check_row_url( string $path ): array {
		$row_url = untrailingslashit( home_url( $path ) );

		if ( 0 === strpos( trailingslashit( $row_url ), trailingslashit( untrailingslashit( admin_url() ) ) ) ) {
			return $this->refused( 'invalid_url' );
		}

		if ( '' !== $path && ! $this->using_permalinks() ) {
			return $this->refused( 'plain_permalinks' );
		}

		return [
			'url'    => $row_url,
			'reason' => '',
		];
	}

	/**
	 * Percent-encodes a path the way browsers send it: non-ASCII bytes, spaces and unsafe characters, with
	 * existing escapes uppercased.
	 *
	 * @param string $path URL path.
	 *
	 * @return string
	 */
	private function encode_path( string $path ): string {
		$path = (string) preg_replace_callback(
			'/%[0-9a-f]{2}/i',
			static function ( $matches ) {
				return strtoupper( $matches[0] );
			},
			$path
		);

		return (string) preg_replace_callback(
			'/[^\x21-\x7E]|["<>`{}]/',
			static function ( $matches ) {
				return sprintf( '%%%02X', ord( $matches[0] ) );
			},
			$path
		);
	}

	/**
	 * Builds a refused URL result.
	 *
	 * @param string $reason Reason.
	 *
	 * @return array{url: string, reason: string}
	 */
	private function refused( string $reason ): array {
		return [
			'url'    => '',
			'reason' => $reason,
		];
	}

	/**
	 * Whether pretty permalinks are used.
	 *
	 * @return bool
	 */
	protected function using_permalinks(): bool {
		global $wp_rewrite;

		return is_object( $wp_rewrite ) && $wp_rewrite->using_permalinks();
	}
}
