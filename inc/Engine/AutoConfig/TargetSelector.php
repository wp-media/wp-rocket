<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

/**
 * Chooses the pages the service tests: the homepage, the special pages of the plugins the site runs, and a few pages of the content.
 *
 * The choice is deterministic: the slots below are filled in this order and each takes the first candidate that
 * is public and not already picked, until MAX_TARGETS pages are chosen.
 *
 * 1. home: the homepage, always.
 * 2. cart: the WooCommerce cart page, else the checkout page.
 * 3. product: the latest product, else the shop page.
 * 4. form: the first page holding a form of a supported form plugin. Only the first 100 pages, by id, are searched.
 * 5. menu_1: the first page of the main menu.
 * 6. post: the latest post.
 * 7. page: the latest page.
 * 8. archive: the first term archive, else the posts page.
 * 9. menu_2, menu_3: the next pages of the main menu, only for the slots left.
 *
 * A page is public when it is published, has no password and is of a viewable post type. Redirects are not detected: nothing is requested.
 * Only pages of the current site address are kept, and a query string is kept because plain permalinks need it.
 *
 * Multilingual sites (WPML, Polylang) are not supported yet: the content queries ignore language filters, so the
 * latest post and page can be in any language. The `rocket_auto_config_targets` filter can set the pages instead.
 */
class TargetSelector {
	/**
	 * Most pages chosen by the plugin, the homepage included.
	 *
	 * @var int
	 */
	const MAX_TARGETS = 5;

	/**
	 * Most pages kept after the filter, the homepage included.
	 *
	 * @var int
	 */
	const HARD_LIMIT = 10;

	/**
	 * Longest address kept, in characters. A longer one is skipped, never cut.
	 *
	 * @var int
	 */
	const MAX_URL_LENGTH = 300;

	/**
	 * Shape of the id of a page.
	 *
	 * @var string
	 */
	const ID_PATTERN = '/^[A-Za-z0-9_-]{1,64}$/';

	/**
	 * Candidates read per slot, so that a duplicate can fall forward to the next one.
	 *
	 * @var int
	 */
	const CANDIDATES = 10;

	/**
	 * Form plugins: the constant that tells the plugin is active, the shortcode and the block of its form.
	 *
	 * @var array<string, array{constant: string, shortcode: string, block: string}>
	 */
	const FORM_PLUGINS = [
		'contact-form-7' => [
			'constant'  => 'WPCF7_VERSION',
			'shortcode' => 'contact-form-7',
			'block'     => 'contact-form-7/contact-form-selector',
		],
		'wpforms'        => [
			'constant'  => 'WPFORMS_VERSION',
			'shortcode' => 'wpforms',
			'block'     => 'wpforms/form-selector',
		],
		'gravity-forms'  => [
			'constant'  => 'GF_MIN_WP_VERSION',
			'shortcode' => 'gravityform',
			'block'     => 'gravityforms/form',
		],
		'fluent-forms'   => [
			'constant'  => 'FLUENTFORM',
			'shortcode' => 'fluentform',
			'block'     => 'fluentfom/guten-block',
		],
	];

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
	 * Site address.
	 *
	 * @var string
	 */
	private $home = '';

	/**
	 * Chosen pages.
	 *
	 * @var array<int, array{id: string, url: string}>
	 */
	private $targets = [];

	/**
	 * Keys of the chosen pages.
	 *
	 * @var array<string, bool>
	 */
	private $keys = [];

	/**
	 * Candidates of the main menu, read once per selection.
	 *
	 * @var string[]|null
	 */
	private $menu_urls;

	/**
	 * Constructor.
	 *
	 * @param InputParser $parser Input parser.
	 */
	public function __construct( InputParser $parser ) {
		$this->parser = $parser;
	}

