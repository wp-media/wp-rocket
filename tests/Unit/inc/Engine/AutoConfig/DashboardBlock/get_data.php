<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\DashboardBlock;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\DashboardBlock::get_data
 *
 * @group AutoConfig
 */
class GetData extends TestCase {
	/**
	 * Only the keys a scenario 'expected' holds are asserted.
	 *
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->givenConfig( $config );

		$data = $this->block->get_data();

		foreach ( [ 'available', 'unavailable', 'consent', 'options', 'labels', 'durations', 'active_job' ] as $key ) {
			if ( array_key_exists( $key, $expected ) ) {
				$this->assertSame( $expected[ $key ], $data[ $key ] );
			}
		}

		if ( isset( $expected['job_ids'] ) ) {
			$this->assertSame( $expected['job_ids'], array_column( $data['jobs'], 'id' ) );
			$this->assertSame( $expected['state_label'], $data['jobs'][0]['state_label'] );
			$this->assertNotSame( '', $data['jobs'][0]['log_url'] );
		}

		if ( isset( $expected['pending_start'] ) ) {
			$this->assertSame( $expected['pending_start'], $data['pending_start'] );
		}

		if ( isset( $expected['pending_start_contains'] ) ) {
			$this->assertStringContainsString( $expected['pending_start_contains'], $data['pending_start'] );
		}
	}
}
