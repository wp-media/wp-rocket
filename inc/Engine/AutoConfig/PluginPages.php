<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

/**
 * Finds the special pages of the plugins the site runs: the WooCommerce cart, checkout, shop and products, and the pages that hold a form.
 */
class PluginPages {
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
	 * Page resolver.
	 *
	 * @var PageResolver
	 */
	private $resolver;

	/**
	 * Constructor.
	 *
	 * @param PageResolver $resolver Page resolver.
	 */
	public function __construct( PageResolver $resolver ) {
		$this->resolver = $resolver;
	}

	/**
	 * Lists the WooCommerce cart page, then the checkout page.
	 *
	 * @return string[]
	 */
	public function cart_urls(): array {
		return $this->woocommerce_pages( [ 'cart', 'checkout' ] );
	}

	/**
	 * Lists the latest products, then the shop page.
	 *
	 * @return string[]
	 */
	public function product_urls(): array {
		if ( ! $this->has_woocommerce() ) {
			return [];
		}

		return array_merge( $this->resolver->latest_urls( 'product' ), $this->woocommerce_pages( [ 'shop' ] ) );
	}

	/**
	 * Lists the pages that hold a form of an active form plugin, the oldest first. Only the first 100 pages, by id, are searched.
	 *
	 * @return string[]
	 */
	public function form_urls(): array {
		$forms = [];

		foreach ( self::FORM_PLUGINS as $form ) {
			if ( rocket_has_constant( $form['constant'] ) ) {
				$forms[] = $form;
			}
		}

		if ( [] === $forms ) {
			return [];
		}

		$pages = get_posts( $this->resolver->query_args( 'page', [ 'ID' => 'ASC' ], 100, false ) );
		$urls  = [];

		foreach ( $pages as $page ) {
			foreach ( $forms as $form ) {
				if ( has_shortcode( (string) $page->post_content, $form['shortcode'] ) || has_block( $form['block'], (string) $page->post_content ) ) {
					$urls[] = $this->resolver->permalink( (int) $page->ID );

					break;
				}
			}
		}

		return $urls;
	}

	/**
	 * Tells whether WooCommerce is active.
	 *
	 * @return bool
	 */
	public function has_woocommerce(): bool {
		return rocket_has_constant( 'WC_VERSION' ) && function_exists( 'wc_get_page_id' );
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

			if ( $id > 0 && $this->resolver->is_public( $id ) ) {
				$urls[] = $this->resolver->permalink( $id );
			}
		}

		return $urls;
	}
}
