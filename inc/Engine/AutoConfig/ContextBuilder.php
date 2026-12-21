<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use Normalizer;
use WP_Rocket\ThirdParty\Hostings\HostResolver;

/**
 * Builds the `context` sent to the service when a test starts: who started it, the versions and the active plugins.
 *
 * Every text is made to fit the strict rules of the service (see docs/auto-config-test-how-to.md) and a part that cannot
 * is left out, because one invalid value makes the service refuse the whole job. Only names and versions are sent:
 * never the name, the email or the address of a user or of the site.
 */
class ContextBuilder {
	/**
	 * Role sent for a user who has no role on the site (for example a super admin on a subsite).
	 *
	 * @var string
	 */
	const NO_ROLE = 'no role';

	/**
	 * Longest text the service accepts, in characters (UTF-16 units).
	 *
	 * @var int
	 */
	const MAX_FIELD_CHARS = 120;

	/**
	 * Length a text is cut to, under the longest one, in characters (UTF-16 units).
	 *
	 * @var int
	 */
	const CUT_AT = 100;

	/**
	 * Most plugins the service accepts.
	 *
	 * @var int
	 */
	const MAX_PLUGINS = 200;

	/**
	 * Largest context the service accepts, as JSON, in bytes.
	 *
	 * @var int
	 */
	const MAX_BYTES = 16384;

	/**
	 * Length from which a single token of letters and digits looks like a key to the service.
	 *
	 * @var int
	 */
	const KEY_LIKE_MIN_CHARS = 32;

	/**
	 * Value of a version that is not known.
	 *
	 * @var string
	 */
	const UNKNOWN_VERSION = 'unknown';

	/**
	 * Builds the context of a test started by a user.
	 *
	 * @param int $user_id Id of the user who starts the test.
	 *
	 * @return array The context, without any part that is empty or would be refused. Empty when nothing can be sent.
	 */
	public function build( int $user_id ): array {
		$context = [];

		$started_by = $this->get_started_by( $user_id );

		if ( [] !== $started_by ) {
			$context['startedBy'] = $started_by;
		}

		$versions = $this->get_versions();

		if ( [] !== $versions ) {
			$context['versions'] = $versions;
		}

		$plugins = $this->get_plugins();

		if ( [] !== $plugins ) {
			$context['plugins'] = $plugins;
		}

		$hosting = $this->clean( $this->get_hosting() );

		if ( '' !== $hosting ) {
			$context['hosting'] = $hosting;
		}

		return $this->fit( $context );
	}

	/**
	 * Makes a text fit the rules of the service.
	 *
	 * @param string $text Raw text.
	 *
	 * @return string The clean text, or an empty string when nothing acceptable is left or it looks like an address or a key.
	 */
	public function clean( string $text ): string {
		// The raw text is judged before any character is replaced: replacing could hide what made it a secret.
		if ( $this->is_refused( $text ) ) {
			return '';
		}

		// Line breaks and tabs separate words; the other control, invisible and line separator characters are dropped.
		$text = (string) preg_replace( '/[\s\p{Zl}\p{Zp}]+/u', ' ', $text );
		$text = (string) preg_replace( '/[\p{Cc}\p{Cf}]/u', '', $text );

		if ( class_exists( Normalizer::class ) ) {
			$normalized = Normalizer::normalize( $text, Normalizer::FORM_KC );

			if ( false === $normalized ) {
				return '';
			}

			$text = $normalized;

			// A character can turn into an `@` or a `://` once normalized.
			if ( $this->is_refused( $text ) ) {
				return '';
			}
		} else {
			// Without the intl extension the normal form cannot be known: only ASCII is kept.
			$text = (string) preg_replace( '/[^\x20-\x7E]/', ' ', $text );
		}

		$text = (string) preg_replace( '/[\p{Pd}\x{2212}]/u', '-', $text );
		$text = (string) preg_replace( '/[^\p{L}\p{N} ._+\/()-]/u', ' ', $text );
		$text = $this->collapse( $this->cut( $text ) );

		if ( '' === $text || $this->is_refused( $text ) ) {
			return '';
		}

		if ( class_exists( Normalizer::class ) && ! Normalizer::isNormalized( $text, Normalizer::FORM_KC ) ) {
			return '';
		}

		return $text;
	}

	/**
	 * Gives the role of the user, and the id, as the service wants them: both, or nothing.
	 *
	 * @param int $user_id Id of the user.
	 *
	 * @return array
	 */
	private function get_started_by( int $user_id ): array {
		if ( $user_id < 1 ) {
			return [];
		}

		$roles = $this->get_roles( $user_id );

		// The service requires a role next to the id: the first one, or the words 'no role' for a user who has none on this site (no collision: a role slug has no space).
		$role = [] === $roles ? '' : $this->clean( (string) reset( $roles ) );

		if ( '' === $role ) {
			$role = self::NO_ROLE;
		}

		return [
			'userId' => $user_id,
			'role'   => $role,
		];
	}

	/**
	 * Gives the versions of WordPress, PHP, WP Rocket and the theme, without the ones that are not known.
	 *
	 * @return array
	 */
	private function get_versions(): array {
		$versions = [];

		foreach ( $this->get_raw_versions() as $key => $version ) {
			$version = $this->clean( $version );

			if ( '' !== $version ) {
				$versions[ $key ] = $version;
			}
		}

		$theme      = $this->get_theme();
		$theme_name = $this->clean( $theme['name'] );

		// The service wants both the name and the version of the theme.
		if ( '' !== $theme_name ) {
			$theme_version = $this->clean( $theme['version'] );

			$versions['theme'] = [
				'name'    => $theme_name,
				'version' => '' === $theme_version ? self::UNKNOWN_VERSION : $theme_version,
			];
		}

		return $versions;
	}

