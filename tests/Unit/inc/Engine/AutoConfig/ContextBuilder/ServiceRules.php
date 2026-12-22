<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\ContextBuilder;

use Normalizer;

/**
 * PHP copy of the rules the service applies to the `context` of a job (src/jobs/context.ts of the service, defaults of
 * CONTEXT_MAX_BYTES 16384, CONTEXT_MAX_PLUGINS 200, CONTEXT_KEY_LIKE_MIN_CHARS 32, CONTEXT_MAX_FIELD_CHARS 120).
 *
 * A context that has no problem here is accepted by the service; one that has a problem makes the service answer 400 and the job is lost.
 */
class ServiceRules {
	const MAX_BYTES     = 16384;
	const MAX_PLUGINS   = 200;
	const KEY_LIKE_MIN  = 32;
	const MAX_FIELD_LEN = 120;

	/**
	 * Lists what the service would refuse in a context.
	 *
	 * @param array $context Context as sent.
	 *
	 * @return string[] Problems, empty when the service accepts the context.
	 */
	public static function problems( array $context ): array {
		$problems = [];

		self::keys( $context, [ 'startedBy', 'versions', 'plugins', 'hosting', 'safeMode' ], 'context', $problems );

		if ( isset( $context['startedBy'] ) ) {
			$by = $context['startedBy'];

			self::keys( $by, [ 'userId', 'role' ], 'startedBy', $problems, [ 'userId', 'role' ] );

			if ( ! is_int( $by['userId'] ?? null ) || $by['userId'] < 1 || $by['userId'] > 2 ** 31 ) {
				$problems[] = 'startedBy.userId must be an integer from 1';
			}

			self::field( $by['role'] ?? null, 'startedBy.role', $problems );
		}

		if ( isset( $context['versions'] ) ) {
			$versions = $context['versions'];

			self::keys( $versions, [ 'wordpress', 'php', 'wpRocket', 'theme' ], 'versions', $problems );

			foreach ( [ 'wordpress', 'php', 'wpRocket' ] as $key ) {
				if ( array_key_exists( $key, $versions ) ) {
					self::field( $versions[ $key ], 'versions.' . $key, $problems );
				}
			}

			if ( isset( $versions['theme'] ) ) {
				self::keys( $versions['theme'], [ 'name', 'version' ], 'versions.theme', $problems, [ 'name', 'version' ] );
				self::field( $versions['theme']['name'] ?? null, 'versions.theme.name', $problems );
				self::field( $versions['theme']['version'] ?? null, 'versions.theme.version', $problems );
			}
		}

		if ( isset( $context['plugins'] ) ) {
			if ( ! is_array( $context['plugins'] ) || array_values( $context['plugins'] ) !== $context['plugins'] ) {
				$problems[] = 'plugins must be a list';
			} else {
				if ( count( $context['plugins'] ) > self::MAX_PLUGINS ) {
					$problems[] = 'too many plugins';
				}

				foreach ( $context['plugins'] as $index => $plugin ) {
					self::keys( $plugin, [ 'name', 'version' ], 'plugins.' . $index, $problems, [ 'name', 'version' ] );
					self::field( $plugin['name'] ?? null, 'plugins.' . $index . '.name', $problems );
					self::field( $plugin['version'] ?? null, 'plugins.' . $index . '.version', $problems );
				}
			}
		}

		if ( array_key_exists( 'hosting', $context ) ) {
			self::field( $context['hosting'], 'hosting', $problems );
		}

		if ( array_key_exists( 'safeMode', $context ) && ! is_bool( $context['safeMode'] ) ) {
			$problems[] = 'safeMode must be a boolean';
		}

		if ( strlen( (string) json_encode( $context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) > self::MAX_BYTES ) {
			$problems[] = 'context is larger than ' . self::MAX_BYTES . ' bytes';
		}

		return $problems;
	}

	/**
	 * Gives why a text is refused as a value of the context, or null when it is accepted.
	 *
	 * @param string $text Text.
	 *
	 * @return string|null
	 */
	public static function field_problem( string $text ): ?string {
		if ( self::clean_field( $text ) !== $text ) {
			return 'contains control, invisible or repeated space characters';
		}

		$length = self::js_length( $text );

		if ( $length < 1 || $length > self::MAX_FIELD_LEN ) {
			return 'must be 1 to ' . self::MAX_FIELD_LEN . ' characters';
		}

		if ( false !== strpos( $text, '@' ) || false !== strpos( $text, '://' ) ) {
			return 'must not contain an address';
		}

		if ( 1 !== preg_match( '/^[\p{L}\p{N} ._+\/()-]+$/u', $text ) ) {
			return 'may only contain letters, digits, spaces and . _ + / ( ) -';
		}

		if ( self::is_key_like( $text ) ) {
			return 'looks like a key or a token';
		}

		return null;
	}

	/**
	 * Length of a text as JavaScript counts it, in UTF-16 units.
	 *
	 * @param string $text Text.
	 *
	 * @return int
	 */
	public static function js_length( string $text ): int {
		return intdiv( strlen( (string) mb_convert_encoding( $text, 'UTF-16LE', 'UTF-8' ) ), 2 );
	}

	/**
	 * Normalizes like cleanField() of the service.
	 *
	 * @param string $text Text.
	 *
	 * @return string
	 */
	private static function clean_field( string $text ): string {
		$text = (string) Normalizer::normalize( $text, Normalizer::FORM_KC );
		$text = (string) preg_replace( '/[\p{Cc}\p{Cf}\p{Zl}\p{Zp}]/u', '', $text );

		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}

	/**
	 * Tells if a text looks like a key to the service.
	 *
	 * @param string $text Text.
	 *
	 * @return bool
	 */
	private static function is_key_like( string $text ): bool {
		return strlen( $text ) >= self::KEY_LIKE_MIN
			&& 1 === preg_match( '/^[A-Za-z0-9+\/_-]+$/', $text )
			&& 1 === preg_match( '/[A-Za-z]/', $text )
			&& 1 === preg_match( '/\d/', $text );
	}

	/**
	 * Checks a value is a text accepted by the service.
	 *
	 * @param mixed    $value    Value.
	 * @param string   $path     Path of the value, for the message.
	 * @param string[] $problems Problems found so far.
	 */
	private static function field( $value, string $path, array &$problems ): void {
		if ( ! is_string( $value ) ) {
			$problems[] = $path . ' must be a text';

			return;
		}

		$problem = self::field_problem( $value );

		if ( null !== $problem ) {
			$problems[] = $path . ' ' . $problem;
		}
	}

	/**
	 * Checks an object has only the allowed keys, and the required ones.
	 *
	 * @param mixed    $value    Value.
	 * @param string[] $allowed  Allowed keys.
	 * @param string   $path     Path of the value, for the message.
	 * @param string[] $problems Problems found so far.
	 * @param string[] $required Required keys.
	 */
	private static function keys( $value, array $allowed, string $path, array &$problems, array $required = [] ): void {
		if ( ! is_array( $value ) ) {
			$problems[] = $path . ' must be an object';

			return;
		}

		foreach ( array_keys( $value ) as $key ) {
			if ( ! in_array( $key, $allowed, true ) ) {
				$problems[] = $path . ' has an unknown key ' . $key;
			}
		}

		foreach ( $required as $key ) {
			if ( ! array_key_exists( $key, $value ) ) {
				$problems[] = $path . ' misses ' . $key;
			}
		}
	}
}
