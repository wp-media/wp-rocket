<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\TargetSelector;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use WP_Rocket\Engine\AutoConfig\ContentPages;
use WP_Rocket\Engine\AutoConfig\InputParser;
use WP_Rocket\Engine\AutoConfig\MenuPages;
use WP_Rocket\Engine\AutoConfig\PageResolver;
use WP_Rocket\Engine\AutoConfig\PlainLinks;
use WP_Rocket\Engine\AutoConfig\PluginPages;
use WP_Rocket\Engine\AutoConfig\TargetSelector;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\TargetSelector.
 *
 * A scenario 'config' describes the site, WordPress being faked from it:
 * - home: site address (default https://example.com).
 * - constants: constants of the active plugins, set to true (WC_VERSION, WPCF7_VERSION...).
 * - wc_pages: WooCommerce page ids by name (cart, checkout, shop...).
 * - reject_uri: the cache-reject pattern get_rocket_cache_reject_uri() returns (default empty: nothing rejected).
 * - user_reject: the patterns of the 'Never cache the following URLs' option, a list (default empty).
 * - private_types: post types that have no public address.
 * - posts: posts by id, each with type, status, password, date, content and url.
 * - taxonomies: public taxonomies, as name => query variable.
 * - terms: terms, each with id, taxonomy, count and link.
 * - locations: registered menu locations in order, as slug => menu id (0 when no menu is assigned).
 * - menus: menu items by menu id, each with type, parent and object_id, object or url.
 * - classic_menus: ids of every menu, in term id order.
 * - privacy_url, posts_page_url: addresses of the privacy policy and of the posts page.
 * - filter: list the rocket_auto_config_targets filter returns.
 */
abstract class TestCase extends UnitTestCase {
	protected $selector;

	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();
		Functions\when( 'esc_attr' )->returnArg();
		Functions\when( '_doing_it_wrong' )->justReturn( null );
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'trailingslashit' )->alias(
			function ( $value ) {
				return rtrim( $value, '/\\' ) . '/';
			}
		);

		$parser   = new InputParser();
		$resolver = new PageResolver( $parser );
		$plugins  = new PluginPages( $resolver );
		$this->selector = new TargetSelector(
			$resolver,
			$plugins,
			new ContentPages( $resolver, $plugins ),
			new MenuPages( $resolver, new PlainLinks( $parser, $resolver ) )
		);
	}

	/**
	 * Fakes WordPress from a scenario 'config'.
	 *
	 * @param array $config Scenario config.
	 */
	protected function arrange( array $config ): void {
		$home  = $config['home'] ?? 'https://example.com';
		$posts = [];

		foreach ( $config['posts'] ?? [] as $id => $post ) {
			$posts[ $id ] = (object) [
				'ID'            => $id,
				'post_type'     => $post['type'] ?? 'post',
				'post_status'   => $post['status'] ?? 'publish',
				'post_password' => $post['password'] ?? '',
				'post_date'     => $post['date'] ?? '2024-01-01',
				'post_content'  => $post['content'] ?? '',
				'url'           => $post['url'],
			];
		}

		foreach ( array_keys( $config['constants'] ?? [] ) as $name ) {
			$this->constants[ $name ] = true;
		}

		Functions\when( 'home_url' )->justReturn( $home );
		Functions\when( 'get_rocket_cache_reject_uri' )->justReturn( $config['reject_uri'] ?? '' );
		Functions\when( 'get_rocket_option' )->justReturn( $config['user_reject'] ?? [] );
		Functions\when( 'esc_url_raw' )->returnArg();
		Functions\when( 'get_privacy_policy_url' )->justReturn( $config['privacy_url'] ?? '' );
		Functions\when( 'get_post_type_archive_link' )->justReturn( $config['posts_page_url'] ?? trailingslashit( $home ) );
		Functions\when( 'get_post' )->alias(
			function ( $id ) use ( $posts ) {
				return $posts[ $id ] ?? null;
			}
		);
		Functions\when( 'is_post_type_viewable' )->alias(
			function ( $type ) use ( $config ) {
				return ! in_array( $type, $config['private_types'] ?? [], true );
			}
		);
		Functions\when( 'get_permalink' )->alias(
			function ( $id ) use ( $posts ) {
				return isset( $posts[ $id ] ) ? $posts[ $id ]->url : false;
			}
		);
		Functions\when( 'url_to_postid' )->alias(
			function ( $url ) use ( $posts ) {
				foreach ( $posts as $post ) {
					if ( $post->url === $url ) {
						return $post->ID;
					}
				}

				return 0;
			}
		);
		Functions\when( 'get_posts' )->alias(
			function ( $args ) use ( $posts ) {
				return $this->queryPosts( $posts, $args );
			}
		);
		Functions\when( 'has_shortcode' )->alias(
			function ( $content, $tag ) {
				return false !== strpos( $content, '[' . $tag );
			}
		);
		Functions\when( 'has_block' )->alias(
			function ( $name, $content ) {
				return false !== strpos( $content, '<!-- wp:' . $name );
			}
		);
		Functions\when( 'wc_get_page_id' )->alias(
			function ( $name ) use ( $config ) {
				return $config['wc_pages'][ $name ] ?? -1;
			}
		);

		$this->arrangeTerms( $config );
		$this->arrangeMenus( $config );

		if ( array_key_exists( 'filter', $config ) ) {
			$filtered = $config['filter'];

			Filters\expectApplied( 'rocket_auto_config_targets' )->andReturn( $filtered );
		}
	}

	/**
	 * Fakes the taxonomies and the terms.
	 *
	 * @param array $config Scenario config.
	 */
	private function arrangeTerms( array $config ): void {
		$taxonomies = $config['taxonomies'] ?? [
			'category' => 'category_name',
			'post_tag' => 'tag',
		];
		$terms      = [];

		foreach ( $config['terms'] ?? [] as $term ) {
			$terms[] = (object) [
				'term_id'  => $term['id'],
				'taxonomy' => $term['taxonomy'],
				'count'    => $term['count'],
				'link'     => $term['link'],
			];
		}

		Functions\when( 'get_taxonomies' )->alias(
			function ( $args, $output = 'names' ) use ( $taxonomies ) {
				if ( 'objects' === $output ) {
					return array_map(
						function ( $query_var ) {
							return (object) [ 'query_var' => $query_var ];
						},
						$taxonomies
					);
				}

				return array_combine( array_keys( $taxonomies ), array_keys( $taxonomies ) );
			}
		);
		Functions\when( 'get_terms' )->alias(
			function ( $args ) use ( $terms ) {
				$found = array_filter(
					$terms,
					function ( $term ) use ( $args ) {
						return $term->taxonomy === $args['taxonomy'] && ( ! $args['hide_empty'] || $term->count > 0 );
					}
				);

				return array_slice( array_values( $found ), 0, $args['number'] );
			}
		);
		Functions\when( 'get_term' )->alias(
			function ( $id, $taxonomy ) use ( $terms ) {
				foreach ( $terms as $term ) {
					if ( $term->term_id === $id && $term->taxonomy === $taxonomy ) {
						return $term;
					}
				}

				return null;
			}
		);
		Functions\when( 'get_term_link' )->alias(
			function ( $term ) {
				return $term->link;
			}
		);
	}

	/**
	 * Fakes the menus and their locations.
	 *
	 * @param array $config Scenario config.
	 */
	private function arrangeMenus( array $config ): void {
		$locations = $config['locations'] ?? [];
		$menus     = [];

		foreach ( $config['menus'] ?? [] as $menu_id => $items ) {
			$menus[ $menu_id ] = array_map(
				function ( $item ) {
					return (object) [
						'type'             => $item['type'],
						'menu_item_parent' => $item['parent'] ?? 0,
						'object_id'        => $item['object_id'] ?? 0,
						'object'           => $item['object'] ?? '',
						'url'              => $item['url'] ?? '',
					];
				},
				$items
			);
		}

		Functions\when( 'get_nav_menu_locations' )->justReturn( array_filter( $locations ) );
		Functions\when( 'get_registered_nav_menus' )->justReturn( array_combine( array_keys( $locations ), array_keys( $locations ) ) ?: [] );
		Functions\when( 'wp_get_nav_menus' )->justReturn(
			array_map(
				function ( $id ) {
					return (object) [ 'term_id' => $id ];
				},
				$config['classic_menus'] ?? []
			)
		);
		Functions\when( 'wp_get_nav_menu_items' )->alias(
			function ( $menu_id ) use ( $menus ) {
				return $menus[ $menu_id ] ?? false;
			}
		);
	}

	/**
	 * Runs the query of get_posts() on the fake posts: type, status, password, order, limit and fields.
	 *
	 * @param array $posts Fake posts by id.
	 * @param array $args  Query arguments.
	 *
	 * @return array
	 */
	private function queryPosts( array $posts, array $args ): array {
		$this->assertFalse( $args['has_password'], 'Password protected posts must be excluded.' );
		$this->assertTrue( $args['suppress_filters'], 'The query must not depend on third party filters: get_posts() ignores them only when this is set to true.' );

		$found = array_filter(
			$posts,
			function ( $post ) use ( $args ) {
				return $post->post_type === $args['post_type']
					&& 'publish' === $post->post_status
					&& '' === $post->post_password;
			}
		);

		usort(
			$found,
			function ( $a, $b ) use ( $args ) {
				foreach ( $args['orderby'] as $field => $direction ) {
					$left  = 'date' === $field ? $a->post_date : $a->ID;
					$right = 'date' === $field ? $b->post_date : $b->ID;

					if ( $left !== $right ) {
						return 'ASC' === $direction ? $left <=> $right : $right <=> $left;
					}
				}

				return 0;
			}
		);

		$found = array_slice( $found, 0, $args['posts_per_page'] );

		return isset( $args['fields'] ) && 'ids' === $args['fields']
			? array_map(
				function ( $post ) {
					return $post->ID;
				},
				$found
			)
			: $found;
	}
}
