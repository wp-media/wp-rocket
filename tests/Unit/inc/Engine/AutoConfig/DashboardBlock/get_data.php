<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\DashboardBlock;

use Brain\Monkey\Filters;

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

		foreach ( [ 'available', 'unavailable', 'has_active', 'consent', 'labels', 'coming_soon', 'added', 'excluded', 'start_tip', 'durations' ] as $key ) {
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

	public function testShouldRunTheOptionsFilterOncePerRender() {
		$this->givenConfig(
			[
				'available'       => true,
				'recommendations' => [
					'status'          => 'completed',
					'recommendations' => [
						[ 'option_slug' => 'lazyload' ],
					],
				],
			]
		);
		Filters\expectApplied( 'rocket_auto_config_options' )->once()->andReturn( [ 'lazyload' ] );

		$data = $this->block->get_data();

		$this->assertSame( '', $data['start_tip'] );
	}
}
