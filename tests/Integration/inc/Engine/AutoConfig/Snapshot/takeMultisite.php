<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Snapshot;

use WP_Rocket\Admin\Options;
use WP_Rocket\Engine\Abilities\Options\AllowedOptions;
use WP_Rocket\Engine\AutoConfig\Snapshot;
use WPMedia\PHPUnit\Integration\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Snapshot::take on a network: each site keeps its own copy.
 *
 * Runs as multisite only (WP_MULTISITE=1 composer test-integration-multisite).
 *
 * @group AutoConfig
 * @group Multisite
 */
class Test_TakeMultisite extends TestCase {
	public function testShouldKeepOneCopyPerSite() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Runs on a network only.' );
		}

		$options  = new Options( 'wp_rocket_' );
		$snapshot = new Snapshot( $options, new AllowedOptions() );
		$site_id  = self::factory()->blog->create();

		$options->set( 'settings', [ 'lazyload' => 1 ] );
		$this->assertTrue( $snapshot->take( '0f8fad5b-d9cb-469f-a165-70867728950e', 1000 ) );

		switch_to_blog( $site_id );
		$options->set( 'settings', [ 'lazyload' => 0 ] );
		$before = $snapshot->get( 1000 );
		$this->assertNull( $before );
		$this->assertTrue( $snapshot->take( '1b9d6bcd-bbfd-4b2d-9b5d-ab8dfbbd4bed', 1000 ) );
		$other = $snapshot->get( 1000 );
		restore_current_blog();

		$main = $snapshot->get( 1000 );

		$this->assertIsArray( $main );
		$this->assertIsArray( $other );

		$this->assertSame( '0f8fad5b-d9cb-469f-a165-70867728950e', $main['ref'] );
		$this->assertSame( [ 'lazyload' => 1 ], $main['values'] );
		$this->assertSame( '1b9d6bcd-bbfd-4b2d-9b5d-ab8dfbbd4bed', $other['ref'] );
		$this->assertSame( [ 'lazyload' => 0 ], $other['values'] );
	}
}
