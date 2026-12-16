<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\TargetSelector;

use WP_Rocket\Engine\AutoConfig\ContentPages;
use WP_Rocket\Engine\AutoConfig\InputParser;
use WP_Rocket\Engine\AutoConfig\MenuPages;
use WP_Rocket\Engine\AutoConfig\PageResolver;
use WP_Rocket\Engine\AutoConfig\PlainLinks;
use WP_Rocket\Engine\AutoConfig\PluginPages;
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
	private $ids      = [];
	private $terms    = [];
	private $original = [];

	public function set_up() {
		parent::set_up();

		global $wpdb;

		// What the test changes in the rows it did not create, and where its own rows start.
		$this->original = [
			'max_post_id' => (int) $wpdb->get_var( "SELECT MAX(ID) FROM {$wpdb->posts}" ),
			'max_term_id' => (int) $wpdb->get_var( "SELECT MAX(term_id) FROM {$wpdb->terms}" ),
			'statuses'    => $wpdb->get_results( "SELECT ID, post_status FROM {$wpdb->posts}", OBJECT_K ),
			'counts'      => $wpdb->get_results( "SELECT term_taxonomy_id, count FROM {$wpdb->term_taxonomy}", OBJECT_K ),
		];

		// The installation content is newer than the content of the scenarios: hide it without hooks, it is restored in tear_down().
		$wpdb->query( "UPDATE {$wpdb->posts} SET post_status = 'draft'" );
		$wpdb->query( "UPDATE {$wpdb->term_taxonomy} SET count = 0" );
		register_nav_menu( 'primary', 'Primary' );
	}

	public function tear_down() {
		// The cache purges triggered by the content can commit the transaction, so the content is removed and the rows
		// the test changed are restored by hand, to leave the next tests the installation they expect.
		global $wpdb;

		$max_post_id = $this->original['max_post_id'];
		$max_term_id = $this->original['max_term_id'];

		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->posts} WHERE ID > %d", $max_post_id ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE post_id > %d", $max_post_id ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->term_relationships} WHERE object_id > %d", $max_post_id ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->term_taxonomy} WHERE term_id > %d", $max_term_id ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->terms} WHERE term_id > %d", $max_term_id ) );

		foreach ( $this->original['statuses'] as $id => $row ) {
			$wpdb->update( $wpdb->posts, [ 'post_status' => $row->post_status ], [ 'ID' => (int) $id ] );
		}

		foreach ( $this->original['counts'] as $id => $row ) {
			$wpdb->update( $wpdb->term_taxonomy, [ 'count' => (int) $row->count ], [ 'term_taxonomy_id' => (int) $id ] );
		}

		wp_cache_flush();

		$this->ids      = [];
		$this->terms    = [];
		$this->original = [];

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

		$parser   = new InputParser();
		$resolver = new PageResolver( $parser );
		$plugins  = new PluginPages( $resolver );
		$selector = new TargetSelector(
			$resolver,
			$plugins,
			new ContentPages( $resolver, $plugins ),
			new MenuPages( $resolver, new PlainLinks( $parser, $resolver ) )
		);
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
