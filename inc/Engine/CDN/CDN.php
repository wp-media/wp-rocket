<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\CDN;

use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\Support\CommentTrait;

/**
 * CDN class
 *
 * @since 3.4
 */
class CDN {
	use CommentTrait;

	/**
	 * WP Rocket Options instance
	 *
	 * @var Options_Data
	 */
	private $options;

	/**
	 * Home URL host
	 *
	 * @var string
	 */
	private $home_host;

	/**
	 * CDN URL prefixes (lowercase, no protocol, trailing slash) for the current preload links pass
	 *
	 * @var string[]|null
	 */
	private $preload_cdn_prefixes = null;

	/**
	 * Value of the rocket_cdn_exclude_inline_scripts filter read by the last should_exclude_inline_scripts() call
	 *
	 * @var bool|null
	 */
	private $exclude_inline_scripts = null;

	/**
	 * Constructor
	 *
	 * @param Options_Data $options WP Rocket Options instance.
	 */
	public function __construct( Options_Data $options ) {
		$this->options = $options;
	}

	/**
	 * Search & Replace URLs with the CDN URLs in the provided content
	 *
	 * @since 3.4
	 *
	 * @param string $html HTML content.
	 * @return string
	 */
	public function rewrite( $html ) {
		$buffer = $html;

		if ( $this->should_exclude_inline_scripts() ) {
			$buffer = $this->remove_inline_scripts( $html );
		}

		$pattern = '#[("\']\s*(?<url>' . $this->get_url_pattern() . ')\s*["\')]#i';

		if ( ! preg_match_all( $pattern, $buffer, $matches, PREG_SET_ORDER ) ) {
			return $html;
		}

		foreach ( $matches as $match ) {
			$cdn_url = str_replace( $match['url'], $this->rewrite_url( $match['url'] ), $match[0] );
			$html    = str_replace( $match[0], $cdn_url, $html );
		}

		return $this->add_meta_comment( 'cdn', $html );
	}

	/**
	 * Rewrites URLs in a srcset attribute using the CDN URL
	 *
	 * @since 3.4.0.4
	 *
	 * @param string $html HTML content.
	 * @return string
	 */
	public function rewrite_srcset( $html ) {
		$pattern = '#\s+(?:' . $this->get_srcset_attributes() . ')?srcset\s*=\s*["\']\s*(?<sources>[^"\',\s]+\.[^"\',\s]+(?:\s+\d+[wx])?(?:\s*,\s*[^"\',\s]+\.[^"\',\s]+(?:\s+\d+[wx])?)*)\s*["\']#i';

		if ( ! preg_match_all( $pattern, $html, $srcsets, PREG_SET_ORDER ) ) {
			return $html;
		}
		foreach ( $srcsets as $srcset ) {
			$sources    = explode( ',', $srcset['sources'] );
			$sources    = array_unique( array_map( 'trim', $sources ) );
			$cdn_srcset = $srcset['sources'];
			foreach ( $sources as $source ) {
				$url        = preg_split( '#\s+#', trim( $source ) );
				$cdn_source = str_replace( $url[0], $this->rewrite_url( $url[0] ), $source );
				$cdn_srcset = str_replace( $source, $cdn_source, $cdn_srcset );
			}

			$cdn_srcsets = str_replace( $srcset['sources'], $cdn_srcset, $srcset[0] );
			$html        = str_replace( $srcset[0], $cdn_srcsets, $html );
		}

		return $html;
	}

	/**
	 * Rewrites the URLs of the image preload links using the CDN URL
	 *
	 * Targets <link data-rocket-preload as="image"> tags. Each attribute follows the rule applied to its
	 * body counterpart, so the preload requests the exact URL the browser then uses:
	 * - href mirrors <img src>, rewritten by rewrite(): allowed-path gate and rocket_cdn_relative_paths apply.
	 * - imagesrcset mirrors <img srcset>, rewritten by rewrite_srcset(): every home host or root-relative
	 *   candidate is rewritten, without the allowed-path gate or rocket_cdn_relative_paths.
	 * Markup inside inline scripts is left untouched unless rocket_cdn_exclude_inline_scripts is false.
	 *
	 * @since 3.24.3
	 *
	 * @param string $html HTML content.
	 * @return string
	 */
	public function rewrite_preload_links( string $html ): string {
		if ( false === stripos( $html, 'data-rocket-preload' ) ) {
			return $html;
		}

		$gate = $this->get_gate_pattern();

		try {
			$this->preload_cdn_prefixes = [];

			foreach ( $this->get_cdn_urls( [ 'all', 'images', 'css_and_js', 'css', 'js' ] ) as $cdn_url ) {
				$this->preload_cdn_prefixes[] = strtolower( rocket_remove_url_protocol( untrailingslashit( $cdn_url ) ) ) . '/';
			}

			$rewrite = function ( string $chunk ) use ( $gate ): string {
				if ( false === stripos( $chunk, 'data-rocket-preload' ) ) {
					return $chunk;
				}

				$result = preg_replace_callback(
					'#<link\b(?=[^>]*\sdata-rocket-preload(?=[\s=/>]))(?=[^>]*\sas\s*=\s*(["\'])image\1)[^>]*>#i',
					function ( $tag ) use ( $gate ) {
						return $this->rewrite_preload_tag( $tag[0], $gate );
					},
					$chunk
				);

				return null === $result ? $chunk : $result;
			};

			return $this->should_exclude_inline_scripts( true ) ? $this->map_outside_inline_scripts( $html, $rewrite ) : $rewrite( $html );
		} finally {
			// Always clear the prefixes, even when a filter callback throws.
			$this->preload_cdn_prefixes = null;
		}
	}

