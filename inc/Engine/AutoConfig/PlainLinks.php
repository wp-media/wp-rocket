<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

/**
 * Tells whether a custom link of a menu is a page that can be tested.
 */
class PlainLinks {
	/**
	 * Query variables a menu link may carry: the ones WordPress uses to address a page with plain permalinks.
	 *
	 * @var string[]
	 */
	const PLAIN_QUERY_KEYS = [
		'p',
		'page_id',
		'cat',
		'tag',
		'tag_id',
		'category_name',
		'post_type',
		'name',
		'pagename',
		'attachment_id',
		'author',
		'author_name',
		'year',
		'monthnum',
		'day',
		'taxonomy',
		'term',
		'product_cat',
		'product_tag',
	];

	/**
	 * Paths a menu link must not point to: they log in, change data or are not pages.
	 *
	 * @var string[]
	 */
	const EXCLUDED_PATHS = [ '/wp-login.php', '/wp-admin', '/wp-json', '/wp-cron.php', '/xmlrpc.php' ];

	/**
	 * Input parser.
	 *
	 * @var InputParser
	 */
	private $parser;

	/**
	 * Page resolver.
	 *
	 * @var PageResolver
	 */
	private $resolver;

	/**
	 * Constructor.
	 *
	 * @param InputParser  $parser   Input parser.
	 * @param PageResolver $resolver Page resolver.
	 */
	public function __construct( InputParser $parser, PageResolver $resolver ) {
		$this->parser   = $parser;
		$this->resolver = $resolver;
	}

	/**
	 * Tells whether a custom menu link is a page: not a login, admin or API address, and a query string only made of plain permalink variables.
	 *
	 * @param string $url Link.
	 *
	 * @return bool
	 */
	public function is_plain_link( string $url ): bool {
		$url = $this->parser->normalize_site_url( $url, $this->resolver->home() );

		if ( null === $url ) {
			return false;
		}

		$path = strtolower( (string) wp_parse_url( $url, PHP_URL_PATH ) );

		// Compare whole path segments, so `/wp-admin-tips/` is a page but `/blog/wp-admin/` is not.
		$path = rtrim( $path, '/' ) . '/';

		foreach ( self::EXCLUDED_PATHS as $excluded ) {
			if ( false !== strpos( $path, $excluded . '/' ) ) {
				return false;
			}
		}

		$query = (string) wp_parse_url( $url, PHP_URL_QUERY );

		if ( '' === $query ) {
			return true;
		}

		parse_str( $query, $variables );

		$allowed = $this->plain_query_keys();

		foreach ( array_keys( $variables ) as $name ) {
			if ( ! in_array( (string) $name, $allowed, true ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Lists the query variables a menu link may carry: the plain permalink ones and the ones of the public taxonomies.
	 *
	 * @return string[]
	 */
	private function plain_query_keys(): array {
		$keys = self::PLAIN_QUERY_KEYS;

		foreach ( (array) get_taxonomies( [ 'public' => true ], 'objects' ) as $taxonomy ) {
			if ( '' !== (string) $taxonomy->query_var ) {
				$keys[] = (string) $taxonomy->query_var;
			}
		}

		return $keys;
	}
}
