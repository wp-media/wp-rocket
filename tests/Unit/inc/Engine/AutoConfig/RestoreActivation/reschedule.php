<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\RestoreActivation;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options;
use WP_Rocket\Engine\AutoConfig\Restorer;
use WP_Rocket\Engine\AutoConfig\RestoreActivation;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\RestoreActivation::reschedule
 *
 * A scenario 'config' holds the stored 'snapshot' value and what wp_next_scheduled() answers ('next'); its
 * 'expected' holds whether the event is 'scheduled'.
 *
 * @group AutoConfig
 */
class Reschedule extends TestCase {
	public function set_up() {
		parent::set_up();

		if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
			define( 'MINUTE_IN_SECONDS', 60 );
		}

		if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
			define( 'HOUR_IN_SECONDS', 3600 );
		}
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$options_api = Mockery::mock( Options::class );
		$options_api->shouldReceive( 'get' )->with( 'auto_config_snapshot' )->andReturn( $config['snapshot'] );

		Functions\when( 'wp_next_scheduled' )->justReturn( $config['next'] );

		if ( $expected['scheduled'] ) {
			Functions\expect( 'wp_schedule_single_event' )->once()->with( Mockery::type( 'int' ), Restorer::HOOK );
		} else {
			Functions\expect( 'wp_schedule_single_event' )->never();
		}

		( new RestoreActivation( $options_api ) )->reschedule();
	}
}
