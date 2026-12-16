<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

/**
 * Finds the pages linked from the main menu of the site.
 */
class MenuPages {
	/**
	 * Page resolver.
	 *
	 * @var PageResolver
	 */
	private $resolver;

	/**
	 * Custom link checker.
	 *
	 * @var PlainLinks
	 */
	private $links;

	/**
	 * Candidates of the main menu, read once per selection.
	 *
	 * @var string[]|null
	 */
	private $urls;

	/**
	 * Constructor.
	 *
	 * @param PageResolver $resolver Page resolver.
	 * @param PlainLinks   $links    Custom link checker.
	 */
	public function __construct( PageResolver $resolver, PlainLinks $links ) {
		$this->resolver = $resolver;
		$this->links    = $links;
	}

	/**
	 * Starts a selection: forgets the menu read by the previous one.
	 *
	 * @return void
	 */
	public function begin(): void {
		$this->urls = null;
	}

	/**
	 * Lists the usable top level pages of the main menu.
	 *
	 * The menus are tried in order and the first one that has a usable page gives the list.
	 *
	 * @return string[]
	 */
	public function urls(): array {
		if ( null !== $this->urls ) {
			return $this->urls;
		}

		$this->urls = [];

		foreach ( $this->menu_ids() as $menu_id ) {
			$items = wp_get_nav_menu_items( $menu_id );

			foreach ( is_array( $items ) ? $items : [] as $item ) {
				if ( 0 !== (int) $item->menu_item_parent ) {
					continue;
				}

				$url = $this->menu_item_url( $item );
				$url = null === $url ? null : $this->resolver->usable( $url );

				if ( null !== $url ) {
					$this->urls[] = $url;
				}
			}

			if ( [] !== $this->urls ) {
				break;
			}
		}

		return array_slice( $this->urls, 0, PageResolver::CANDIDATES );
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

				return $this->resolver->is_public( $id ) && ! $this->is_privacy_policy( $id ) ? $this->resolver->permalink( $id ) : null;
			case 'taxonomy':
				$term = get_term( (int) $item->object_id, (string) $item->object );

				return is_object( $term ) ? $this->resolver->term_url( $term ) : null;
			case 'custom':
				return $this->links->is_plain_link( (string) $item->url ) ? (string) $item->url : null;
			default:
				return null;
		}
	}

	/**
	 * Tells whether a post is the privacy policy page.
	 *
	 * @param int $id Post id.
	 *
	 * @return bool
	 */
	private function is_privacy_policy( int $id ): bool {
		$privacy = $this->resolver->usable( (string) get_privacy_policy_url() );
		$url     = $this->resolver->usable( $this->resolver->permalink( $id ) );

		return null !== $privacy && null !== $url && $this->resolver->key( $privacy ) === $this->resolver->key( $url );
	}
}
