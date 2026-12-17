<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

/**
 * Helpers shared by the page finders: the site address, the canonical form of an address, and the public pages and terms of the site.
 *
 * A page is public when it is published, has no password and is of a viewable post type.
 */
class PageResolver {
	/**
	 * Candidates read per slot, so that a duplicate can fall forward to the next one.
	 *
	 * @var int
	 */
	const CANDIDATES = 10;

	/**
	 * Longest address kept, in characters. A longer one is skipped, never cut.
	 *
	 * @var int
	 */
	const MAX_URL_LENGTH = 300;

	/**
	 * Input parser.
	 *
	 * @var InputParser
	 */
	private $parser;

	/**
	 * Site address.
	 *
	 * @var string
	 */
	private $home = '';

	/**
	 * Pattern of the cache-reject list, read once per run; null until read.
	 *
	 * @var string|null
	 */
	private $reject = null;

	/**
	 * Constructor.
	 *
	 * @param InputParser $parser Input parser.
	 */
	public function __construct( InputParser $parser ) {
		$this->parser = $parser;
	}

	/**
	 * Starts a selection: reads the site address.
	 *
	 * @return string The site address, with a trailing slash.
	 */
	public function begin(): string {
		$this->home   = trailingslashit( home_url() );
		$this->reject = null;

		return $this->home;
	}

	/**
	 * Tells whether the address is on the cache-reject list, matched the way the optimization gate matches it: WP Rocket
	 * does not process those pages (the WooCommerce cart, checkout and account pages, the addresses the user never caches).
	 *
	 * @param string $url Page address.
	 *
	 * @return bool
	 */
	public function is_cache_rejected( string $url ): bool {
		if ( null === $this->reject ) {
			$this->reject = $this->read_reject_pattern();
		}

		if ( '' === $this->reject ) {
			return false;
		}

		return 1 === preg_match( $this->reject_regex( $this->reject ), (string) wp_parse_url( $url, PHP_URL_PATH ) );
	}

	/**
	 * Reads the cache-reject pattern, without the patterns the user typed wrongly.
	 *
	 * The patterns are joined in one expression, so a single malformed one makes the whole expression invalid and the
	 * built-in ones (WooCommerce cart and checkout) stop applying. Then each malformed user entry is cut out of the
	 * expression, as a whole alternative only (never as a part of another one). When that does not give a valid
	 * expression, nothing is rejected: that is the case on a subdirectory install, where the home directory is cut from
	 * the entries before they are joined, and for a malformed entry added through the rocket_cache_reject_uri filter.
	 *
	 * @return string
	 */
	private function read_reject_pattern(): string {
		$pattern = (string) get_rocket_cache_reject_uri();

		if ( '' === $pattern || $this->is_valid_pattern( $pattern ) ) {
			return $pattern;
		}

		foreach ( (array) get_rocket_option( 'cache_reject_uri', [] ) as $entry ) {
			// The entry is in the expression as get_rocket_cache_reject_uri() sanitizes it.
			$entry = is_string( $entry ) ? str_replace( "'", '', esc_url_raw( $entry ) ) : '';

			if ( '' !== $entry && ! $this->is_valid_pattern( $entry ) ) {
				$pattern = $this->cut_alternative( $pattern, $entry );
			}
		}

		return $this->is_valid_pattern( $pattern ) ? $pattern : '';
	}

	/**
	 * Cuts the first alternative equal to the entry out of the expression, with its separator.
	 *
	 * @param string $pattern Reject expression, its alternatives separated by |.
	 * @param string $entry   Alternative to cut.
	 *
	 * @return string
	 */
	private function cut_alternative( string $pattern, string $entry ): string {
		$cut = (string) preg_replace( '/(?<![^|])' . preg_quote( $entry, '/' ) . '(?![^|])\|?/', '', $pattern, 1 );

		// The last alternative leaves the separator before it.
		return $cut === $pattern ? $pattern : rtrim( $cut, '|' );
	}