	/**
	 * Checks if the CDN rewrite must skip the inline scripts
	 *
	 * Shared by rewrite() and rewrite_preload_links() so a filter value is interpreted the same way by both.
	 * The filter is always applied, except when the preload links pass can reuse the value rewrite() just read:
	 * the filter then runs once per page, as it did before the preload links pass existed.
	 *
	 * @param bool $reuse True to reuse the value of the last call, when there is one.
	 * @return bool
	 */
	private function should_exclude_inline_scripts( bool $reuse = false ): bool {
		if ( $reuse && null !== $this->exclude_inline_scripts ) {
			return $this->exclude_inline_scripts;
		}

		/**
		 * Filters the exclusion of CDN rewriting inside inline scripts
		 *
		 * @since 3.10.5
		 *
		 * @param bool $enable True to exclude, false otherwise.
		 */
		$this->exclude_inline_scripts = (bool) apply_filters( 'rocket_cdn_exclude_inline_scripts', true );

		return $this->exclude_inline_scripts;
	}

	/**
	 * Applies a callback to the HTML outside of the <script> elements, leaving the scripts untouched
	 *
	 * Uses a linear string scan instead of a regex so large inline scripts can't exhaust the PCRE backtrack limit.
	 * An unclosed <script> is treated as markup, like remove_inline_scripts() does for rewrite().
	 *
	 * @param string   $html     HTML content.
	 * @param callable $callback Callback receiving and returning an HTML chunk.
	 * @return string
	 */
	private function map_outside_inline_scripts( string $html, callable $callback ): string {
		$output = '';
		$offset = 0;
		$length = strlen( $html );

		while ( $offset < $length ) {
			$start = stripos( $html, '<script', $offset );

			while ( false !== $start && ! in_array( substr( $html, $start + 7, 1 ), [ '>', '/', ' ', "\t", "\n", "\r", "\f" ], true ) ) {
				$start = stripos( $html, '<script', $start + 7 );
			}

			$open_end  = false === $start ? false : strpos( $html, '>', $start );
			$close     = false === $open_end ? false : stripos( $html, '</script', $open_end );
			$close_end = false === $close ? false : strpos( $html, '>', $close );

			if ( false === $close_end ) {
				break;
			}

			$output .= $callback( substr( $html, $offset, $start - $offset ) ) . substr( $html, $start, $close_end + 1 - $start );
			$offset  = $close_end + 1;
		}

		return $output . $callback( (string) substr( $html, $offset ) );
	}

	/**
	 * Rewrites an URL with the CDN URL
	 *
	 * @since 3.4
	 *
	 * @param string $url Original URL.
	 * @return string
	 */
	public function rewrite_url( $url ) {
		if ( ! $this->options->get( 'cdn', 0 ) ) {
			return $url;
		}

		if ( $this->is_excluded( $url ) ) {
			return $url;
		}

		$cdn_urls = $this->get_cdn_urls( $this->get_zones_for_url( $url ) );

		if ( ! $cdn_urls ) {
			return $url;
		}

		$parsed_url = wp_parse_url( $url );
		$cdn_url    = untrailingslashit( $cdn_urls[ ( abs( crc32( $parsed_url['path'] ) ) % count( $cdn_urls ) ) ] );

		if ( ! isset( $parsed_url['host'] ) ) {
			return rocket_add_url_protocol( $cdn_url . '/' . ltrim( $url, '/' ) );
		}

		$home_host = $this->get_home_host();

		if ( ! isset( $parsed_url['scheme'] ) ) {
			return str_replace( $home_host, rocket_remove_url_protocol( $cdn_url ), $url );
		}

		$home_url = [
			'http://' . $home_host,
			'https://' . $home_host,
		];

		return str_replace( $home_url, rocket_add_url_protocol( $cdn_url ), $url );
	}

