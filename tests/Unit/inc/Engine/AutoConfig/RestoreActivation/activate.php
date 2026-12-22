<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\RestoreActivation;

use Mockery;
use WP_Rocket\Admin\Options;
use WP_Rocket\Engine\AutoConfig\RestoreActivation;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\RestoreActivation::activate
 *
 * @group AutoConfig
 */
class Activate extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$activation = new RestoreActivation( Mockery::mock( Options::class ) );

		$activation->activate();

		$this->assertSame( $expected['priority'], has_action( $config['hook'], [ $activation, 'reschedule' ] ) );
	}
}
