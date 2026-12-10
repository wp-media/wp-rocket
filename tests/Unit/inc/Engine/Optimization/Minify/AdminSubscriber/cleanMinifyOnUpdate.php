<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Optimization\Minify\AdminSubscriber;

use Mockery;
use Brain\Monkey\Functions;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\Optimization\Minify\AdminSubscriber;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\Minify\AdminSubscriber::clean_minify_on_update
 *
 * @group Optimize
 * @group Minify
 * @group AdminSubscriber
 */
class Test_CleanMinifyOnUpdate extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldDoExpected( $old_version, $expected ) {
		$subscriber = new AdminSubscriber( Mockery::mock( Options_Data::class ) );

		if ( $expected ) {
			Functions\expect( 'rocket_clean_minify' )->once();
		} else {
			Functions\expect( 'rocket_clean_minify' )->never();
		}

		$subscriber->clean_minify_on_update( '3.24.5', $old_version );
	}
}