	/**
	 * Tells whether a reject pattern compiles.
	 *
	 * @param string $pattern Pattern.
	 *
	 * @return bool
	 */
	private function is_valid_pattern( string $pattern ): bool {
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- testing a pattern the user typed must not raise a warning.
		return false !== @preg_match( $this->reject_regex( $pattern ), '' );
	}

	/**
	 * Builds the expression the optimization gate uses to match a path against the reject pattern.
	 *
	 * @param string $pattern Reject pattern.
	 *
	 * @return string
	 */
	private function reject_regex( string $pattern ): string {
		return '#^(' . $pattern . ')$#i';
	}

	/**
	 * Gives the site address read by begin().
	 *
	 * @return string
	 */
	public function home(): string {
		return $this->home;
	}

	/**
	 * Gives the canonical form of an address of this site, or null when it cannot be a target.
	 *
	 * @param string $url Address.
	 *
	 * @return string|null
	 */
	public function usable( string $url ): ?string {
		$url = $this->parser->normalize_site_url( $url, $this->home );

		if ( null === $url || strlen( $url ) > self::MAX_URL_LENGTH ) {
			return null;
		}

		return $url;
	}

	/**
	 * Builds the key used to compare two addresses: scheme://host[:port]/path?query, without the trailing slash of the path.
	 *
	 * @param string $url Canonical address.
	 *
	 * @return string
	 */
	public function key( string $url ): string {
		$pos = strpos( $url, '?' );

		if ( false === $pos ) {
			return rtrim( $url, '/' );
		}

		return rtrim( substr( $url, 0, $pos ), '/' ) . substr( $url, $pos );
	}

	/**
	 * Gives the permalink of a post, or an empty string.
	 *
	 * @param int $id Post id.
	 *
	 * @return string
	 */
	public function permalink( int $id ): string {
		$url = get_permalink( $id );

		return is_string( $url ) ? $url : '';
	}

	/**
	 * Tells whether a post is a page of the site: published, no password, and of a post type that has a public address (attachments are not pages).
	 *
	 * @param int $id Post id.
	 *
	 * @return bool
	 */
	public function is_public( int $id ): bool {
		$post = get_post( $id );

		return is_object( $post )
			&& 'publish' === $post->post_status
			&& '' === (string) $post->post_password
			&& 'attachment' !== $post->post_type
			&& is_post_type_viewable( $post->post_type );
	}

	/**
	 * Gives the archive address of a term that has posts, or an empty string.
	 *
	 * @param mixed $term Term.
	 *
	 * @return string
	 */
	public function term_url( $term ): string {
		if ( ! is_object( $term ) || (int) ( $term->count ?? 0 ) < 1 ) {
			return '';
		}

		$link = get_term_link( $term );

		return is_string( $link ) ? $link : '';
	}

	/**
	 * Lists the addresses of the latest public posts of a type.
	 *
	 * @param string $type Post type.
	 *
	 * @return string[]
	 */
	public function latest_urls( string $type ): array {
		$ids = get_posts(
			$this->query_args(
				$type,
				[
					'date' => 'DESC',
					'ID'   => 'DESC',
				],
				self::CANDIDATES,
				true
			)
		);

		return array_map( [ $this, 'permalink' ], array_map( 'intval', $ids ) );
	}

	/**
	 * Builds the arguments of a query that only reads public content, in an order that does not depend on the database.
	 *
	 * @param string $type    Post type.
	 * @param array  $orderby Order.
	 * @param int    $limit   Number of posts.
	 * @param bool   $ids     True to read the ids only.
	 *
	 * @return array
	 */
	public function query_args( string $type, array $orderby, int $limit, bool $ids ): array {
		$args = [
			'post_type'              => $type,
			'post_status'            => 'publish',
			'has_password'           => false,
			'orderby'                => $orderby,
			'posts_per_page'         => $limit,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			// Explicit, because get_posts() already ignores query filters by default.
			'suppress_filters'       => true,
		];

		if ( $ids ) {
			$args['fields'] = 'ids';
		}

		return $args;
	}
}