	/**
	 * Chooses the pages to test.
	 *
	 * @return array<int, array{id: string, url: string}> The pages, the homepage first. Never empty.
	 */
	public function select(): array {
		$this->home      = trailingslashit( home_url() );
		$this->targets   = [];
		$this->keys      = [];
		$this->menu_urls = null;

		$this->take( 'home', [ $this->home ] );

		$slots = [
			'cart'    => function () {
				return $this->cart_urls();
			},
			'product' => function () {
				return $this->product_urls();
			},
			'form'    => function () {
				return $this->form_urls();
			},
			'menu_1'  => function () {
				return $this->menu_urls();
			},
			'post'    => function () {
				return $this->post_urls();
			},
			'page'    => function () {
				return $this->page_urls();
			},
			'archive' => function () {
				return $this->archive_urls();
			},
			'menu_2'  => function () {
				return $this->menu_urls();
			},
			'menu_3'  => function () {
				return $this->menu_urls();
			},
		];

		foreach ( $slots as $id => $finder ) {
			if ( count( $this->targets ) >= self::MAX_TARGETS ) {
				break;
			}

			$this->take( $id, $finder() );
		}

		if ( [] === $this->targets ) {
			$this->targets = [
				[
					'id'  => 'home',
					'url' => $this->home,
				],
			];
		}

		$targets = $this->targets;

		/**
		 * Filters the pages the auto-config test sends to the service.
		 *
		 * The list is checked after the filter: an item needs a string `id` of letters, digits, `_` or `-` (64 at most)
		 * and a `url` on this site (same scheme, host, port and subdirectory, at most 300 characters). Other items
		 * and duplicates are dropped, the homepage is put first, and only the first 10 items are kept. An empty or
		 * unusable result gives back the list chosen by the plugin. Multilingual sites can use this filter to
		 * choose pages in the language of the homepage.
		 *
		 * @since 3.25
		 *
		 * @param array $targets Pages to test, each one `array{id: string, url: string}`.
		 *
		 * @return array
		 */
		$filtered = wpm_apply_filters_typed( 'array', 'rocket_auto_config_targets', $targets );

		return $this->sanitize( $filtered, $targets );
	}

	/**
	 * Takes the first candidate that is usable and not already chosen, for a slot.
	 *
	 * @param string   $id   Id of the slot.
	 * @param string[] $urls Candidate addresses, the best first.
	 *
	 * @return void
	 */
	private function take( string $id, array $urls ): void {
		foreach ( $urls as $url ) {
			$url = $this->usable( (string) $url );

			if ( null === $url || isset( $this->keys[ $this->key( $url ) ] ) ) {
				continue;
			}

			$this->keys[ $this->key( $url ) ] = true;
			$this->targets[]                  = [
				'id'  => $id,
				'url' => $url,
			];

			return;
		}
	}