	/**
	 * Rewrites URLs to CDN URLs in CSS content
	 *
	 * @since 3.4
	 *
	 * @param string $content CSS content.
	 * @return string
	 */
	public function rewrite_css_properties( $content ) {
		if ( ! preg_match_all( '#url\(\s*(\'|")?\s*(?![\'"]?data)(?<url>(?:https?:|)' . preg_quote( $this->get_base_url(), '#' ) . '\/[^"|\'|\)|\s]+)\s*#i', $content, $matches, PREG_SET_ORDER ) ) {
			return $content;
		}

		foreach ( $matches as $property ) {
			/**
			 * Filters the URL of the CSS property
			 *
			 * @since 2.8
			 *
			 * @param string $url URL of the CSS property.
			 */
			$cdn_url     = $this->rewrite_url( apply_filters( 'rocket_cdn_css_properties_url', $property['url'] ) );
			$replacement = str_replace( $property['url'], $cdn_url, $property[0] );
			$content     = str_replace( $property[0], $replacement, $content );
		}

		return $content;
	}

	/**
	 * Get all CDN URLs for one or more zones.
	 *
	 * @since 2.1
	 * @since 3.0 Don't check for WP Rocket CDN option activated to be able to use the function on Hosting with CDN auto-enabled.
	 *
	 * @param  array $zones List of zones. Default is [ 'all' ].
	 * @return array
	 */
	public function get_cdn_urls( $zones = [ 'all' ] ) {
		$hosts    = [];
		$zones    = (array) $zones;
		$cdn_urls = $this->options->get( 'cdn_cnames', [] );

		if ( $cdn_urls ) {
			$cdn_zones = $this->options->get( 'cdn_zone', [] );

			foreach ( $cdn_urls as $k => $urls ) {
				if ( ! in_array( $cdn_zones[ $k ], $zones, true ) ) {
					continue;
				}

				$urls = explode( ',', $urls );
				$urls = array_map( 'trim', $urls );

				foreach ( $urls as $url ) {
					$hosts[] = $url;
				}
			}
		}

		/**
		 * Filter all CDN URLs.
		 *
		 * @since 2.7
		 * @since 3.4 Added $zone parameter.
		 *
		 * @param array $hosts List of CDN URLs.
		 * @param array $zones List of zones. Default is [ 'all' ].
		 */
		$hosts = (array) apply_filters( 'rocket_cdn_cnames', $hosts, $zones );
		$hosts = array_filter( $hosts );

		$hosts = array_flip( array_flip( $hosts ) );
		$hosts = array_values( $hosts );

		return $hosts;
	}

	/**
	 * Gets the base URL for the website
	 *
	 * @since 3.4
	 *
	 * @return string
	 */
	private function get_base_url() {
		return '//' . $this->get_home_host();
	}

	/**
	 * Gets the regex matching the URLs eligible for the CDN rewrite
	 *
	 * @return string
	 */
	private function get_url_pattern(): string {
		$relative_path_pattern = '';

		/**
		 * Filters the CDN rewriting of relative paths
		 *
		 * @since 3.10.5
		 *
		 * @param bool $enable True to enable, false otherwise.
		 */
		if ( apply_filters( 'rocket_cdn_relative_paths', true ) ) {
			$relative_path_pattern = '|\/[^/](?:[^"\')\s>]+\.[[:alnum:]]+)';
		}

		return '(?:(?:(?:https?:|)' . preg_quote( $this->get_base_url(), '#' ) . ')\/(?:(?:(?:' . $this->get_allowed_paths() . ')[^"\',)]+))' . $relative_path_pattern . ')';
	}

	/**
	 * Gets the regex matching a whole URL eligible for the CDN rewrite
	 *
	 * @return string
	 */
	private function get_gate_pattern(): string {
		return '#^' . $this->get_url_pattern() . '$#i';
	}

	/**
	 * Rewrites a URL when it fully matches the gate pattern
	 *
	 * @param string $url          URL to rewrite.
	 * @param string $gate_pattern Pattern from get_gate_pattern().
	 * @return string
	 */
	private function rewrite_gated_url( string $url, string $gate_pattern ): string {
		if ( 1 !== preg_match( $gate_pattern, $url ) ) {
			return $url;
		}

		return $this->rewrite_url( $url );
	}

