<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\PageResolver;

use WP_Rocket\Engine\AutoConfig\InputParser;
use WP_Rocket\Engine\AutoConfig\PageResolver;
use WPMedia\PHPUnit\Integration\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\PageResolver::is_cache_rejected, with the real get_rocket_cache_reject_uri().
 *
 * The list holds what a user types in "Never cache the following URLs", what WooCommerce adds through the
 * rocket_cache_reject_uri filter (stood in for here, WooCommerce is not loaded), and what the plugin always adds.
 *
 * @group AutoConfig
 */
class Test_IsCacheRejected extends TestCase {
	/**
	 * Adds the user and WooCommerce entries to the list.
	 */
	public function set_up() {
		parent::set_up();

		add_filter( 'pre_get_rocket_option_cache_reject_uri', [ $this, 'user_urls' ] );
		add_filter( 'rocket_cache_reject_uri', [ $this, 'woocommerce_urls' ] );
	}

	/**
	 * Removes the entries and drops the list kept for the request.
	 */
	public function tear_down() {
		remove_filter( 'pre_get_rocket_option_cache_reject_uri', [ $this, 'user_urls' ] );
		remove_filter( 'rocket_cache_reject_uri', [ $this, 'woocommerce_urls' ] );

		// The list is kept for the request: have the next tests read it again.
		get_rocket_cache_reject_uri( true );

		parent::tear_down();
	}

	/**
	 * Gives what the user typed in "Never cache the following URLs".
	 *
	 * @return string[]
	 */
	public function user_urls() {
		return [ '/never-cached/' ];
	}

	/**
	 * Adds what WooCommerce adds to the list.
	 *
	 * @param string[] $uris List of rejected URIs.
	 *
	 * @return string[]
	 */
	public function woocommerce_urls( $uris ) {
		return array_merge( $uris, [ '/cart/?', '/checkout/?(.*)', '/my-account/?(.*)' ] );
	}

	/**
	 * Tests the addresses against the list the plugin really builds.
	 */
	public function testShouldMatchTheRealList() {
		$resolver = new PageResolver( new InputParser() );
		$resolver->begin();
		$home = untrailingslashit( home_url() );

		$this->assertTrue( $resolver->is_cache_rejected( $home . '/never-cached/' ), 'A URL the user never caches' );
		$this->assertTrue( $resolver->is_cache_rejected( $home . '/cart/' ), 'The cart' );
		$this->assertTrue( $resolver->is_cache_rejected( $home . '/checkout/order-received/5/' ), 'The checkout endpoints' );
		$this->assertTrue( $resolver->is_cache_rejected( $home . '/my-account/orders/' ), 'The account pages' );
		$this->assertTrue( $resolver->is_cache_rejected( $home . '/feed/' ), 'The feed the plugin always rejects' );
		$this->assertFalse( $resolver->is_cache_rejected( $home . '/about/' ), 'A page that is not on the list' );
		$this->assertFalse( $resolver->is_cache_rejected( $home . '/never-cached/more/' ), 'A page below an address of the list' );
	}
}
