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
 * Test class covering \WP_Rocket\Engine\Support\Subscriber::schedule_app_password_sweep
 *
 * @group Support
 */
class Test_ScheduleAppPasswordSweep extends TestCase {
	private $subscriber;

	public function set_up() {
		parent::set_up();

		$this->subscriber = new Subscriber(
			Mockery::mock( Rest::class ),
			Mockery::mock( Meta::class ),
			Mockery::mock( Options_Data::class ),
			Mockery::mock( User::class ),
			Mockery::mock( AppPasswordSweeper::class )
		);
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldDoExpected( $config, $expected ): void {
		Functions\expect( 'wp_next_scheduled' )
			->once()
			->with( 'rocket_support_revoke_expired_app_passwords' )
			->andReturn( $config['next_scheduled'] );

		if ( $expected['scheduled'] ) {
			Functions\expect( 'wp_schedule_event' )
				->once()
				->with( Mockery::type( 'int' ), 'hourly', 'rocket_support_revoke_expired_app_passwords' );
		} else {
			Functions\expect( 'wp_schedule_event' )->never();
		}

		$this->subscriber->schedule_app_password_sweep();
	}
}
