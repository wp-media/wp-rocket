<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

/**
 * Removes the license key from the decoded answer of the service before the log shows it.
 *
 * The decoded structure is scrubbed, not the encoded text: once encoded, a key holding a slash, a quote or a
 * non-ASCII character no longer matches. Values and string keys are both scrubbed.
 *
 * The match is case-sensitive and exact, on the raw key only: a case variant, a base64 or URL-encoded key, or a key split
 * across two values is not caught. This is accepted because the service does not echo the key.
 */
class LogScrubber {
	/**
	 * Replacement of the license key.
	 *
	 * @var string
	 */
	const REPLACEMENT = '[redacted]';

	/**
	 * Shortest key that is scrubbed. A license key has 8 characters; the service accepts a 1-character key and
	 * replacing it everywhere would garble the log, so a shorter key is left alone (the service does not return the key).
	 *
	 * @var int
	 */
	const MIN_LENGTH = 6;

	/**
	 * Rebuilds a value with the license key replaced.
	 *
	 * @param mixed  $value Decoded value: array, string or any scalar.
	 * @param string $key   License key.
	 *
	 * @return mixed The same shape, without the key.
	 */
	public static function scrub( $value, string $key ) {
		if ( strlen( $key ) < self::MIN_LENGTH ) {
			return $value;
		}

		if ( is_string( $value ) ) {
			return str_replace( $key, self::REPLACEMENT, $value );
		}

		if ( ! is_array( $value ) ) {
			return $value;
		}

		$clean = [];

		foreach ( $value as $name => $item ) {
			if ( is_string( $name ) ) {
				$name = self::unique_name( str_replace( $key, self::REPLACEMENT, $name ), $clean );
			}

			$clean[ $name ] = self::scrub( $item, $key );
		}

		return $clean;
	}

	/**
	 * Gives a key name that is not used yet: the name itself, then it followed by #2, #3 and so on.
	 *
	 * @param string $name  Wanted name.
	 * @param array  $taken Entries already in the output.
	 *
	 * @return string
	 */
	private static function unique_name( string $name, array $taken ): string {
		$candidate = $name;
		$number    = 2;

		while ( array_key_exists( $candidate, $taken ) ) {
			$candidate = $name . '#' . $number;
			++$number;
		}

		return $candidate;
	}
}
