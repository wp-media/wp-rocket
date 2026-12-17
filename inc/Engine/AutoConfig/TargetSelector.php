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
 * 2. product: the latest product, else the shop page.
 * 3. form: the first page holding a form of a supported form plugin. Only the first 100 pages, by id, are searched.
 * 4. menu_1: the first page of the main menu.
 * 5. post: the latest post.
 * 6. page: the latest page.
 * 7. archive: the first term archive, else the posts page.
 * 8. menu_2, menu_3: the next pages of the main menu, only for the slots left.
 *
 * A page is skipped, by every slot but the homepage, when its address is on the cache-reject list (the WooCommerce cart,
 * checkout and account pages, and the addresses the user never caches): WP Rocket does not optimize those pages, so testing
 * them shows nothing, and the used CSS the service builds for them would never show on the page.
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
	 * Shape of the id of a page.
	 *
	 * @var string
	 */
	const ID_PATTERN = '/^[A-Za-z0-9_-]{1,64}$/';

	/**
	 * Page resolver.
	 *
	 * @var PageResolver
	 */
	private $resolver;

	/**
	 * Plugin pages.
	 *
	 * @var PluginPages
	 */
	private $plugins;

	/**
	 * Content pages.
	 *
	 * @var ContentPages
	 */
	private $content;

	/**
	 * Menu pages.
	 *
	 * @var MenuPages
	 */
	private $menu;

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
	 * Constructor.
	 *
	 * @param PageResolver $resolver Page resolver.
	 * @param PluginPages  $plugins  Plugin pages.
	 * @param ContentPages $content  Content pages.
	 * @param MenuPages    $menu     Menu pages.
	 */
	public function __construct( PageResolver $resolver, PluginPages $plugins, ContentPages $content, MenuPages $menu ) {
		$this->resolver = $resolver;
		$this->plugins  = $plugins;
		$this->content  = $content;
		$this->menu     = $menu;
	}

	/**
	 * Chooses the pages to test.
	 *
	 * @return array<int, array{id: string, url: string}> The pages, the homepage first. Never empty.
	 */
	public function select(): array {
		$home          = $this->resolver->begin();
		$this->targets = [];
		$this->keys    = [];

		$this->menu->begin();
		$this->take( 'home', [ $home ] );

		$slots = [
			'product' => function () {
				return $this->plugins->product_urls();
			},
			'form'    => function () {
				return $this->plugins->form_urls();
			},
			'menu_1'  => function () {
				return $this->menu->urls();
			},
			'post'    => function () {
				return $this->content->post_urls();
			},
			'page'    => function () {
				return $this->content->page_urls();
			},
			'archive' => function () {
				return $this->content->archive_urls();
			},
			'menu_2'  => function () {
				return $this->menu->urls();
			},
			'menu_3'  => function () {
				return $this->menu->urls();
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
					'url' => $home,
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
	 * Takes the first candidate that is usable, not already chosen and not cache-rejected (but the homepage), for a slot.
	 *
	 * @param string   $id   Id of the slot.
	 * @param string[] $urls Candidate addresses, the best first.
	 *
	 * @return void
	 */
	private function take( string $id, array $urls ): void {
		foreach ( $urls as $url ) {
			$url = $this->resolver->usable( (string) $url );

			if ( null === $url || isset( $this->keys[ $this->resolver->key( $url ) ] ) ) {
				continue;
			}

			if ( 'home' !== $id && $this->resolver->is_cache_rejected( $url ) ) {
				continue;
			}

			$this->keys[ $this->resolver->key( $url ) ] = true;
			$this->targets[]                            = [
				'id'  => $id,
				'url' => $url,
			];

			return;
		}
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

			if ( null === $url || isset( $ids[ $item['id'] ] ) || isset( $keys[ $this->resolver->key( $url ) ] ) ) {
				continue;
			}

			$ids[ $item['id'] ]                   = true;
			$keys[ $this->resolver->key( $url ) ] = true;
			$targets[]                            = [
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

		$url = $this->resolver->usable( $item['url'] );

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
		$url      = (string) $this->resolver->usable( $this->resolver->home() );
		$home_key = $this->resolver->key( $url );
		$rest     = array_values(
			array_filter(
				$targets,
				function ( $target ) use ( $home_key ) {
					return 'home' !== $target['id'] && $this->resolver->key( $target['url'] ) !== $home_key;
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
