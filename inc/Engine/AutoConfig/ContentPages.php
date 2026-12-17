<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

/**
 * Finds the pages of the content: the latest posts and pages, and the archives.
 */
class ContentPages {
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
	 * Constructor.
	 *
	 * @param PageResolver $resolver Page resolver.
	 * @param PluginPages  $plugins  Plugin pages.
	 */
	public function __construct( PageResolver $resolver, PluginPages $plugins ) {
		$this->resolver = $resolver;
		$this->plugins  = $plugins;
	}

	/**
	 * Lists the latest posts.
	 *
	 * @return string[]
	 */
	public function post_urls(): array {
		return $this->resolver->latest_urls( 'post' );
	}

	/**
	 * Lists the latest pages, without the pages that are not a plain content page: the posts page, the privacy policy and the WooCommerce pages.
	 *
	 * @return string[]
	 */
	public function page_urls(): array {
		$skip = $this->skipped_keys();
		$urls = [];

		foreach ( $this->resolver->latest_urls( 'page' ) as $url ) {
			$usable = $this->resolver->usable( $url );

			if ( null !== $usable && ! isset( $skip[ $this->resolver->key( $usable ) ] ) ) {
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
	public function archive_urls(): array {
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
				$link = $this->resolver->term_url( $term );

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

		if ( $id > 0 && $this->resolver->is_public( $id ) ) {
			$urls[] = $posts_page;
		}

		return $urls;
	}

	/**
	 * Lists the keys of the pages that are not a plain content page: the privacy policy, the posts page and the WooCommerce pages.
	 *
	 * @return array<string, bool>
	 */
	private function skipped_keys(): array {
		$skip = [];

		foreach ( [ (string) get_privacy_policy_url(), (string) get_post_type_archive_link( 'post' ) ] as $url ) {
			$url = $this->resolver->usable( $url );

			if ( null !== $url ) {
				$skip[ $this->resolver->key( $url ) ] = true;
			}
		}

		if ( ! $this->plugins->has_woocommerce() ) {
			return $skip;
		}

		foreach ( [ 'cart', 'checkout', 'shop', 'myaccount', 'terms' ] as $name ) {
			$id = (int) wc_get_page_id( $name );

			if ( $id > 0 ) {
				$skip[ $this->resolver->key( (string) $this->resolver->usable( $this->resolver->permalink( $id ) ) ) ] = true;
			}
		}

		return $skip;
	}
}
