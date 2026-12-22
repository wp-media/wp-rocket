<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\Common\PerformanceHints\AJAX;

trait AJAXControllerTrait {
	/**
	 * Longest URL accepted from the beacon.
	 *
	 * @var int
	 */
	private $beacon_url_max_length = 2048;

	/**
	 * Checks a URL received from the beacon can be stored.
	 *
	 * Accepts absolute http(s), protocol-relative and relative URLs. Rejects empty or over-long values, whitespace,
	 * control characters, backslashes, quotes, angle brackets, backticks, character references, other schemes and
	 * user information in the authority.
	 *
	 * @param string $url URL to check.
	 *
	 * @return bool
	 */
	protected function is_safe_beacon_url( string $url ): bool {
		if ( '' === $url || strlen( $url ) > $this->beacon_url_max_length ) {
			return false;
		}

		if ( preg_match( '/[\x00-\x20\x7f\\\\<>"\'`]/', $url ) ) {
			return false;
		}

		if (
			false !== strpos( $url, '&#' )
			|| preg_match( '/&[a-z][a-z0-9]*;/i', $url )
			|| html_entity_decode( $url, ENT_QUOTES | ENT_HTML5 ) !== $url
		) {
			return false;
		}

		if ( preg_match( '/^([a-z][a-z0-9+.\-]*):/i', $url, $scheme ) ) {
			if ( ! in_array( strtolower( $scheme[1] ), [ 'http', 'https' ], true ) || ! preg_match( '#^https?://#i', $url ) ) {
				return false;
			}
		}

		// The authority is only present after "//", where an "@" would introduce user information.
		if ( preg_match( '#^(?:https?:)?//([^/?\#]*)#i', $url, $authority ) ) {
			return '' !== $authority[1] && false === strpos( $authority[1], '@' );
		}

		return true;
	}

	/**
	 * Checks a sanitized beacon URL, and the original value it comes from, can be stored.
	 *
	 * Both values must be safe, and the sanitizer may only have encoded spaces or lowercased the http(s) scheme:
	 * characters it removed could otherwise assemble a value that was never checked.
	 *
	 * @param string $original  Value received from the beacon.
	 * @param string $sanitized Value returned by the sanitizer, the one stored.
	 *
	 * @return bool
	 */
	protected function is_safe_sanitized_beacon_url( string $original, string $sanitized ): bool {
		$encoded = str_replace( ' ', '%20', $original );

		return $this->is_safe_beacon_url( $encoded )
			&& $this->is_safe_beacon_url( $sanitized )
			&& $this->lowercase_beacon_url_scheme( $encoded ) === $this->lowercase_beacon_url_scheme( $sanitized );
	}

	/**
	 * Lowercases the http(s) scheme of a URL.
	 *
	 * @param string $url URL.
	 *
	 * @return string
	 */
	private function lowercase_beacon_url_scheme( string $url ): string {
		return (string) preg_replace_callback(
			'#^https?:#i',
			function ( $matches ) {
				return strtolower( $matches[0] );
			},
			$url
		);
	}

	/**
	 * Get status code and message to be saved into the database
	 *
	 * @param string $status Current status code from $_POST.
	 * @return array
	 */
	protected function get_status_code_message( string $status ): array {
		$status_code    = 'success' !== $status ? 'failed' : 'completed';
		$status_message = '';

		switch ( $status ) {
			case 'script_error':
				$status_message = esc_html__( 'Script error', 'rocket' );
				break;
			case 'timeout':
				$status_message = esc_html__( 'Script timeout', 'rocket' );
				break;
		}

		return [
			$status_code,
			$status_message,
		];
	}
}
