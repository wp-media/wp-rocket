<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\Common\PerformanceHints\Frontend;

use WP_Filesystem_Direct;
use WP_Rocket\Engine\CDN\CDN;

/**
 * Hosts the current page loads resources from.
 *
 * Performance hints (preloaded fonts, preconnected domains, LCP image) are collected by the beacon,
 * which posts its results to an unauthenticated AJAX endpoint. A stored hint is only output when its
 * host is one the page itself loads resources from, so a forged beacon can't make visitors' browsers
 * connect to a third-party host.
 */
class PageHosts {
	/**
	 * Default maximum number of local stylesheets read to collect hosts.
	 *
	 * @var int
	 */
	const MAX_STYLESHEETS = 30;

	/**
	 * Default maximum number of stylesheet URLs looked up, read or not (missing, remote or non-CSS imports count too).
	 *
	 * @var int
	 */
	const MAX_STYLESHEET_LOOKUPS = 90;

	/**
	 * Default maximum size of a local stylesheet read to collect hosts, in bytes.
	 *
	 * @var int
	 */
	const MAX_STYLESHEET_SIZE = 2097152;

	/**
	 * Default maximum total size of the local stylesheets read to collect hosts, in bytes.
	 *
	 * @var int
	 */
	const MAX_STYLESHEETS_TOTAL_SIZE = 5242880;

	/**
	 * Matches a start tag, quoted attribute values included: its name, which must end there (<title-bar> is a custom
	 * element, not <title>), then attributes. A quote only opens a value after "=", and an unquoted value ends at
	 * whitespace or ">". The quantifiers are possessive, so a long tag can't exhaust the PCRE limits.
	 *
	 * @var string
	 */
	private const TAG_PATTERN = '<([a-z][a-z0-9\-]*)(?=[\s/>])(?:[^>=]++|=\s*+(?:"[^"]*+"|\'[^\']*+\'|[^\s>]*+))*+>?';

	/**
	 * Stylesheet hosts that load their files from another host.
	 *
	 * @var array<string, string>
	 */
	const RELATED_HOSTS = [
		'fonts.googleapis.com' => 'fonts.gstatic.com',
	];

	/**
	 * <link> rel values that load a resource or connect to its host.
	 *
	 * @var string[]
	 */
	const RESOURCE_RELS = [
		'stylesheet',
		'preload',
		'modulepreload',
		'prefetch',
		'preconnect',
		'dns-prefetch',
		'icon',
		'apple-touch-icon',
		'manifest',
	];

	/**
	 * CDN instance.
	 *
	 * @var CDN
	 */
	private $cdn;

	/**
	 * Filesystem instance.
	 *
	 * @var WP_Filesystem_Direct
	 */
	private $filesystem;

	/**
	 * HTML of the current page.
	 *
	 * @var string
	 */
	private $html = '';

	/**
	 * Hosts collected from the current page, as keys. Null until first needed.
	 *
	 * @var array<string, true>|null
	 */
	private $hosts = null;

	/**
	 * Hosts serving this site's own files. Null until first needed.
	 *
	 * @var string[]|null
	 */
	private $site_hosts = null;

	/**
	 * Limits on the local stylesheets read to collect hosts. Null until first needed.
	 *
	 * @var array<string, int>|null
	 */
	private $limits = null;

	/**
	 * Constructor.
	 *
	 * @param CDN                       $cdn        CDN instance.
	 * @param WP_Filesystem_Direct|null $filesystem Filesystem instance.
	 */
	public function __construct( CDN $cdn, ?WP_Filesystem_Direct $filesystem = null ) {
		$this->cdn        = $cdn;
		$this->filesystem = $filesystem ?: rocket_direct_filesystem();
	}

	/**
	 * Sets the HTML of the current page. Hosts are collected from it the first time they are needed.
	 *
	 * @param string $html Page HTML.
	 *
	 * @return void
	 */
	public function set_html( string $html ): void {
		$this->html       = $html;
		$this->hosts      = null;
		$this->site_hosts = null;
	}