	/**
	 * Rewrites the href and imagesrcset attributes of one preload link tag
	 *
	 * @param string $tag          Link tag HTML.
	 * @param string $gate_pattern Pattern from get_gate_pattern().
	 * @return string
	 */
	private function rewrite_preload_tag( string $tag, string $gate_pattern ): string {
		$href = preg_replace_callback(
			'#(\shref\s*=\s*)(["\'])((?:(?!\2).)*)\2#is',
			function ( $found ) use ( $gate_pattern ) {
				// Split the picture variant descriptor ("url 2x") off before the gate.
				preg_match( '#^(\s*)(\S*)(.*)$#s', $found[3], $parts );

				return $found[1] . $found[2] . $parts[1] . $this->rewrite_gated_url( $parts[2], $gate_pattern ) . $parts[3] . $found[2];
			},
			$tag,
			1
		);

		if ( null === $href ) {
			$href = $tag;
		}

		$srcset = preg_replace_callback(
			'#(\simagesrcset\s*=\s*)(["\'])((?:(?!\2).)*)\2#is',
			function ( $found ) {
				return $found[1] . $found[2] . $this->rewrite_preload_srcset( $found[3] ) . $found[2];
			},
			$href,
			1
		);

		return null === $srcset ? $href : $srcset;
	}

	/**
	 * Rewrites the candidate URLs of an imagesrcset value, keeping descriptors and separators
	 *
	 * @param string $value imagesrcset attribute value.
	 * @return string
	 */
	private function rewrite_preload_srcset( string $value ): string {
		$tokens = preg_split( '#(\s+)#', $value, -1, PREG_SPLIT_DELIM_CAPTURE );

		if ( false === $tokens ) {
			return $value;
		}

		$output        = '';
		$expecting_url = true;

		foreach ( $tokens as $token ) {
			if ( '' === trim( $token ) ) {
				$output .= $token;
				continue;
			}

			while ( '' !== $token ) {
				if ( $expecting_url ) {
					$trimmed       = rtrim( $token, ',' );
					$trailing      = substr( $token, strlen( $trimmed ) );
					$output       .= $this->rewrite_preload_candidate( $trimmed ) . $trailing;
					$expecting_url = '' !== $trailing;
					break;
				}

				$comma = strpos( $token, ',' );

				if ( false === $comma ) {
					$output .= $token;
					break;
				}

				$output       .= substr( $token, 0, $comma + 1 );
				$token         = substr( $token, $comma + 1 );
				$expecting_url = true;
			}
		}

		return $output;
	}

	/**
	 * Rewrites one srcset candidate token, which may hold several comma-joined URLs
	 *
	 * @param string $token Candidate URL token.
	 * @return string
	 */
	private function rewrite_preload_candidate( string $token ): string {
		$leading = strlen( $token ) - strlen( ltrim( $token, ',' ) );
		$urls    = preg_split( '#,(?=(?:https?:)?//)#i', substr( $token, $leading ) );

		if ( false === $urls ) {
			return $token;
		}

		$urls = array_map( [ $this, 'rewrite_home_host_url' ], $urls );

		return substr( $token, 0, $leading ) . implode( ',', $urls );
	}

	/**
	 * Rewrites a home host or root-relative URL, leaving any other host untouched
	 *
	 * @param string $url URL to rewrite.
	 * @return string
	 */
	private function rewrite_home_host_url( string $url ): string {
		if ( 1 !== preg_match( '#^(?:(?:https?:)?//|/)#i', $url ) ) {
			return $url;
		}

		// Skip candidates already on a CDN URL, e.g. a path-prefixed CNAME on the home host.
		$bare_url = strtolower( rocket_remove_url_protocol( $url ) );

		foreach ( (array) $this->preload_cdn_prefixes as $cdn_prefix ) {
			if ( 0 === strpos( $bare_url, $cdn_prefix ) ) {
				return $url;
			}
		}

		$host = wp_parse_url( $url, PHP_URL_HOST );

		if ( $host && strtolower( (string) $host ) !== strtolower( (string) $this->get_home_host() ) ) {
			return $url;
		}

		return $this->rewrite_url( $url );
	}

