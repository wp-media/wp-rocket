<?php
namespace WP_Rocket\Engine\Optimization;

use WP_Rocket\Admin\Options_Data;

/**
 * Base abstract class for files optimization
 *
 * @since 3.1
 * @author Remy Perona
 */
abstract class AbstractOptimization {
	use RegexTrait;

	/**
	 * Plugin options.
	 *
	 * @var Options_Data
	 */
	protected $options;

	/**
	 * Minify key.
	 *
	 * @var mixed
	 */
	protected $minify_key;

	/**
	 * Concatenated list of excluded files.
	 *
	 * @var string
	 */
	protected $excluded_files;

	/**
	 * Minify base path.
	 *
	 * @var string
	 */
	protected $minify_base_path;

	/**
	 * Minify base URL.
	 *
	 * @var string
	 */
	protected $minify_base_url;

	/**
	 * Initializes the minify base path and URL.
	 */
	protected function init_base_path_and_url() {
		$site_id                = get_current_blog_id() . '/';
		$this->minify_base_path = rocket_get_constant( 'WP_ROCKET_MINIFY_CACHE_PATH' ) . $site_id;
		$this->minify_base_url  = rocket_get_constant( 'WP_ROCKET_MINIFY_CACHE_URL' ) . $site_id;
	}

	/**
	 * Finds nodes matching the pattern in the HTML.
	 *
	 * @since 3.1
	 * @author Remy Perona
	 *
	 * @param string $pattern Pattern to match.
	 * @param string $html HTML content.
	 * @return bool|array
	 */
	protected function find( string $pattern, string $html ) {
		preg_match_all( '/' . $pattern . '/Umsi', $html, $matches, PREG_SET_ORDER );

		if ( empty( $matches ) ) {
			return false;
		}

		return $matches;
	}

	/**
	 * Determines if the file is external.
	 *
	 * @since 2.11
	 * @author Remy Perona
	 *
	 * @param string $url URL of the file.
	 * @return bool True if external, false otherwise
	 */
	protected function is_external_file( $url ) {
		$file = get_rocket_parse_url( $url );

		if ( empty( $file['path'] ) ) {
			return true;
		}

		$wp_content = wp_parse_url( content_url() );

		if ( empty( $wp_content['path'] ) ) {
			return true;
		}

		/**
		 * Filters the allowed hosts for optimization
		 *
		 * @since  3.4
		 * @author Remy Perona
		 *
		 * @param array $hosts Allowed hosts.
		 * @param array $zones Zones to check available hosts.
		 */
		$hosts = (array) apply_filters( 'rocket_cdn_hosts', [], $this->get_zones() );

		if ( ! empty( $wp_content['host'] ) ) {
			$hosts[] = $wp_content['host'];
		}

		$langs = get_rocket_i18n_uri();

		// Get host for all langs.
		foreach ( $langs as $lang ) {
			$url_host = wp_parse_url( $lang, PHP_URL_HOST );

			if ( ! isset( $url_host ) ) {
				continue;
			}

			$hosts[] = $url_host;
		}

		$hosts = array_unique( $hosts );

		if ( empty( $hosts ) ) {
			return true;
		}
		// URL has domain and domain is part of the internal domains.
		if ( ! empty( $file['host'] ) ) {
			foreach ( $hosts as $host ) {
				$check_url = strtok( $url, '?' );
				if ( false !== strpos( $check_url, $host ) ) {
					return false;
				}
			}

			return true;
		}

		if ( empty( $file['host'] ) ) {
			return false;
		}

		// URL has no domain and doesn't contain the WP_CONTENT path or wp-includes.
		return ! preg_match( '#(' . $wp_content['path'] . '|wp-includes)#', $file['path'] );
	}

	/**
	 * Gets the minified file path for a URL path, kept inside the minify cache directory.
	 *
	 * @param string $path URL path of the original file.
	 *
	 * @return string Minified file path, or an empty string when the path can't be stored in the minify cache.
	 */
	protected function get_minified_file_path( string $path ): string {
		// Encoded dots and separators have no place in an asset path, before or after decoding.
		if ( preg_match( '/%(?:2e|2f|5c)/i', $path ) ) {
			return '';
		}

		$path = rawurldecode( $path );

		if ( preg_match( '/%(?:2e|2f|5c)|[\\\\\x00-\x1f]/i', $path ) ) {
			return '';
		}

		$minified_file = $this->minify_base_path . ltrim( rocket_realpath( $path ), '/' );
		$base_path     = _rocket_normalize_path( rocket_realpath( $this->minify_base_path ) . '/' );

		if ( 0 !== strpos( _rocket_normalize_path( rocket_realpath( $minified_file ) ), $base_path ) ) {
			return '';
		}

		return $minified_file;
	}

