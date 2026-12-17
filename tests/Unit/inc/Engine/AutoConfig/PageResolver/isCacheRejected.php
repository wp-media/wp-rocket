<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\PageResolver;

use Brain\Monkey\Functions;
use WP_Rocket\Engine\AutoConfig\InputParser;
use WP_Rocket\Engine\AutoConfig\PageResolver;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\PageResolver::is_cache_rejected
 *
 * The expression is matched like the optimization gate does: #^(pattern)$#i against the path of the address.
 *
 * @group AutoConfig
 */
class IsCacheRejected extends TestCase {
	/**
	 * Fakes the WordPress helpers the resolver reads.
	 */
	public function set_up() {
		parent::set_up();

		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'home_url' )->justReturn( 'https://example.com' );
		Functions\when( 'trailingslashit' )->alias(
			function ( $value ) {
				return rtrim( $value, '/\\' ) . '/';
			}
		);
	}

	/**
	 * Tests the address against the list of a scenario.
	 *
	 * @dataProvider configTestData
	 *
	 * @param array $config   Scenario config: the reject pattern and the address.
	 * @param bool  $expected Whether the address is rejected.
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		Functions\when( 'get_rocket_cache_reject_uri' )->justReturn( $config['pattern'] );

		$resolver = new PageResolver( new InputParser() );
		$resolver->begin();

		$this->assertSame( $expected, $resolver->is_cache_rejected( $config['url'] ) );
	}

	/**
	 * Tests that the list is read fresh once per run, not once per address.
	 */
	public function testShouldReadTheListFreshOncePerRun() {
		Functions\expect( 'get_rocket_cache_reject_uri' )
			->twice()
			->with( true )
			->andReturn( '/cart/?' );

		$resolver = new PageResolver( new InputParser() );

		$resolver->begin();
		$this->assertTrue( $resolver->is_cache_rejected( 'https://example.com/cart/' ) );
		$this->assertFalse( $resolver->is_cache_rejected( 'https://example.com/about/' ) );

		// A new run reads it again.
		$resolver->begin();
		$this->assertTrue( $resolver->is_cache_rejected( 'https://example.com/cart/' ) );
	}
}