	/**
	 * Gets the allowed paths as a regex pattern for the CDN rewrite
	 *
	 * @since 3.4
	 *
	 * @return string
	 */
	private function get_allowed_paths() {
		$wp_content_dirname  = ltrim( trailingslashit( wp_parse_url( content_url(), PHP_URL_PATH ) ), '/' );
		$wp_includes_dirname = ltrim( trailingslashit( wp_parse_url( includes_url(), PHP_URL_PATH ) ), '/' );

		$upload_dirname = '';
		$uploads_info   = wp_upload_dir();

		if ( ! empty( $uploads_info['baseurl'] ) ) {
			$upload_dirname = '|' . ltrim( trailingslashit( wp_parse_url( $uploads_info['baseurl'], PHP_URL_PATH ) ), '/' );
		}

		return $wp_content_dirname . $upload_dirname . '|' . $wp_includes_dirname;
	}

	/**
	 * Checks if the provided URL can be rewritten with the CDN URL
	 *
	 * @since 3.4
	 *
	 * @param string $url URL to check.
	 * @return boolean
	 */
	public function is_excluded( $url ) {
		$path = wp_parse_url( $url, PHP_URL_PATH );

		if ( ! $path ) {
			return true;
		}

		$excluded_extensions = [
			'php',
			'html',
			'htm',
			'cfm',
		];

		if ( in_array( pathinfo( $path, PATHINFO_EXTENSION ), $excluded_extensions, true ) ) {
			return true;
		}

		if ( '/' === $path ) {
			return true;
		}

		if ( preg_match( '#^(' . $this->get_excluded_files( '#' ) . ')$#', $path ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Gets the home URL host
	 *
	 * @since 3.5.5
	 *
	 * @return string
	 */
	private function get_home_host() {
		if ( empty( $this->home_host ) ) {
			$this->home_host = wp_parse_url( home_url(), PHP_URL_HOST );
		}

		return $this->home_host;
	}

	/**
	 * Gets the CDN zones for the provided URL
	 *
	 * @since 3.4
	 *
	 * @param string $url URL to check.
	 * @return array
	 */
	private function get_zones_for_url( $url ) {
		$zones = [ 'all' ];

		$ext = pathinfo( wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION );

		$image_types = [
			'jpg',
			'jpeg',
			'jpe',
			'png',
			'gif',
			'webp',
			'bmp',
			'tiff',
			'svg',
		];

		if ( 'css' === $ext || 'js' === $ext ) {
			$zones[] = 'css_and_js';
		}

		if ( 'css' === $ext ) {
			$zones[] = 'css';
		}

		if ( 'js' === $ext ) {
			$zones[] = 'js';
		}

		if ( in_array( $ext, $image_types, true ) ) {
			$zones[] = 'images';
		}

		return $zones;
	}

	/**
	 * Get all files we don't allow to get in CDN.
	 *
	 * @since 2.5
	 *
	 * @param string $delimiter RegEx delimiter.
	 * @return string A pipe-separated list of excluded files.
	 */
	private function get_excluded_files( $delimiter ) {
		$files = $this->options->get( 'cdn_reject_files', [] );

		/**
			* Filter the excluded files.
			*
			* @since 2.5
			*
			* @param array $files List of excluded files.
		*/
		$files = (array) apply_filters( 'rocket_cdn_reject_files', $files );
		$files = array_filter( $files );

		if ( ! $files ) {
			return '';
		}

		$files = array_flip( array_flip( $files ) );
		$files = array_map(
			function ( $file ) use ( $delimiter ) {
				return str_replace( $delimiter, '\\' . $delimiter, $file );
			},
			$files
		);

		return implode( '|', $files );
	}

	/**
	 * Get srcset attributes to rewrite to the CDN.
	 *
	 * @since 3.8.7
	 *
	 * @return string A pipe-separated list of srcset attributes.
	 */
	private function get_srcset_attributes() {
		/**
		 * Filter the srcset attributes.
		 *
		 * @since 3.8.7
		 *
		 * @param array $srcset_attributes List of srcset attributes.
		 */
		$srcset_attributes = (array) apply_filters(
			'rocket_cdn_srcset_attributes',
			[
				'data-lazy-',
				'data-',
			]
		);
		return implode( '|', $srcset_attributes );
	}

	/**
	 * Removes inline scripts from the HTML
	 *
	 * @since 3.10.5
	 *
	 * @param string $html HTML content.
	 *
	 * @return string
	 */
	private function remove_inline_scripts( $html ): string {
		if ( ! preg_match_all( '#<script(?:[^>]*)>(?<content>[\s\S]*?)</script>#msi', $html, $matches, PREG_SET_ORDER ) ) {
			return $html;
		}

		if ( empty( $matches ) ) {
			return $html;
		}

		foreach ( $matches as $inline_js ) {
			if ( empty( $inline_js['content'] ) ) {
				continue;
			}

			$html = str_replace( $inline_js[0], '', $html );
		}

		return $html;
	}
}