	/**
	 * Gets the file name of a minified external asset, relative to the minify cache directory.
	 *
	 * The file sits in a directory named after a hash of the URL, so two assets never share a file. Below it, the
	 * folders and the file name are readable slugs of the original path, so exclusions based on them still match:
	 * e.g. /ajax/libs/lodash.js/lodash.min.js is stored as ajax/libs/lodash-js/lodash.min.js and jquery-3.7.1.min.js
	 * keeps its name, as does npm/slick-carousel@1.8.1/slick/slick.min.js. Dots in folders become hyphens, so a pattern must leave the dot unescaped or accept a hyphen. The extension is always the given one.
	 * The minify callers strip the query string before this point; a query added later, e.g. by the
	 * rocket_asset_url filter, is hashed too, so each distinct query gets its own folder.
	 *
	 * @param string $url       External asset URL; its fragment is ignored.
	 * @param string $extension File extension to use.
	 *
	 * @return string
	 */
	protected function get_external_file_name( string $url, string $extension ): string {
		$url      = (string) strtok( $url, '#' );
		$path     = (string) wp_parse_url( $url, PHP_URL_PATH );
		$slug     = $this->slugify_external_path_part( pathinfo( basename( rawurldecode( $path ) ), PATHINFO_FILENAME ) );
		$segments = explode( '/', $path );

		// The last segment is the file, the first one is empty.
		array_pop( $segments );

		$folders = [];

		foreach ( $segments as $segment ) {
			$segment = $this->slugify_external_path_part( rawurldecode( $segment ) );

			if ( '' !== $segment ) {
				$folders[] = $segment;
			}
		}

		// Keep the end of the folders, the closest to the file, when they are long.
		$folders = trim( substr( implode( '/', $folders ), -100 ), '-./' );
		$folders = '' === $folders ? '' : $folders . '/';

		return '3rd-party/' . md5( $url ) . '/' . $folders . ( '' === $slug ? 'asset' : $slug ) . '.' . $extension;
	}

	/**
	 * Turns a part of an external asset path into a slug safe to use in a file path.
	 *
	 * Only letters, digits, underscores and "@" stay, other characters become hyphens. "@" is kept because package CDN
	 * paths use it, as in npm/slick-carousel@1.8.1, and exclusions copied from those URLs must still match the minified
	 * one. A dot stays only before a digit or before min or slim, as in jquery-3.7.1.min: any other dot, like in
	 * file.php.min, becomes a hyphen so a name never looks like it has an executable extension.
	 *
	 * @param string $part Path segment or file name, without extension, already decoded.
	 *
	 * @return string
	 */
	private function slugify_external_path_part( string $part ): string {
		$part = (string) preg_replace( '/[^A-Za-z0-9_.@]+/', '-', $part );
		$part = (string) preg_replace( '/\.(?!(?:\d|(?:min|slim)(?![A-Za-z0-9_])))/', '-', $part );
		$part = (string) preg_replace( '/-{2,}/', '-', $part );
		$part = trim( $part, '-.' );
		$part = trim( substr( $part, 0, 50 ), '-.' );

		return $part;
	}

	/**
	 * Writes the content to a file
	 *
	 * @since 3.1
	 * @author Remy Perona
	 *
	 * @param string $content       Content to write.
	 * @param string $file          Path to the file to write in.
	 * @return bool
	 */
	protected function write_file( $content, $file ) {
		if ( rocket_direct_filesystem()->is_readable( $file ) ) {
			return true;
		}

		if ( ! rocket_mkdir_p( dirname( $file ) ) ) {
			return false;
		}

		if ( function_exists( 'gzencode' ) ) {
			// This filter is documented in inc/classes/Buffer/class-cache.php.
			$gzip_content = gzencode( $content, apply_filters( 'rocket_gzencode_level_compression', 6 ) );

			if ( $gzip_content ) {
				rocket_put_content( $file . '.gz', $gzip_content );
			}
		}

		return rocket_put_content( $file, $content );
	}

	/**
	 * Gets the file path from an URL
	 *
	 * @since 3.1
	 * @author Remy Perona
	 *
	 * @param string $url File URL.
	 * @return bool|string
	 */
	protected function get_file_path( $url ) {
		return rocket_url_to_path( strtok( $url, '?' ), $this->get_zones() );
	}

	/**
	 * Gets content of a file
	 *
	 * @since 3.1
	 * @author Remy Perona
	 *
	 * @param string $file File path.
	 * @return string
	 */
	protected function get_file_content( $file ) {
		return rocket_direct_filesystem()->get_contents( $file );
	}

	/**
	 * Hides unwanted blocks from the HTML to be parsed for optimization
	 *
	 * @since 3.1.4
	 * @author Remy Perona
	 *
	 * @param string $html HTML content.
	 * @return string
	 */
	protected function hide_comments( $html ) {
		$html = preg_replace( '#<!--\s*noptimize\s*-->.*?<!--\s*/\s*noptimize\s*-->#is', '', $html );
		$html = preg_replace( '/<!--(.*)-->/Uis', '', $html );

		return $html;
	}

	/**
	 * Get full minified url with ?ver query string.
	 *
	 * @param string $minified_path Path of minified file.
	 * @param string $minified_url Url of minified file.
	 *
	 * @return string
	 */
	protected function get_full_minified_url( $minified_path, $minified_url ) {
		$file_mtime = rocket_direct_filesystem()->mtime( $minified_path );

		$version = $file_mtime ? $file_mtime : md5( $minified_url . $this->minify_key );

		return add_query_arg( 'ver', $version, $minified_url );
	}

	/**
	 * Gets the CDN zones.
	 *
	 * @since  3.1
	 *
	 * @return array
	 */
	abstract public function get_zones();
}