	/**
	 * Gives the clean list of the active plugins, at most the number the service accepts.
	 *
	 * @return array[]
	 */
	private function get_plugins(): array {
		$plugins = [];

		foreach ( $this->get_raw_plugins() as $plugin ) {
			$name = $this->clean( $plugin['name'] );

			// A plugin without a usable name is not listed.
			if ( '' === $name ) {
				continue;
			}

			$version = $this->clean( $plugin['version'] );

			$plugins[] = [
				'name'    => $name,
				'version' => '' === $version ? self::UNKNOWN_VERSION : $version,
			];

			if ( count( $plugins ) >= self::MAX_PLUGINS ) {
				break;
			}
		}

		return $plugins;
	}

	/**
	 * Drops plugins from the end of the list until the context fits the size the service accepts.
	 *
	 * @param array $context Context.
	 *
	 * @return array
	 */
	private function fit( array $context ): array {
		while ( ! empty( $context['plugins'] ) && ! $this->fits( $context ) ) {
			array_pop( $context['plugins'] );
		}

		if ( isset( $context['plugins'] ) && [] === $context['plugins'] ) {
			unset( $context['plugins'] );
		}

		return $context;
	}

	/**
	 * Tells if a context is within the size the service accepts.
	 *
	 * @param array $context Context.
	 *
	 * @return bool
	 */
	private function fits( array $context ): bool {
		// The size the service sees is the one of its own encoding: UTF-8 kept, slashes not escaped.
		$size = strlen( (string) wp_json_encode( $context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );

		return $size <= self::MAX_BYTES;
	}

	/**
	 * Tells if a text must never be sent: it holds an address, or it is one long token that looks like a key.
	 *
	 * @param string $text Text.
	 *
	 * @return bool
	 */
	private function is_refused( string $text ): bool {
		if ( false !== strpos( $text, '@' ) || false !== strpos( $text, '://' ) ) {
			return true;
		}

		return strlen( $text ) >= self::KEY_LIKE_MIN_CHARS
			&& 1 === preg_match( '/^[A-Za-z0-9+\/_-]+$/', $text )
			&& 1 === preg_match( '/[A-Za-z]/', $text )
			&& 1 === preg_match( '/\d/', $text );
	}

	/**
	 * Cuts a text to the length that is sent, in UTF-16 units as the service counts them, never in the middle of a character.
	 *
	 * @param string $text Text.
	 *
	 * @return string
	 */
	private function cut( string $text ): string {
		$cut   = '';
		$units = 0;

		foreach ( (array) preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY ) as $character ) {
			$units += strlen( (string) $character ) >= 4 ? 2 : 1;

			if ( $units > self::CUT_AT ) {
				break;
			}

			$cut .= $character;
		}

		return $cut;
	}

	/**
	 * Collapses the runs of spaces of a text and trims it.
	 *
	 * @param string $text Text.
	 *
	 * @return string
	 */
	private function collapse( string $text ): string {
		return trim( (string) preg_replace( '/ {2,}/', ' ', $text ) );
	}

	/**
	 * Gives the roles of a user.
	 *
	 * @param int $user_id Id of the user.
	 *
	 * @return string[]
	 */
	protected function get_roles( int $user_id ): array {
		$user = get_userdata( $user_id );

		return false === $user ? [] : array_values( (array) $user->roles );
	}

	/**
	 * Gives the raw versions of WordPress, PHP and WP Rocket, by key of the context.
	 *
	 * @return array<string, string>
	 */
	protected function get_raw_versions(): array {
		return [
			'wordpress' => (string) get_bloginfo( 'version' ),
			'php'       => PHP_VERSION,
			'wpRocket'  => (string) rocket_get_constant( 'WP_ROCKET_VERSION', '' ),
		];
	}

	/**
	 * Gives the raw name and version of the active theme.
	 *
	 * @return array{name: string, version: string}
	 */
	protected function get_theme(): array {
		$theme = wp_get_theme();

		return [
			'name'    => (string) $theme->get( 'Name' ),
			'version' => (string) $theme->get( 'Version' ),
		];
	}

	/**
	 * Gives the raw name and version of the active plugins.
	 *
	 * Lists the network-activated plugins first (on a multisite network only), then the ones activated on the site, each file once.
	 *
	 * @return array<int, array{name: string, version: string}>
	 */
	protected function get_raw_plugins(): array {
		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$files = [];

		// wp_get_active_and_valid_plugins() leaves the network-activated plugins out.
		if ( is_multisite() && function_exists( 'wp_get_active_network_plugins' ) ) {
			$files = (array) wp_get_active_network_plugins();
		}

		$files   = array_values( array_unique( array_merge( $files, wp_get_active_and_valid_plugins() ) ) );
		$plugins = [];

		foreach ( $files as $file ) {
			// No markup and no translation: the header is read as written in the file.
			$data = get_plugin_data( $file, false, false );

			$plugins[] = [
				'name'    => (string) $data['Name'],
				'version' => (string) $data['Version'],
			];
		}

		return $plugins;
	}

	/**
	 * Gives the name of the hosting service the site is recognized on.
	 *
	 * @return string An empty string when it is not recognized.
	 */
	protected function get_hosting(): string {
		return (string) HostResolver::get_host_service();
	}
}
