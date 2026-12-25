<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Common\PerformanceHints\Admin\Controller;

use WP_Rocket\Tests\Unit\TestCase;
use WP_Rocket\Engine\Common\PerformanceHints\Admin\Controller;
use WP_Rocket\Engine\Media\AboveTheFold\Factory as ATFFactory;
use WP_Rocket\Engine\Media\AboveTheFold\Database\Tables\AboveTheFold as ATFTable;

/**
 * Test class covering WP_Rocket\Engine\Common\PerformanceHints\Admin\Controller::clear_beacon_data_on_upgrade
 *
 * @group PerformanceHints
 */
class Test_ClearBeaconDataOnUpgrade extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldTruncateExistingTables( $config, $expected ) {
		$factories = [];

		foreach ( $config['tables_exist'] as $index => $exists ) {
			$table   = $this->createMock( ATFTable::class );
			$factory = $this->createMock( ATFFactory::class );

			$factory->method( 'table' )->willReturn( $table );
			// Feature availability is never consulted.
			$factory->expects( $this->never() )->method( 'get_context' );
			$factory->expects( $this->never() )->method( 'queries' );

			$table->method( 'exists' )->willReturn( $exists );
			$table->expects( $expected['truncated'][ $index ] ? $this->once() : $this->never() )->method( 'truncate' );

			$factories[] = $factory;
		}

		( new Controller( $factories ) )->clear_beacon_data_on_upgrade( '3.24.5', $config['old_version'] );
	}
}
