<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Support\Subscriber;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\License\API\User;
use WP_Rocket\Engine\Support\AppPasswordSweeper;
use WP_Rocket\Engine\Support\Meta;
use WP_Rocket\Engine\Support\Rest;
use WP_Rocket\Engine\Support\Subscriber;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Support\Subscriber::unschedule_app_password_sweep
 *
 * @group Support
 */
class Test_UnscheduleAppPasswordSweep extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldDoExpected( $config, $expected ): void {
		$subscriber = new Subscriber(
			Mockery::mock( Rest::class ),
			Mockery::mock( Meta::class ),
			Mockery::mock( Options_Data::class ),
			Mockery::mock( User::class ),
			Mockery::mock( AppPasswordSweeper::class )
		);

		Functions\expect( 'wp_clear_scheduled_hook' )->once()->with( $expected['event'] );

		$subscriber->unschedule_app_password_sweep();
	}
}