	/**
	 * Checks that every URL is relative or points to a host the page loads resources from.
	 *
	 * @param string[] $urls URLs to check.
	 *
	 * @return bool
	 */
	public function are_allowed( array $urls ): bool {
		foreach ( $urls as $url ) {
			if ( ! $this->is_allowed( $url ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Checks that a URL is relative or points to a host the page loads resources from.
	 *
	 * @param mixed $url URL to check.
	 *
	 * @return bool
	 */
	public function is_allowed( $url ): bool {
		if ( ! is_string( $url ) || '' === $url ) {
			return false;
		}

		// Browsers ignore or rewrite backslashes, whitespace and control characters in URLs, PHP's parser doesn't:
		// "/\host/x", "\\host/x", "/<TAB>/host/x" or "https://host\@site/x" would point to another host than the one checked.
		if ( preg_match( '/[\x00-\x20\x7f\\\\]/', $url ) ) {
			return false;
		}

		// Output escaping keeps numeric character references, and browsers decode them before parsing the URL:
		// "/&#47;host/x" is "//host/x". A URL from the beacon has no reason to contain any.
		if ( false !== strpos( $url, '&#' ) || html_entity_decode( $url, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) !== $url ) {
			return false;
		}

		$host = $this->get_host( $url );

		if ( '' === $host ) {
			// Starting with "//" but without a host PHP can parse ("///host/x"): browsers still read an authority.
			if ( 0 === strpos( $url, '//' ) ) {
				return false;
			}

			// A relative URL resolves to the site itself. Anything with a scheme and no host (data:, javascript:...) is rejected.
			return ! preg_match( '#^[a-z][a-z0-9+.\-]*:#i', $url );
		}

		// The site and its CDN are always allowed: no need to collect the page hosts for them.
		if ( in_array( $host, $this->get_site_hosts(), true ) ) {
			return true;
		}

		return isset( $this->get_hosts()[ $host ] );
	}

	/**
	 * Gets the lowercased host of an absolute or protocol-relative URL.
	 *
	 * @param string $url URL.
	 *
	 * @return string Empty string for a relative URL.
	 */
	private function get_host( string $url ): string {
		if ( 0 === strpos( $url, '//' ) ) {
			$url = 'https:' . $url;
		}

		$host = wp_parse_url( $url, PHP_URL_HOST );

		return is_string( $host ) ? self::normalize_host( $host ) : '';
	}

	/**
	 * Lowercases a host and converts an internationalized one to punycode, the form browsers report and send.
	 *
	 * The site may store its host as Unicode while the beacon posts the URLs the browser resolved, in punycode, and
	 * the page HTML can use either. Both forms must match.
	 *
	 * @param string $host Host.
	 *
	 * @return string
	 */
	public static function normalize_host( string $host ): string {
		$host = strtolower( $host );

		if ( ! preg_match( '/[^\x00-\x7f]/', $host ) || ! function_exists( 'idn_to_ascii' ) || ! defined( 'INTL_IDNA_VARIANT_UTS46' ) ) {
			return $host;
		}

		// Non-transitional, as browsers do: transitional processing (the default on older ICU) maps "ß" to "ss", which would make a lookalike host match.
		$ascii = idn_to_ascii( $host, IDNA_NONTRANSITIONAL_TO_ASCII | IDNA_CHECK_BIDI | IDNA_CHECK_CONTEXTJ, INTL_IDNA_VARIANT_UTS46 );

		// An invalid name is kept as it is: it won't match any allowed host.
		return is_string( $ascii ) && '' !== $ascii ? $ascii : $host;
	}

	/**
	 * Gets the hosts the page loads resources from, collecting them on first use.
	 *
	 * @return array<string, true>
	 */
	private function get_hosts(): array {
		if ( null !== $this->hosts ) {
			return $this->hosts;
		}

		$hosts = array_merge( $this->get_site_hosts(), $this->collect_from_html( $this->html ) );

		/**
		 * Filters the hosts the current page loads resources from.
		 *
		 * Preloaded fonts, preconnected domains and the preloaded LCP image collected by the beacon are only output
		 * when their host is in this list.
		 *
		 * @since 3.24.4
		 *
		 * @param string[] $hosts Hosts or URLs.
		 *
		 * @return string[]
		 */
		$hosts = wpm_apply_filters_typed( 'string[]', 'rocket_performance_hints_allowed_hosts', $hosts );

		$this->hosts = [];

		foreach ( $hosts as $host ) {
			$host = false === strpos( $host, '/' ) ? self::normalize_host( $host ) : $this->get_host( false === strpos( $host, '//' ) ? '//' . $host : $host );

			if ( '' === $host ) {
				continue;
			}

			$this->hosts[ $host ] = true;

			if ( isset( self::RELATED_HOSTS[ $host ] ) ) {
				$this->hosts[ self::RELATED_HOSTS[ $host ] ] = true;
			}
		}

		return $this->hosts;
	}

	/**
	 * Collects the URLs of the resources the page HTML loads: resource attributes of its tags, <style> blocks and the
	 * site's own stylesheets. Links (<a href>), text, HTML comments and inline scripts are ignored.
	 *
	 * @param string $html Page HTML.
	 *
	 * @return string[]
	 */
	private function collect_from_html( string $html ): array {
		if ( '' === $html ) {
			return [];
		}

		$html        = $this->remove_text_content( $html );
		$urls        = [];
		$stylesheets = [];

		if ( preg_match_all( '#' . self::TAG_PATTERN . '#i', $html, $tags, PREG_SET_ORDER ) ) {
			foreach ( $tags as $tag ) {
				$name = strtolower( $tag[1] );

				// Links don't load resources. The tag is matched whole, quoted values included, so markup inside an attribute value isn't read as a tag.
				if ( 'a' === $name ) {
					continue;
				}

				$attributes = $this->get_attributes( $tag[0], $name );
				$urls[]     = $this->collect_from_attributes( $attributes, $name );

				if ( 'link' === $name && isset( $attributes['href'] ) && $this->is_stylesheet_link( $attributes ) ) {
					$stylesheets[] = $attributes['href'];
				}
			}
		}

		if ( preg_match_all( '#<style\b[^>]*>(.*?)</style\s*>#is', $html, $styles ) ) {
			foreach ( $styles[1] as $css ) {
				$urls[] = $this->collect_from_css( $css );

				// The page URL isn't known here, so only imports with a host or a root-relative path are followed.
				foreach ( $this->get_imports( $css ) as $import ) {
					if ( '' !== $this->get_host( $import ) || preg_match( '#^/(?!/)#', $import ) ) {
						$stylesheets[] = $this->resolve_url( $import, home_url( '/' ) );
					}
				}
			}
		}

		$urls[] = $this->collect_from_stylesheets( $stylesheets );

		return array_merge( [], ...$urls );
	}

	/**
	 * Removes what browsers don't parse as markup: HTML comments, and the content of <script>, <textarea> and <title>
	 * (their opening tag is kept, for <script src>). Uses string search, not a backtracking regex, so a large inline
	 * script can't exhaust the PCRE limits.
	 *
	 * Tags are read whole, quoted attribute values included: a "<script", "<textarea" or "<!--" inside an attribute
	 * value (data-snippet="<textarea>") is part of the value, not the start of a block that hides the rest of the page.
	 *
	 * @param string $html Page HTML.
	 *
	 * @return string
	 */
	private function remove_text_content( string $html ): string {
		$result = '';
		$offset = 0;
		$length = strlen( $html );

		$pattern = '#<!--|' . self::TAG_PATTERN . '#i';

		while ( $offset < $length && preg_match( $pattern, $html, $match, PREG_OFFSET_CAPTURE, $offset ) ) {
			$start   = $match[0][1];
			$result .= substr( $html, $offset, $start - $offset );

			if ( '<!--' === $match[0][0] ) {
				$end    = strpos( $html, '-->', $start + 4 );
				$offset = false === $end ? $length : $end + 3;
				continue;
			}

			$result .= $match[0][0];
			$offset  = $start + strlen( $match[0][0] );
			$name    = strtolower( $match[1][0] );

			if ( ! in_array( $name, [ 'script', 'textarea', 'title' ], true ) ) {
				continue;
			}

			// An opening tag that never ends has no content: nothing else on the page is a tag either.
			if ( '>' !== substr( $match[0][0], -1 ) ) {
				return $result;
			}

			// Like browsers, only "</title" followed by whitespace, "/" or ">" ends the content: "</title-x>" is text.
			$offset = preg_match( '#</' . $name . '(?=[\s/>])#i', $html, $close, PREG_OFFSET_CAPTURE, $offset ) ? $close[0][1] : $length;
		}

		return $result . substr( $html, $offset );
	}

	/**
	 * Parses the attributes of a tag sequentially, so text inside an attribute value is never read as another attribute.
	 *
	 * @param string $tag  HTML tag.
	 * @param string $name Lowercased tag name.
	 *
	 * @return array<int|string, string> Lowercased attribute names and their decoded values. The first occurrence wins, like in browsers.
	 */
	private function get_attributes( string $tag, string $name ): array {
		$attributes = [];
		$offset     = strlen( $name ) + 1;

		while ( preg_match( '#\G[\s/]*([^\s"\'=<>/]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+)))?#', $tag, $match, 0, $offset ) ) {
			$offset   += strlen( $match[0] );
			$attribute = strtolower( $match[1] );

			if ( ! isset( $attributes[ $attribute ] ) ) {
				$attributes[ $attribute ] = html_entity_decode( implode( '', array_slice( $match, 2 ) ), ENT_QUOTES );
			}
		}

		return $attributes;
	}

	/**
	 * Gets the lowercased rel values of a tag.
	 *
	 * @param array<int|string, string> $attributes Tag attributes.
	 *
	 * @return string[]
	 */
	private function get_rels( array $attributes ): array {
		return preg_split( '/\s+/', strtolower( trim( $attributes['rel'] ?? '' ) ), -1, PREG_SPLIT_NO_EMPTY ) ?: [];
	}

	/**
	 * Checks if a <link> tag loads a stylesheet: rel="stylesheet", or rel="preload" as="style" (asynchronous CSS).
	 *
	 * @param array<int|string, string> $attributes Tag attributes.
	 *
	 * @return bool
	 */
	private function is_stylesheet_link( array $attributes ): bool {
		$rels = $this->get_rels( $attributes );

		if ( in_array( 'stylesheet', $rels, true ) ) {
			return true;
		}

		return in_array( 'preload', $rels, true ) && 'style' === strtolower( trim( $attributes['as'] ?? '' ) );
	}

	/**
	 * Collects the URLs in the resource attributes of a tag.
	 *
	 * @param array<int|string, string> $attributes Tag attributes.
	 * @param string                    $name       Lowercased tag name.
	 *
	 * @return string[]
	 */
	private function collect_from_attributes( array $attributes, string $name ): array {
		$urls = [];

		foreach ( $attributes as $attribute => $value ) {
			// PHP turns integer-like attribute names into int array keys.
			$attribute = (string) $attribute;

			if ( 'href' === $attribute ) {
				// href only loads a resource on <link>, with a resource rel.
				if ( 'link' !== $name || ! array_intersect( $this->get_rels( $attributes ), self::RESOURCE_RELS ) ) {
					continue;
				}
			} elseif (
				// "background", "original" and "image" only at the end of the name: data-image-title, data-original-title
				// or data-image-description hold text, not a resource URL.
				! preg_match( '#^(?:src|srcset|imagesrcset|poster|style|data-[a-z0-9\-]*(?:src|href|bg)[a-z0-9\-]*|data-(?:[a-z0-9\-]*-)?(?:background|original|image))$#', $attribute )
			) {
				continue;
			}

			$urls[] = 'style' === $attribute ? $this->collect_from_css( $value ) : $this->get_absolute_urls( $value );
		}

		return array_merge( [], ...$urls );
	}

	/**
	 * Collects the URLs referenced by url() and @import in CSS.
	 *
	 * @param string $css CSS.
	 *
	 * @return string[]
	 */
	private function collect_from_css( string $css ): array {
		if ( ! preg_match_all( '#(?:url\(\s*|@import\s+(?:url\(\s*)?)(["\']?)([^"\')\s;]+)#i', $css, $matches ) ) {
			return [];
		}

		return $this->get_absolute_urls( implode( ' ', $matches[2] ) );
	}

	/**
	 * Gets the URLs of the stylesheets imported by CSS, as written.
	 *
	 * @param string $css CSS.
	 *
	 * @return string[]
	 */
	private function get_imports( string $css ): array {
		if ( ! preg_match_all( '#@import\s+(?:url\(\s*)?(["\']?)([^"\')\s;]+)#i', $css, $matches ) ) {
			return [];
		}

		return $matches[2];
	}

	/**
	 * Collects the URLs referenced by the site's own stylesheets, read from disk, and by the local stylesheets they
	 * import. Imports count towards the same limits.
	 *
	 * @param string[] $stylesheets Stylesheet URLs.
	 *
	 * @return string[]
	 */
	private function collect_from_stylesheets( array $stylesheets ): array {
		$urls       = [];
		$read       = 0;
		$total_size = 0;
		$seen       = [];
		$lookups    = 0;

		$limits = $this->get_limits();

		while ( $stylesheets && $read < $limits['stylesheets'] && $lookups < $limits['lookups'] ) {
			$stylesheet = array_shift( $stylesheets );

			// Each file is read once, so circular imports end.
			if ( isset( $seen[ $stylesheet ] ) ) {
				continue;
			}

			$seen[ $stylesheet ] = true;
			++$lookups;

			$css = $this->get_local_stylesheet( $stylesheet, $limits['total_size'] - $total_size );

			if ( '' === $css ) {
				continue;
			}

			++$read;
			$total_size += strlen( $css );
			$urls[]      = $this->collect_from_css( $css );

			foreach ( $this->get_imports( $css ) as $import ) {
				$stylesheets[] = $this->resolve_url( $import, $stylesheet );
			}
		}

		return array_merge( [], ...$urls );
	}

	/**
	 * Resolves a URL against the URL of the file referencing it, and removes "." and ".." path segments.
	 *
	 * @param string $url  URL, absolute or relative.
	 * @param string $base Absolute URL of the referencing file.
	 *
	 * @return string
	 */
	private function resolve_url( string $url, string $base ): string {
		if ( '' !== $this->get_host( $url ) ) {
			return $url;
		}

		$base_host = $this->get_host( $base );
		$scheme    = wp_parse_url( $base, PHP_URL_SCHEME );
		$port      = wp_parse_url( 0 === strpos( $base, '//' ) ? 'https:' . $base : $base, PHP_URL_PORT );
		// A root-relative base stays root-relative. The port is kept: rocket_url_to_path() matches it against content_url().
		$origin = '' === $base_host ? '' : ( is_string( $scheme ) ? $scheme . ':' : '' ) . '//' . $base_host . ( is_int( $port ) ? ':' . $port : '' );

		if ( 0 === strpos( $url, '/' ) ) {
			$path = $url;
		} else {
			$base_path = wp_parse_url( $base, PHP_URL_PATH );
			$base_path = is_string( $base_path ) ? $base_path : '/';
			$last      = strrpos( $base_path, '/' );
			// A base without a slash ("style.css") is relative to the site root, like rocket_url_to_path() reads it.
			$path = ( false === $last ? '' : substr( $base_path, 0, $last + 1 ) ) . $url;
		}

		$query    = strpbrk( $path, '?#' );
		$path     = false === $query ? $path : substr( $path, 0, - strlen( $query ) );
		$segments = [];

		foreach ( explode( '/', $path ) as $segment ) {
			if ( '..' === $segment ) {
				array_pop( $segments );
			} elseif ( '.' !== $segment && '' !== $segment ) {
				$segments[] = $segment;
			}
		}

		return $origin . '/' . implode( '/', $segments ) . ( false === $query ? '' : $query );
	}

	/**
	 * Reads a stylesheet of this site from disk.
	 *
	 * @param string $url      Stylesheet URL.
	 * @param int    $max_size Maximum size to read, in bytes.
	 *
	 * @return string CSS, or an empty string when the URL isn't a readable local .css file within the size limits.
	 */
	private function get_local_stylesheet( string $url, int $max_size ): string {
		$host = $this->get_host( $url );

		if ( '' !== $host && ! in_array( $host, $this->get_site_hosts(), true ) ) {
			return '';
		}

		$path = wp_parse_url( $url, PHP_URL_PATH );

		if ( ! is_string( $path ) || 'css' !== strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) ) {
			return '';
		}

		$file = rocket_url_to_path( strtok( $url, '?#' ) );
		$root = trailingslashit( dirname( (string) rocket_get_constant( 'WP_CONTENT_DIR' ) ) );

		if (
			! is_string( $file )
			|| 0 !== strpos( $file, $root )
			|| preg_match( '#(^|[/\\\\])\.\.([/\\\\]|$)#', $file )
			|| ! $this->filesystem->is_readable( $file )
		) {
			return '';
		}

		$size = $this->filesystem->size( $file );

		if ( false === $size || $size > min( $this->get_limits()['file_size'], $max_size ) ) {
			return '';
		}

		$css = $this->filesystem->get_contents( $file );

		return is_string( $css ) ? $css : '';
	}

	/**
	 * Gets the limits on the local stylesheets read to collect hosts, after the filter.
	 *
	 * @return array<string, int>
	 */
	private function get_limits(): array {
		if ( null !== $this->limits ) {
			return $this->limits;
		}

		$defaults = [
			'stylesheets' => self::MAX_STYLESHEETS,
			'lookups'     => self::MAX_STYLESHEET_LOOKUPS,
			'file_size'   => self::MAX_STYLESHEET_SIZE,
			'total_size'  => self::MAX_STYLESHEETS_TOTAL_SIZE,
		];

		/**
		 * Filters the limits on the local stylesheets read to find the hosts the current page loads resources from.
		 *
		 * A host used only by a stylesheet beyond these limits is not seen, so a stored hint for it isn't output.
		 * Raise them for pages with many or very large stylesheets, at the cost of more disk reads per uncached page.
		 *
		 * @since 3.24.4
		 *
		 * @param array<string, int> $limits {
		 *     Limits.
		 *
		 *     @type int $stylesheets Maximum number of local stylesheets read, imports included.
		 *     @type int $lookups     Maximum number of stylesheet URLs looked up, read or not.
		 *     @type int $file_size   Maximum size of one stylesheet, in bytes.
		 *     @type int $total_size  Maximum total size of the stylesheets read, in bytes.
		 * }
		 *
		 * @return array<string, int>
		 */
		$limits = wpm_apply_filters_typed( 'array', 'rocket_performance_hints_stylesheet_limits', $defaults );

		$this->limits = [];

		foreach ( $defaults as $name => $default ) {
			$value = $limits[ $name ] ?? $default;

			// A missing, negative or non-numeric value falls back to the default. 0 is valid: it reads nothing.
			$this->limits[ $name ] = is_numeric( $value ) && $value >= 0 ? (int) $value : $default;
		}

		return $this->limits;
	}

	/**
	 * Gets the hosts serving this site's own files: the site and its CDN.
	 *
	 * @return string[]
	 */
	private function get_site_hosts(): array {
		if ( null !== $this->site_hosts ) {
			return $this->site_hosts;
		}

		$this->site_hosts = [];

		foreach ( array_merge( [ home_url(), site_url(), content_url() ], $this->cdn->get_cdn_urls( [ 'all', 'images', 'css_and_js', 'css', 'js' ] ) ) as $url ) {
			$host = $this->get_host( false === strpos( $url, '//' ) ? '//' . $url : $url );

			if ( '' !== $host ) {
				$this->site_hosts[] = $host;
			}
		}

		return $this->site_hosts;
	}

	/**
	 * Extracts the absolute and protocol-relative URLs from a string.
	 *
	 * @param string $text Text.
	 *
	 * @return string[]
	 */
	private function get_absolute_urls( string $text ): array {
		// Only at the start of a value or after a separator: in "/share?u=//host/x" or "/a//host/x", "//host" is part
		// of a path or query on the site, not a URL.
		if ( ! preg_match_all( '#(?<![^\s,"\'(])(?:https?:)?//[^\s,"\'()<>]+#i', $text, $matches ) ) {
			return [];
		}

		return $matches[0];
	}
}
