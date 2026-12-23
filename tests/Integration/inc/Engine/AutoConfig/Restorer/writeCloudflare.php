<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Restorer;

use WP_Rocket\Admin\Options;
use WP_Rocket\Engine\Abilities\Options\AllowedOptions;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\Restorer;
use WP_Rocket\Engine\AutoConfig\Snapshot;
use WP_Rocket\Tests\Integration\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Restorer::write with the Cloudflare add-on on.
 *
 * A restore runs from cron with no user: the Cloudflare hooks on the settings row must not push anything to the zone.
 * Any write of the row still runs the add-on's read-only connection check (a GET of the zone), mocked in the fixture.
 *
 * A scenario 'config' holds the Cloudflare 'stored' keys, the 'values' written and the 'http' mocks; its 'expected'
 * holds the 'result' and the 'requests' made by the write, each as 'METHOD url'.
 *
 * @group AutoConfig
 * @group Cloudflare
 */
class Test_WriteCloudflare extends TestCase {
	// Off: its set_up() write to wp_rocket_settings runs the Cloudflare connection check before the fixture mocks it.
	protected static $use_settings_trait = false;

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->config['http'] = $config['http'];
		wp_set_current_user( 0 );

		$options_api = new Options( 'wp_rocket_' );
		$restorer    = new Restorer( $options_api, new JobStore(), new Snapshot( $options_api, new AllowedOptions() ) );

		$options_api->set( 'settings', array_merge( (array) $options_api->get( 'settings', [] ), $config['stored'] ) );
		$before = count( $this->get_http_requests() );

		$this->assertSame( $expected['result'], $restorer->write( $config['values'] ) );

		$requests = array_map(
			static function ( $request ) {
				return ( $request['args']['method'] ?? 'GET' ) . ' ' . $request['url'];
			},
			array_slice( $this->get_http_requests(), $before )
		);

		$this->assertSame( $expected['requests'], $requests, 'Nothing is pushed to Cloudflare.' );
	}
}
