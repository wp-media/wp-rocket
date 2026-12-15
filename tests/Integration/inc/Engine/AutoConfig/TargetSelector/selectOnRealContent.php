<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\TargetSelector;

use WP_Rocket\Engine\AutoConfig\InputParser;
use WP_Rocket\Engine\AutoConfig\TargetSelector;
use WPMedia\PHPUnit\Integration\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\TargetSelector::select, on real content.
 *
 * A scenario 'config' holds:
 * - permalinks: permalink structure, empty for plain permalinks.
 * - posts: content to create, each with key (slug), type, date, status, password and terms (slugs of categories).
 * - categories: slugs of the categories to create.
 * - menu: items of the menu assigned to the primary location: 'page' (key of a created page) or 'custom' (address, {home} for the site address).
 * - filter: callback to register on rocket_auto_config_targets: drop_archive or add_special.
 * A scenario 'expected' lists [ slot id, reference ] pairs: home, post:key, page:key or cat:slug.
 *
 * @group AutoConfig
 */
class Test_SelectOnRealContent extends TestCase {
	private $ids   = [];
	private $terms = [];

	public function set_up() {
		parent::set_up();

		// The installation content is newer than the content of the scenarios: hide it without hooks, the transaction rolls it back.
		global $wpdb;

		$wpdb->query( "UPDATE {$wpdb->posts} SET post_status = 'draft'" );
		$wpdb->query( "UPDATE {$wpdb->term_taxonomy} SET count = 0" );
		register_nav_menu( 'primary', 'Primary' );
	}

	public function tear_down() {
		// The cache purges triggered by the content can commit the transaction, so the content is removed by hand.
		global $wpdb;

		$wpdb->query( "DELETE FROM {$wpdb->posts} WHERE ID > 2" );
		$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE post_id > 2" );
		$wpdb->query( "DELETE FROM {$wpdb->term_relationships}" );
		$wpdb->query( "DELETE FROM {$wpdb->term_taxonomy} WHERE term_id > 1" );
		$wpdb->query( "DELETE FROM {$wpdb->terms} WHERE term_id > 1" );
		wp_cache_flush();

		$this->ids   = [];
		$this->terms = [];

		unregister_nav_menu( 'primary' );
		remove_theme_mod( 'nav_menu_locations' );
		$this->usePermalinks( '' );

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->usePermalinks( $config['permalinks'] );
		$this->createContent( $config );

		if ( ! empty( $config['filter'] ) ) {
			add_filter( 'rocket_auto_config_targets', [ $this, $config['filter'] ] );
		}

		$selector = new TargetSelector( new InputParser() );
		$targets  = $selector->select();

		$this->assertSame( $this->resolve( $expected ), $targets );
		$this->assertSame( $targets, $selector->select(), 'Two runs on the same content must give the same list.' );
	}

	public function drop_archive( $targets ) {
		return array_values(
			array_filter(
				$targets,
				function ( $target ) {
					return 'archive' !== $target['id'];
				}
			)
		);
	}

	public function add_special( $targets ) {
		$targets[] = [
			'id'  => 'special',
			'url' => home_url( '/special/' ),
		];

		return $targets;
	}

	/**
	 * Sets the permalink structure without the hook that purges the plugin caches.
	 *
	 * @param string $structure Permalink structure, empty for plain permalinks.
	 */
	private function usePermalinks( string $structure ): void {
		global $wp_rewrite;

		remove_all_filters( 'pre_option_permalink_structure' );
		add_filter(
			'pre_option_permalink_structure',
			function () use ( $structure ) {
				return $structure;
			}
		);
		$wp_rewrite->init();
	}

	private function createContent( array $config ): void {
		foreach ( $config['categories'] as $slug ) {
			$this->terms[ $slug ] = $this->factory()->category->create( [ 'slug' => $slug, 'name' => $slug ] );
		}

		foreach ( $config['posts'] as $post ) {
			$id = $this->factory()->post->create(
				[
					'post_name'     => $post['key'],
					'post_title'    => $post['key'],
					'post_type'     => $post['type'],
					'post_status'   => $post['status'],
					'post_password' => $post['password'],
					'post_date'     => $post['date'],
					'post_date_gmt' => $post['date'],
				]
			);

			if ( 'post' === $post['type'] ) {
				wp_set_post_categories( $id, array_map( function ( $slug ) { return $this->terms[ $slug ]; }, $post['terms'] ) );
			}

			$this->ids[ $post['type'] . ':' . $post['key'] ] = $id;
		}

		if ( [] === $config['menu'] ) {
			return;
		}

		$menu_id = wp_create_nav_menu( 'Main' );

		foreach ( $config['menu'] as $item ) {
			$args = [ 'menu-item-status' => 'publish' ];

			if ( isset( $item['page'] ) ) {
				$args += [
					'menu-item-type'      => 'post_type',
					'menu-item-object'    => 'page',
					'menu-item-object-id' => $this->ids[ 'page:' . $item['page'] ],
				];
			} else {
				$args += [
					'menu-item-type'  => 'custom',
					'menu-item-title' => 'Link',
					'menu-item-url'   => str_replace( '{home}', home_url(), $item['custom'] ),
				];
			}

			wp_update_nav_menu_item( $menu_id, 0, $args );
		}

		set_theme_mod( 'nav_menu_locations', [ 'primary' => $menu_id ] );
	}

	private function resolve( array $expected ): array {
		$targets = [];

		foreach ( $expected as [ $slot, $reference ] ) {
			if ( 'home' === $reference ) {
				$url = trailingslashit( home_url() );
			} elseif ( 0 === strpos( $reference, 'cat:' ) ) {
				$url = get_term_link( $this->terms[ substr( $reference, 4 ) ], 'category' );
			} elseif ( 0 === strpos( $reference, 'url:' ) ) {
				$url = home_url( substr( $reference, 4 ) );
			} else {
				$url = get_permalink( $this->ids[ $reference ] );
			}

			$targets[] = [
				'id'  => $slot,
				'url' => $url,
			];
		}

		return $targets;
	}
}
