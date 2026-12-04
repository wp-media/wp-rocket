<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Support\Subscriber;

use Mockery;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\License\API\User;
use WP_Rocket\Engine\Support\AppPasswordSweeper;
use WP_Rocket\Engine\Support\Meta;
use WP_Rocket\Engine\Support\Rest;
use WP_Rocket\Engine\Support\Subscriber;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Support\Subscriber::revoke_expired_app_passwords
 *
 * @group Support
 */
class Test_RevokeExpiredAppPasswords extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldDoExpected( $config, $expected ): void {
		$sweeper    = Mockery::mock( AppPasswordSweeper::class );
		$subscriber = new Subscriber(
			Mockery::mock( Rest::class ),
			Mockery::mock( Meta::class ),
			Mockery::mock( Options_Data::class ),
			Mockery::mock( User::class ),
			$sweeper
		);

		$sweeper->shouldReceive( 'revoke_expired' )->once()->with( $expected['product'] );

		$subscriber->revoke_expired_app_passwords();
	}
}
