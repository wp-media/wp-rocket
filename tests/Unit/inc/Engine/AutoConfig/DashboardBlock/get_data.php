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

		foreach ( [ 'available', 'unavailable', 'consent', 'options', 'excluded', 'defaults', 'labels', 'coming_soon', 'durations' ] as $key ) {
			if ( array_key_exists( $key, $expected ) ) {
				$this->assertSame( $expected[ $key ], $data[ $key ] );
			}
		}

		if ( array_key_exists( 'active_job', $expected ) ) {
			$this->assertSame( $expected['active_job'], $data['active_job'] );
		}

		if ( array_key_exists( 'saved', $expected ) ) {
			$this->assertSame( $expected['saved'], $data['saved'] );
		}

		if ( isset( $expected['pending_start'] ) ) {
			$this->assertSame( $expected['pending_start'], $data['pending_start'] );
		}

		if ( isset( $expected['pending_start_contains'] ) ) {
			$this->assertStringContainsString( $expected['pending_start_contains'], $data['pending_start'] );
		}
	}
}