	/**
	 * Gives the canonical form of an address of this site, or null when it cannot be a target.
	 *
	 * @param string $url Address.
	 *
	 * @return string|null
	 */
	private function usable( string $url ): ?string {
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
	private function key( string $url ): string {
		$pos = strpos( $url, '?' );

		if ( false === $pos ) {
			return rtrim( $url, '/' );
		}

		return rtrim( substr( $url, 0, $pos ), '/' ) . substr( $url, $pos );
	}

	/**
	 * Lists the WooCommerce cart page, then the checkout page.
	 *
	 * @return string[]
	 */
	private function cart_urls(): array {
		return $this->woocommerce_pages( [ 'cart', 'checkout' ] );
	}

	/**
	 * Lists the latest products, then the shop page.
	 *
	 * @return string[]
	 */
	private function product_urls(): array {
		if ( ! $this->has_woocommerce() ) {
			return [];
		}

		return array_merge( $this->latest_urls( 'product' ), $this->woocommerce_pages( [ 'shop' ] ) );
	}

	/**
	 * Lists the pages that hold a form of an active form plugin, the oldest first.
	 *
	 * @return string[]
	 */
	private function form_urls(): array {
		$forms = [];

		foreach ( self::FORM_PLUGINS as $form ) {
			if ( rocket_has_constant( $form['constant'] ) ) {
				$forms[] = $form;
			}
		}

		if ( [] === $forms ) {
			return [];
		}

		$pages = get_posts( $this->query_args( 'page', [ 'ID' => 'ASC' ], 100, false ) );
		$urls  = [];

		foreach ( $pages as $page ) {
			foreach ( $forms as $form ) {
				if ( has_shortcode( (string) $page->post_content, $form['shortcode'] ) || has_block( $form['block'], (string) $page->post_content ) ) {
					$urls[] = $this->permalink( (int) $page->ID );

					break;
				}
			}
		}

		return $urls;
	}

	/**
	 * Lists the latest posts.
	 *
	 * @return string[]
	 */
	private function post_urls(): array {
		return $this->latest_urls( 'post' );
	}

	/**
	 * Lists the latest pages, without the pages that are not a plain content page: the posts page, the privacy policy and the WooCommerce pages.
	 *
	 * @return string[]
	 */
	private function page_urls(): array {
		$skip = [];

		foreach ( [ (string) get_privacy_policy_url(), (string) get_post_type_archive_link( 'post' ) ] as $url ) {
			$url = $this->usable( $url );

			if ( null !== $url ) {
				$skip[ $this->key( $url ) ] = true;
			}
		}

		if ( $this->has_woocommerce() ) {
			foreach ( [ 'cart', 'checkout', 'shop', 'myaccount', 'terms' ] as $name ) {
				$id = (int) wc_get_page_id( $name );

				if ( $id > 0 ) {
					$skip[ $this->key( (string) $this->usable( $this->permalink( $id ) ) ) ] = true;
				}
			}
		}

		$urls = [];

		foreach ( $this->latest_urls( 'page' ) as $url ) {
			$usable = $this->usable( $url );

			if ( null !== $usable && ! isset( $skip[ $this->key( $usable ) ] ) ) {
				$urls[] = $usable;
			}
		}

		return $urls;
	}

	/**
	 * Lists the archives of the first terms that have posts, then the posts page.
	 *
	 * @return string[]
	 */
	private function archive_urls(): array {
		$taxonomies = array_diff( array_keys( (array) get_taxonomies( [ 'public' => true ] ) ), [ 'category', 'post_format' ] );

		sort( $taxonomies );
		array_unshift( $taxonomies, 'category' );

		$urls = [];

		foreach ( $taxonomies as $taxonomy ) {
			$terms = get_terms(
				[
					'taxonomy'   => $taxonomy,
					'hide_empty' => true,
					'orderby'    => 'term_id',
					'order'      => 'ASC',
					'number'     => 5,
				]
			);

			foreach ( is_array( $terms ) ? $terms : [] as $term ) {
				$link = $this->term_url( $term );

				if ( '' !== $link ) {
					$urls[] = $link;
				}
			}

			if ( [] !== $urls ) {
				break;
			}
		}

		$posts_page = (string) get_post_type_archive_link( 'post' );
		$id         = (int) url_to_postid( $posts_page );

		if ( $id > 0 && $this->is_public( $id ) ) {
			$urls[] = $posts_page;
		}

		return $urls;
	}

	/**
	 * Lists the usable top level pages of the main menu.
	 *
	 * The menus are tried in order and the first one that has a usable page gives the list.
	 *
	 * @return string[]
	 */
	private function menu_urls(): array {
		if ( null !== $this->menu_urls ) {
			return $this->menu_urls;
		}

		$this->menu_urls = [];

		foreach ( $this->menu_ids() as $menu_id ) {
			$items = wp_get_nav_menu_items( $menu_id );

			foreach ( is_array( $items ) ? $items : [] as $item ) {
				if ( 0 !== (int) $item->menu_item_parent ) {
					continue;
				}

				$url = $this->menu_item_url( $item );
				$url = null === $url ? null : $this->usable( $url );

				if ( null !== $url ) {
					$this->menu_urls[] = $url;
				}
			}

			if ( [] !== $this->menu_urls ) {
				break;
			}
		}

		return array_slice( $this->menu_urls, 0, self::CANDIDATES );
	}

	/**
	 * Lists the menus to try: the ones assigned to a main location, the other assigned ones, then every classic menu.
	 *
	 * @return int[]
	 */
	private function menu_ids(): array {
		$assigned = (array) get_nav_menu_locations();
		$ranked   = [];
		$others   = [];

		foreach ( array_keys( (array) get_registered_nav_menus() ) as $order => $location ) {
			$location = (string) $location;
			$menu_id  = (int) ( $assigned[ $location ] ?? 0 );

			if ( $menu_id <= 0 || 1 === preg_match( '/footer|social/i', $location ) ) {
				continue;
			}

			$rank = $this->location_rank( $location );

			if ( null === $rank ) {
				$others[] = $menu_id;

				continue;
			}

			$ranked[] = [ $rank, $order, $menu_id ];
		}

		usort(
			$ranked,
			function ( $a, $b ) {
				return [ $a[0], $a[1] ] <=> [ $b[0], $b[1] ];
			}
		);

		$ids = array_merge( array_column( $ranked, 2 ), $others );

		foreach ( (array) wp_get_nav_menus(
			[
				'orderby'    => 'term_id',
				'order'      => 'ASC',
				'hide_empty' => false,
			]
		) as $menu ) {
			$ids[] = (int) $menu->term_id;
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Ranks a menu location: 0 for primary, 1 for main, 2 for header, 3 for menu-1, null for any other.
	 *
	 * @param string $location Location slug.
	 *
	 * @return int|null
	 */
	private function location_rank( string $location ): ?int {
		foreach ( [ 'primary', 'main', 'header' ] as $rank => $word ) {
			if ( 1 === preg_match( '/(^|[-_])' . $word . '([-_]|$)/i', $location ) ) {
				return $rank;
			}
		}

		return 'menu-1' === $location ? 3 : null;
	}

	/**
	 * Gives the address of a menu item, or null when it cannot be a target.
	 *
	 * @param object $item Menu item.
	 *
	 * @return string|null
	 */
	private function menu_item_url( $item ): ?string {
		switch ( (string) $item->type ) {
			case 'post_type':
				$id = (int) $item->object_id;

				return $this->is_public( $id ) && ! $this->is_privacy_policy( $id ) ? $this->permalink( $id ) : null;
			case 'taxonomy':
				$term = get_term( (int) $item->object_id, (string) $item->object );

				return is_object( $term ) ? $this->term_url( $term ) : null;
			case 'custom':
				return $this->is_plain_link( (string) $item->url ) ? (string) $item->url : null;
			default:
				return null;
		}
	}

	/**
	 * Tells whether a custom menu link is a page: not a login, admin or API address, and a query string only made of plain permalink variables.
	 *
	 * @param string $url Link.
	 *
	 * @return bool
	 */
	private function is_plain_link( string $url ): bool {
		$url = $this->parser->normalize_site_url( $url, $this->home );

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

	/**
	 * Tells whether a post is the privacy policy page.
	 *
	 * @param int $id Post id.
	 *
	 * @return bool
	 */
	private function is_privacy_policy( int $id ): bool {
		$privacy = $this->usable( (string) get_privacy_policy_url() );
		$url     = $this->usable( $this->permalink( $id ) );

		return null !== $privacy && null !== $url && $this->key( $privacy ) === $this->key( $url );
	}

	/**
	 * Gives the archive address of a term that has posts, or an empty string.
	 *
	 * @param mixed $term Term.
	 *
	 * @return string
	 */
	private function term_url( $term ): string {
		if ( ! is_object( $term ) || (int) ( $term->count ?? 0 ) < 1 ) {
			return '';
		}

		$link = get_term_link( $term );

		return is_string( $link ) ? $link : '';
	}

	/**
	 * Lists the addresses of the WooCommerce pages, in the order given.
	 *
	 * @param string[] $names Page names (cart, checkout, shop).
	 *
	 * @return string[]
	 */
	private function woocommerce_pages( array $names ): array {
		if ( ! $this->has_woocommerce() ) {
			return [];
		}

		$urls = [];

		foreach ( $names as $name ) {
			// WooCommerce answers -1 for a page that is not set.
			$id = (int) wc_get_page_id( $name );

			if ( $id > 0 && $this->is_public( $id ) ) {
				$urls[] = $this->permalink( $id );
			}
		}

		return $urls;
	}

	/**
	 * Tells whether WooCommerce is active.
	 *
	 * @return bool
	 */
	private function has_woocommerce(): bool {
		return rocket_has_constant( 'WC_VERSION' ) && function_exists( 'wc_get_page_id' );
	}

	/**
	 * Lists the addresses of the latest public posts of a type.
	 *
	 * @param string $type Post type.
	 *
	 * @return string[]
	 */
	private function latest_urls( string $type ): array {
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
	private function query_args( string $type, array $orderby, int $limit, bool $ids ): array {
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

	/**
	 * Tells whether a post is a page of the site: published, no password, and of a post type that has a public address (attachments are not pages).
	 *
	 * @param int $id Post id.
	 *
	 * @return bool
	 */
	private function is_public( int $id ): bool {
		$post = get_post( $id );

		return is_object( $post )
			&& 'publish' === $post->post_status
			&& '' === (string) $post->post_password
			&& 'attachment' !== $post->post_type
			&& is_post_type_viewable( $post->post_type );
	}

	/**
	 * Gives the permalink of a post, or an empty string.
	 *
	 * @param int $id Post id.
	 *
	 * @return string
	 */
	private function permalink( int $id ): string {
		$url = get_permalink( $id );

		return is_string( $url ) ? $url : '';
	}

	/**
	 * Checks the list returned by the filter.
	 *
	 * @param array $filtered Filtered list.
	 * @param array $original List chosen by the plugin.
	 *
	 * @return array<int, array{id: string, url: string}>
	 */
	private function sanitize( array $filtered, array $original ): array {
		$targets = [];
		$ids     = [];
		$keys    = [];

		foreach ( $filtered as $item ) {
			$url = $this->valid_item( $item );

			if ( null === $url || isset( $ids[ $item['id'] ] ) || isset( $keys[ $this->key( $url ) ] ) ) {
				continue;
			}

			$ids[ $item['id'] ]         = true;
			$keys[ $this->key( $url ) ] = true;
			$targets[]                  = [
				'id'  => $item['id'],
				'url' => $url,
			];
		}

		if ( [] === $targets ) {
			return $original;
		}

		$targets = $this->home_first( $targets );

		return array_slice( $targets, 0, self::HARD_LIMIT );
	}

	/**
	 * Checks an item of the list returned by the filter: an id of the expected shape and a page of this site.
	 *
	 * @param mixed $item Item.
	 *
	 * @return string|null The address to use, or null when the item is not valid.
	 */
	private function valid_item( $item ): ?string {
		if ( ! is_array( $item ) || ! isset( $item['id'], $item['url'] ) || ! is_string( $item['id'] ) || ! is_string( $item['url'] ) ) {
			return null;
		}

		$url = $this->usable( $item['url'] );

		return null !== $url && 1 === preg_match( self::ID_PATTERN, $item['id'] ) ? $url : null;
	}

	/**
	 * Puts the homepage first: the entry for the homepage address, or with the id home, is replaced by the real homepage.
	 *
	 * @param array $targets Checked list.
	 *
	 * @return array<int, array{id: string, url: string}>
	 */
	private function home_first( array $targets ): array {
		$url      = (string) $this->usable( $this->home );
		$home_key = $this->key( $url );
		$rest     = array_values(
			array_filter(
				$targets,
				function ( $target ) use ( $home_key ) {
					return 'home' !== $target['id'] && $this->key( $target['url'] ) !== $home_key;
				}
			)
		);
		$home     = [
			'id'  => 'home',
			'url' => $url,
		];

		return array_merge( [ $home ], $rest );
	}
}
